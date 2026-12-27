<?php
require_once "_bootstrap.php";
require_once "../lib/Archive.php";
require_once "../lib/LoanManager.php";
require_once "../lib/TagManager.php";
require_once "../lib/ReviewManager.php";

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$filterCid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$onlyAvailable = isset($_GET['only']) && $_GET['only'] === 'available';
$initialQuery = trim((string) ($_GET['q'] ?? ''));
$pgPage = max(1, (int) ($_GET['page'] ?? 1));
$pgPerPage = 24;
$pgTotal = 0;

$books = [];
$categories = [];
$bookTagsMap = [];
$availability = [];
$ratingsMap = [];
$totalBooksAll = 0;
$availableBooksAll = 0;

try {
	$resCats = $db->executeQuery("
		SELECT c.cid, c.category, COUNT(DISTINCT cb.bid) AS book_count
		FROM rb_categories c
		INNER JOIN rb_categories_book cb ON cb.cid = c.cid
		GROUP BY c.cid, c.category
		ORDER BY c.category
	");
	if ($resCats) {
		while ($c = $resCats->fetch_assoc()) {
			$categories[(int) $c['cid']] = [
				'cid' => (int) $c['cid'],
				'category' => (string) $c['category'],
				'count' => (int) $c['book_count'],
			];
		}
	}

	$totalBooksAll = (int) $db->executeCount("SELECT COUNT(*) FROM rb_books");
	$busyBooksAll = (int) $db->executeCount("SELECT COUNT(DISTINCT bid) FROM rb_loans WHERE status IN ('reserved', 'active')");
	$availableBooksAll = max(0, $totalBooksAll - $busyBooksAll);

	if ($filterCid > 0 && !isset($categories[$filterCid])) {
		$filterCid = 0;
	}

	$baseFrom = "
		FROM rb_books b
		LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
		LEFT JOIN rb_categories c ON c.cid = cb.cid
		LEFT JOIN rb_rooms r ON r.rid = b.room
		LEFT JOIN rb_venues v ON v.vid = r.vid
		LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
	";

	$wheres = [];
	$params = [];
	$types = "";

	if ($filterCid > 0) {
		$wheres[] = "cb.cid = ?";
		$params[] = $filterCid;
		$types .= "i";
	}
	if ($onlyAvailable) {
		$wheres[] = "NOT EXISTS (SELECT 1 FROM rb_loans l2 WHERE l2.bid = b.bid AND l2.status IN ('reserved', 'active'))";
	}
	$whereSql = !empty($wheres) ? (" WHERE " . implode(" AND ", $wheres)) : "";

	$countStmt = $db->prepare("SELECT COUNT(DISTINCT b.bid) AS cnt " . $baseFrom . $whereSql);
	if ($types !== '') {
		$countStmt->bind_param($types, ...$params);
	}
	$countStmt->execute();
	$countRes = $countStmt->get_result();
	if ($countRes && ($cRow = $countRes->fetch_assoc())) {
		$pgTotal = (int) $cRow['cnt'];
	}
	$countStmt->close();

	$pgTotalPages = max(1, (int) ceil($pgTotal / $pgPerPage));
	$pgPage = min($pgPage, $pgTotalPages);
	$offset = ($pgPage - 1) * $pgPerPage;

	$selectCols = "
		SELECT b.bid, b.author, b.title, b.publisher, b.inventory, b.shelf,
		       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
		       MIN(c.cid) AS category_id, MIN(c.category) AS category_name,
		       v.code AS venue_code, r.code AS room_code, bc.code AS bookcase_code,
		       r.name AS room_name, bc.description AS bookcase_name
	";
	$groupBy = " GROUP BY b.bid, b.author, b.title, b.publisher, b.inventory, b.shelf, b.cover, v.code, r.code, bc.code, r.name, bc.description ORDER BY b.title ASC LIMIT ? OFFSET ?";

	$stmt = $db->prepare($selectCols . $baseFrom . $whereSql . $groupBy);
	$qTypes = $types . "ii";
	$qParams = array_merge($params, [$pgPerPage, $offset]);
	$stmt->bind_param($qTypes, ...$qParams);
	$stmt->execute();
	$resBooks = $stmt->get_result();
	if ($resBooks) {
		while ($row = $resBooks->fetch_assoc()) {
			$books[] = $row;
		}
	}
	$stmt->close();
} catch (Throwable $ex) {

}

if (!empty($books)) {
	$bids = array_column($books, 'bid');
	$availability = $loanManager->getBookAvailabilityByIds($bids, false);
	try {
		$tagManager = new \elibrary\TagManager($db);
		$bookTagsMap = $tagManager->getTagsMapForBooks($bids);
	} catch (Throwable $ex) {
	}
	try {
		$reviewManager = new \elibrary\ReviewManager($db);
		$ratingsMap = $reviewManager->getRatingSummaryByBookIds($bids);
	} catch (Throwable $ex) {
	}
}

require_once "../lib/ReadingListManager.php";
$teacherLists = [];
try {
	$rlm = new \elibrary\ReadingListManager($db);
	$teacherLists = $rlm->getUserLists($teacherUid);
} catch (Throwable $ex) {
}

$myReviewsMap = [];
$teacherAutoApprove = true;
try {
	$rm = new \elibrary\ReviewManager($db);
	$rm->ensureSchema();
	$myReviewsMap = $rm->getStudentReviewsMap($teacherUid);
	$teacherAutoApprove = $rm->isTeacherAutoApproveEnabled();
} catch (Throwable $ex) {
}

$pgBaseParams = [];
if ($filterCid > 0) $pgBaseParams['cid'] = $filterCid;
if ($onlyAvailable) $pgBaseParams['only'] = 'available';
if ($initialQuery !== '') $pgBaseParams['q'] = $initialQuery;

$covers_home = "../images/covers/";
$drawer_label = "Catalogo libri";

include "books.html.php";
