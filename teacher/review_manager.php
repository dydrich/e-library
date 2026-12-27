<?php
require_once "../lib/start.php";
require_once "../lib/User.php";
require_once "../lib/ReviewManager.php";

check_session(AJAX_CALL);
$user->setRoles();
$user->setCurrentRole(User::$TEACHER);
check_role($user, [User::$TEACHER, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$teacherUid = (int) $user->getUid();
$action = strtolower(trim((string) ($_POST['action'] ?? 'submit')));

$reviewManager = new \elibrary\ReviewManager($db);
$reviewManager->ensureSchema();

if ($action === 'submit') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$rating = (int) ($_POST['rating'] ?? 0);
	$comment = (string) ($_POST['comment'] ?? '');
	$res = $reviewManager->submitTeacherReview($teacherUid, $bid, $rating, $comment);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'review_status' => $res['status'] ?? null,
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'delete') {
	$reviewId = (int) ($_POST['review_id'] ?? 0);
	if ($reviewId <= 0) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'ID recensione non valido.']);
		exit;
	}
	// Allow deleting only own review
	try {
		$chk = $db->prepare("SELECT id FROM rb_reviews WHERE id = ? AND student_uid = ? LIMIT 1");
		$chk->bind_param("ii", $reviewId, $teacherUid);
		$chk->execute();
		$r = $chk->get_result();
		$owns = (bool) ($r && $r->fetch_assoc());
		$chk->close();
		if (!$owns) {
			http_response_code(403);
			echo json_encode(['status' => 'ko', 'message' => 'Non puoi eliminare questa recensione.']);
			exit;
		}
	} catch (\Throwable $e) {
		http_response_code(500);
		echo json_encode(['status' => 'ko', 'message' => 'Errore verifica recensione.']);
		exit;
	}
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
