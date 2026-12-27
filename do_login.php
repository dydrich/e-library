<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 08/10/17
 * Time: 11.52
 */

require_once "lib/start.php";
require_once "lib/Authenticator.php";
require_once "lib/LoginSecurityManager.php";

header("Content-type: application/json");
verify_csrf_token(AJAX_CALL);

$nick = trim((string) ($_POST['my-username'] ?? ''));
$pass = (string) ($_POST['pw'] ?? '');
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

$loginSecurity = new \elibrary\LoginSecurityManager($db);
$rl = $loginSecurity->checkRateLimit($nick, $ip);
if (!$rl['allowed']) {
	$retryAfter = (int) $rl['retry_after'];
	$retryMin = max(1, (int) ceil($retryAfter / 60));
	$msg = "Troppi tentativi di accesso falliti. Riprova tra {$retryMin} " . ($retryMin === 1 ? 'minuto' : 'minuti') . ".";
	$loginSecurity->recordAttempt($nick, $ip, 'blocked', 'Rate limit (' . $rl['scope'] . ')', $userAgent);
	http_response_code(429);
	header('Retry-After: ' . $retryAfter);
	$response = [
		'status' => 'kologin',
		'message' => $msg,
		'code' => CustomException::$LOGIN_ERROR_CODE,
		'detail' => $msg,
	];
	$_SESSION['error'] = $response;
	echo json_encode($response);
	exit;
}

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
	$loginSecurity->recordAttempt($nick, $ip, 'failed', $e->getMessage(), $userAgent);
	$response['status'] = "ko";
	$response['message'] = $e->getMessage();
	$response['code'] = $e->getCode();
	$response['detail'] = $e->getMessage();
	$_SESSION['error'] = $response;
	echo json_encode($response);
	exit;
}

if ($user == null) {
	$loginSecurity->recordAttempt($nick, $ip, 'failed', 'Credenziali errate', $userAgent);
	$response['status'] = "kologin";
	$response['message'] = "Username o password errata";
	$response['code'] = CustomException::$LOGIN_ERROR_CODE;
	$response['detail'] = "Username o password errata";
	$_SESSION['error'] = $response;
	echo json_encode($response);
	exit;
}

require_once "lib/TwoFactorManager.php";
$tfaManager = new \elibrary\TwoFactorManager($db);
if ($tfaManager->isUserEnabled((int) $user->getUid())) {
	session_regenerate_id(true);
	$uEmail = trim((string) $user->getUsername());
	$mailEnabled = function_exists('env_value')
		? in_array(strtolower(trim((string) env_value('MAIL_ENABLED', 'false'))), ['1', 'true', 'yes', 'on'], true)
		: false;
	$emailOtpAvailable = ($mailEnabled && filter_var($uEmail, FILTER_VALIDATE_EMAIL) !== false);

	$_SESSION['__pending_2fa__'] = [
		'uid' => (int) $user->getUid(),
		'username' => $uEmail,
		'fullname' => trim((string) $user->getFullName()),
		'role' => $user->getCurrentRole(),
		'expires_at' => time() + 300,
		'attempts' => 0,
		'last_email_sent' => 0,
	];
	unset($_SESSION['__user__']);

	echo json_encode([
		'status' => '2fa_required',
		'email_otp_available' => $emailOtpAvailable,
		'message' => 'Inserisci il codice di verifica a due fattori.',
	]);
	exit;
}

$loginSecurity->recordAttempt($nick, $ip, 'success', 'Login effettuato', $userAgent);
session_regenerate_id(true);
csrf_regenerate_token();
$_SESSION['__user__'] = $user->getUid();
$response = $authenticator->getResponse();
$response["status"] = "ok";
$response['role'] = $user->getCurrentRole();
echo json_encode($response);
exit;
