<?php
require_once "_bootstrap.php";
require_once "../lib/ReviewManager.php";
require_once "../lib/BadgeManager.php";

$reviewManager = new \elibrary\ReviewManager($db);
$reviewManager->ensureSchema();
$badgeManager = new \elibrary\BadgeManager($db);
$isExpertReviewer = $badgeManager->isExpertReviewer($studentUid);
$expertAutoApprove = $reviewManager->isExpertAutoApproveEnabled();
$maxReviewLen = $isExpertReviewer
	? \elibrary\ReviewManager::MAX_EXPERT_LENGTH
	: \elibrary\ReviewManager::MAX_STANDARD_LENGTH;
$studentReviewsMap = $reviewManager->getStudentReviewsMap($studentUid);

$filterStatus = trim((string) ($_GET['status'] ?? 'open'));
if (!in_array($filterStatus, ['open', 'reserved', 'active', 'history'], true)) {
	$filterStatus = 'open';
}

$counts = [
	'open' => 0,
	'reserved' => 0,
	'active' => 0,
	'history' => 0,
];
$allLoans = [];

try {
	$stmt = $db->prepare("
		SELECT l.id, l.bid, l.status, l.reserved_at, l.expires_at, l.loan_date, l.due_date, l.return_date, l.notes,
		       b.title, b.author, b.inventory, COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover
		FROM rb_loans l
		INNER JOIN rb_books b ON b.bid = l.bid
		WHERE l.student_uid = ?
		ORDER BY FIELD(l.status, 'active', 'reserved', 'returned', 'expired', 'cancelled'), l.id DESC
	");
	$stmt->bind_param("i", $studentUid);
	$stmt->execute();
	$res = $stmt->get_result();
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$allLoans[] = $row;
			if ($row['status'] === 'reserved') {
				$counts['reserved']++;
				$counts['open']++;
			} else if ($row['status'] === 'active') {
				$counts['active']++;
				$counts['open']++;
			} else {
				$counts['history']++;
			}
		}
	}
	$stmt->close();
} catch (Throwable $ex) {

}

$loans = array_values(array_filter($allLoans, function ($row) use ($filterStatus) {
	$st = (string) ($row['status'] ?? '');
	if ($filterStatus === 'open') {
		return in_array($st, ['reserved', 'active'], true);
	}
	if ($filterStatus === 'reserved') {
		return $st === 'reserved';
	}
	if ($filterStatus === 'active') {
		return $st === 'active';
	}
	return in_array($st, ['returned', 'expired', 'cancelled'], true);
}));

$covers_home = "../images/covers/";
$drawer_label = "I miei prestiti";

include "loans.html.php";
