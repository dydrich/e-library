<?php

require_once "../lib/start.php";
require_once "../lib/Book.php";
require_once "../lib/Archive.php";
require_once "../lib/TagManager.php";
require_once "../lib/ApiManager.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

$action = $_POST['action'] ?? ($_REQUEST['action'] ?? null);
$room = $bookcase = $shelf = $author = $title = $publisher = null;
$book_id = (int) ($_POST['book_id'] ?? ($_REQUEST['book_id'] ?? 0));
$request_id = (int) ($_POST['request_id'] ?? 0);
if ($action == ACTION_INSERT || $action == ACTION_UPDATE) {
	$title = trim((string) ($_POST['title'] ?? ''));
	$author = trim((string) ($_POST['author'] ?? ''));
	$publisher = trim((string) ($_POST['publisher'] ?? ''));
	$bookcase = (int) ($_POST['bookcase'] ?? 0);
	$room = (int) ($_POST['room'] ?? 0);
	$school_complex = (int) $db->executeCount("SELECT vid FROM rb_rooms WHERE rid = {$room}");
	$shelf = (int) ($_POST['shelf'] ?? 0);
	$location = ['school_complex' => $school_complex, 'room' => $room, 'bookcase' => $bookcase, 'shelf' => $shelf];
	$code = trim((string) ($_POST['code'] ?? ''));
	$cover = basename(trim((string) ($_POST['server_file'] ?? '')));
	$category = (int) ($_POST['category'] ?? 0);
	$pages = (isset($_POST['pages']) && trim((string) $_POST['pages']) !== '' && (int) $_POST['pages'] > 0) ? (int) $_POST['pages'] : null;
	$book = new \elibrary\Book($book_id, $title, $author, $publisher, $category, $cover, $pages, $location, new MySQLDataLoader($db), $code);
	$book->setIsbn($_POST['isbn'] ?? null);
	$book->setPublicationYear($_POST['publication_year'] ?? null);
	$book->setLanguage($_POST['language'] ?? null);
	$book->setSynopsis($_POST['synopsis'] ?? null);
	$book->setCondition($_POST['book_condition'] ?? 'good');
}
else if ($action == ACTION_DELETE) {
	$book = new \elibrary\Book($book_id, null, null, null, null, null, null, [], new MySQLDataLoader($db), null);
}

header("Content-type: application/json");
$response = array("status" => "ok", "message" => "Operazione completata");
$msg = "Operazione completata";

switch ($action) {
	case ACTION_INSERT:
		try {
			$begin = $db->executeUpdate("BEGIN");
			$book->insert();
			$tagManager = new \elibrary\TagManager($db);
			$selectedTags = isset($_POST['tags']) && is_array($_POST['tags']) ? $_POST['tags'] : [];
			$tagManager->setBookTags((int) $book->getBookID(), $selectedTags);
			$commit = $db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$response['code'] = $book->getCode();
		$response['book_id'] = (int) $book->getBookID();
		$msg = "Libro inserito (" . $book->getCode() . ")";
		if ($request_id > 0) {
			$apiManager = new \elibrary\ApiManager($db);
			$reqUpdate = $apiManager->updateBookRequestStatus(
				$request_id,
				\elibrary\ApiManager::REQUEST_STATUS_ACQUIRED,
				(int) $user->getUid(),
				(int) $book->getBookID()
			);
			if (!empty($reqUpdate['ok'])) {
				$response['request_acquired'] = true;
				$msg .= " · Richiesta #" . $request_id . " segnata come acquisita";
			}
		}
		break;
	case ACTION_DELETE:
		try {
			$begin = $db->executeUpdate("BEGIN");
			$book->delete();
			$commit = $db->executeUpdate("COMMIT");
		} catch (RuntimeException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "ko";
			$response['message'] = $ex->getMessage();
			echo json_encode($response);
			exit;
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$msg = "Libro eliminato";
		break;
	case ACTION_UPDATE:
		try {
			$begin = $db->executeUpdate("BEGIN");
			$book->update();
			$tagManager = new \elibrary\TagManager($db);
			$selectedTags = isset($_POST['tags']) && is_array($_POST['tags']) ? $_POST['tags'] : [];
			$tagManager->setBookTags((int) $book->getBookID(), $selectedTags);
			$commit = $db->executeUpdate("COMMIT");
		} catch (MySQLException $ex) {
			$db->executeUpdate("ROLLBACK");
			$response['status'] = "kosql";
			$response['message'] = "Operazione non completata a causa di un errore";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		$msg = "Libro aggiornato";
		break;
	case ACTION_UNLOAD_FILE:
		$file = basename((string) ($_POST['server_file'] ?? ''));
		$baseDir = realpath(($_SESSION['__config__']['document_root'] ?? dirname(__DIR__)) . "/images/covers");
		$targetPath = ($baseDir !== false && $file !== '' && $file !== '.' && $file !== '..') ? realpath($baseDir . DIRECTORY_SEPARATOR . $file) : false;
		try {
			if ($targetPath !== false && $baseDir !== false && strpos($targetPath, $baseDir . DIRECTORY_SEPARATOR) === 0 && is_file($targetPath)) {
				unlink($targetPath);
				$msg = "File rimosso";
			}
			else {
				$response['status'] = "kofile";
				$response['message'] = "File non trovato";
				echo json_encode($response);
				exit;
			}
		} catch (Exception $ex) {
			$response['status'] = "ko";
			$response['message'] = "Operazione non completata";
			if (APP_DEBUG) {
				$response['dbg_message'] = $ex->getMessage();
			}
			echo json_encode($response);
			exit;
		}
		break;
	case ACTION_GET_BOOK_CODE:
		$id = (int) ($_REQUEST['book_id'] ?? 0);
		$archive = \elibrary\Archive::getInstance(new MySQLDataLoader($db));
		if ($id > 0) {
			$existing = trim((string) $db->executeCount("SELECT inventory FROM rb_books WHERE bid = {$id}"));
			$code = $existing !== '' ? $existing : $archive->getBookCode($id);
		} else {
			$code = $archive->getBookCode(0);
		}
		$response['code'] = $code;
		$msg = "";
		break;
	case 'duplicate_copy':
		$sourceBid = (int) ($_POST['book_id'] ?? 0);
		$copyCount = max(1, min(20, (int) ($_POST['copies_count'] ?? 1)));
		$overrides = [
			'room' => (int) ($_POST['room'] ?? 0),
			'bookcase' => (int) ($_POST['bookcase'] ?? 0),
			'shelf' => (int) ($_POST['shelf'] ?? 0),
			'book_condition' => trim((string) ($_POST['book_condition'] ?? '')),
		];
		$dupRes = \elibrary\Book::duplicateAsCopy($db, $sourceBid, $copyCount, $overrides);
		$response['status'] = !empty($dupRes['ok']) ? 'ok' : 'ko';
		$msg = (string) ($dupRes['message'] ?? 'Operazione completata');
		if (!empty($dupRes['copies'])) {
			$response['copies'] = $dupRes['copies'];
		}
		if (!empty($dupRes['work_id'])) {
			$response['work_id'] = (int) $dupRes['work_id'];
		}
		break;
}

$response['message'] = $msg;
echo json_encode($response);
exit;