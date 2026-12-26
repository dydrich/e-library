<?php

require_once "../lib/start.php";
require_once "../lib/ApiManager.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$action = strtolower(trim((string) ($_POST['action'] ?? '')));
$id = (int) ($_POST['id'] ?? 0);
$actorUid = (int) $user->getUid();

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

$response = ['status' => 'ko', 'message' => 'Azione non valida'];

switch ($action) {
	case 'set_status':
		$newStatus = strtolower(trim((string) ($_POST['status'] ?? '')));
		$result = $apiManager->updateBookRequestStatus($id, $newStatus, $actorUid);
		$response = [
			'status' => $result['status'] ?? ($result['ok'] ? 'ok' : 'ko'),
			'message' => $result['message'] ?? '',
		];
		if (!empty($result['new_status'])) {
			$response['new_status'] = $result['new_status'];
		}
		break;

	case 'delete':
		$result = $apiManager->deleteBookRequest($id);
		$response = [
			'status' => $result['status'] ?? ($result['ok'] ? 'ok' : 'ko'),
			'message' => $result['message'] ?? '',
		];
		break;

	default:
		$response = ['status' => 'ko', 'message' => 'Azione non valida.'];
		break;
}

echo json_encode($response);
exit;
