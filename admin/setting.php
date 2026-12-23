<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 29/10/17
 * Time: 11.20
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$sid = isset($_GET['sid']) ? (int) $_GET['sid'] : 0;
$setting = null;
$drawer_label = "Nuova variabile";

if ($sid > 0) {
	$stmt = $db->prepare("SELECT id, var, value FROM rb_settings WHERE id = ? LIMIT 1");
	$stmt->bind_param("i", $sid);
	$stmt->execute();
	$res = $stmt->get_result();
	$setting = $res ? $res->fetch_assoc() : null;
	$stmt->close();

	if ($setting) {
		$drawer_label = "Modifica variabile";
	} else {
		$sid = 0;
	}
}

include "setting.html.php";