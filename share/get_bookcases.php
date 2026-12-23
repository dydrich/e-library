<?php

require_once "../lib/start.php";

check_session(AJAX_CALL);

header("Content-type: application/json");

$room = isset($_REQUEST['room']) ? (int) $_REQUEST['room'] : 0;
$bookcases = [];

if ($room > 0) {
	$stmt = $db->prepare("SELECT bid, room, description, code, shelves FROM rb_bookcases WHERE room = ? ORDER BY bid");
	$stmt->bind_param("i", $room);
	$stmt->execute();
	$res_bookcases = $stmt->get_result();
	if ($res_bookcases) {
		while ($row = $res_bookcases->fetch_assoc()) {
			$bookcases[(int) $row['bid']] = $row;
		}
	}
	$stmt->close();
}

echo json_encode(['status' => 'ok', 'bookcases' => $bookcases]);
exit;
