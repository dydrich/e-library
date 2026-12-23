<?php

require_once "../lib/start.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

$action = $_POST['action'] ?? null;
$cat_id = (int) ($_POST['cid'] ?? 0);
$name = '';
$code = '';
if ($action == ACTION_INSERT || $action == ACTION_UPDATE) {
	$name = trim((string) ($_POST['category'] ?? ''));
	$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
}

header("Content-type: application/json");
$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("INSERT INTO rb_categories (category, code) VALUES (?, ?)");
			$stmt->bind_param("ss", $name, $code);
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
		$msg = "Categoria inserita";
		break;
	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("DELETE FROM rb_categories WHERE cid = ?");
			$stmt->bind_param("i", $cat_id);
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
		$msg = "Categoria eliminata";
		break;
	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$stmt = $db->prepare("UPDATE rb_categories SET category = ? WHERE cid = ?");
			$stmt->bind_param("si", $name, $cat_id);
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
		$msg = "Categoria aggiornata";
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;