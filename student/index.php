<?php
require_once "_bootstrap.php";

$drawer_label = $studentClassCode !== '' ? ('Classe ' . $studentClassCode) : 'Home';

$stats = [
	'reserved' => 0,
	'active' => 0,
	'overdue' => 0,
	'returned' => 0,
	'total_books' => 0,
	'available_books' => 0,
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

	$lStmt = $db->prepare("
		SELECT status,
		       SUM(CASE WHEN status = 'active' AND due_date IS NOT NULL AND due_date < NOW() THEN 1 ELSE 0 END) AS overdue_cnt,
		       COUNT(*) AS cnt
		FROM rb_loans
		WHERE student_uid = ?
		GROUP BY status
	");
	$lStmt->bind_param("i", $studentUid);
	$lStmt->execute();
	$lRes = $lStmt->get_result();
	if ($lRes) {
		while ($r = $lRes->fetch_assoc()) {
			if ($r['status'] === 'reserved') {
				$stats['reserved'] = (int) $r['cnt'];
			} else if ($r['status'] === 'active') {
				$stats['active'] = (int) $r['cnt'];
				$stats['overdue'] = (int) $r['overdue_cnt'];
			} else if ($r['status'] === 'returned') {
				$stats['returned'] = (int) $r['cnt'];
			}
		}
	}
	$lStmt->close();
} catch (Throwable $ex) {

}

$openLoans = [];
try {
	$rStmt = $db->prepare("
		SELECT l.id, l.bid, l.status, l.reserved_at, l.expires_at, l.loan_date, l.due_date, l.notes,
		       b.title, b.author, b.inventory, COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover
		FROM rb_loans l
		INNER JOIN rb_books b ON b.bid = l.bid
		WHERE l.student_uid = ? AND l.status IN ('reserved', 'active')
		ORDER BY FIELD(l.status, 'active', 'reserved'), l.id DESC
		LIMIT 6
	");
	$rStmt->bind_param("i", $studentUid);
	$rStmt->execute();
	$rRes = $rStmt->get_result();
	if ($rRes) {
		while ($row = $rRes->fetch_assoc()) {
			$openLoans[] = $row;
		}
	}
	$rStmt->close();
} catch (Throwable $ex) {

}

$covers_home = "../images/covers/";

include "index.html.php";
