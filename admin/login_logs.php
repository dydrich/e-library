<?php
require_once "../lib/start.php";
require_once "../lib/LoginSecurityManager.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$loginSecurity = new \elibrary\LoginSecurityManager($db);
$loginSecurity->ensureSchema();

$purgeMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'purge_old') {
	verify_csrf_token(NORMAL_CALL);
	$deleted = $loginSecurity->purgeOlderThanDays(30);
	$purgeMessage = "Pulizia completata: {$deleted} voci più vecchie di 30 giorni eliminate.";
}

$counts = $loginSecurity->getCounts();
$statusLabels = \elibrary\LoginSecurityManager::getStatusLabels();

$filterStatus = strtolower(trim((string) ($_GET['status'] ?? 'failed')));
if (!in_array($filterStatus, ['failed', 'blocked', 'success', 'all'], true)) {
	$filterStatus = 'failed';
}

$attempts = $loginSecurity->getAttempts($filterStatus, 200);

$drawer_label = "Log accessi";

include "login_logs.html.php";
