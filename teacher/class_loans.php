<?php
require_once "_bootstrap.php";
require_once "../lib/LoanManager.php";

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();

$classes = [];
try {
	$clsRes = $db->executeQuery("SELECT cid, year, section FROM rb_classes WHERE active = 1 ORDER BY year, section");
	if ($clsRes) {
		while ($c = $clsRes->fetch_assoc()) {
			$code = trim((string) ($c['year'] ?? '') . (string) ($c['section'] ?? ''));
			if ($code !== '') {
				$classes[] = [
					'cid' => (int) $c['cid'],
					'year' => (int) ($c['year'] ?? 0),
					'code' => $code,
				];
			}
		}
	}
} catch (Throwable $ex) {
}

$selectedCid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$selectedClass = null;
foreach ($classes as $c) {
	if ($c['cid'] === $selectedCid) {
		$selectedClass = $c;
		break;
	}
}
if ($selectedClass === null && !empty($classes)) {
	$selectedClass = $classes[0];
	$selectedCid = $selectedClass['cid'];
}

$report = ['students' => [], 'summary' => [
	'total_students' => 0,
	'students_with_loans' => 0,
	'active_loans' => 0,
	'reserved_loans' => 0,
	'overdue_loans' => 0,
]];
if ($selectedCid > 0) {
	$report = $loanManager->getClassLoansReport($selectedCid);
}

$students = $report['students'];
$summary = $report['summary'];

$filter = isset($_GET['filter']) ? (string) $_GET['filter'] : 'all';
if (!in_array($filter, ['all', 'open', 'overdue'], true)) {
	$filter = 'all';
}

$drawer_label = $selectedClass
	? ('Prestiti classe · ' . $selectedClass['code'])
	: 'Prestiti classe';

include "class_loans.html.php";
