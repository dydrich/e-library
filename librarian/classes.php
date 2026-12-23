<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 29/10/17
 * Time: 10.13
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$activeFilter = 'active';
$whereClause = 'WHERE c.active = 1';
if (isset($_GET['active'])) {
	if ((string) $_GET['active'] === 'all') {
		$activeFilter = 'all';
		$whereClause = '';
	} else if ((string) $_GET['active'] === '0') {
		$activeFilter = 'inactive';
		$whereClause = 'WHERE c.active = 0';
	} else {
		$activeFilter = 'active';
		$whereClause = 'WHERE c.active = 1';
	}
}

$countAll = 0;
$countActive = 0;
$countInactive = 0;
$classes = [];

try {
	$countAll = (int) $db->executeCount("SELECT COUNT(*) FROM rb_classes");
	$countActive = (int) $db->executeCount("SELECT COUNT(*) FROM rb_classes WHERE active = 1");
	$countInactive = max(0, $countAll - $countActive);

	$res_classes = $db->executeQuery("
		SELECT c.cid, c.year, c.section, c.active, c.charged,
		       y.year AS start_year_label,
		       u.firstname AS charged_first, u.lastname AS charged_last,
		       (SELECT COUNT(*) FROM rb_users st WHERE st.class = c.cid) AS student_count
		FROM rb_classes c
		LEFT JOIN rb_years y ON y._id = c.start
		LEFT JOIN rb_users u ON u.uid = c.charged
		{$whereClause}
		ORDER BY c.active DESC, c.year ASC, c.section ASC
	");
	if ($res_classes) {
		while ($row = $res_classes->fetch_assoc()) {
			$classes[] = $row;
		}
	}
} catch (MySQLException $ex) {

}

$drawer_label = "Classi";

include "classes.html.php";