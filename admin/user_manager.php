<?php

require_once "../lib/start.php";
require_once "../lib/User.php";
require_once "../lib/AccountManager.php";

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
$uname = null;
$nome = '';
$cognome = '';
$role = 0;
if ($action != ACTION_DELETE && $action != ACTION_RESTORE && $action != ACTION_DESTROY) {
	if (isset($_POST['username'])) {
		$uname = trim((string) $_POST['username']);
	}
	$nome = trim((string) ($_POST['firstname'] ?? ''));
	$cognome = trim((string) ($_POST['lastname'] ?? ''));
	$role = (int) ($_POST['role'] ?? 0);
}
$uid = (int) ($_POST['uid'] ?? 0);
$send_email = true;
if ($role == User::$STUDENT) {
	$send_email = false;
}
$roles = [$role];

$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$db->executeUpdate("BEGIN");
			$targetUser = new User(0, $nome, $cognome, $uname, null, $roles, new MySQLDataLoader($db));
			$response['user'] = $targetUser->insert($send_email);
			$response['data_field'] = 'user';
			$db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			$st = stripos($ex->getMessage(), "for key 'username'");
			if ($st !== false) {
				$response['message'] = "E-mail presente in archivio";
			}
			echo json_encode($response);
			exit;
		}
		$msg = "Utente inserito";
		break;
	case ACTION_DELETE:
		try {
			$db->executeUpdate("BEGIN");
			$targetUser = new User($uid, "", "", "", null, null, new MySQLDataLoader($db));
			$targetUser->delete(false);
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
		$msg = "Utente ora inattivo";
		break;
	case ACTION_DESTROY:
		try {
			$db->executeUpdate("BEGIN");
			$targetUser = new User($uid, "", "", "", "", null, new MySQLDataLoader($db));
			$targetUser->delete(true);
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
		$msg = "Utente eliminato in modo definitivo";
		break;
	case ACTION_UPDATE:
		try {
			$db->executeUpdate("BEGIN");
			$targetUser = new User($uid, $nome, $cognome, $uname, null, $roles, new MySQLDataLoader($db));
			$targetUser->update();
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
		$msg = "Utente aggiornato";
		break;
	case ACTION_RESTORE:
		try {
			$db->executeUpdate("BEGIN");
			$targetUser = new User($uid, null, null, '', null, null, new MySQLDataLoader($db));
			$targetUser->restore();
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
		$msg = "Utente ripristinato";
		break;
	case 'reset_2fa':
		require_once "../lib/TwoFactorManager.php";
		$tfaMgr = new \elibrary\TwoFactorManager($db);
		if ($uid <= 0 || !$tfaMgr->disable($uid)) {
			http_response_code(400);
			echo json_encode(['status' => 'ko', 'message' => 'Impossibile resettare la 2FA per questo utente.']);
			exit;
		}
		$msg = "2FA resettata per l'utente";
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;
