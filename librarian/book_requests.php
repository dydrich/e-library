<?php

require_once "../lib/start.php";
require_once "../lib/ApiManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

$counts = $apiManager->getBookRequestCounts();
$statusLabels = \elibrary\ApiManager::getBookRequestStatuses();

$allowedFilters = array_merge(['all'], array_keys($statusLabels));
$rawStatus = isset($_GET['status']) ? strtolower(trim((string) $_GET['status'])) : '';
if (in_array($rawStatus, $allowedFilters, true)) {
	$filterStatus = $rawStatus;
} else {
	$filterStatus = ($counts['pending'] > 0) ? 'pending' : 'all';
}

$requests = $apiManager->listBookRequestsForAdmin($filterStatus, 300);

$drawer_label = "Richieste di acquisto";

include "book_requests.html.php";
