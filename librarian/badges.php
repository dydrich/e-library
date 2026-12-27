<?php
require_once "../lib/start.php";
require_once "../lib/BadgeManager.php";
require_once "../lib/ReviewManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$badgeManager = new \elibrary\BadgeManager($db);
$badgeManager->ensureSchema();
$reviewManager = new \elibrary\ReviewManager($db);
$reviewManager->ensureSchema();

$expertAutoApprove = $reviewManager->isExpertAutoApproveEnabled();

$search = trim((string) ($_GET['q'] ?? ''));
$filter = strtolower(trim((string) ($_GET['filter'] ?? 'all')));
if (!in_array($filter, ['all', 'expert', 'standard'], true)) {
	$filter = 'all';
}

$students = $badgeManager->getStudentsWithExpertStatus($search, $filter, 150);

$countExpert = 0;
try {
	$countExpert = (int) $db->executeCount("SELECT COUNT(*) FROM rb_user_badges WHERE badge_code = 'expert_reviewer'");
} catch (\Throwable $e) {}

$drawer_label = "Badge e Recensori esperti";

include "badges.html.php";
