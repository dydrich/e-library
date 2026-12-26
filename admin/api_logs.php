<?php
require_once "../lib/start.php";
require_once "../lib/ApiManager.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

$filters = [
	'client_id' => isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0,
	'status_group' => trim((string) ($_GET['status_group'] ?? '')),
	'q' => trim((string) ($_GET['q'] ?? '')),
];

$clients = $apiManager->listClients();
$logs = $apiManager->listLogs($filters, 200);
$logStats = $apiManager->getLogStats();

$drawer_label = "Log API esterne";

include_once "api_logs.html.php";
