<?php
require_once "_bootstrap.php";
require_once "../lib/ReadingListManager.php";

$listManager = new \elibrary\ReadingListManager($db);
$listManager->ensureSchema();

$lists = $listManager->getUserLists($studentUid);
$selectedListId = isset($_GET['list_id']) ? (int) $_GET['list_id'] : 0;
$selectedList = null;

foreach ($lists as $l) {
	if ((int) $l['id'] === $selectedListId) {
		$selectedList = $l;
		break;
	}
}
if ($selectedList === null && !empty($lists)) {
	$selectedList = $lists[0];
	$selectedListId = (int) $selectedList['id'];
}

$books = $selectedList ? $listManager->getListBooks($studentUid, $selectedListId) : [];
$availability = [];
$isbnMatches = [];
if (!empty($books)) {
	$bids = array_values(array_filter(array_map('intval', array_column($books, 'bid')), fn($id) => $id > 0));
	if (!empty($bids)) {
		$availability = $loanManager->getBookAvailabilityByIds($bids, false);
	}
	$isbnMatches = $listManager->findCatalogMatchesByIsbn($books);
}

$covers_home = "../images/covers/";
$drawer_label = "Preferiti e liste";

include "lists.html.php";
