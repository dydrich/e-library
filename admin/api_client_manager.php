<?php
require_once "../lib/start.php";
require_once "../lib/ApiManager.php";

check_session(AJAX_CALL);
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN, AJAX_CALL);

header("Content-Type: application/json; charset=utf-8");
verify_csrf_token(AJAX_CALL);

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'create') {
	$scopes = isset($_POST['scopes']) && is_array($_POST['scopes']) ? $_POST['scopes'] : [];
	$res = $apiManager->createClient([
		'name' => $_POST['name'] ?? '',
		'description' => $_POST['description'] ?? '',
		'scopes' => $scopes,
		'allowed_origins' => $_POST['allowed_origins'] ?? '',
		'allowed_ips' => $_POST['allowed_ips'] ?? '',
		'rate_limit_per_min' => $_POST['rate_limit_per_min'] ?? API_DEFAULT_RATE_LIMIT,
		'expires_at' => $_POST['expires_at'] ?? '',
	], (int) $user->getUid());

	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
		'id' => $res['id'] ?? null,
		'api_key' => $res['api_key'] ?? null,
		'key_prefix' => $res['key_prefix'] ?? null,
	]);
	exit;
}

if ($action === 'update') {
	$id = (int) ($_POST['id'] ?? 0);
	$scopes = isset($_POST['scopes']) && is_array($_POST['scopes']) ? $_POST['scopes'] : [];
	$res = $apiManager->updateClient($id, [
		'name' => $_POST['name'] ?? '',
		'description' => $_POST['description'] ?? '',
		'scopes' => $scopes,
		'allowed_origins' => $_POST['allowed_origins'] ?? '',
		'allowed_ips' => $_POST['allowed_ips'] ?? '',
		'rate_limit_per_min' => $_POST['rate_limit_per_min'] ?? API_DEFAULT_RATE_LIMIT,
		'expires_at' => $_POST['expires_at'] ?? '',
	]);

	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

if ($action === 'toggle_active') {
	$id = (int) ($_POST['id'] ?? 0);
	$active = ((int) ($_POST['active'] ?? 0)) === 1;
	$res = $apiManager->setClientActive($id, $active);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
		'active' => $res['active'] ?? null,
	]);
	exit;
}

if ($action === 'regenerate_key') {
	$id = (int) ($_POST['id'] ?? 0);
	$res = $apiManager->regenerateKey($id);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
		'api_key' => $res['api_key'] ?? null,
		'key_prefix' => $res['key_prefix'] ?? null,
	]);
	exit;
}

if ($action === 'delete') {
	$id = (int) ($_POST['id'] ?? 0);
	$res = $apiManager->deleteClient($id);
	echo json_encode([
		'status' => $res['ok'] ? 'ok' : 'ko',
		'message' => $res['message'],
	]);
	exit;
}

if ($action === 'purge_logs') {
	$days = isset($_POST['days']) ? max(1, (int) $_POST['days']) : API_LOG_RETENTION_DAYS;
	$deleted = $apiManager->purgeOldLogs($days);
	echo json_encode([
		'status' => 'ok',
		'deleted' => $deleted,
		'message' => $deleted === 1
			? 'Eliminata 1 riga di log precedente a ' . $days . ' giorni.'
			: 'Eliminate ' . $deleted . ' righe di log precedenti a ' . $days . ' giorni.',
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
