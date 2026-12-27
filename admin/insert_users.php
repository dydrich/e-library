<?php
require_once "../lib/start.php";
require_once "../lib/AccountManager.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

// =========================================================================
// 1. DOWNLOAD CSV TEMPLATE (GET ?export=template)
// =========================================================================
if (strtolower(trim((string) ($_GET['export'] ?? ''))) === 'template') {
	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="template_import_studenti.csv"');
	header('Pragma: no-cache');
	header('Expires: 0');

	$out = fopen('php://output', 'w');
	fwrite($out, "\xEF\xBB\xBF");
	fputcsv($out, ['email', 'classe', 'nome', 'cognome'], ';');
	fputcsv($out, ['mario.rossi@scuola.edu.it', '1A', 'Mario', 'Rossi'], ';');
	fputcsv($out, ['anna.bianchi@scuola.edu.it', '2B', '', ''], ';');
	fclose($out);
	exit;
}

// =========================================================================
// 2. LOAD CLASSES MAP (active classes prioritized)
// =========================================================================
$classesMap = [];
$classesList = [];
try {
	$resC = $db->executeQuery("SELECT cid, year, section, active FROM rb_classes ORDER BY active DESC, year ASC, section ASC");
	if ($resC) {
		while ($r = $resC->fetch_assoc()) {
			$label = strtoupper(preg_replace('/\s+/', '', (string) $r['year'] . (string) $r['section']));
			if ($label !== '' && (!isset($classesMap[$label]) || (int) $r['active'] === 1)) {
				$classesMap[$label] = (int) $r['cid'];
			}
			if ((int) $r['active'] === 1) {
				$classesList[] = (string) $r['year'] . (string) $r['section'];
			}
		}
	}
} catch (\Throwable $e) {}

// =========================================================================
// 3. HANDLE BULK STUDENT CSV IMPORT (POST)
// =========================================================================
$importResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_students_csv') {
	verify_csrf_token(NORMAL_CALL);

	$dryRun = !empty($_POST['dry_run']);
	$skipDuplicates = !empty($_POST['skip_duplicates']);
	$activeFlag = (!empty($_POST['initial_active']) && (string) $_POST['initial_active'] === '1') ? 1 : 0;

	$importResult = [
		'dry_run' => $dryRun,
		'total_rows' => 0,
		'imported' => 0,
		'skipped' => 0,
		'errors' => [],
		'preview' => [],
		'credentials_log' => '',
	];

	if (!isset($_FILES['csv_file']) || (int) ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
		$importResult['errors'][] = 'Seleziona un file CSV valido da caricare.';
	} else {
		$tmpPath = $_FILES['csv_file']['tmp_name'];
		$fh = @fopen($tmpPath, 'r');
		if (!$fh) {
			$importResult['errors'][] = 'Impossibile leggere il file CSV caricato.';
		} else {
			$firstLine = fgets($fh);
			if ($firstLine === false) {
				$importResult['errors'][] = 'Il file CSV è vuoto.';
			} else {
				// Strip UTF-8 BOM if present
				$firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
				$delimiter = (substr_count($firstLine, ';') >= substr_count($firstLine, ',')) ? ';' : ',';
				$rawHeaders = str_getcsv($firstLine, $delimiter);

				$headers = [];
				foreach ($rawHeaders as $idx => $h) {
					$key = mb_strtolower(trim((string) $h), 'UTF-8');
					$headers[$key] = $idx;
				}

				$aliases = [
					'email' => ['email', 'e-mail', 'mail', 'username', 'utente'],
					'classe' => ['classe', 'class', 'cod_classe', 'sezione'],
					'nome' => ['nome', 'firstname', 'first_name', 'name'],
					'cognome' => ['cognome', 'lastname', 'last_name', 'surname'],
				];

				$colIdx = [];
				foreach ($aliases as $field => $names) {
					$colIdx[$field] = null;
					foreach ($names as $n) {
						if (array_key_exists($n, $headers)) {
							$colIdx[$field] = $headers[$n];
							break;
						}
					}
				}

				if ($colIdx['email'] === null || $colIdx['classe'] === null) {
					$missing = [];
					if ($colIdx['email'] === null) $missing[] = '"email"';
					if ($colIdx['classe'] === null) $missing[] = '"classe"';
					$importResult['errors'][] = 'Colonne obbligatorie mancanti nell\'intestazione CSV: ' . implode(', ', $missing) . '.';
				} else {
					// Preload existing emails/usernames for duplicate detection
					$existingEmails = [];
					if ($skipDuplicates) {
						try {
							$rE = $db->executeQuery("SELECT username, email FROM rb_users");
							if ($rE) {
								while ($rowE = $rE->fetch_assoc()) {
									$u1 = mb_strtolower(trim((string) ($rowE['username'] ?? '')), 'UTF-8');
									$u2 = mb_strtolower(trim((string) ($rowE['email'] ?? '')), 'UTF-8');
									if ($u1 !== '') $existingEmails[$u1] = true;
									if ($u2 !== '') $existingEmails[$u2] = true;
								}
							}
						} catch (\Throwable $e) {}
					}

					$insUserStmt = null;
					$insRoleStmt = null;
					$logHandle = null;
					$logFilename = '';
					$baseDir = realpath(dirname(__DIR__) . '/upload');

					if (!$dryRun) {
						$insUserStmt = $db->prepare("
							INSERT INTO rb_users (username, password, lastname, firstname, registration_date, class, active, email)
							VALUES (?, ?, ?, ?, NOW(), ?, ?, ?)
						");
						$insRoleStmt = $db->prepare("INSERT INTO rb_user_roles (uid, rid) VALUES (?, 3)");
						if ($baseDir !== false && is_writable($baseDir)) {
							$logFilename = 'accounts_' . date('YmdHis') . '.txt';
							$logHandle = @fopen($baseDir . DIRECTORY_SEPARATOR . $logFilename, 'w');
						}
					}

					$lineNum = 1;
					while (($cols = fgetcsv($fh, 0, $delimiter)) !== false) {
						$lineNum++;
						if (count(array_filter($cols, fn($v) => trim((string) $v) !== '')) === 0) {
							continue;
						}
						$importResult['total_rows']++;

						$get = function (string $field) use ($colIdx, $cols): string {
							$i = $colIdx[$field];
							return ($i !== null && isset($cols[$i])) ? trim((string) $cols[$i]) : '';
						};

						$email = trim($get('email'));
						$emailLower = mb_strtolower($email, 'UTF-8');
						$rawClass = trim($get('classe'));
						$classKey = strtoupper(preg_replace('/\s+/', '', $rawClass));
						$nome = $get('nome');
						$cognome = $get('cognome');

						if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
							$importResult['errors'][] = "Riga {$lineNum}: email obbligatoria mancante o non valida ('{$email}').";
							$importResult['skipped']++;
							continue;
						}

						if ($classKey === '' || !isset($classesMap[$classKey])) {
							$importResult['errors'][] = "Riga {$lineNum} ({$email}): classe obbligatoria mancante o non trovata ('{$rawClass}').";
							$importResult['skipped']++;
							continue;
						}

						if ($skipDuplicates && isset($existingEmails[$emailLower])) {
							$importResult['skipped']++;
							continue;
						}

						$cid = (int) $classesMap[$classKey];

						if ($dryRun) {
							$importResult['imported']++;
							if (count($importResult['preview']) < 20) {
								$importResult['preview'][] = [
									'line' => $lineNum,
									'email' => $email,
									'classe' => $classKey,
									'nome' => $nome !== '' ? $nome : '—',
									'cognome' => $cognome !== '' ? $cognome : '—',
								];
							}
							$existingEmails[$emailLower] = true;
							continue;
						}

						try {
							$pwd = AccountManager::generatePassword();
							$pwdHash = $pwd['e'];
							$insUserStmt->bind_param("ssssiis", $email, $pwdHash, $cognome, $nome, $cid, $activeFlag, $email);
							$insUserStmt->execute();
							$uid = (int) $insUserStmt->insert_id;

							$insRoleStmt->bind_param("i", $uid);
							$insRoleStmt->execute();

							if ($logHandle) {
								$dispName = trim($cognome . ' ' . $nome);
								$dispLabel = $dispName !== '' ? "{$dispName} ({$classKey})" : "({$classKey})";
								fwrite($logHandle, "{$dispLabel}: {$email}:{$pwd['c']}\n");
							}

							$existingEmails[$emailLower] = true;
							$importResult['imported']++;
						} catch (\Throwable $ex) {
							$importResult['errors'][] = "Riga {$lineNum} ({$email}): errore DB durante l'inserimento.";
							$importResult['skipped']++;
						}
					}

					if ($insUserStmt) $insUserStmt->close();
					if ($insRoleStmt) $insRoleStmt->close();
					if ($logHandle) {
						fclose($logHandle);
						$importResult['credentials_log'] = $logFilename;
					}
				}
			}
			fclose($fh);
		}
	}
}

$drawer_label = "Import massivo studenti";

require_once "insert_users.html.php";