<?php
/**
 * Emergency CLI tool to reset Two-Factor Authentication for a user by email/username.
 * Usage:
 *   php bin/reset_2fa.php user@school.edu.it
 */
if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	echo "Accesso consentito solo da riga di comando (CLI).\n";
	exit(1);
}

$targetEmail = trim((string) ($argv[1] ?? ''));
if ($targetEmail === '') {
	fwrite(STDERR, "Uso: php bin/reset_2fa.php <email_utente>\n");
	exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/lib/define.php';
require_once $root . '/lib/database.lib.php';
require_once $root . '/lib/TwoFactorManager.php';

$db = new MySQLConnection(
	env_value('DB_HOST', 'localhost'),
	env_value('DB_USER', ''),
	env_value('DB_PASS', ''),
	env_value('DB_NAME', ''),
	(int) env_value('DB_PORT', 3306)
);
$db->set_charset('utf8mb4');

$stmt = $db->prepare("SELECT uid, username FROM rb_users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $targetEmail);
$stmt->execute();
$res = $stmt->get_result();
$userRow = ($res && ($r = $res->fetch_assoc())) ? $r : null;
$stmt->close();

if (!$userRow) {
	fwrite(STDERR, "[ERROR] Utente non trovato: {$targetEmail}\n");
	exit(1);
}

$uid = (int) $userRow['uid'];
$mgr = new \elibrary\TwoFactorManager($db);
if ($mgr->disable($uid)) {
	echo "[OK] 2FA resettata per {$userRow['username']} (uid={$uid}).\n";
	exit(0);
}

fwrite(STDERR, "[ERROR] Errore durante il reset 2FA per uid={$uid}.\n");
exit(1);
