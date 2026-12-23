<?php
/**
 * Created by VSCode.
 * User: riccardo
 * Date: 08/10/23
 * Time: 09:45
 */

require_once "lib/start.php";
require_once "lib/load_env.php";
require_once "lib/Mobile_Detect.php";

if (isset($_SESSION['__user__'])) {
	header("Location: welcome.php");
	exit;
}

if (defined('APP_DEBUG') && APP_DEBUG) {
	ini_set('display_errors', '1');
}

$drawer_label = "Richiedi l'accesso al servizio";
$detect = new Mobile_Detect;

$r_users = $db->executeQuery("
	SELECT u.uid, u.username, u.firstname, u.lastname, c.year AS class_year, c.section AS class_section
	FROM rb_users u
	INNER JOIN rb_user_roles ur ON u.uid = ur.uid
	LEFT JOIN rb_classes c ON c.cid = u.class
	WHERE ur.rid = 3 AND u.active = 0
	ORDER BY u.lastname, u.firstname
");

$students = [];
if ($r_users) {
	while ($row = $r_users->fetch_assoc()) {
		$students[] = $row;
	}
}

include "request_login.html.php";