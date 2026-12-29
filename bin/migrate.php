<?php
/**
 * Explicit CLI schema migration runner for e-Library.
 * Executes all manager ensureSchema(true) checks once, so production deployments
 * can set AUTO_MIGRATE_SCHEMA=false in .env to eliminate runtime DDL queries.
 *
 * Usage:
 *   php bin/migrate.php
 */
if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	echo "Accesso consentito solo da riga di comando (CLI).\n";
	exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/lib/define.php';
require_once $root . '/lib/database.lib.php';
require_once $root . '/lib/Book.php';
require_once $root . '/lib/LoanManager.php';
require_once $root . '/lib/TagManager.php';
require_once $root . '/lib/ApiManager.php';
require_once $root . '/lib/NotificationManager.php';
require_once $root . '/lib/ReviewManager.php';
require_once $root . '/lib/BadgeManager.php';
require_once $root . '/lib/LoginSecurityManager.php';
require_once $root . '/lib/ReadingListManager.php';
require_once $root . '/lib/TwoFactorManager.php';
require_once $root . '/lib/MobileAuthManager.php';

$dbHost = env_value('DB_HOST', 'localhost');
$dbPort = (int) env_value('DB_PORT', 3306);
$dbName = env_value('DB_NAME', '');
$dbUser = env_value('DB_USER', '');
$dbPass = env_value('DB_PASS', '');

if ($dbName === '' || $dbUser === '') {
	fwrite(STDERR, "[ERROR] Parametri DB mancanti in .env\n");
	exit(1);
}

$db = new MySQLConnection($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
$db->set_charset('utf8mb4');

$steps = [
	'Book (rb_books metadata & work_id)' => fn() => \elibrary\Book::ensureSchema($db, true),
	'LoanManager (rb_loans, rb_holds, rb_settings)' => fn() => (new \elibrary\LoanManager($db))->ensureSchema(true),
	'TagManager (rb_tags, rb_books_tags)' => fn() => (new \elibrary\TagManager($db))->ensureSchema(true),
	'ApiManager (rb_api_*, rb_book_requests)' => fn() => (new \elibrary\ApiManager($db))->ensureSchema(true),
	'NotificationManager (rb_notifications)' => fn() => (new \elibrary\NotificationManager($db))->ensureSchema(true),
	'ReviewManager (rb_reviews, auto-approve flag)' => fn() => (new \elibrary\ReviewManager($db))->ensureSchema(true),
	'BadgeManager (rb_user_badges)' => fn() => (new \elibrary\BadgeManager($db))->ensureSchema(true),
	'LoginSecurityManager (rb_login_attempts)' => fn() => (new \elibrary\LoginSecurityManager($db))->ensureSchema(true),
	'ReadingListManager (rb_reading_lists*)' => fn() => (new \elibrary\ReadingListManager($db))->ensureSchema(true),
	'TwoFactorManager (rb_user_2fa*, two_factor_mode)' => fn() => (new \elibrary\TwoFactorManager($db))->ensureSchema(true),
	'MobileAuthManager (rb_api_tokens, rb_api_2fa_challenges)' => fn() => (new \elibrary\MobileAuthManager($db))->ensureSchema(true),
	'Roles (rb_roles teacher rid=5)' => fn() => (bool) $db->executeUpdate("INSERT INTO rb_roles (rid, role) VALUES (5, 'teacher') ON DUPLICATE KEY UPDATE role = 'teacher'"),
];

echo "=== e-Library Schema Migration ===\n";
$okAll = true;
foreach ($steps as $label => $fn) {
	$ok = false;
	try {
		$ok = (bool) $fn();
	} catch (\Throwable $e) {
		$ok = false;
	}
	echo sprintf("  [%s] %s\n", $ok ? 'OK' : 'FAIL', $label);
	if (!$ok) {
		$okAll = false;
	}
}

echo $okAll
	? "\nMigrazione completata. In produzione puoi impostare AUTO_MIGRATE_SCHEMA=false in .env.\n"
	: "\nAlcune migrazioni hanno segnalato errori (verifica privilegi DDL utente DB).\n";

exit($okAll ? 0 : 1);
