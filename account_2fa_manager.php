<?php
require_once "lib/start.php";
require_once "lib/TwoFactorManager.php";

check_session(AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$uid = (int) $user->getUid();
$username = trim((string) $user->getUsername());
$action = strtolower(trim((string) ($_POST['action'] ?? '')));

$tfa = new \elibrary\TwoFactorManager($db);
$tfa->ensureSchema();

if ($action === 'start') {
	if ($tfa->isUserEnabled($uid)) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'La 2FA è già attiva sul tuo account.']);
		exit;
	}
	$schoolName = trim((string) ($_SESSION['__config__']['school_name'] ?? 'e-Library'));
	$issuer = $schoolName !== '' ? ('e-Library - ' . $schoolName) : 'e-Library';
	$res = $tfa->startEnrollment($uid, $username !== '' ? $username : ('user-' . $uid), $issuer);
	if (empty($res['ok'])) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => (string) ($res['message'] ?? 'Errore avvio configurazione 2FA.')]);
		exit;
	}
	echo json_encode([
		'status' => 'ok',
		'secret' => $res['secret'],
		'otpauth_uri' => $res['otpauth_uri'],
	]);
	exit;
}

if ($action === 'confirm') {
	$code = trim((string) ($_POST['code'] ?? ''));
	$res = $tfa->confirmEnrollment($uid, $code);
	if (empty($res['ok'])) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => (string) ($res['message'] ?? 'Codice non valido.')]);
		exit;
	}
	echo json_encode([
		'status' => 'ok',
		'recovery_codes' => $res['recovery_codes'] ?? [],
		'message' => (string) ($res['message'] ?? '2FA attivata.'),
	]);
	exit;
}

if ($action === 'regenerate_codes') {
	if (!$tfa->isUserEnabled($uid)) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'La 2FA non è attiva.']);
		exit;
	}
	$code = trim((string) ($_POST['code'] ?? ''));
	if (!$tfa->verifyLoginTotp($uid, $code)) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'Inserisci un codice a 6 cifre valido dall\'app Authenticator per rigenerare i codici.']);
		exit;
	}
	$codes = $tfa->generateRecoveryCodes($uid, \elibrary\TwoFactorManager::RECOVERY_CODE_COUNT);
	echo json_encode([
		'status' => 'ok',
		'recovery_codes' => $codes,
		'message' => 'Nuovi codici di recupero generati. I precedenti non sono più validi.',
	]);
	exit;
}

if ($action === 'disable') {
	if (!$tfa->isUserEnabled($uid)) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'La 2FA non è attiva.']);
		exit;
	}
	$code = trim((string) ($_POST['code'] ?? ''));
	$okAuth = $tfa->verifyLoginTotp($uid, $code) || $tfa->verifyAndConsumeRecoveryCode($uid, $code);
	if (!$okAuth) {
		http_response_code(400);
		echo json_encode(['status' => 'ko', 'message' => 'Codice Authenticator o di recupero non valido.']);
		exit;
	}
	$tfa->disable($uid);
	echo json_encode([
		'status' => 'ok',
		'message' => 'Autenticazione a due fattori disattivata.',
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
