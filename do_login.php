<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 08/10/17
 * Time: 11.52
 */

require_once "lib/start.php";
require_once "lib/Authenticator.php";

header("Content-type: application/json");
verify_csrf_token(AJAX_CALL);

$nick = trim((string) ($_POST['my-username'] ?? ''));
$pass = (string) ($_POST['pw'] ?? '');

$authenticator = new Authenticator(new MySQLDataLoader($db));
try {
	$user = $authenticator->login($nick, $pass);
} catch (MySQLException $ex){
	$response['status'] = "kosql";
	$response['message'] = "Errore durante l'autenticazione";
	if (APP_DEBUG) {
		$response['dbg_message'] = $ex->getMessage();
	}
	$_SESSION['mysqlerror'] = $response;
	echo json_encode($response);
	exit;
} catch (CustomException $e){
	$response['status'] = "ko";
	$response['message'] = $e->getMessage();
	$response['code'] = $e->getCode();
	$response['detail'] = $e->getMessage();
	$_SESSION['error'] = $response;
	echo json_encode($response);
	exit;
}

if ($user == null) {
	$response['status'] = "kologin";
	$response['message'] = "Username o password errata";
	$response['code'] = CustomException::$LOGIN_ERROR_CODE;
	$response['detail'] = "Username o password errata";
	$_SESSION['error'] = $response;
	echo json_encode($response);
	exit;
}

session_regenerate_id(true);
csrf_regenerate_token();
$_SESSION['__user__'] = $user->getUid();
$response = $authenticator->getResponse();
$response["status"] = "ok";
$response['role'] = $user->getCurrentRole();
echo json_encode($response);
exit;
