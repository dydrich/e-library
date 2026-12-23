<?php
/**
 * Created by VSCode.
 * User: riccardo
 * Date: 08/08/23
 * Time: 11.58
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$categories = [];
$totalBooksTagged = 0;

try {
	$res = $db->executeQuery("
		SELECT c.cid, c.category, c.code, COUNT(cb._id) AS books
		FROM rb_categories c
		LEFT JOIN rb_categories_book cb ON c.cid = cb.cid
		GROUP BY c.cid, c.category, c.code
		ORDER BY c.category ASC
	");
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$row['cid'] = (int) $row['cid'];
			$row['books'] = (int) ($row['books'] ?? 0);
			$totalBooksTagged += $row['books'];
			$categories[] = $row;
		}
	}
} catch (MySQLException $ex) {

}

$drawer_label = "Categorie libri";

include "categories.html.php";