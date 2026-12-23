<?php

/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 25/04/19
 * Time: 18.35
 */


require_once "../lib/start.php";
require_once "../lib/Room.php";
require_once "../lib/Venue.php";
require_once "../lib/Bookcase.php";

check_session(AJAX_CALL);
check_role($user, User::$ADMIN, AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");
if (!isset($_POST['action'])) {
	http_response_code(400);
	echo json_encode(array("status" => "ko", "message" => "Azione mancante"));
	exit;
}

$action = $_POST['action'];
$bid = (int) ($_POST['bid'] ?? 0);
$rid = (int) ($_POST['room'] ?? 0);
$shelves = 0;
$name = '';
$room = new \elibrary\Room($rid, null, null, null, new MySQLDataLoader($db));
$room->loadFields();
if ($action == ACTION_INSERT || $action == ACTION_UPDATE) {
	$rawName = trim((string) ($_POST['bookcase'] ?? ''));
	$name = $db->real_escape_string($rawName);
	$code = $db->real_escape_string(trim((string) ($_POST['code'] ?? '')));
	$shelves = (int) ($_POST['shelves'] ?? 0);
	$bk = new \elibrary\Bookcase($bid, $name, $code, $room, $shelves, new MySQLDataLoader($db));
}
else {
	$bk = new \elibrary\Bookcase($bid, null, null, $room, 0, new MySQLDataLoader($db));
}

$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$bk->insert();
			$db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$msg = "Armadio inserito";
		break;
	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$bk->delete();
			$db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$msg = "Armadio eliminato";
		break;
	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("UPDATE rb_bookcases SET room = ?, description = ?, shelves = ? WHERE bid = ?");
			$stmt->bind_param("isii", $rid, $rawName, $shelves, $bid);
			$stmt->execute();
			$stmt->close();
			$db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$msg = "Armadio aggiornato";
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;

