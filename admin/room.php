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
$drawer_label = "<a href='rooms.php' style='font-size: 1em'>Locali librerie</a> :: ";
if ($_GET['rid'] == 0) {
	$drawer_label .= "Nuovo locale";
	$res = null;
}
else {
	$drawer_label .= "Modifica locale";
	$r = $db->executeQuery("SELECT * FROM rb_rooms WHERE rid = ".$_GET['rid']);
	$res = $r->fetch_assoc();
}

$res_venues = $db->executeQuery("SELECT * FROM rb_venues ORDER BY name");

include "room.html.php";