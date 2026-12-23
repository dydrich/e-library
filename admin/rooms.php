<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/12/18
 * Time: 18.07
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$filterVid = isset($_GET['vid']) ? (int) $_GET['vid'] : 0;
$venues = [];
$rooms = [];
$totalRoomsAll = 0;

try {
	$res_venues = $db->executeQuery("
		SELECT v.vid, v.name,
		       (SELECT COUNT(*) FROM rb_rooms r WHERE r.vid = v.vid) AS rooms_count
		FROM rb_venues v
		ORDER BY v.name
	");
	if ($res_venues) {
		while ($v = $res_venues->fetch_assoc()) {
			$vid = (int) $v['vid'];
			$cnt = (int) ($v['rooms_count'] ?? 0);
			$venues[$vid] = ['vid' => $vid, 'venue' => (string) $v['name'], 'rooms_count' => $cnt];
			$totalRoomsAll += $cnt;
		}
	}

	if ($filterVid > 0 && !isset($venues[$filterVid])) {
		$filterVid = 0;
	}

	if ($filterVid > 0) {
		$stmt = $db->prepare("
			SELECT r.rid, r.name, r.code, r.vid,
			       (SELECT COUNT(*) FROM rb_bookcases b WHERE b.room = r.rid) AS bookcases_count
			FROM rb_rooms r
			WHERE r.vid = ?
			ORDER BY r.name
		");
		$stmt->bind_param("i", $filterVid);
		$stmt->execute();
		$res_rooms = $stmt->get_result();
		if ($res_rooms) {
			while ($r = $res_rooms->fetch_assoc()) {
				$rid = (int) $r['rid'];
				$vid = (int) $r['vid'];
				$rooms[$rid] = [
					'rid' => $rid,
					'room' => (string) $r['name'],
					'code' => (string) ($r['code'] ?? ''),
					'vid' => $vid,
					'venue' => $venues[$vid]['venue'] ?? '',
					'bookcases' => (int) ($r['bookcases_count'] ?? 0),
				];
			}
		}
		$stmt->close();
	} else {
		$res_rooms = $db->executeQuery("
			SELECT r.rid, r.name, r.code, r.vid,
			       (SELECT COUNT(*) FROM rb_bookcases b WHERE b.room = r.rid) AS bookcases_count
			FROM rb_rooms r
			ORDER BY r.vid, r.name
		");
		if ($res_rooms) {
			while ($r = $res_rooms->fetch_assoc()) {
				$rid = (int) $r['rid'];
				$vid = (int) $r['vid'];
				$rooms[$rid] = [
					'rid' => $rid,
					'room' => (string) $r['name'],
					'code' => (string) ($r['code'] ?? ''),
					'vid' => $vid,
					'venue' => $venues[$vid]['venue'] ?? '',
					'bookcases' => (int) ($r['bookcases_count'] ?? 0),
				];
			}
		}
	}
} catch (MySQLException $ex) {

}

$drawer_label = "Locali libreria";
if ($filterVid > 0 && isset($venues[$filterVid])) {
	$drawer_label = "Locali — " . $venues[$filterVid]['venue'];
}

include "rooms.html.php";