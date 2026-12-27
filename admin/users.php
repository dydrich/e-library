<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 11/10/17
 * Time: 22.12
 */
require_once "../lib/start.php";
require_once "../lib/User.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$activeFilter = 'all';
$whereSql = " WHERE uid != 1";
if (isset($_GET['active'])) {
	$activeFlag = (int) $_GET['active'];
	if ($activeFlag === 1) {
		$activeFilter = 'active';
		$whereSql = " WHERE active = 1 AND uid != 1";
	}
	else if ($activeFlag === 0) {
		$activeFilter = 'inactive';
		$whereSql = " WHERE active = 0 AND uid != 1";
	}
}

$users = [];
$countAll = 0;
$countActive = 0;
$countInactive = 0;

try {
	$countAll = (int) $db->executeCount("SELECT COUNT(*) FROM rb_users WHERE uid != 1");
	$countActive = (int) $db->executeCount("SELECT COUNT(*) FROM rb_users WHERE active = 1 AND uid != 1");
	$countInactive = (int) $db->executeCount("SELECT COUNT(*) FROM rb_users WHERE active = 0 AND uid != 1");

	$r_users = $db->executeQuery("SELECT * FROM rb_users {$whereSql} ORDER BY lastname, firstname");
	if ($r_users && $r_users->num_rows > 0) {
		$roleStmt = $db->prepare("SELECT rid FROM rb_user_roles WHERE uid = ?");
		while ($row = $r_users->fetch_assoc()) {
			$uid = (int) $row['uid'];
			$roleStmt->bind_param("i", $uid);
			$roleStmt->execute();
			$rs = $roleStmt->get_result();

			$roleIds = [];
			while ($rs && ($r = $rs->fetch_assoc())) {
				$roleIds[] = (int) $r['rid'];
			}

			// Determine primary display role (Admin > Librarian > Teacher > Student)
			if (in_array(User::$ADMIN, $roleIds, true)) {
				$row['role'] = User::$ADMIN;
			}
			else if (in_array(User::$LIBRARIAN, $roleIds, true)) {
				$row['role'] = User::$LIBRARIAN;
			}
			else if (in_array(User::$TEACHER, $roleIds, true)) {
				$row['role'] = User::$TEACHER;
			}
			else {
				$row['role'] = User::$STUDENT;
			}
			$row['roles'] = $roleIds;
			$users[] = $row;
		}
		$roleStmt->close();
	}
} catch (MySQLException $ex) {
	$ex->redirect();
}

require_once "../lib/TwoFactorManager.php";
$tfaEnabledMap = [];
if (!empty($users)) {
	try {
		$tfaMgr = new \elibrary\TwoFactorManager($db);
		$tfaEnabledMap = $tfaMgr->getEnabledMapForUsers(array_column($users, 'uid'));
	} catch (Throwable $ex) {
	}
}

$drawer_label = "Utenti";

include "users.html.php";