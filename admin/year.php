<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 24/10/17
 * Time: 7.16
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';
$yearId = (int) ($_GET['_id'] ?? 0);
$year = null;

if ($yearId === 0) {
	$drawer_label = "Nuovo anno";
}
else {
	$drawer_label = "Modifica anno";
	$stmt = $db->prepare("SELECT * FROM rb_years WHERE `_id` = ? LIMIT 1");
	$stmt->bind_param("i", $yearId);
	$stmt->execute();
	$res = $stmt->get_result();
	$year = $res ? $res->fetch_assoc() : null;
	$stmt->close();
}

include "year.html.php";