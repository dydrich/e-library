<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 29/10/17
 * Time: 10.14
 */
require_once "../lib/start.php";
require_once "../lib/SchoolClass.php";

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
$year = $section = $start = null;
if ($action == ACTION_INSERT || $action == ACTION_UPDATE) {
	$year = (int) ($_POST['year'] ?? 0);
	$section = $db->real_escape_string(trim((string) ($_POST['section'] ?? '')));
	$start = (int) ($_POST['start'] ?? 0);
}
$cid = (int) ($_POST['cid'] ?? 0);

$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$school_class = new SchoolClass($cid, $year, $section, new MySQLDataLoader($db), $start, 1);
			$school_class->insert();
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
		$msg = "Classe inserita";
		break;
	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$school_class = new SchoolClass($cid, null, null, new MySQLDataLoader($db), null, 0);
			$school_class->delete();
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
		$msg = "Classe eliminata";
		break;
	case ACTION_DEACTIVATE:
		try {
			$db->executeUpdate("BEGIN");
			$school_class = new SchoolClass($cid, null, null, new MySQLDataLoader($db), null, 0);
			$school_class->deactivate();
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
		$msg = "Classe disattivata";
		break;
	case ACTION_RESTORE:
		try {
			$db->executeUpdate("BEGIN");
			$school_class = new SchoolClass($cid, null, null, new MySQLDataLoader($db), null, 0);
			$school_class->restore();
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
		$msg = "Classe attivata";
		break;
	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$school_class = new SchoolClass($cid, $year, $section, new MySQLDataLoader($db), $start, 1);
			$school_class->update();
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
		$msg = "Classe aggiornata";
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;
