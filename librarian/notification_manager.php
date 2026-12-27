<?php
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";
require_once "../lib/NotificationManager.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$action = strtolower(trim((string) ($_POST['action'] ?? '')));
$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$notifier = new \elibrary\NotificationManager($db);
$notifier->ensureSchema();

if ($action === 'run_reminders' || $action === 'dry_run') {
	$dryRun = ($action === 'dry_run');
	$summary = $notifier->processLoanReminders($dryRun);
	$msg = $dryRun
		? sprintf('Simulazione completata: %d promemoria individuati su %d posizioni controllate.', (int) $summary['skipped'], (int) $summary['checked'])
		: sprintf('Controllo completato: %d inviate, %d saltate, %d errori.', (int) $summary['sent'], (int) $summary['skipped'], (int) $summary['failed']);
	echo json_encode([
		'status' => 'ok',
		'message' => $msg,
		'summary' => $summary,
	]);
	exit;
}

http_response_code(400);
echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
exit;
