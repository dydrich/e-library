<?php
require_once "_bootstrap.php";

$drawer_label = 'Home';

$stats = [
	'total_books' => 0,
	'available_books' => 0,
	'my_lists' => 0,
	'my_reviews' => 0,
	'my_requests' => 0,
	'current_year' => 'Non impostato',
];

try {
	$stats['total_books'] = (int) $db->executeCount("SELECT COUNT(*) FROM rb_books");
	$busyBooks = (int) $db->executeCount("SELECT COUNT(DISTINCT bid) FROM rb_loans WHERE status IN ('reserved', 'active')");
	$stats['available_books'] = max(0, $stats['total_books'] - $busyBooks);

	$yr = $db->executeCount("SELECT year FROM rb_years WHERE current_year = 1 LIMIT 1");
	if ($yr) {
		$stats['current_year'] = (string) $yr;
	}
} catch (Throwable $ex) {

}

try {
	$lStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM rb_reading_lists WHERE owner_uid = ?");
	$lStmt->bind_param("i", $teacherUid);
	$lStmt->execute();
	$lRes = $lStmt->get_result();
	if ($lRes && ($r = $lRes->fetch_assoc())) {
		$stats['my_lists'] = (int) ($r['cnt'] ?? 0);
	}
	$lStmt->close();
} catch (Throwable $ex) {

}

try {
	$rvStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM rb_reviews WHERE student_uid = ?");
	$rvStmt->bind_param("i", $teacherUid);
	$rvStmt->execute();
	$rvRes = $rvStmt->get_result();
	if ($rvRes && ($r = $rvRes->fetch_assoc())) {
		$stats['my_reviews'] = (int) ($r['cnt'] ?? 0);
	}
	$rvStmt->close();
} catch (Throwable $ex) {

}

try {
	$rqStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM rb_book_requests WHERE requester_uid = ?");
	$rqStmt->bind_param("i", $teacherUid);
	$rqStmt->execute();
	$rqRes = $rqStmt->get_result();
	if ($rqRes && ($r = $rqRes->fetch_assoc())) {
		$stats['my_requests'] = (int) ($r['cnt'] ?? 0);
	}
	$rqStmt->close();
} catch (Throwable $ex) {

}

include "index.html.php";
