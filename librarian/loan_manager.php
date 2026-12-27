<?php
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";

check_session(AJAX_CALL);
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);

header("Content-type: application/json");
verify_csrf_token(AJAX_CALL);

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$action = trim((string) ($_POST['action'] ?? ''));
$librarianUid = (int) $user->getUid();

if ($action === 'confirm_loan') {
	$loanId = (int) ($_POST['loan_id'] ?? 0);
	$res = $loanManager->confirmLoan($loanId, $librarianUid);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

if ($action === 'return_loan') {
	$loanId = (int) ($_POST['loan_id'] ?? 0);
	$res = $loanManager->returnLoan($loanId, $librarianUid);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

if ($action === 'renew_loan') {
	$loanId = (int) ($_POST['loan_id'] ?? 0);
	$res = $loanManager->renewLoan($loanId, $librarianUid);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
		'due_date' => $res['due_date'] ?? null,
		'renewals_count' => $res['renewals_count'] ?? null,
	]);
	exit;
}

if ($action === 'cancel_reservation') {
	$loanId = (int) ($_POST['loan_id'] ?? 0);
	$res = $loanManager->cancelReservation($loanId, $librarianUid, true, 0);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

if ($action === 'direct_loan') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$studentUid = (int) ($_POST['student_uid'] ?? 0);
	$notes = (string) ($_POST['notes'] ?? '');
	$res = $loanManager->createDirectLoan($bid, $studentUid, $librarianUid, $notes);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
		'loan_id' => $res['loan_id'] ?? null,
	]);
	exit;
}

if ($action === 'lookup_scan') {
	require_once "../lib/Archive.php";
	require_once "../lib/Book.php";
	\elibrary\Book::ensureSchema($db);

	$rawCode = trim((string) ($_POST['code'] ?? ''));
	if ($rawCode === '') {
		echo json_encode(['status' => 'ko', 'message' => 'Inserisci o scansiona un codice inventario (LIB-NNNNN) o ISBN.']);
		exit;
	}

	$upperCode = strtoupper($rawCode);
	$normIsbn = \elibrary\Book::normalizeIsbn($rawCode);
	$numericId = ctype_digit($rawCode) ? (int) $rawCode : 0;

	$bookRow = null;
	try {
		$stmt = $db->prepare("
			SELECT b.bid, b.title, b.author, b.inventory, b.isbn, b.shelf,
			       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
			       v.code AS venue_code, r.code AS room_code, bc.code AS bookcase_code
			FROM rb_books b
			LEFT JOIN rb_rooms r ON r.rid = b.room
			LEFT JOIN rb_venues v ON v.vid = r.vid
			LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
			WHERE UPPER(b.inventory) = ?
			   OR (b.isbn IS NOT NULL AND b.isbn <> '' AND b.isbn = ?)
			   OR (? > 0 AND b.bid = ?)
			LIMIT 1
		");
		$stmt->bind_param("ssii", $upperCode, $normIsbn, $numericId, $numericId);
		$stmt->execute();
		$res = $stmt->get_result();
		$bookRow = $res ? $res->fetch_assoc() : null;
		$stmt->close();
	} catch (\Throwable $e) {
		echo json_encode(['status' => 'ko', 'message' => 'Errore durante la ricerca del volume.']);
		exit;
	}

	if (!$bookRow) {
		echo json_encode(['status' => 'not_found', 'message' => 'Nessun libro trovato per il codice "' . $rawCode . '".']);
		exit;
	}

	$bid = (int) $bookRow['bid'];
	$shelfmark = \elibrary\Archive::formatShelfmark(
		$bookRow['venue_code'] ?? '',
		$bookRow['room_code'] ?? '',
		$bookRow['bookcase_code'] ?? '',
		(int) ($bookRow['shelf'] ?? 0)
	);

	$loanRow = null;
	try {
		$lStmt = $db->prepare("
			SELECT l.id, l.status, l.expires_at, l.loan_date, l.due_date, l.renewals_count,
			       u.firstname AS student_first, u.lastname AS student_last,
			       cl.year AS class_year, cl.section AS class_section
			FROM rb_loans l
			INNER JOIN rb_users u ON u.uid = l.student_uid
			LEFT JOIN rb_classes cl ON cl.cid = COALESCE(l.cid, u.class)
			WHERE l.bid = ? AND l.status IN ('reserved', 'active')
			ORDER BY l.id DESC
			LIMIT 1
		");
		$lStmt->bind_param("i", $bid);
		$lStmt->execute();
		$lRes = $lStmt->get_result();
		$loanRow = $lRes ? $lRes->fetch_assoc() : null;
		$lStmt->close();
	} catch (\Throwable $e) {
	}

	$cfg = $loanManager->getConfig();
	$maxRen = (int) ($cfg['max_renewals_per_loan'] ?? 1);
	$renDays = (int) ($cfg['renewal_days'] ?? 15);

	$loanPayload = null;
	$state = 'available';
	if ($loanRow) {
		$state = (string) $loanRow['status'];
		$isOverdue = ($state === 'active' && !empty($loanRow['due_date']) && strtotime($loanRow['due_date']) < time());
		$renCount = (int) ($loanRow['renewals_count'] ?? 0);
		$loanPayload = [
			'id' => (int) $loanRow['id'],
			'status' => $state,
			'student_name' => trim((string) ($loanRow['student_last'] ?? '') . ' ' . (string) ($loanRow['student_first'] ?? '')),
			'class_code' => trim((string) ($loanRow['class_year'] ?? '') . (string) ($loanRow['class_section'] ?? '')),
			'due_date_fmt' => \elibrary\LoanManager::formatDate($loanRow['due_date'] ?? null),
			'expires_at_fmt' => \elibrary\LoanManager::formatDate($loanRow['expires_at'] ?? null),
			'renewals_count' => $renCount,
			'can_renew' => ($state === 'active' && $maxRen > 0 && $renCount < $maxRen),
			'max_renewals' => $maxRen,
			'renewal_days' => $renDays,
			'is_overdue' => $isOverdue,
		];
	}

	echo json_encode([
		'status' => 'ok',
		'state' => $state,
		'book' => [
			'bid' => $bid,
			'title' => (string) ($bookRow['title'] ?? ''),
			'author' => (string) ($bookRow['author'] ?? ''),
			'inventory' => (string) ($bookRow['inventory'] ?? ''),
			'isbn' => (string) ($bookRow['isbn'] ?? ''),
			'shelfmark' => $shelfmark,
			'cover' => basename((string) ($bookRow['cover'] ?? 'blankbook_th.jpg')),
		],
		'loan' => $loanPayload,
	]);
	exit;
}

if ($action === 'create_hold') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$studentUid = (int) ($_POST['student_uid'] ?? 0);
	$notes = (string) ($_POST['notes'] ?? '');
	$res = $loanManager->createHold($bid, $studentUid, $librarianUid, 0, $notes, false);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
		'hold_id' => $res['hold_id'] ?? null,
		'position' => $res['position'] ?? null,
	]);
	exit;
}

if ($action === 'cancel_hold') {
	$holdId = (int) ($_POST['hold_id'] ?? 0);
	$res = $loanManager->cancelHold($holdId, $librarianUid, true, 0);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
