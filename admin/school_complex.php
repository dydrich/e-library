<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/12/18
 * Time: 17.35
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$vid = isset($_GET['vid']) ? (int) $_GET['vid'] : 0;
$res = null;
$drawer_label = "Nuova sede";

if ($vid > 0) {
	$stmt = $db->prepare("SELECT vid, name, code FROM rb_venues WHERE vid = ? LIMIT 1");
	$stmt->bind_param("i", $vid);
	$stmt->execute();
	$r = $stmt->get_result();
	$res = $r ? $r->fetch_assoc() : null;
	$stmt->close();

	if ($res) {
		$drawer_label = "Modifica sede";
	} else {
		$vid = 0;
	}
}

include 'school_complex.html.php';