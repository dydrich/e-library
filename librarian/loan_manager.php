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

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
