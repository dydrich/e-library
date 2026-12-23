<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 29/10/17
 * Time: 10.14
 */
require_once "../lib/start.php";
require_once "../lib/SchoolClass.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$cid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$class = null;
$drawer_label = "Nuova classe";

if ($cid > 0) {
	$stmt = $db->prepare("SELECT cid, year, section, start, active FROM rb_classes WHERE cid = ? LIMIT 1");
	$stmt->bind_param("i", $cid);
	$stmt->execute();
	$resQuery = $stmt->get_result();
	$res = $resQuery ? $resQuery->fetch_assoc() : null;
	$stmt->close();

	if ($res) {
		$drawer_label = "Modifica classe " . $res['year'] . $res['section'];
		$class = new SchoolClass($cid, $res['year'], $res['section'], new MySQLDataLoader($db), $res['start'], $res['active']);
	} else {
		$cid = 0;
	}
}

$years = [];
$res_years = $db->executeQuery("SELECT _id, year, current_year FROM rb_years ORDER BY _id DESC");
if ($res_years) {
	while ($row = $res_years->fetch_assoc()) {
		$years[] = $row;
	}
}

$sections = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
$levels = [1, 2, 3];

include "class.html.php";