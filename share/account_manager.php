<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 11/03/18
 * Time: 9.22
 */

require_once "../lib/start.php";
require_once "../lib/AccountManager.php";
require_once "../lib/RBUtilities.php";

check_session(AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");
$response = array("status" => "ok", "message" => "");

switch ($_REQUEST['action'] ?? '') {
	case "get_pwd":
		check_role($user, User::$ADMIN, AJAX_CALL);
		$pwd = AccountManager::generatePassword(8, 4);
		$response['pwd'] = $pwd['c'];
		$response['epwd'] = $pwd['e'];
		echo json_encode($response);
		exit;
	case "update_account":
		check_role($user, User::$ADMIN, AJAX_CALL);
		$uname = trim((string) ($_POST['nick'] ?? ''));
		$pwd = trim((string) ($_POST['pwd'] ?? ''));
		$targetId = (int) ($_REQUEST['id'] ?? 0);

		$rb = RBUtilities::getInstance($db);

		try {
			$targetUser = $rb->loadUserFromUid($targetId);
			$account_manager = new AccountManager($targetUser, new MySQLDataLoader($db));
			$account_manager->updateAccount($uname, $pwd);
		} catch (MySQLException $ex) {
			$response['status'] = "kosql";
			$response['message'] = "Si è verificato un errore. Riprova tra qualche minuto";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		echo json_encode($response);
		exit;
	case "change_personal_password":
		$pwd = trim((string) ($_POST['new_pwd'] ?? ''));
		try {
			$account_manager = new AccountManager($user, new MySQLDataLoader($db));
			$account_manager->changePassword($pwd);
		} catch (MySQLException $ex) {
			$response['status'] = "kosql";
			$response['message'] = "Si è verificato un errore. Riprova tra qualche minuto";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$response['message'] = "Password modificata";
		echo json_encode($response);
		exit;
	case "change_username":
		check_role($user, User::$ADMIN, AJAX_CALL);
		$username = trim((string) ($_POST['new_username'] ?? ''));
		$targetUid = (int) ($_REQUEST['uid'] ?? 0);

		$rb = RBUtilities::getInstance($db);

		try {
			$targetUser = $rb->loadUserFromUid($targetUid);
			$account_manager = new AccountManager($targetUser, new MySQLDataLoader($db));
			if ($account_manager->checkUsername($username)) {
				$account_manager->changeUsername($username);
			}
			else {
				$response['status'] = "ko";
				$response['message'] = "Username presente in archivio";
				echo json_encode($response);
				exit;
			}
		} catch (MySQLException $ex) {
			$response['status'] = "kosql";
			$response['message'] = "Si è verificato un errore. Riprova tra qualche minuto";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$response['message'] = "Username modificata";
		echo json_encode($response);
		exit;
	default:
		http_response_code(400);
		$response['status'] = "ko";
		$response['message'] = "Azione non valida";
		echo json_encode($response);
		exit;
}
