<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/12/18
 * Time: 17.54
 */

require_once "../lib/start.php";
require_once "../lib/Venue.php";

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
$name = null;
$code = null;
$vid = (int) ($_POST['vid'] ?? 0);

if ($action == ACTION_INSERT || $action == ACTION_UPDATE) {
	$name = $db->real_escape_string(trim((string) ($_POST['venue'] ?? '')));
	$code = $db->real_escape_string(trim((string) ($_POST['code'] ?? '')));
	$venue = new \elibrary\Venue($vid, $name, $code, new MySQLDataLoader($db));
}
else {
	$venue = new \elibrary\Venue($vid, null, null, new MySQLDataLoader($db));
}

$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$venue->insert();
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
		$msg = "Plesso inserito";
		break;
	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$venue->delete();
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
		$msg = "Sede eliminata";
		break;
	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$venue->update();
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
		$msg = "Sede aggiornata";
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;
