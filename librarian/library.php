<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 25/12/18
 * Time: 10.51
 */
require_once "../lib/start.php";
require_once "../lib/Archive.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$filterCid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$books = [];
$categories = [];
$totalBooksAll = 0;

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
		$res_books = $stmt->get_result();
		if ($res_books) {
			while ($row = $res_books->fetch_assoc()) {
				$books[] = $row;
			}
		}
		$stmt->close();
	} else {
		$res_books = $db->executeQuery($baseSql . $groupBy);
		if ($res_books) {
			while ($row = $res_books->fetch_assoc()) {
				$books[] = $row;
			}
		}
	}
} catch (MySQLException $ex) {

}

$covers_home = "../images/covers/";
$drawer_label = "Catalogo libri";

include "library.html.php";