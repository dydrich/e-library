<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 29/10/17
 * Time: 10.13
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$activeFilter = 'all';
$whereClause = '';
if (isset($_GET['active'])) {
	if ((string) $_GET['active'] === '1') {
		$activeFilter = 'active';
		$whereClause = 'WHERE c.active = 1';
	} else if ((string) $_GET['active'] === '0') {
		$activeFilter = 'inactive';
		$whereClause = 'WHERE c.active = 0';
	}
}

$countAll = 0;
$countActive = 0;
$countInactive = 0;
$noclassStudents = 0;
$classes = [];

try {
	$countAll = (int) $db->executeCount("SELECT COUNT(*) FROM rb_classes");
	$countActive = (int) $db->executeCount("SELECT COUNT(*) FROM rb_classes WHERE active = 1");
	$countInactive = max(0, $countAll - $countActive);

	$noclassStudents = (int) $db->executeCount("
		SELECT COUNT(DISTINCT u.uid)
		FROM rb_users u
		INNER JOIN rb_user_roles ur ON u.uid = ur.uid
		WHERE ur.rid = 3 AND u.class IS NULL AND u.active = 1
	");

	$res_classes = $db->executeQuery("
		SELECT c.*, y.year AS start_year_label,
		       (SELECT COUNT(*) FROM rb_users u WHERE u.class = c.cid) AS student_count
		FROM rb_classes c
		LEFT JOIN rb_years y ON y._id = c.start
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