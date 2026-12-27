<?php
require_once "../lib/start.php";
require_once "../lib/ReviewManager.php";

check_session(AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$action = strtolower(trim((string) ($_POST['action'] ?? '')));
$studentUid = (int) $user->getUid();
$reviewManager = new \elibrary\ReviewManager($db);

if ($action === 'submit_review') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$rating = (int) ($_POST['rating'] ?? 0);
	$comment = (string) ($_POST['comment'] ?? '');
	$res = $reviewManager->submitReview($studentUid, $bid, $rating, $comment);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
