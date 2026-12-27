<?php
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();
$loanConfig = $loanManager->getConfig();

$counts = [
	'reserved' => 0,
	'active' => 0,
	'overdue' => 0,
	'holds' => 0,
	'history' => 0,
];

try {
	$resCnt = $db->executeQuery("
		SELECT status,
		       COUNT(*) AS cnt,
		       SUM(CASE WHEN status = 'active' AND due_date IS NOT NULL AND due_date < NOW() THEN 1 ELSE 0 END) AS overdue_cnt
		FROM rb_loans
		GROUP BY status
	");
	if ($resCnt) {
		while ($r = $resCnt->fetch_assoc()) {
			$st = (string) $r['status'];
			$c = (int) $r['cnt'];
			if ($st === 'reserved') {
				$counts['reserved'] += $c;
			} else if ($st === 'active') {
				$counts['active'] += $c;
				$counts['overdue'] += (int) $r['overdue_cnt'];
			} else {
				$counts['history'] += $c;
			}
		}
	}
	$counts['holds'] = $loanManager->getWaitingHoldsCount(0);
} catch (\Throwable $e) {

}

$rawStatus = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
if (in_array($rawStatus, ['reserved', 'active', 'overdue', 'holds', 'history'], true)) {
	$filterStatus = $rawStatus;
} else {
	$filterStatus = ($counts['reserved'] > 0) ? 'reserved' : (($counts['active'] > 0) ? 'active' : 'reserved');
}

$pgPage = max(1, (int) ($_GET['page'] ?? 1));
$pgPerPage = 30;
$pgTotal = 0;

$loans = [];
$holds = [];
$borrowedBooks = [];

if ($filterStatus === 'holds') {
	$holds = $loanManager->getHoldsList(0, 200);
	$pgTotal = count($holds);
	try {
		$resBusy = $db->executeQuery("
			SELECT DISTINCT b.bid, b.title, b.author, b.inventory
			FROM rb_books b
			INNER JOIN rb_loans l ON l.bid = b.bid AND l.status IN ('reserved', 'active')
			ORDER BY b.title ASC
		");
		if ($resBusy) {
			while ($bb = $resBusy->fetch_assoc()) {
				$borrowedBooks[] = $bb;
			}
		}
	} catch (\Throwable $e) {
	}
} else {
	try {
		if ($filterStatus === 'reserved') {
			$where = "l.status = 'reserved'";
			$orderBy = "l.expires_at ASC, l.id DESC";
			$pgTotal = (int) $counts['reserved'];
		} else if ($filterStatus === 'active') {
			$where = "l.status = 'active'";
			$orderBy = "l.due_date ASC, l.id DESC";
			$pgTotal = (int) $counts['active'];
		} else if ($filterStatus === 'overdue') {
			$where = "l.status = 'active' AND l.due_date IS NOT NULL AND l.due_date < NOW()";
			$orderBy = "l.due_date ASC";
			$pgTotal = (int) $counts['overdue'];
		} else {
			$where = "l.status IN ('returned', 'cancelled', 'expired')";
			$orderBy = "l.id DESC";
			$pgTotal = (int) $counts['history'];
		}

		$pgTotalPages = max(1, (int) ceil($pgTotal / $pgPerPage));
		$pgPage = min($pgPage, $pgTotalPages);
		$offset = ($pgPage - 1) * $pgPerPage;

		$stmtLoans = $db->prepare("
			SELECT l.*,
			       b.title, b.author, b.inventory, b.shelf,
			       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
			       r.name AS room_name, bc.description AS bookcase_name,
			       u.firstname AS student_first, u.lastname AS student_last,
			       req.firstname AS req_first, req.lastname AS req_last,
			       cl.year AS class_year, cl.section AS class_section
			FROM rb_loans l
			INNER JOIN rb_books b ON b.bid = l.bid
			INNER JOIN rb_users u ON u.uid = l.student_uid
			LEFT JOIN rb_users req ON req.uid = l.requested_by_uid
			LEFT JOIN rb_classes cl ON cl.cid = COALESCE(l.cid, u.class)
			LEFT JOIN rb_rooms r ON r.rid = b.room
			LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
			WHERE {$where}
			ORDER BY {$orderBy}
			LIMIT ? OFFSET ?
		");
		$stmtLoans->bind_param("ii", $pgPerPage, $offset);
		$stmtLoans->execute();
		$resLoans = $stmtLoans->get_result();
		if ($resLoans) {
			while ($row = $resLoans->fetch_assoc()) {
				$loans[] = $row;
			}
		}
		$stmtLoans->close();
	} catch (\Throwable $e) {

	}
}

$pgBaseParams = ['status' => $filterStatus];

// Data for "Nuovo prestito diretto" modal
$availableBooks = [];
$allStudents = [];
try {
	$resAvail = $db->executeQuery("
		SELECT b.bid, b.title, b.author, b.inventory
		FROM rb_books b
		WHERE b.bid NOT IN (
			SELECT DISTINCT bid FROM rb_loans WHERE status IN ('reserved', 'active')
		)
		ORDER BY b.title ASC
	");
	if ($resAvail) {
		while ($b = $resAvail->fetch_assoc()) {
			$availableBooks[] = $b;
		}
	}

	$openByStudent = [];
	$resOpen = $db->executeQuery("
		SELECT student_uid, COUNT(*) AS cnt
		FROM rb_loans
		WHERE status IN ('reserved', 'active')
		GROUP BY student_uid
	");
	if ($resOpen) {
		while ($o = $resOpen->fetch_assoc()) {
			$openByStudent[(int) $o['student_uid']] = (int) $o['cnt'];
		}
	}

	$resStuds = $db->executeQuery("
		SELECT DISTINCT u.uid, u.firstname, u.lastname, u.username, cl.year AS class_year, cl.section AS class_section
		FROM rb_users u
		INNER JOIN rb_user_roles ur ON ur.uid = u.uid AND ur.rid = 3
		LEFT JOIN rb_classes cl ON cl.cid = u.class
		WHERE u.active = 1
		ORDER BY cl.year ASC, cl.section ASC, u.lastname ASC, u.firstname ASC
	");
	if ($resStuds) {
		while ($s = $resStuds->fetch_assoc()) {
			$s['open_count'] = $openByStudent[(int) $s['uid']] ?? 0;
			$allStudents[] = $s;
		}
	}
} catch (\Throwable $e) {

}

$covers_home = "../images/covers/";
$drawer_label = "Prestiti e prenotazioni";

include "loans.html.php";
