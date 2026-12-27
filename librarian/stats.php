<?php
require_once "../lib/start.php";
require_once "../lib/StatsService.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$allowedPeriods = [1, 3, 6, 12, 0];
$period = isset($_GET['period']) ? (int) $_GET['period'] : 12;
if (!in_array($period, $allowedPeriods, true)) {
	$period = 12;
}

$statsService = new \elibrary\StatsService($db);
$summary = $statsService->getSummary($period);
$monthlyTrend = $statsService->getMonthlyTrend($period);
$topBooks = $statsService->getTopBooks(10, $period);
$topCategories = $statsService->getTopCategories(10, $period);
$topTags = $statsService->getTopTags(10, $period);
$topClasses = $statsService->getTopClasses(12, $period);
$neverLoaned = $statsService->getNeverLoanedBooks(15);

$drawer_label = "Statistiche biblioteca";

include "stats.html.php";
