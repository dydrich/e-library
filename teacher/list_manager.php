<?php
require_once "../lib/start.php";
require_once "../lib/User.php";
require_once "../lib/ReadingListManager.php";

check_session(AJAX_CALL);
$user->setRoles();
$user->setCurrentRole(User::$TEACHER);
check_role($user, [User::$TEACHER, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$uid = (int) $user->getUid();
$action = strtolower(trim((string) ($_POST['action'] ?? '')));
$manager = new \elibrary\ReadingListManager($db);

if ($action === 'create_list') {
	$name = (string) ($_POST['name'] ?? '');
	$description = (string) ($_POST['description'] ?? '');
	$isShared = !empty($_POST['is_shared']) ? 1 : 0;
	$allSchool = !empty($_POST['target_all_school']);
	$targetYears = isset($_POST['target_years']) && is_array($_POST['target_years'])
		? array_map('intval', $_POST['target_years'])
		: [];
	$targetClassIds = isset($_POST['target_class_ids']) && is_array($_POST['target_class_ids'])
		? array_map('intval', $_POST['target_class_ids'])
		: [];
	$targetClassRaw = (int) ($_POST['target_class_id'] ?? 0);
	$targetClassId = $targetClassRaw > 0 ? $targetClassRaw : null;

	$res = $manager->createTeacherList($uid, $name, $description, $isShared, $targetClassId, $targetYears, $targetClassIds, $allSchool);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'list_id' => $res['list_id'] ?? null,
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'update_list') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$name = (string) ($_POST['name'] ?? '');
	$description = (string) ($_POST['description'] ?? '');
	$isShared = !empty($_POST['is_shared']) ? 1 : 0;
	$allSchool = !empty($_POST['target_all_school']);
	$targetYears = isset($_POST['target_years']) && is_array($_POST['target_years'])
		? array_map('intval', $_POST['target_years'])
		: [];
	$targetClassIds = isset($_POST['target_class_ids']) && is_array($_POST['target_class_ids'])
		? array_map('intval', $_POST['target_class_ids'])
		: [];
	$targetClassRaw = (int) ($_POST['target_class_id'] ?? 0);
	$targetClassId = $targetClassRaw > 0 ? $targetClassRaw : null;

	$res = $manager->updateListSharing($uid, $listId, $name, $description, $isShared, $targetClassId, $targetYears, $targetClassIds, $allSchool);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'delete_list') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$res = $manager->deleteList($uid, $listId);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'add_book') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$bid = (int) ($_POST['bid'] ?? 0);
	$res = $manager->addBookToList($uid, $listId, $bid);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'add_external_book') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$title = (string) ($_POST['title'] ?? '');
	$author = (string) ($_POST['author'] ?? '');
	$isbn = (string) ($_POST['isbn'] ?? '');
	$notes = (string) ($_POST['notes'] ?? '');
	$res = $manager->addExternalBookToList($uid, $listId, $title, $author, $isbn, $notes);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'item_id' => $res['item_id'] ?? null,
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'link_external_book') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$itemId = (int) ($_POST['item_id'] ?? 0);
	$bid = (int) ($_POST['bid'] ?? 0);
	$res = $manager->linkExternalItemToBook($uid, $listId, $itemId, $bid);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'deduplicated' => !empty($res['deduplicated']),
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'remove_item') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$itemId = (int) ($_POST['item_id'] ?? 0);
	$res = $manager->removeItemFromList($uid, $listId, $itemId);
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
