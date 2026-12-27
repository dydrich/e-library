<?php
require_once "../lib/start.php";
require_once "../lib/ReviewManager.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$action = strtolower(trim((string) ($_POST['action'] ?? '')));
$reviewId = (int) ($_POST['id'] ?? 0);
$actorUid = (int) $user->getUid();
$reviewManager = new \elibrary\ReviewManager($db);

if (in_array($action, ['approve', 'reject', 'pending'], true)) {
	$statusMap = ['approve' => 'approved', 'reject' => 'rejected', 'pending' => 'pending'];
	$res = $reviewManager->moderate($reviewId, $statusMap[$action], $actorUid);
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'delete') {
	$res = $reviewManager->deleteReview($reviewId);
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
