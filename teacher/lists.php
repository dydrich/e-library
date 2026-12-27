<?php
require_once "_bootstrap.php";
require_once "../lib/LoanManager.php";
require_once "../lib/ReadingListManager.php";

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();

$listManager = new \elibrary\ReadingListManager($db);
$listManager->ensureSchema();

$lists = $listManager->getUserLists($teacherUid);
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

$classes = [];
try {
	$clsRes = $db->executeQuery("SELECT cid, year, section FROM rb_classes WHERE active = 1 ORDER BY year, section");
	if ($clsRes) {
		while ($c = $clsRes->fetch_assoc()) {
			$code = trim((string) ($c['year'] ?? '') . (string) ($c['section'] ?? ''));
			if ($code !== '') {
				$classes[] = ['cid' => (int) $c['cid'], 'code' => $code];
			}
		}
	}
} catch (Throwable $ex) {
}

$books = $selectedList ? $listManager->getListBooks($teacherUid, $selectedListId) : [];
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
$drawer_label = "Liste di lettura";

include "lists.html.php";
