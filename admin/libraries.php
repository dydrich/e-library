<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/12/18
 * Time: 17.07
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$count_venues = 0;
$count_rooms = 0;
$count_bookcases = 0;
$venues = [];
$colors = ['#0288d1', '#00796b', '#c62828', '#8e24aa', '#303f9f'];

try {
	$count_venues = (int) $db->executeCount('SELECT COUNT(*) FROM rb_venues');
	$count_rooms = (int) $db->executeCount('SELECT COUNT(*) FROM rb_rooms');
	$count_bookcases = (int) $db->executeCount('SELECT COUNT(*) FROM rb_bookcases');

	$res_venues = $db->executeQuery("
		SELECT v.vid, v.name, v.code,
		       (SELECT COUNT(*) FROM rb_rooms r WHERE r.vid = v.vid) AS rooms_count,
		       (SELECT COUNT(*) FROM rb_bookcases b INNER JOIN rb_rooms r2 ON r2.rid = b.room WHERE r2.vid = v.vid) AS bookcases_count
		FROM rb_venues v
		ORDER BY v.name
	");
	if ($res_venues) {
		$k = 0;
		while ($row = $res_venues->fetch_assoc()) {
			$vid = (int) $row['vid'];
			$venues[$vid] = [
				'vid' => $vid,
				'venue' => (string) $row['name'],
				'code' => (string) ($row['code'] ?? ''),
				'rooms' => (int) ($row['rooms_count'] ?? 0),
				'bookcases' => (int) ($row['bookcases_count'] ?? 0),
				'color' => $colors[$k % count($colors)],
			];
			$k++;
		}
	}
} catch (MySQLException $ex) {

}

$_SESSION['venues'] = $venues;

$drawer_label = "Librerie";

include "libraries.html.php";