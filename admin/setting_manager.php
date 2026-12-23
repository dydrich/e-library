<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 29/10/17
 * Time: 11.23
 */

require_once "../lib/start.php";

check_session(AJAX_CALL);
check_role($user, User::$ADMIN, AJAX_CALL);
verify_csrf_token(AJAX_CALL);

if (!isset($_POST['action'])) {
	header("Content-type: application/json");
	http_response_code(400);
	echo json_encode(array("status" => "ko", "message" => "Azione mancante"));
	exit;
}

$action = $_POST['action'];
$name = '';
$val = '';
if ($action == ACTION_INSERT) {
	$name = trim((string) ($_POST['name'] ?? ''));
	$val = (string) ($_POST['val'] ?? '');
}
$sid = (int) ($_POST['sid'] ?? 0);
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		header("Content-type: application/json");
		$response = array("status" => "ok", "message" => "Operazione completata");
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("INSERT INTO rb_settings (var, value, readonly) VALUES (?, ?, 0)");
			$stmt->bind_param("ss", $name, $val);
			$stmt->execute();
			$stmt->close();
			require_once "../lib/load_env.php";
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
		$msg = "Variabile inserita";
		break;
	case ACTION_DELETE:
		header("Content-type: application/json");
		$response = array("status" => "ok", "message" => "Operazione completata");
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("DELETE FROM rb_settings WHERE id = ?");
			$stmt->bind_param("i", $sid);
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
		$msg = "Variabile eliminata";
		break;
	case ACTION_UPDATE:
		header("Content-type: text/plain; charset=utf-8");
		$val = (string) ($_POST['val'] ?? '');
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("UPDATE rb_settings SET value = ? WHERE id = ?");
			$stmt->bind_param("si", $val, $sid);
			$stmt->execute();
			$stmt->close();
			require_once "../lib/load_env.php";
			$db->executeUpdate("COMMIT");
			print $val;
			exit;
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			header("Content-type: application/json");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
}

$response['message'] = $msg;
echo json_encode($response);
exit;
