<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 21/10/17
 * Time: 10.12
 */

require_once './lib/start.php';
require_once './lib/RBUtilities.php';
require_once './lib/AccountManager.php';

header("Content-type: application/json");
verify_csrf_token(AJAX_CALL);

$response = array("status" => "ok", "message" => "Password modificata correttamente");

$action = $_POST['action'] ?? '';

if ($action == 'sendmail') {
	$email = trim((string) ($_POST['email'] ?? ''));
	if (!check_mail($email)) {
		$response['status'] = "olduser";
		$response['message'] = "Non hai inserito una email valida";
		echo json_encode($response);
		exit;
	}
	/*
	 * get the user id
	 */
	try {
		$stmt = $db->prepare("SELECT uid FROM rb_users WHERE username = ? LIMIT 1");
		$stmt->bind_param("s", $email);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();
		$uid = $row ? (int) $row['uid'] : null;
	} catch (MySQLException $ex) {
		$response['status'] = "kosql";
		$response['message'] = "Operazione non completata a causa di un errore";
		if (APP_DEBUG) {
			$response['dbg_message'] = $ex->getMessage();
		}
		echo json_encode($response);
		exit;
	}
	if ($uid == null) {
		$response['status'] = "nomail";
		$response['message'] = "L'email inserita non è presente in archivio: ricontrolla o rivolgiti all'amministratore";
		echo json_encode($response);
		exit;
	}
	else {
		try {
			$rb = RBUtilities::getInstance($db);
			$user = $rb->loadUserFromUid($uid);
			if (!$user->isActive()) {
				$response['status'] = "inactive";
				$response['message'] = "Il tuo account risulta inattivo: richiedine l'attivazione prima di cambiare la password";
				echo json_encode($response);
				exit;
			}
			$am = new AccountManager($user, new MySQLDataLoader($db));
			$am->recoveryPasswordViaEmail();
			$response['message'] = "La tua richiesta è stata inviata. ";
		} catch (MySQLException $ex) {
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
	}
}
else if ($action == "change") {
	$token = trim((string) ($_POST['token'] ?? ''));
	$new_pwd = trim((string) ($_POST['new_pwd'] ?? ''));

	if ($new_pwd === '') {
		http_response_code(400);
		$response['status'] = "ko";
		$response['message'] = "Password non valida";
		echo json_encode($response);
		exit;
	}

	try {
		$uid = null;
		if ($token !== '') {
			$stmt = $db->prepare("SELECT user, token_due_date FROM rb_password_recovery WHERE token = ? LIMIT 1");
			$stmt->bind_param("s", $token);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();

			if (!$row || $row['token_due_date'] < date("Y-m-d H:i:s")) {
				http_response_code(403);
				$response['status'] = "ko";
				$response['message'] = "Token non valido o scaduto: effettua una nuova richiesta";
				echo json_encode($response);
				exit;
			}
			$uid = (int) $row['user'];
		}
		else if (isset($_SESSION['__user__'])) {
			// Authenticated users may only change their own password unless admin
			$uid = (int) $_SESSION['__user__'];
		}
		else {
			http_response_code(403);
			$response['status'] = "ko";
			$response['message'] = "Autorizzazione negata: token di recupero mancante";
			echo json_encode($response);
			exit;
		}

		$rb = RBUtilities::getInstance($db);
		$targetUser = $rb->loadUserFromUid($uid);
		$am = new AccountManager($targetUser, new MySQLDataLoader($db));
		$am->changePassword($new_pwd);

		if ($token !== '') {
			$del = $db->prepare("DELETE FROM rb_password_recovery WHERE token = ?");
			$del->bind_param("s", $token);
			$del->execute();
			$del->close();
		}
	} catch (MySQLException $ex) {
		$response['status'] = "kosql";
		$response['message'] = "Operazione non completata a causa di un errore";
		if (APP_DEBUG) {
			$response['dbg_message'] = $ex->getMessage();
		}
		echo json_encode($response);
		exit;
	}
}
else {
	http_response_code(400);
	$response['status'] = "ko";
	$response['message'] = "Azione non valida";
}

echo json_encode($response);
exit;
