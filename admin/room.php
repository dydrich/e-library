<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/12/18
 * Time: 18.21
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$rid = isset($_GET['rid']) ? (int) $_GET['rid'] : 0;
$preselectVid = isset($_GET['vid']) ? (int) $_GET['vid'] : 0;
$res = null;
$drawer_label = "Nuovo locale";

if ($rid > 0) {
	$stmt = $db->prepare("SELECT rid, name, code, vid FROM rb_rooms WHERE rid = ? LIMIT 1");
	$stmt->bind_param("i", $rid);
	$stmt->execute();
	$r = $stmt->get_result();
	$res = $r ? $r->fetch_assoc() : null;
	$stmt->close();

	if ($res) {
		$drawer_label = "Modifica locale";
	} else {
		$rid = 0;
	}
}

$venues = [];
$res_venues = $db->executeQuery("SELECT vid, name FROM rb_venues ORDER BY name");
if ($res_venues) {
	while ($row = $res_venues->fetch_assoc()) {
		$venues[] = $row;
	}
}

include "room.html.php";