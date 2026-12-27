<?php
require_once "../lib/start.php";
require_once "../lib/NotificationManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$notifier = new \elibrary\NotificationManager($db);
$notifier->ensureSchema();

$counts = $notifier->getCounts();
$typeLabels = \elibrary\NotificationManager::getTypeLabels();
$statusLabels = \elibrary\NotificationManager::getStatusLabels();

$filterStatus = strtolower(trim((string) ($_GET['status'] ?? 'all')));
if (!in_array($filterStatus, ['all', 'sent', 'skipped', 'failed'], true)) {
	$filterStatus = 'all';
}

$notifications = $notifier->getNotificationsLog($filterStatus, 150);

$drawer_label = "Notifiche email";

include "notifications.html.php";
