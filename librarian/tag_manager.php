<?php

require_once "../lib/start.php";
require_once "../lib/TagManager.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

$action = (int) ($_POST['action'] ?? 0);
$tid = (int) ($_POST['tid'] ?? 0);
$name = trim((string) ($_POST['name'] ?? ''));
$color = trim((string) ($_POST['color'] ?? ''));

$tagManager = new \elibrary\TagManager($db);
$tagManager->ensureSchema();

header("Content-type: application/json");
$response = ["status" => "ok", "message" => "Operazione completata"];

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$result = $tagManager->createTag($name, $color);
			if (!$result['ok']) {
				$db->executeUpdate("ROLLBACK");
				$response['status'] = $result['status'];
				$response['message'] = $result['message'];
				echo json_encode($response);
				exit;
			}
			$db->executeUpdate("COMMIT");
			$response['message'] = $result['message'];
			$response['tag'] = $result['tag'];
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
		}
		break;

	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$result = $tagManager->updateTag($tid, $name, $color);
			if (!$result['ok']) {
				$db->executeUpdate("ROLLBACK");
				$response['status'] = $result['status'];
				$response['message'] = $result['message'];
				echo json_encode($response);
				exit;
			}
			$db->executeUpdate("COMMIT");
			$response['message'] = $result['message'];
			$response['tag'] = $result['tag'];
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
		}
		break;

	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$result = $tagManager->deleteTag($tid);
			if (!$result['ok']) {
				$db->executeUpdate("ROLLBACK");
				$response['status'] = $result['status'];
				$response['message'] = $result['message'];
				echo json_encode($response);
				exit;
			}
			$db->executeUpdate("COMMIT");
			$response['message'] = $result['message'];
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
		}
		break;

	default:
		$response['status'] = "ko";
		$response['message'] = "Azione non valida";
		break;
}

echo json_encode($response);
exit;
