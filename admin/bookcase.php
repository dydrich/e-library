<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 09/02/19
 * Time: 10.00
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$bid = isset($_GET['bid']) ? (int) $_GET['bid'] : 0;
$preselectRid = isset($_GET['rid']) ? (int) $_GET['rid'] : 0;
$bookcase = null;
$progressive = 1;
$drawer_label = "Nuovo armadio";

if ($bid > 0) {
	$stmt = $db->prepare("SELECT bid, room, description, code, shelves FROM rb_bookcases WHERE bid = ? LIMIT 1");
	$stmt->bind_param("i", $bid);
	$stmt->execute();
	$res_bookcase = $stmt->get_result();
	$bookcase = $res_bookcase ? $res_bookcase->fetch_assoc() : null;
	$stmt->close();

	if ($bookcase) {
		$drawer_label = "Modifica armadio";
		$progressive = $bid;
	} else {
		$bid = 0;
	}
}

if ($bid === 0) {
	try {
		$progressive = (int) $db->executeCount("SELECT COALESCE(MAX(bid), 0) FROM rb_bookcases") + 1;
	} catch (MySQLException $ex) {
		$progressive = 1;
	}
}

$rooms = [];
try {
	$res_rooms = $db->executeQuery("
		SELECT r.rid, r.name, v.name AS venue
		FROM rb_rooms r
		INNER JOIN rb_venues v ON r.vid = v.vid
		ORDER BY v.name, r.name
	");
	if ($res_rooms) {
		while ($row = $res_rooms->fetch_assoc()) {
			$rooms[] = $row;
		}
	}
} catch (MySQLException $ex) {

}

include 'bookcase.html.php';