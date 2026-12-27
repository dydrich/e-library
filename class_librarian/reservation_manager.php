<?php
define('CL_AJAX_ENDPOINT', true);
require_once "_bootstrap.php";

header("Content-type: application/json");
verify_csrf_token(AJAX_CALL);

$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'reserve') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$studentUid = (int) ($_POST['student_uid'] ?? 0);
	$notes = (string) ($_POST['notes'] ?? '');

	$res = $loanManager->createReservation($bid, $studentUid, (int) $user->getUid(), $managedCid, $notes);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
		'loan_id' => $res['loan_id'] ?? null,
	]);
	exit;
}

if ($action === 'cancel') {
	$loanId = (int) ($_POST['loan_id'] ?? 0);
	$res = $loanManager->cancelReservation($loanId, (int) $user->getUid(), false, $managedCid);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

if ($action === 'create_hold') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$studentUid = (int) ($_POST['student_uid'] ?? 0);
	$notes = (string) ($_POST['notes'] ?? '');
	$res = $loanManager->createHold($bid, $studentUid, (int) $user->getUid(), $managedCid, $notes, true);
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
	$res = $loanManager->cancelHold($holdId, (int) $user->getUid(), false, $managedCid);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
