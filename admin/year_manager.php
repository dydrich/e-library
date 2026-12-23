<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 24/10/17
 * Time: 7.19
 */
require_once "../lib/start.php";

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
$yearLabel = '';
if ($action != ACTION_DELETE && $action != 'SET_AS_DEFAULT') {
	$yearLabel = trim((string) ($_POST['year'] ?? ''));
	if ($yearLabel === '') {
		http_response_code(400);
		echo json_encode(array("status" => "ko", "message" => "Inserisci un anno scolastico valido"));
		exit;
	}
}
$_id = (int) ($_POST['_id'] ?? 0);

$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("INSERT INTO rb_years (year, current_year) VALUES (?, 0)");
			$stmt->bind_param("s", $yearLabel);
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
		$msg = "Anno inserito";
		break;
	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("DELETE FROM rb_years WHERE `_id` = ?");
			$stmt->bind_param("i", $_id);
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
		$msg = "Anno eliminato";
		break;
	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("UPDATE rb_years SET year = ? WHERE `_id` = ?");
			$stmt->bind_param("si", $yearLabel, $_id);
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
		$msg = "Anno modificato";
		break;
	case 'SET_AS_DEFAULT':
		try {
			$db->executeUpdate("BEGIN");
			$db->executeUpdate("UPDATE rb_years SET current_year = 0");
			$stmt = $db->prepare("UPDATE rb_years SET current_year = 1 WHERE `_id` = ?");
			$stmt->bind_param("i", $_id);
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
		$msg = "Anno impostato";
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;
