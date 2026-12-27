<?php
require_once "../lib/start.php";
require_once "../lib/BadgeManager.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$action = strtolower(trim((string) ($_POST['action'] ?? '')));
$targetUid = (int) ($_POST['uid'] ?? 0);
$badgeCode = trim((string) ($_POST['badge_code'] ?? \elibrary\BadgeManager::BADGE_EXPERT_REVIEWER));
$notes = trim((string) ($_POST['notes'] ?? ''));
$actorUid = (int) $user->getUid();

$badgeManager = new \elibrary\BadgeManager($db);

if ($action === 'award') {
	$res = $badgeManager->awardBadge($targetUid, $badgeCode, $actorUid, $notes);
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'revoke') {
	$res = $badgeManager->revokeBadge($targetUid, $badgeCode);
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
