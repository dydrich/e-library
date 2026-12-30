<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 23/12/18
 * Time: 10.18
 */
require_once "../lib/start.php";
require_once "../lib/SchoolClass.php";
require_once "../lib/RBUtilities.php";
require_once "../lib/AccountManager.php";

$action = $_REQUEST['action'] ?? '';
$cid = isset($_POST['cid']) ? (int) $_POST['cid'] : 0;
$student = (int) ($_REQUEST['student'] ?? 0);

header("Content-type: application/json");
verify_csrf_token(AJAX_CALL);
$response = array("status" => "ok", "message" => "Operazione completata");

switch ($action) {
	case 'move_student':
		check_session(AJAX_CALL);
		check_role($user, [User::$ADMIN, User::$LIBRARIAN], AJAX_CALL);
		try {
			$db->executeUpdate("BEGIN");
			if ($cid != 0) {
				$stmt = $db->prepare("UPDATE rb_users SET class = ? WHERE uid = ?");
				$stmt->bind_param("ii", $cid, $student);
			}
			else {
				$stmt = $db->prepare("UPDATE rb_users SET class = NULL WHERE uid = ?");
				$stmt->bind_param("i", $student);
			}
			$stmt->execute();
			$stmt->close();
			$db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore SQL";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$response['message'] = "Operazione eseguita";
		break;
	case 'charge_student':
		check_session(AJAX_CALL);
		check_role($user, [User::$ADMIN, User::$LIBRARIAN], AJAX_CALL);
		$class = new SchoolClass($cid, null, null, new MySQLDataLoader($db), null, null);
		try {
			$db->executeUpdate("BEGIN");
			$class->setPersonInCharge($student);
			$db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore SQL";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$response['message'] = "Operazione eseguita";
		break;
	/** aggiunge uno studente, che ne ha fatto richiesta, al servizio
	*	invia una mail all'indirizzo istituzionale dell'alunno per confermare l'identità	
	**/
	case 'add_student':
		$rb = RBUtilities::getInstance($db);
		try {
			$targetUser = $rb->loadUserFromUid($student);
			if (!$targetUser) {
				$response['status'] = "ko";
				$response['message'] = "Utente non trovato";
				echo json_encode($response);
				exit;
			}
			$am = new AccountManager($targetUser, new MySQLDataLoader($db));
			$am->sendActivationCode();
			$response['message'] = "La tua richiesta è stata ricevuta. Inserisci nello spazio sotto il codice che ti abbiamo inviato all'indirizzo email istituzionale entro 15 minuti";
		} catch (MySQLException $ex) {
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore SQL";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		break;
	/** attiva uno studente, che ne ha fatto richiesta
	*
	**/
	case 'activate_student':
		$rb = RBUtilities::getInstance($db);
		$code = trim((string) ($_REQUEST['code'] ?? ''));
		$newPwd = (string) ($_POST['new_pwd'] ?? '');
		$confirmPwd = (string) ($_POST['confirm_pwd'] ?? '');

		if ($code === '') {
			http_response_code(400);
			$response['status'] = "ko";
			$response['message'] = "Inserisci il codice di attivazione ricevuto via email.";
			echo json_encode($response);
			exit;
		}
		if (strlen($newPwd) < 8) {
			http_response_code(400);
			$response['status'] = "ko";
			$response['message'] = "La password deve contenere almeno 8 caratteri.";
			echo json_encode($response);
			exit;
		}
		if ($newPwd !== $confirmPwd) {
			http_response_code(400);
			$response['status'] = "ko";
			$response['message'] = "Le due password non coincidono.";
			echo json_encode($response);
			exit;
		}

		try {
			$targetUser = $rb->loadUserFromUid($student);
			if (!$targetUser) {
				$response['status'] = "ko";
				$response['message'] = "Utente non trovato";
				echo json_encode($response);
				exit;
			}
			$am = new AccountManager($targetUser, new MySQLDataLoader($db));
			$out = $am->checkActivationCode($code, $newPwd);
			$response['out'] = $out;
		} catch (MySQLException $ex) {
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore SQL";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		break;
	default:
		http_response_code(400);
		$response['status'] = "ko";
		$response['message'] = "Azione non valida";
		break;
}

echo json_encode($response);
exit;