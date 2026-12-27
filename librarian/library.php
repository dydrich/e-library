<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 25/12/18
 * Time: 10.51
 */
require_once "../lib/start.php";
require_once "../lib/Archive.php";
require_once "../lib/TagManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$filterCid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$filterTid = isset($_GET['tid']) ? (int) $_GET['tid'] : 0;
$pgPage = max(1, (int) ($_GET['page'] ?? 1));
$pgPerPage = 24;
$pgTotal = 0;
$books = [];
$categories = [];
$activeTag = null;
$bookTagsMap = [];
$totalBooksAll = 0;

$tagManager = new \elibrary\TagManager($db);
if ($filterTid > 0) {
	$activeTag = $tagManager->getTagById($filterTid);
	if (!$activeTag) {
		$filterTid = 0;
	}
}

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

	$joins = "";
	$wheres = [];
	$params = [];
	$types = "";

	if ($filterCid > 0) {
		$wheres[] = "cb.cid = ?";
		$params[] = $filterCid;
		$types .= "i";
	}
	if ($filterTid > 0) {
		$joins .= " INNER JOIN rb_books_tags bt_filter ON bt_filter.bid = b.bid ";
		$wheres[] = "bt_filter.tid = ?";
		$params[] = $filterTid;
		$types .= "i";
	}

	$whereSql = !empty($wheres) ? (" WHERE " . implode(" AND ", $wheres)) : "";

	$countStmt = $db->prepare("SELECT COUNT(DISTINCT b.bid) AS cnt " . $baseFrom . $joins . $whereSql);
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

	$stmt = $db->prepare($selectCols . $baseFrom . $joins . $whereSql . $groupBy);
	$qTypes = $types . "ii";
	$qParams = array_merge($params, [$pgPerPage, $offset]);
	$stmt->bind_param($qTypes, ...$qParams);
	$stmt->execute();
	$res_books = $stmt->get_result();
	if ($res_books) {
		while ($row = $res_books->fetch_assoc()) {
			$books[] = $row;
		}
	}
	$stmt->close();

	if (!empty($books)) {
		$bids = array_column($books, 'bid');
		$bookTagsMap = $tagManager->getTagsMapForBooks($bids);
	}
} catch (MySQLException $ex) {

}

$pgBaseParams = [];
if ($filterCid > 0) $pgBaseParams['cid'] = $filterCid;
if ($filterTid > 0) $pgBaseParams['tid'] = $filterTid;

$covers_home = "../images/covers/";
$drawer_label = "Catalogo libri";

include "library.html.php";