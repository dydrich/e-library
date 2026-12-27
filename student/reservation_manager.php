<?php
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";

check_session(AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$cfg = $loanManager->getConfig();
if (empty($cfg['student_can_reserve'])) {
	http_response_code(403);
	echo json_encode([
		'status' => 'ko',
		'message' => 'Le prenotazioni autonome sono al momento disabilitate dalla biblioteca.',
	]);
	exit;
}

$studentUid = (int) $user->getUid();
$studentCid = 0;
try {
	$stmt = $db->prepare("SELECT class FROM rb_users WHERE uid = ? LIMIT 1");
	$stmt->bind_param("i", $studentUid);
	$stmt->execute();
	$res = $stmt->get_result();
	if ($res && ($row = $res->fetch_assoc())) {
		$studentCid = (int) ($row['class'] ?? 0);
	}
	$stmt->close();
} catch (Throwable $e) {}

$action = strtolower(trim((string) ($_POST['action'] ?? '')));

if ($action === 'create_reservation') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$notes = trim((string) ($_POST['notes'] ?? ''));
	if ($bid <= 0) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'Libro non valido.']);
		exit;
	}
	$res = $loanManager->createReservation($bid, $studentUid, $studentUid, $studentCid, $notes, false);
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
		'loan_id' => $res['loan_id'] ?? null,
	]);
	exit;
}

if ($action === 'cancel_reservation') {
	$loanId = (int) ($_POST['loan_id'] ?? 0);
	if ($loanId <= 0) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'Prenotazione non valida.']);
		exit;
	}
	$res = $loanManager->cancelReservation($loanId, $studentUid, false, 0);
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
