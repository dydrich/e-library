<?php
/**
 * CLI cron script for sending e-Library email reminders (due soon, overdue, reservation pickup).
 *
 * Usage:
 *   php bin/send_notifications.php           # send reminders
 *   php bin/send_notifications.php --dry-run # simulate without sending or logging
 *
 * Example crontab (Mon-Fri at 08:00):
 *   0 8 * * 1-5 php /path/to/e-library/bin/send_notifications.php >> /var/log/elibrary_notifications.log 2>&1
 */
if (PHP_SAPI !== 'cli') {
	http_response_code(403);
	echo "Accesso consentito solo da riga di comando (CLI).\n";
	exit(1);
}

$dryRun = in_array('--dry-run', $argv ?? [], true);

require_once dirname(__DIR__) . '/lib/define.php';
require_once dirname(__DIR__) . '/lib/database.lib.php';
require_once dirname(__DIR__) . '/lib/LoanManager.php';
require_once dirname(__DIR__) . '/lib/NotificationManager.php';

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

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations(true);

$notifier = new \elibrary\NotificationManager($db);
$notifier->ensureSchema();

$summary = $notifier->processLoanReminders($dryRun);

echo sprintf(
	"[%s] mode=%s mail_enabled=%s checked=%d sent=%d skipped=%d failed=%d\n",
	date('Y-m-d H:i:s'),
	$dryRun ? 'dry-run' : 'live',
	$summary['mail_enabled'] ? 'true' : 'false',
	(int) $summary['checked'],
	(int) $summary['sent'],
	(int) $summary['skipped'],
	(int) $summary['failed']
);

if ($dryRun && !empty($summary['items'])) {
	foreach ($summary['items'] as $item) {
		echo sprintf("  - [%s] %s | %s\n", $item['type'], $item['email'] ?: '(no email)', $item['subject']);
	}
}
exit(0);
