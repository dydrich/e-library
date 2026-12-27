<?php
require_once "lib/start.php";
require_once "lib/TwoFactorManager.php";
require_once "lib/LoginSecurityManager.php";

header("Content-type: application/json");
verify_csrf_token(AJAX_CALL);

$action = strtolower(trim((string) ($_POST['action'] ?? 'verify')));
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

if ($action === 'cancel') {
	unset($_SESSION['__pending_2fa__']);
	echo json_encode(['status' => 'ok', 'message' => 'Verifica annullata.']);
	exit;
}

$pending = $_SESSION['__pending_2fa__'] ?? null;
if (!is_array($pending) || empty($pending['uid']) || (int) ($pending['expires_at'] ?? 0) < time()) {
	unset($_SESSION['__pending_2fa__']);
	http_response_code(401);
	echo json_encode([
		'status' => 'session_expired',
		'message' => 'Sessione di verifica scaduta. Inserisci di nuovo username e password.',
	]);
	exit;
}

$uid = (int) $pending['uid'];
$username = (string) ($pending['username'] ?? '');
$fullname = (string) ($pending['fullname'] ?? '');

$tfa = new \elibrary\TwoFactorManager($db);
$loginSecurity = new \elibrary\LoginSecurityManager($db);

if ($action === 'send_email_otp') {
	$lastSent = (int) ($pending['last_email_sent'] ?? 0);
	$cooldown = 30;
	if ($lastSent > 0 && (time() - $lastSent) < $cooldown) {
		$wait = $cooldown - (time() - $lastSent);
		http_response_code(429);
		echo json_encode([
			'status' => 'ko',
			'message' => "Attendi ancora {$wait} secondi prima di richiedere un nuovo codice.",
		]);
		exit;
	}
	$res = $tfa->sendEmailOtp($uid, $username, $fullname);
	if (!empty($res['ok'])) {
		$_SESSION['__pending_2fa__']['last_email_sent'] = time();
		echo json_encode([
			'status' => 'ok',
			'message' => (string) ($res['message'] ?? 'Codice inviato via email.'),
		]);
	} else {
		http_response_code(400);
		echo json_encode([
			'status' => 'ko',
			'message' => (string) ($res['message'] ?? 'Impossibile inviare il codice via email.'),
		]);
	}
	exit;
}

if ($action !== 'verify') {
	http_response_code(400);
	echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
	exit;
}

$rl = $loginSecurity->checkRateLimit($username, $ip);
if (!$rl['allowed']) {
	$retryAfter = (int) $rl['retry_after'];
	$retryMin = max(1, (int) ceil($retryAfter / 60));
	$loginSecurity->recordAttempt($username, $ip, 'blocked', '2FA rate limit (' . $rl['scope'] . ')', $userAgent);
	unset($_SESSION['__pending_2fa__']);
	http_response_code(429);
	header('Retry-After: ' . $retryAfter);
	echo json_encode([
		'status' => 'locked',
		'message' => "Troppi tentativi falliti. Riprova tra {$retryMin} " . ($retryMin === 1 ? 'minuto' : 'minuti') . '.',
	]);
	exit;
}

$code = trim((string) ($_POST['code'] ?? ''));
$mode = strtolower(trim((string) ($_POST['mode'] ?? 'totp')));
if ($code === '') {
	http_response_code(400);
	echo json_encode(['status' => 'ko', 'message' => 'Inserisci il codice di verifica.']);
	exit;
}

$verified = false;
$methodLabel = 'TOTP';
if ($mode === 'recovery') {
	$verified = $tfa->verifyAndConsumeRecoveryCode($uid, $code);
	$methodLabel = 'Recovery code';
} else if ($mode === 'email') {
	$verified = $tfa->verifyEmailOtp($uid, $code);
	$methodLabel = 'Email OTP';
} else {
	// Default: check TOTP first, then allow email OTP seamlessly if 6 digits
	if ($tfa->verifyLoginTotp($uid, $code)) {
		$verified = true;
		$methodLabel = 'TOTP';
	} else if ($tfa->verifyEmailOtp($uid, $code)) {
		$verified = true;
		$methodLabel = 'Email OTP';
	}
}

if (!$verified) {
	$attempts = (int) ($pending['attempts'] ?? 0) + 1;
	$_SESSION['__pending_2fa__']['attempts'] = $attempts;
	$loginSecurity->recordAttempt($username, $ip, 'failed', "Codice 2FA errato ({$mode})", $userAgent);

	if ($attempts >= 5) {
		unset($_SESSION['__pending_2fa__']);
		http_response_code(429);
		echo json_encode([
			'status' => 'locked',
			'message' => 'Troppi codici errati. Ripeti il login con username e password.',
		]);
		exit;
	}

	http_response_code(400);
	echo json_encode([
		'status' => 'ko',
		'message' => "Codice non valido. Tentativi rimasti: " . (5 - $attempts) . '.',
	]);
	exit;
}

$role = $pending['role'] ?? null;
unset($_SESSION['__pending_2fa__']);
$loginSecurity->recordAttempt($username, $ip, 'success', "Login effettuato (2FA: {$methodLabel})", $userAgent);
session_regenerate_id(true);
csrf_regenerate_token();
$_SESSION['__user__'] = $uid;

echo json_encode([
	'status' => 'ok',
	'role' => $role,
	'method' => $methodLabel,
]);
exit;
