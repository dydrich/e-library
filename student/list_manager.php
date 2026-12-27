<?php
require_once "../lib/start.php";
require_once "../lib/ReadingListManager.php";

check_session(AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$uid = (int) $user->getUid();
$action = strtolower(trim((string) ($_POST['action'] ?? '')));
$manager = new \elibrary\ReadingListManager($db);

if ($action === 'toggle_favorite') {
	$bid = (int) ($_POST['bid'] ?? 0);
	$res = $manager->toggleFavorite($uid, $bid);
	if (empty($res['ok'])) {
		http_response_code(400);
	}
	echo json_encode([
		'status' => !empty($res['ok']) ? 'ok' : 'ko',
		'favorited' => !empty($res['favorited']),
		'message' => (string) ($res['message'] ?? ''),
	]);
	exit;
}

if ($action === 'create_list') {
	$name = (string) ($_POST['name'] ?? '');
	$res = $manager->createList($uid, $name);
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

if ($action === 'rename_list') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$name = (string) ($_POST['name'] ?? '');
	$res = $manager->renameList($uid, $listId, $name);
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

if ($action === 'remove_book') {
	$listId = (int) ($_POST['list_id'] ?? 0);
	$bid = (int) ($_POST['bid'] ?? 0);
	$res = $manager->removeBookFromList($uid, $listId, $bid);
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
