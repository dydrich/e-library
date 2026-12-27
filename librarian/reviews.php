<?php
require_once "../lib/start.php";
require_once "../lib/ReviewManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$reviewManager = new \elibrary\ReviewManager($db);
$reviewManager->ensureSchema();

$counts = $reviewManager->getCounts();
$statusLabels = \elibrary\ReviewManager::getStatusLabels();

$filterStatus = strtolower(trim((string) ($_GET['status'] ?? 'pending')));
if (!in_array($filterStatus, ['pending', 'approved', 'rejected', 'all'], true)) {
	$filterStatus = 'pending';
}

$reviews = $reviewManager->getReviewsList($filterStatus, 150);

$drawer_label = "Recensioni studenti";

include "reviews.html.php";
