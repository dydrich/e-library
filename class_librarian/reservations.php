<?php
require_once "_bootstrap.php";

$filterStatus = trim((string) ($_GET['status'] ?? 'open'));
if (!in_array($filterStatus, ['open', 'reserved', 'active', 'holds', 'history'], true)) {
	$filterStatus = 'open';
}

$loans = [];
$holds = [];
$counts = [
	'open' => 0,
	'reserved' => 0,
	'active' => 0,
	'holds' => 0,
	'history' => 0,
];

$pgPage = max(1, (int) ($_GET['page'] ?? 1));
$pgPerPage = 30;
$pgTotal = 0;

try {
	$cntStmt = $db->prepare("SELECT status, COUNT(*) AS cnt FROM rb_loans WHERE cid = ? GROUP BY status");
	$cntStmt->bind_param("i", $managedCid);
	$cntStmt->execute();
	$cntRes = $cntStmt->get_result();
	if ($cntRes) {
		while ($r = $cntRes->fetch_assoc()) {
			$st = (string) $r['status'];
			$c = (int) $r['cnt'];
			if ($st === 'reserved') {
				$counts['reserved'] += $c;
				$counts['open'] += $c;
			} else if ($st === 'active') {
				$counts['active'] += $c;
				$counts['open'] += $c;
			} else {
				$counts['history'] += $c;
			}
		}
	}
	$cntStmt->close();
	$counts['holds'] = $loanManager->getWaitingHoldsCount($managedCid);

	if ($filterStatus === 'holds') {
		$holds = $loanManager->getHoldsList($managedCid, 200);
		$pgTotal = count($holds);
	} else {
		if ($filterStatus === 'reserved') {
			$whereStatus = "l.status = 'reserved'";
			$orderBy = "l.expires_at ASC, l.id DESC";
			$pgTotal = (int) $counts['reserved'];
		} else if ($filterStatus === 'active') {
			$whereStatus = "l.status = 'active'";
			$orderBy = "l.due_date ASC, l.id DESC";
			$pgTotal = (int) $counts['active'];
		} else if ($filterStatus === 'history') {
			$whereStatus = "l.status IN ('returned', 'cancelled', 'expired')";
			$orderBy = "l.id DESC";
			$pgTotal = (int) $counts['history'];
		} else {
			$whereStatus = "l.status IN ('reserved', 'active')";
			$orderBy = "FIELD(l.status, 'reserved', 'active'), l.id DESC";
			$pgTotal = (int) $counts['open'];
		}

		$pgTotalPages = max(1, (int) ceil($pgTotal / $pgPerPage));
		$pgPage = min($pgPage, $pgTotalPages);
		$offset = ($pgPage - 1) * $pgPerPage;

		$sql = "
			SELECT l.*, b.title, b.author, b.inventory, b.shelf,
			       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
			       r.name AS room_name, bc.description AS bookcase_name,
			       u.firstname AS student_first, u.lastname AS student_last
			FROM rb_loans l
			INNER JOIN rb_books b ON b.bid = l.bid
			INNER JOIN rb_users u ON u.uid = l.student_uid
			LEFT JOIN rb_rooms r ON r.rid = b.room
			LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
			WHERE l.cid = ? AND {$whereStatus}
			ORDER BY {$orderBy}
			LIMIT ? OFFSET ?
		";
		$stmt = $db->prepare($sql);
		$stmt->bind_param("iii", $managedCid, $pgPerPage, $offset);
		$stmt->execute();
		$res = $stmt->get_result();
		if ($res) {
			while ($row = $res->fetch_assoc()) {
				$loans[] = $row;
			}
		}
		$stmt->close();
	}
} catch (\Throwable $e) {

}

$pgBaseParams = ['status' => $filterStatus];

$covers_home = "../images/covers/";
$drawer_label = "Prenotazioni · Classe " . $managedClassCode;

include "reservations.html.php";
