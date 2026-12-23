<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 09/12/18
 * Time: 20.01
 */
require_once "../lib/start.php";
require_once "../lib/SchoolClass.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$cid = isset($_REQUEST['cid']) ? (int) $_REQUEST['cid'] : 0;
$classRow = null;
$classLabel = "Classe non trovata";
$chargedUid = 0;
$students = [];

try {
	if ($cid > 0) {
		$cStmt = $db->prepare("SELECT cid, year, section, start, active, charged FROM rb_classes WHERE cid = ? LIMIT 1");
		$cStmt->bind_param("i", $cid);
		$cStmt->execute();
		$cRes = $cStmt->get_result();
		$classRow = $cRes ? $cRes->fetch_assoc() : null;
		$cStmt->close();

		if ($classRow) {
			$classLabel = "Classe " . trim((string) $classRow['year'] . (string) $classRow['section']);
			$chargedUid = (int) ($classRow['charged'] ?? 0);

			$sStmt = $db->prepare("
				SELECT u.uid, u.firstname, u.lastname, u.username, u.active, MIN(ur.rid) AS rid
				FROM rb_users u
				INNER JOIN rb_user_roles ur ON u.uid = ur.uid
				WHERE u.class = ?
				GROUP BY u.uid, u.firstname, u.lastname, u.username, u.active
				ORDER BY u.lastname ASC, u.firstname ASC
			");
			$sStmt->bind_param("i", $cid);
			$sStmt->execute();
			$sRes = $sStmt->get_result();
			if ($sRes) {
				while ($row = $sRes->fetch_assoc()) {
					$students[] = $row;
				}
			}
			$sStmt->close();
		} else {
			$cid = 0;
		}
	}
} catch (MySQLException $ex) {

}

$drawer_label = "Alunni " . $classLabel;

include "class_students.html.php";