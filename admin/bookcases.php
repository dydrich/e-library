<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/01/19
 * Time: 19.18
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$filterRid = isset($_GET['rid']) ? (int) $_GET['rid'] : 0;
$venues = [];
$roomsList = [];
$totalBookcasesAll = 0;
$shownBookcases = 0;
$activeRoomName = '';

try {
	$res_venues = $db->executeQuery("SELECT vid, name FROM rb_venues ORDER BY name");
	if ($res_venues) {
		while ($v = $res_venues->fetch_assoc()) {
			$vid = (int) $v['vid'];
			$venues[$vid] = ['vid' => $vid, 'venue' => (string) $v['name'], 'bookcases' => []];
		}
	}

	$res_rooms = $db->executeQuery("
		SELECT r.rid, r.name, r.vid, v.name AS venue_name,
		       (SELECT COUNT(*) FROM rb_bookcases b WHERE b.room = r.rid) AS bk_count
		FROM rb_rooms r
		INNER JOIN rb_venues v ON v.vid = r.vid
		ORDER BY v.name, r.name
	");
	if ($res_rooms) {
		while ($rr = $res_rooms->fetch_assoc()) {
			$rid = (int) $rr['rid'];
			$bkCnt = (int) ($rr['bk_count'] ?? 0);
			$roomsList[$rid] = [
				'rid' => $rid,
				'name' => (string) $rr['name'],
				'vid' => (int) $rr['vid'],
				'venue' => (string) $rr['venue_name'],
				'bk_count' => $bkCnt,
			];
			$totalBookcasesAll += $bkCnt;
		}
	}

	if ($filterRid > 0 && !isset($roomsList[$filterRid])) {
		$filterRid = 0;
	}
	if ($filterRid > 0) {
		$activeRoomName = $roomsList[$filterRid]['name'];
	}

	if ($filterRid > 0) {
		$stmt = $db->prepare("
			SELECT b.*, r.vid AS vid, r.name AS room_desc,
			       (SELECT COUNT(*) FROM rb_books bk WHERE bk.bookcase = b.bid) AS count_books
			FROM rb_bookcases b
			INNER JOIN rb_rooms r ON r.rid = b.room
			WHERE b.room = ?
			ORDER BY b.bid
		");
		$stmt->bind_param("i", $filterRid);
		$stmt->execute();
		$res_bookcases = $stmt->get_result();
		if ($res_bookcases) {
			while ($row = $res_bookcases->fetch_assoc()) {
				$vid = (int) $row['vid'];
				$bid = (int) $row['bid'];
				$row['count_books'] = (int) ($row['count_books'] ?? 0);
				if (isset($venues[$vid])) {
					$venues[$vid]['bookcases'][$bid] = $row;
					$shownBookcases++;
				}
			}
		}
		$stmt->close();
	} else {
		$res_bookcases = $db->executeQuery("
			SELECT b.*, r.vid AS vid, r.name AS room_desc,
			       (SELECT COUNT(*) FROM rb_books bk WHERE bk.bookcase = b.bid) AS count_books
			FROM rb_bookcases b
			INNER JOIN rb_rooms r ON r.rid = b.room
			ORDER BY r.vid, b.room, b.bid
		");
		if ($res_bookcases) {
			while ($row = $res_bookcases->fetch_assoc()) {
				$vid = (int) $row['vid'];
				$bid = (int) $row['bid'];
				$row['count_books'] = (int) ($row['count_books'] ?? 0);
				if (isset($venues[$vid])) {
					$venues[$vid]['bookcases'][$bid] = $row;
					$shownBookcases++;
				}
			}
		}
	}
} catch (MySQLException $ex) {

}

$drawer_label = $activeRoomName !== '' ? ("Armadi — " . $activeRoomName) : "Armadi";

include 'bookcases.html.php';