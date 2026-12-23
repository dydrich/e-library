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
		SELECT c.*,
		       y.year AS start_year_label,
		       (SELECT COUNT(*) FROM rb_users st WHERE st.class = c.cid) AS student_count
		FROM rb_classes c
		LEFT JOIN rb_years y ON y._id = c.start
		{$whereClause}
		ORDER BY c.active DESC, c.year ASC, c.section ASC
	");
	if ($res_classes) {
		$chargedIds = [];
		while ($row = $res_classes->fetch_assoc()) {
			$row['charged_first'] = '';
			$row['charged_last'] = '';
			$chargedUid = isset($row['charged']) ? (int) $row['charged'] : 0;
			if ($chargedUid > 0) {
				$chargedIds[$chargedUid] = $chargedUid;
			}
			$classes[] = $row;
		}

		if (count($chargedIds) > 0) {
			$chargedNames = [];
			$uStmt = $db->prepare("SELECT firstname, lastname FROM rb_users WHERE uid = ? LIMIT 1");
			foreach ($chargedIds as $uid) {
				$uStmt->bind_param("i", $uid);
				$uStmt->execute();
				$uRes = $uStmt->get_result();
				if ($uRes && ($uRow = $uRes->fetch_assoc())) {
					$chargedNames[$uid] = $uRow;
				}
			}
			$uStmt->close();

			foreach ($classes as &$cls) {
				$cUid = isset($cls['charged']) ? (int) $cls['charged'] : 0;
				if ($cUid > 0 && isset($chargedNames[$cUid])) {
					$cls['charged_first'] = (string) ($chargedNames[$cUid]['firstname'] ?? '');
					$cls['charged_last'] = (string) ($chargedNames[$cUid]['lastname'] ?? '');
				}
			}
			unset($cls);
		}
	}
} catch (MySQLException $ex) {

}

$drawer_label = "Classi";

include "classes.html.php";