<?php
require_once "_bootstrap.php";
require_once "../lib/ApiManager.php";

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

$statusLabels = \elibrary\ApiManager::getBookRequestStatuses();
$classRequests = $apiManager->listBookRequestsByClass($managedCid, 100);
$classmates = [];
$actorUid = (int) $user->getUid();

try {
	$stmt = $db->prepare("
		SELECT uid, firstname, lastname
		FROM rb_users
		WHERE class = ? AND active = 1
		ORDER BY lastname ASC, firstname ASC
	");
	$stmt->bind_param("i", $managedCid);
	$stmt->execute();
	$res = $stmt->get_result();
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$classmates[] = $row;
		}
	}
	$stmt->close();
} catch (\Throwable $e) {

}

$drawer_label = "Richieste acquisto";

include "book_requests.html.php";
