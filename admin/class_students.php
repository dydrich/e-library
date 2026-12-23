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
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$cid = isset($_REQUEST['cid']) ? (int) $_REQUEST['cid'] : 0;
$class = null;
$classLabel = "Studenti senza classe";
$drawer_label = "Studenti senza classe";
$students = [];
$activeClasses = [];

try {
	if ($cid > 0) {
		$stmt = $db->prepare("SELECT cid, year, section, start, active FROM rb_classes WHERE cid = ? LIMIT 1");
		$stmt->bind_param("i", $cid);
		$stmt->execute();
		$resClass = $stmt->get_result();
		$rowClass = $resClass ? $resClass->fetch_assoc() : null;
		$stmt->close();

		if ($rowClass) {
			$class = new SchoolClass($cid, $rowClass['year'], $rowClass['section'], new MySQLDataLoader($db), $rowClass['start'], $rowClass['active']);
			$classLabel = "Classe " . $rowClass['year'] . $rowClass['section'];
			$drawer_label = "Alunni " . $classLabel;
		} else {
			$cid = 0;
		}
	}

	if ($cid > 0) {
		$sStmt = $db->prepare("
			SELECT u.uid, u.firstname, u.lastname, u.username, u.active, MIN(ur.rid) AS rid
			FROM rb_users u
			INNER JOIN rb_user_roles ur ON u.uid = ur.uid
			WHERE u.class = ?
			GROUP BY u.uid, u.firstname, u.lastname, u.username, u.active
			ORDER BY u.lastname, u.firstname
		");
		$sStmt->bind_param("i", $cid);
		$sStmt->execute();
		$res_students = $sStmt->get_result();
		if ($res_students) {
			while ($row = $res_students->fetch_assoc()) {
				$students[] = $row;
			}
		}
		$sStmt->close();
	} else {
		$res_students = $db->executeQuery("
			SELECT u.uid, u.firstname, u.lastname, u.username, u.active, MIN(ur.rid) AS rid
			FROM rb_users u
			INNER JOIN rb_user_roles ur ON u.uid = ur.uid
			WHERE ur.rid = 3 AND u.class IS NULL AND u.active = 1
			GROUP BY u.uid, u.firstname, u.lastname, u.username, u.active
			ORDER BY u.lastname, u.firstname
		");
		if ($res_students) {
			while ($row = $res_students->fetch_assoc()) {
				$students[] = $row;
			}
		}
	}

	$res_classes = $db->executeQuery("SELECT cid, year, section FROM rb_classes WHERE active = 1 ORDER BY year ASC, section ASC");
	if ($res_classes) {
		while ($row = $res_classes->fetch_assoc()) {
			$activeClasses[] = $row;
		}
	}
} catch (MySQLException $ex) {

}

include "class_students.html.php";