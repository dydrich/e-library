<?php
require_once "../lib/start.php";

check_session(AJAX_CALL);
check_role($user, User::$ADMIN, AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$action = strtolower(trim((string) ($_POST['action'] ?? '')));
if ($action !== 'execute') {
	http_response_code(400);
	echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
	exit;
}

$switchYear = !empty($_POST['switch_year']) && (string) $_POST['switch_year'] === '1';
$targetYearMode = strtolower(trim((string) ($_POST['target_year_mode'] ?? 'new')));
$targetYearId = (int) ($_POST['target_year_id'] ?? 0);
$newYearLabel = trim((string) ($_POST['new_year_label'] ?? ''));
$blockOpenLoans = !empty($_POST['block_open_loans']) && (string) $_POST['block_open_loans'] === '1';
$rawActions = $_POST['class_actions'] ?? [];

if (!is_array($rawActions)) {
	http_response_code(400);
	echo json_encode(['status' => 'ko', 'message' => 'Elenco azioni classi non valido.']);
	exit;
}

if ($switchYear) {
	if ($targetYearMode === 'new' && $newYearLabel === '') {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'Inserisci l\'etichetta del nuovo anno scolastico (es. 2026-2027).']);
		exit;
	}
	if ($targetYearMode === 'existing' && $targetYearId <= 0) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'Seleziona un anno scolastico esistente.']);
		exit;
	}
}

$plan = [];
$archiveCids = [];
foreach ($rawActions as $cidStr => $op) {
	$cid = (int) $cidStr;
	$opNorm = strtolower(trim((string) $op));
	if ($cid <= 0 || !in_array($opNorm, ['promote', 'archive', 'keep'], true)) {
		continue;
	}
	$plan[$cid] = $opNorm;
	if ($opNorm === 'archive') {
		$archiveCids[] = $cid;
	}
}

if (empty($plan)) {
	http_response_code(400);
	echo json_encode(['status' => 'ko', 'message' => 'Nessuna classe selezionata per il passaggio anno.']);
	exit;
}

// Safety check: block archiving classes that still have open loans/reservations
if ($blockOpenLoans && !empty($archiveCids)) {
	$blocked = [];
	try {
		$placeholders = implode(',', array_fill(0, count($archiveCids), '?'));
		$types = str_repeat('i', count($archiveCids));
		$stmt = $db->prepare("
			SELECT c.cid, CONCAT(c.year, c.section) AS class_label, COUNT(l.id) AS cnt
			FROM rb_classes c
			INNER JOIN rb_users u ON u.class = c.cid
			INNER JOIN rb_loans l ON l.student_uid = u.uid AND l.status IN ('active', 'reserved')
			WHERE c.cid IN ({$placeholders})
			GROUP BY c.cid, c.year, c.section
			HAVING cnt > 0
		");
		$stmt->bind_param($types, ...$archiveCids);
		$stmt->execute();
		$res = $stmt->get_result();
		if ($res) {
			while ($r = $res->fetch_assoc()) {
				$blocked[] = $r['class_label'] . ' (' . (int) $r['cnt'] . ')';
			}
		}
		$stmt->close();
	} catch (Throwable $ex) {}

	if (!empty($blocked)) {
		echo json_encode([
			'status' => 'ko',
			'message' => 'Operazione bloccata: le seguenti classi da archiviare hanno ancora prestiti o prenotazioni aperte: ' . implode(', ', $blocked) . '. Gestisci prima le restituzioni oppure disattiva il blocco di sicurezza.',
		]);
		exit;
	}
}

$promotedCount = 0;
$archivedCount = 0;
$deactivatedStudents = 0;
$keptCount = 0;
$newYearCreatedLabel = '';

try {
	$db->executeUpdate("BEGIN");

	if ($switchYear) {
		if ($targetYearMode === 'new') {
			$chk = $db->prepare("SELECT `_id` FROM rb_years WHERE year = ? LIMIT 1");
			$chk->bind_param("s", $newYearLabel);
			$chk->execute();
			$rChk = $chk->get_result();
			$existingRow = $rChk ? $rChk->fetch_assoc() : null;
			$chk->close();

			if ($existingRow) {
				$targetYearId = (int) $existingRow['_id'];
			} else {
				$ins = $db->prepare("INSERT INTO rb_years (year, current_year) VALUES (?, 0)");
				$ins->bind_param("s", $newYearLabel);
				$ins->execute();
				$targetYearId = (int) $db->getLastInsertID();
				$ins->close();
				$newYearCreatedLabel = $newYearLabel;
			}
		}

		$db->executeUpdate("UPDATE rb_years SET current_year = 0");
		$updY = $db->prepare("UPDATE rb_years SET current_year = 1 WHERE `_id` = ?");
		$updY->bind_param("i", $targetYearId);
		$updY->execute();
		$updY->close();
	}

	$stmtPromote = $db->prepare("UPDATE rb_classes SET year = year + 1 WHERE cid = ? AND active = 1");
	$stmtArchiveClass = $db->prepare("UPDATE rb_classes SET active = 0 WHERE cid = ? AND active = 1");
	$stmtArchiveUsers = $db->prepare("UPDATE rb_users SET active = 0 WHERE class = ? AND active = 1");

	foreach ($plan as $cid => $op) {
		if ($op === 'promote') {
			$stmtPromote->bind_param("i", $cid);
			$stmtPromote->execute();
			if ($stmtPromote->affected_rows > 0) {
				$promotedCount++;
			}
		} elseif ($op === 'archive') {
			$stmtArchiveClass->bind_param("i", $cid);
			$stmtArchiveClass->execute();
			if ($stmtArchiveClass->affected_rows > 0) {
				$archivedCount++;
				$stmtArchiveUsers->bind_param("i", $cid);
				$stmtArchiveUsers->execute();
				$deactivatedStudents += max(0, (int) $stmtArchiveUsers->affected_rows);
			}
		} else {
			$keptCount++;
		}
	}

	$stmtPromote->close();
	$stmtArchiveClass->close();
	$stmtArchiveUsers->close();

	$db->executeUpdate("COMMIT");

	$parts = [];
	if ($switchYear) {
		$parts[] = $newYearCreatedLabel !== ''
			? "nuovo anno attivo: {$newYearCreatedLabel}"
			: "anno scolastico corrente aggiornato";
	}
	$parts[] = "{$promotedCount} classi promosse";
	$parts[] = "{$archivedCount} classi archiviate ({$deactivatedStudents} studenti disattivati)";
	if ($keptCount > 0) {
		$parts[] = "{$keptCount} invariate";
	}

	echo json_encode([
		'status' => 'ok',
		'message' => 'Passaggio anno completato: ' . implode(', ', $parts) . '.',
		'summary' => [
			'promoted' => $promotedCount,
			'archived' => $archivedCount,
			'deactivated_students' => $deactivatedStudents,
			'kept' => $keptCount,
		],
	]);
	exit;
} catch (Throwable $ex) {
	try {
		$db->executeUpdate("ROLLBACK");
	} catch (Throwable $ignore) {}
	http_response_code(500);
	echo json_encode([
		'status' => 'ko',
		'message' => 'Errore durante il passaggio anno scolastico. Nessuna modifica applicata (rollback eseguito).',
		'dbg' => (defined('APP_DEBUG') && APP_DEBUG) ? $ex->getMessage() : null,
	]);
	exit;
}
