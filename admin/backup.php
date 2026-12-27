<?php
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$tables = [];
$totalRows = 0;
$totalBytes = 0;
$dbName = '';

try {
	$resName = $db->executeQuery("SELECT DATABASE() AS db_name");
	if ($resName && ($rName = $resName->fetch_assoc())) {
		$dbName = (string) ($rName['db_name'] ?? '');
	}

	$resTables = $db->executeQuery("SHOW TABLE STATUS");
	if ($resTables) {
		while ($row = $resTables->fetch_assoc()) {
			$name = (string) ($row['Name'] ?? '');
			if ($name === '') {
				continue;
			}
			$rows = (int) ($row['Rows'] ?? 0);
			$size = (int) ($row['Data_length'] ?? 0) + (int) ($row['Index_length'] ?? 0);
			$tables[] = [
				'name' => $name,
				'engine' => (string) ($row['Engine'] ?? ''),
				'rows' => $rows,
				'size' => $size,
				'collation' => (string) ($row['Collation'] ?? ''),
			];
			$totalRows += $rows;
			$totalBytes += $size;
		}
	}
} catch (\Throwable $e) {}

$gzipAvailable = function_exists('gzopen') && function_exists('gzwrite');

// =========================================================================
// HANDLE SQL BACKUP DOWNLOAD (POST)
// =========================================================================
$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'download_sql') {
	verify_csrf_token(NORMAL_CALL);

	$allowedNames = array_column($tables, 'name');
	$selectedRaw = $_POST['tables'] ?? [];
	if (!is_array($selectedRaw) || empty($selectedRaw)) {
		$selectedTables = $allowedNames;
	} else {
		$selectedTables = array_values(array_intersect($allowedNames, array_map('strval', $selectedRaw)));
	}

	if (empty($selectedTables)) {
		$errorMessage = 'Seleziona almeno una tabella da esportare.';
	} else {
		$includeDrop = !empty($_POST['include_drop']);
		$schemaOnly = !empty($_POST['schema_only']);
		$useGzip = $gzipAvailable && !empty($_POST['use_gzip']);

		$timestamp = date('Y-m-d_H-i');
		$baseName = 'backup_elibrary_' . $timestamp . '.sql';
		$fileName = $useGzip ? ($baseName . '.gz') : $baseName;

		@set_time_limit(0);
		if (ob_get_level() > 0) {
			@ob_end_clean();
		}

		header('Pragma: no-cache');
		header('Expires: 0');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		if ($useGzip) {
			header('Content-Type: application/gzip');
		} else {
			header('Content-Type: application/sql; charset=UTF-8');
		}
		header('Content-Disposition: attachment; filename="' . $fileName . '"');

		$stream = $useGzip ? gzopen('php://output', 'w6') : fopen('php://output', 'w');
		$write = function (string $chunk) use ($stream, $useGzip): void {
			if ($useGzip) {
				gzwrite($stream, $chunk);
			} else {
				fwrite($stream, $chunk);
			}
		};

		$write("-- e-Library Database Backup\n");
		$write("-- Database: " . ($dbName !== '' ? $dbName : 'N/D') . "\n");
		$write("-- Generato il: " . date('Y-m-d H:i:s') . "\n");
		$write("-- Modalità: " . ($schemaOnly ? 'Solo struttura' : 'Struttura + dati') . "\n");
		$write("-- Tabelle incluse: " . count($selectedTables) . "\n\n");
		$write("SET NAMES utf8mb4;\n");
		$write("SET FOREIGN_KEY_CHECKS = 0;\n");
		$write("SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

		foreach ($selectedTables as $tbl) {
			$safeTbl = '`' . str_replace('`', '``', $tbl) . '`';
			$write("-- ------------------------------------------------------------\n");
			$write("-- Tabella: {$safeTbl}\n");
			$write("-- ------------------------------------------------------------\n");

			if ($includeDrop) {
				$write("DROP TABLE IF EXISTS {$safeTbl};\n");
			}

			$createRes = $db->executeQuery("SHOW CREATE TABLE {$safeTbl}");
			if ($createRes && ($createRow = $createRes->fetch_row())) {
				$createSql = (string) ($createRow[1] ?? '');
				if ($createSql !== '') {
					$write($createSql . ";\n\n");
				}
			}

			if ($schemaOnly) {
				continue;
			}

			$dataRes = $db->executeQuery("SELECT * FROM {$safeTbl}");
			if ($dataRes && $dataRes->num_rows > 0) {
				$fields = $dataRes->fetch_fields();
				$colNames = array_map(fn($f) => '`' . str_replace('`', '``', $f->name) . '`', $fields);
				$colList = implode(', ', $colNames);

				$batch = [];
				$batchSize = 100;
				while ($row = $dataRes->fetch_assoc()) {
					$vals = [];
					foreach ($fields as $f) {
						$v = $row[$f->name];
						if ($v === null) {
							$vals[] = 'NULL';
						} else {
							$vals[] = "'" . $db->real_escape_string((string) $v) . "'";
						}
					}
					$batch[] = '(' . implode(', ', $vals) . ')';
					if (count($batch) >= $batchSize) {
						$write("INSERT INTO {$safeTbl} ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
						$batch = [];
					}
				}
				if (!empty($batch)) {
					$write("INSERT INTO {$safeTbl} ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
				}
				$write("\n");
			}
			if ($dataRes instanceof \mysqli_result) {
				$dataRes->free();
			}
		}

		$write("SET FOREIGN_KEY_CHECKS = 1;\n");
		$write("-- Fine backup\n");

		if ($useGzip) {
			gzclose($stream);
		} else {
			fclose($stream);
		}
		exit;
	}
}

$drawer_label = "Backup database";

include "backup.html.php";
