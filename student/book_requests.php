<?php
require_once "_bootstrap.php";
require_once "../lib/ApiManager.php";

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

$statusLabels = \elibrary\ApiManager::getBookRequestStatuses();
$myRequests = $apiManager->listBookRequestsByUser($studentUid, 50);

$username = trim((string) $user->getUsername());
$defaultEmail = filter_var($username, FILTER_VALIDATE_EMAIL) ? $username : '';

$drawer_label = "Suggerisci un libro";

include "book_requests.html.php";
