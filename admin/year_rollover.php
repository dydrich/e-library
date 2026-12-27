<?php
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$years = [];
$currentYear = null;
try {
	$resYears = $db->executeQuery("SELECT `_id`, year, current_year FROM rb_years ORDER BY `_id` DESC");
	if ($resYears) {
		while ($r = $resYears->fetch_assoc()) {
			$years[] = $r;
			if (!empty($r['current_year']) && (int) $r['current_year'] === 1) {
				$currentYear = $r;
			}
		}
	}
} catch (MySQLException $ex) {}

$classes = [];
$maxGrade = 3;
$openLoansTotal = 0;
try {
	$resClasses = $db->executeQuery("
		SELECT c.cid, c.year, c.section, c.start, c.active,
		       (SELECT COUNT(*) FROM rb_users u WHERE u.class = c.cid AND u.active = 1) AS active_students,
		       (SELECT COUNT(*) FROM rb_users u WHERE u.class = c.cid) AS total_students,
		       (SELECT COUNT(*)
		        FROM rb_loans l
		        INNER JOIN rb_users u2 ON u2.uid = l.student_uid
		        WHERE u2.class = c.cid AND l.status IN ('active', 'reserved')) AS open_loans
		FROM rb_classes c
		WHERE c.active = 1
		ORDER BY c.year ASC, c.section ASC
	");
	if ($resClasses) {
		$detectedMax = 0;
		while ($r = $resClasses->fetch_assoc()) {
			$g = (int) ($r['year'] ?? 0);
			if ($g > $detectedMax) {
				$detectedMax = $g;
			}
			$openLoansTotal += (int) ($r['open_loans'] ?? 0);
			$classes[] = $r;
		}
		if ($detectedMax > 0) {
			$maxGrade = $detectedMax;
		}
	}
} catch (MySQLException $ex) {}

// Suggest next school year label (e.g. "2025-2026" -> "2026-2027")
$suggestedYear = '';
if ($currentYear && !empty($currentYear['year'])) {
	if (preg_match('/^(\d{4})\s*([\/\-])\s*(\d{4})$/', trim((string) $currentYear['year']), $m)) {
		$suggestedYear = ((int) $m[1] + 1) . $m[2] . ((int) $m[3] + 1);
	}
}
if ($suggestedYear === '') {
	$yNow = (int) date('Y');
	$suggestedYear = $yNow . '-' . ($yNow + 1);
}

$openLoansDetail = [];
try {
	$resOpen = $db->executeQuery("
		SELECT l.id, l.status, l.due_date, u.firstname, u.lastname,
		       CONCAT(c.year, c.section) AS class_label, c.cid,
		       b.title, b.inventory
		FROM rb_loans l
		INNER JOIN rb_users u ON u.uid = l.student_uid
		INNER JOIN rb_classes c ON c.cid = u.class
		INNER JOIN rb_books b ON b.bid = l.bid
		WHERE c.active = 1 AND l.status IN ('active', 'reserved')
		ORDER BY c.year ASC, c.section ASC, u.lastname ASC, u.firstname ASC
		LIMIT 100
	");
	if ($resOpen) {
		while ($r = $resOpen->fetch_assoc()) {
			$openLoansDetail[] = $r;
		}
	}
} catch (Throwable $ex) {}

$drawer_label = "Passaggio anno scolastico";

include "year_rollover.html.php";
