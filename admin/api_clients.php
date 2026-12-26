<?php
require_once "../lib/start.php";
require_once "../lib/ApiManager.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

$clients = $apiManager->listClients();
$availableScopes = \elibrary\ApiManager::getAvailableScopes();
$logStats = $apiManager->getLogStats();

$drawer_label = "API esterne";

include_once "api_clients.html.php";
