<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/12/18
 * Time: 18.11
 */


require_once "../lib/start.php";
require_once "../lib/Room.php";
require_once "../lib/Venue.php";
require_once "../lib/Archive.php";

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
$name = $code = null;
$rid = (int) ($_POST['rid'] ?? 0);
$vid = (int) ($_POST['venue'] ?? 0);

if ($action == ACTION_INSERT || $action == ACTION_UPDATE) {
	$name = $db->real_escape_string(trim((string) ($_POST['room'] ?? '')));
	$code = $db->real_escape_string(trim((string) ($_POST['code'] ?? '')));
	$room = new \elibrary\Room($rid, $name, $code, $vid, new MySQLDataLoader($db));
}
else {
	$room = new \elibrary\Room($rid, null, null, $vid, new MySQLDataLoader($db));
}

$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$room->insert();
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
		$msg = "Locale inserito";
		break;
	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$room->delete();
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
		$msg = "Locale eliminato";
		break;
	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$room->update();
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
		$msg = "Locale aggiornato";
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;
