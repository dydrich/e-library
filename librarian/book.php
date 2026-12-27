<?php

require_once "../lib/start.php";
require_once "../lib/Book.php";
require_once "../lib/Archive.php";
require_once "../lib/TagManager.php";
require_once "../lib/ApiManager.php";

if (defined('APP_DEBUG') && APP_DEBUG) {
	ini_set('display_errors', '1');
}

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';
\elibrary\Book::ensureSchema($db);
$bookConditions = \elibrary\Book::getConditions();

$bookId = isset($_REQUEST['book_id']) ? (int) $_REQUEST['book_id'] : 0;
$preselectRid = isset($_GET['rid']) ? (int) $_GET['rid'] : 0;
$requestId = ($bookId === 0 && isset($_GET['request_id'])) ? (int) $_GET['request_id'] : 0;
$sourceRequest = null;
if ($requestId > 0) {
	$apiManager = new \elibrary\ApiManager($db);
	$reqRow = $apiManager->getBookRequestById($requestId);
	$allowedConvertStatuses = [
		\elibrary\ApiManager::REQUEST_STATUS_PENDING,
		\elibrary\ApiManager::REQUEST_STATUS_APPROVED,
		\elibrary\ApiManager::REQUEST_STATUS_ACQUIRED,
	];
	if ($reqRow && in_array($reqRow['status'], $allowedConvertStatuses, true) && empty($reqRow['book_id'])) {
		$sourceRequest = $reqRow;
	} else {
		$requestId = 0;
	}
}

$rooms = [];
$bookcases = [];
$categories = [];
$book = null;
$current_doc = null;
$location = ['school_complex' => '', 'room' => '', 'bookcase' => '', 'shelf' => ''];

try {
	$res_rooms = $db->executeQuery("
		SELECT r.rid, r.name, v.name AS venue
		FROM rb_rooms r
		INNER JOIN rb_venues v ON r.vid = v.vid
		WHERE r.bookcases > 0
		ORDER BY v.name, r.name
	");
	if ($res_rooms) {
		while ($row = $res_rooms->fetch_assoc()) {
			$rooms[] = $row;
		}
	}

	$res_categories = $db->executeQuery("SELECT cid, category, code FROM rb_categories ORDER BY category");
	if ($res_categories) {
		while ($row = $res_categories->fetch_assoc()) {
			$categories[] = $row;
		}
	}

	if ($bookId > 0) {
		$archive = \elibrary\Archive::getInstance(new MySQLDataLoader($db));
		$loaded = $archive->getBookFromId($bookId);
		if ($loaded) {
			$book = $loaded;
			$location = $book->getLocation();
			$current_doc = $book;
		} else {
			$bookId = 0;
		}
	}

	if ($book === null) {
		$book = new \elibrary\Book(0, null, null, null, null, null, null, [], new MySQLDataLoader($db), null);
	}

	$activeRoomId = (int) ($location['room'] ?: $preselectRid);
	if ($activeRoomId > 0) {
		$bcStmt = $db->prepare("SELECT bid, room, description, shelves FROM rb_bookcases WHERE room = ? ORDER BY bid");
		$bcStmt->bind_param("i", $activeRoomId);
		$bcStmt->execute();
		$res_bookcases = $bcStmt->get_result();
		if ($res_bookcases) {
			while ($row = $res_bookcases->fetch_assoc()) {
				$bookcases[] = $row;
			}
		}
		$bcStmt->close();
	} else {
		$res_bookcases = $db->executeQuery("SELECT bid, room, description, shelves FROM rb_bookcases ORDER BY room, bid");
		if ($res_bookcases) {
			while ($row = $res_bookcases->fetch_assoc()) {
				$bookcases[] = $row;
			}
		}
	}
} catch (MySQLException $ex) {

}

$shelfmark = '';
if ($current_doc) {
	try {
		$smStmt = $db->prepare("
			SELECT v.code AS venue_code, r.code AS room_code, bc.code AS bookcase_code, b.shelf
			FROM rb_books b
			LEFT JOIN rb_rooms r ON r.rid = b.room
			LEFT JOIN rb_venues v ON v.vid = r.vid
			LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
			WHERE b.bid = ?
			LIMIT 1
		");
		$smStmt->bind_param("i", $bookId);
		$smStmt->execute();
		$smRes = $smStmt->get_result();
		if ($smRes && ($smRow = $smRes->fetch_assoc())) {
			$shelfmark = \elibrary\Archive::formatShelfmark(
				$smRow['venue_code'] ?? '',
				$smRow['room_code'] ?? '',
				$smRow['bookcase_code'] ?? '',
				(int) ($smRow['shelf'] ?? 0)
			);
		}
		$smStmt->close();
	} catch (MySQLException $ex) {

	}
}

$tagManager = new \elibrary\TagManager($db);
$allTags = $tagManager->getAllTagsWithCounts();
$bookTagIds = [];
if ($bookId > 0 && $current_doc) {
	foreach ($tagManager->getTagsForBook($bookId) as $t) {
		$bookTagIds[] = (int) $t['tid'];
	}
}

$bookCopies = [];
if ($bookId > 0 && $current_doc) {
	$bookCopies = \elibrary\Book::getCopiesByBookId($db, $bookId);
}

$drawer_label = ($bookId > 0 && $current_doc) ? "Modifica libro" : "Nuovo libro";
$covers_home = "../images/covers/";

include "book.html.php";
