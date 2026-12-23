<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 12/10/17
 * Time: 18.45
 */
require_once "../lib/start.php";
require_once '../lib/User.php';

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';
$reqUid = (int) ($_REQUEST['uid'] ?? 0);
$_user = null;

if ($reqUid === 0) {
	$drawer_label = 'Nuovo utente';
}
else {
	$drawer_label = "Modifica utente";
	$uStmt = $db->prepare("SELECT * FROM rb_users WHERE uid = ? LIMIT 1");
	$uStmt->bind_param("i", $reqUid);
	$uStmt->execute();
	$uRes = $uStmt->get_result();
	$us = $uRes ? $uRes->fetch_assoc() : null;
	$uStmt->close();

	if ($us) {
		$rStmt = $db->prepare("SELECT rid FROM rb_user_roles WHERE uid = ?");
		$rStmt->bind_param("i", $reqUid);
		$rStmt->execute();
		$rRes = $rStmt->get_result();
		$roles = [];
		while ($rRes && ($r = $rRes->fetch_assoc())) {
			$roles[] = (int) $r['rid'];
		}
		$rStmt->close();

		$_user = new User($reqUid, $us['firstname'], $us['lastname'], $us['username'], null, $roles, new MySQLDataLoader($db));
	}
}

$res_roles = $db->executeQuery("SELECT * FROM rb_roles ORDER BY rid");
$allRoles = [];
while ($res_roles && ($r = $res_roles->fetch_assoc())) {
	$allRoles[] = $r;
}

include "user.html.php";