<?php
require_once "_bootstrap.php";
require_once "../lib/Archive.php";
require_once "../lib/TagManager.php";

$filterCid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$onlyAvailable = isset($_GET['only']) && $_GET['only'] === 'available';
$initialQuery = trim((string) ($_GET['q'] ?? ''));
$preselectStudent = isset($_GET['student']) ? (int) $_GET['student'] : 0;

$books = [];
$categories = [];
$bookTagsMap = [];
$totalBooksAll = 0;
$availableBooksAll = 0;

$availability = $loanManager->getBookAvailabilityMap();
$classmates = $loanManager->getClassStudentsWithLoanStatus($managedCid);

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
	$availableBooksAll = max(0, $totalBooksAll - count($availability));

	if ($filterCid > 0 && !isset($categories[$filterCid])) {
		$filterCid = 0;
	}

	$baseSql = "
		SELECT b.bid, b.author, b.title, b.publisher, b.inventory, b.shelf,
		       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
		       MIN(c.cid) AS category_id, MIN(c.category) AS category_name,
		       v.code AS venue_code, r.code AS room_code, bc.code AS bookcase_code,
		       r.name AS room_name, bc.description AS bookcase_name
		FROM rb_books b
		LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
		LEFT JOIN rb_categories c ON c.cid = cb.cid
		LEFT JOIN rb_rooms r ON r.rid = b.room
		LEFT JOIN rb_venues v ON v.vid = r.vid
		LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
	";

	$groupBy = " GROUP BY b.bid, b.author, b.title, b.publisher, b.inventory, b.shelf, b.cover, v.code, r.code, bc.code, r.name, bc.description ORDER BY b.title ASC";

	if ($filterCid > 0) {
		$stmt = $db->prepare($baseSql . " WHERE cb.cid = ?" . $groupBy);
		$stmt->bind_param("i", $filterCid);
		$stmt->execute();
		$resBooks = $stmt->get_result();
		if ($resBooks) {
			while ($row = $resBooks->fetch_assoc()) {
				$books[] = $row;
			}
		}
		$stmt->close();
	} else {
		$resBooks = $db->executeQuery($baseSql . $groupBy);
		if ($resBooks) {
			while ($row = $resBooks->fetch_assoc()) {
				$books[] = $row;
			}
		}
	}
} catch (MySQLException $ex) {

}

if ($onlyAvailable) {
	$books = array_values(array_filter($books, function ($row) use ($availability) {
		return !isset($availability[(int) $row['bid']]);
	}));
}

if (!empty($books)) {
	$tagManager = new \elibrary\TagManager($db);
	$bookTagsMap = $tagManager->getTagsMapForBooks(array_column($books, 'bid'));
}

$covers_home = "../images/covers/";
$drawer_label = "Catalogo · Classe " . $managedClassCode;

include "catalog.html.php";
