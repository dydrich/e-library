<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 26/12/18
 * Time: 10.12
 */

namespace elibrary;


class Book
{
	private $bookID;
	private $workId;
	private $title;
	private $author;
	private $publisher;
	private $pages;
	private $isbn;
	private $publicationYear;
	private $language;
	private $synopsis;
	private $condition = 'good';
	private $category;
	private $available;
	private $loanData = ['id' => null, 'studentID' => null, 'date' => null];
	private $location = ['school_complex' => null, 'room' => null, 'bookcase' => null, 'shelf' => null];
	private $reviews;
	private $history = [['id' => null, 'studentID' => null, 'loan_date' => null, 'return_date' => null]];
	private $datasource;
	private $code;
	private $cover;
	private $defaultCover = "blankbook_th.jpg";
	private static $schemaChecked = false;

	/**
	 * Supported physical condition codes with Italian labels.
	 */
	public static function getConditions(): array {
		return [
			'good' => 'Buono',
			'worn' => 'Usurato',
			'damaged' => 'Danneggiato',
			'lost' => 'Smarrito',
		];
	}

	/**
	 * Normalizes an ISBN string (removes spaces/hyphens, uppercases trailing X).
	 */
	public static function normalizeIsbn(?string $raw): string {
		$clean = strtoupper(preg_replace('/[^0-9xX]/', '', (string) $raw));
		return substr($clean, 0, 32);
	}

	/**
	 * Ensures extended metadata columns exist on rb_books.
	 * Safe to call repeatedly; fails gracefully if DB user lacks DDL privilege.
	 */
	public static function ensureSchema($db, bool $force = false): bool {
		if (!$force && defined('AUTO_MIGRATE_SCHEMA') && !AUTO_MIGRATE_SCHEMA) {
			return true;
		}
		if (!$force && self::$schemaChecked) {
			return true;
		}
		try {
			$columns = [];
			$colRes = $db->executeQuery("SHOW COLUMNS FROM rb_books");
			if ($colRes instanceof \mysqli_result) {
				while ($col = $colRes->fetch_assoc()) {
					$columns[strtolower((string) $col['Field'])] = true;
				}
			} elseif (is_array($colRes)) {
				foreach ($colRes as $col) {
					if (is_array($col) && isset($col['Field'])) {
						$columns[strtolower((string) $col['Field'])] = true;
					}
				}
			}

			if (empty($columns)) {
				return false;
			}

			$migrations = [
				'work_id' => "ALTER TABLE rb_books ADD COLUMN work_id INT UNSIGNED NULL DEFAULT NULL AFTER bid",
				'isbn' => "ALTER TABLE rb_books ADD COLUMN isbn VARCHAR(32) NULL DEFAULT NULL AFTER inventory",
				'pages' => "ALTER TABLE rb_books ADD COLUMN pages INT UNSIGNED NULL DEFAULT NULL AFTER publisher",
				'publication_year' => "ALTER TABLE rb_books ADD COLUMN publication_year SMALLINT UNSIGNED NULL DEFAULT NULL AFTER pages",
				'language' => "ALTER TABLE rb_books ADD COLUMN language VARCHAR(32) NULL DEFAULT NULL AFTER publication_year",
				'synopsis' => "ALTER TABLE rb_books ADD COLUMN synopsis TEXT NULL DEFAULT NULL AFTER language",
				'book_condition' => "ALTER TABLE rb_books ADD COLUMN book_condition VARCHAR(20) NOT NULL DEFAULT 'good' AFTER synopsis",
			];

			$addedIsbn = false;
			$addedWorkId = false;
			foreach ($migrations as $colName => $sql) {
				if (!isset($columns[$colName])) {
					$db->executeUpdate($sql);
					if ($colName === 'isbn') {
						$addedIsbn = true;
					}
					if ($colName === 'work_id') {
						$addedWorkId = true;
					}
				}
			}
			if ($addedIsbn) {
				try {
					$db->executeUpdate("ALTER TABLE rb_books ADD KEY idx_books_isbn (isbn)");
				} catch (\Throwable $idxEx) {
					// Ignore if index already exists or privilege missing
				}
			}
			if ($addedWorkId) {
				try {
					$db->executeUpdate("ALTER TABLE rb_books ADD KEY idx_books_work (work_id)");
				} catch (\Throwable $idxEx) {
					// Ignore if index already exists or privilege missing
				}
			}

			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Book constructor.
	 * @param $bookID
	 * @param $title
	 * @param $author
	 * @param $publisher
	 * @param $fistEditionYear
	 * @param $bookEditionYear
	 * @param $pages
	 * @param $isBorrowed
	 * @param array $borrowData
	 * @param array $location
	 * @param $reviews
	 * @param array $history
	 * @param $datasource
	 * @param $code
	 */
	public function __construct($bookID, $title, $author, $publisher, $category, $cover, $pages, array $location, $datasource, $code) {
		$this->bookID = $bookID;
		$this->title = $title;
		$this->author = $author;
		$this->publisher = $publisher;
		$this->category = $category;
		$this->pages = $pages;
		$this->location = $location;
		$this->datasource = $datasource;
		$this->code = $code;
		if($cover == "" || is_null($cover)) {
			$this->setCoverToDefault();
		}
		else {
			$this->cover = $cover;
		}
	}

	public function setCoverToDefault() {
		$this->cover = $this->defaultCover;
	}

	public function getCategory() {
		return $this->category;
	}

	public function setCategory($category) {
		$this->category = $category;
	}

	public function setCode($code) {
		$this->code = $code;
	}

	public function getCode() {
		return $this->code;
	}

	/**
	 * @return mixed
	 */
	public function getBookID() {
		return $this->bookID;
	}

	/**
	 * @param mixed $bookID
	 */
	public function setBookID($bookID) {
		$this->bookID = $bookID;
	}

	/**
	 * @return mixed
	 */
	public function getTitle() {
		return $this->title;
	}

	/**
	 * @param mixed $title
	 */
	public function setTitle($title) {
		$this->title = $title;
	}

	/**
	 * @return mixed
	 */
	public function getAuthor() {
		return $this->author;
	}

	/**
	 * @param mixed $author
	 */
	public function setAuthor($author) {
		$this->author = $author;
	}

	/**
	 * @return mixed
	 */
	public function getPublisher() {
		return $this->publisher;
	}

	/**
	 * @param mixed $publisher
	 */
	public function setPublisher($publisher) {
		$this->publisher = $publisher;
	}

	/**
	 * @return number
	 */
	public function getPages() {
		return $this->pages;
	}

	/**
	 * @param mixed $pages
	 */
	public function setPages($pages) {
		$this->pages = $pages;
	}

	/**
	 * @return mixed
	 */
	public function isAvailable() {
		return $this->available;
	}

	/**
	 * @param mixed $available
	 */
	public function setAvailable($available) {
		$this->available = $available;
	}

	/** @deprecated Use isAvailable() instead. */
	public function isAvalaible() {
		return $this->isAvailable();
	}

	/** @deprecated Use setAvailable() instead. */
	public function setAvalaible($avalaible) {
		$this->setAvailable($avalaible);
	}

	/**
	 * @return array
	 */
	public function getLoanData() {
		return $this->loanData;
	}

	/**
	 * @param array $loanData
	 */
	public function setLoanData($loanData) {
		$this->loanData = $loanData;
	}

	/**
	 * @return array
	 */
	public function getLocation() {
		return $this->location;
	}

	/**
	 * @param array $location
	 */
	public function setLocation($location) {
		$this->location = $location;
	}

	/**
	 * @return mixed
	 */
	public function getReviews() {
		return $this->reviews;
	}

	/**
	 * @param mixed $reviews
	 */
	public function setReviews($reviews) {
		$this->reviews = $reviews;
	}

	/**
	 * @return array
	 */
	public function getHistory() {
		return $this->history;
	}

	/**
	 * @param array $history
	 */
	public function setHistory($history) {
		$this->history = $history;
	}

	/**
	 * @return mixed
	 */
	public function getDatasource() {
		return $this->datasource;
	}

	/**
	 * @param mixed $datasource
	 */
	public function setDatasource(\MySQLDataLoader $datasource) {
		$this->datasource = $datasource;
	}

	public function getCover() {
		return $this->cover;
	}

	public function getIsbn() {
		return $this->isbn;
	}

	public function setIsbn($isbn) {
		$norm = self::normalizeIsbn($isbn);
		$this->isbn = $norm !== '' ? $norm : null;
	}

	public function getPublicationYear() {
		return $this->publicationYear;
	}

	public function setPublicationYear($year) {
		$y = (int) $year;
		$this->publicationYear = ($y >= 1000 && $y <= 2100) ? $y : null;
	}

	public function getLanguage() {
		return $this->language;
	}

	public function setLanguage($language) {
		$lang = trim((string) $language);
		$this->language = $lang !== '' ? mb_substr($lang, 0, 32, 'UTF-8') : null;
	}

	public function getSynopsis() {
		return $this->synopsis;
	}

	public function setSynopsis($synopsis) {
		$syn = trim((string) $synopsis);
		$this->synopsis = $syn !== '' ? $syn : null;
	}

	public function getCondition() {
		$allowed = array_keys(self::getConditions());
		return in_array($this->condition, $allowed, true) ? $this->condition : 'good';
	}

	public function setCondition($condition) {
		$c = strtolower(trim((string) $condition));
		$allowed = array_keys(self::getConditions());
		$this->condition = in_array($c, $allowed, true) ? $c : 'good';
	}
	
	public function insert() {
		self::ensureSchema($this->datasource);
		$stmt = $this->datasource->prepare(
			"INSERT INTO rb_books (author, title, publisher, pages, publication_year, language, synopsis, book_condition, school_complex, room, bookcase, shelf, inventory, isbn, cover)
			 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
		);
		$sc = (int) ($this->location['school_complex'] ?? 0);
		$room = (int) ($this->location['room'] ?? 0);
		$bookcase = (int) ($this->location['bookcase'] ?? 0);
		$shelf = (int) ($this->location['shelf'] ?? 0);
		$pagesVal = ($this->pages !== null && $this->pages !== '' && (int) $this->pages > 0) ? (int) $this->pages : null;
		$yearVal = ($this->publicationYear !== null && (int) $this->publicationYear > 0) ? (int) $this->publicationYear : null;
		$langVal = ($this->language !== null && trim((string) $this->language) !== '') ? trim((string) $this->language) : null;
		$synVal = ($this->synopsis !== null && trim((string) $this->synopsis) !== '') ? trim((string) $this->synopsis) : null;
		$condVal = $this->getCondition();
		$isbnVal = ($this->isbn !== null && trim((string) $this->isbn) !== '') ? self::normalizeIsbn((string) $this->isbn) : null;
		$placeholderCode = '';
		$stmt->bind_param(
			"sssiisssiiiisss",
			$this->author,
			$this->title,
			$this->publisher,
			$pagesVal,
			$yearVal,
			$langVal,
			$synVal,
			$condVal,
			$sc,
			$room,
			$bookcase,
			$shelf,
			$placeholderCode,
			$isbnVal,
			$this->cover
		);
		$stmt->execute();
		$this->bookID = $stmt->insert_id;
		$stmt->close();

		if (!class_exists(__NAMESPACE__ . '\\Archive')) {
			require_once __DIR__ . '/Archive.php';
		}
		$this->code = Archive::formatInventoryCode((int) $this->bookID);
		$invStmt = $this->datasource->prepare("UPDATE rb_books SET inventory = ? WHERE bid = ?");
		$bid = (int) $this->bookID;
		$invStmt->bind_param("si", $this->code, $bid);
		$invStmt->execute();
		$invStmt->close();

		$catStmt = $this->datasource->prepare("INSERT INTO rb_categories_book (cid, bid) VALUES (?, ?)");
		$cid = (int) $this->category;
		$catStmt->bind_param("ii", $cid, $bid);
		$catStmt->execute();
		$catStmt->close();
	}
	
	public function update() {
		self::ensureSchema($this->datasource);
		$stmt = $this->datasource->prepare(
			"UPDATE rb_books SET author = ?, title = ?, publisher = ?, pages = ?, publication_year = ?,
			 language = ?, synopsis = ?, book_condition = ?, school_complex = ?,
			 room = ?, bookcase = ?, shelf = ?, isbn = ?, cover = ?
			 WHERE bid = ?"
		);
		$sc = (int) ($this->location['school_complex'] ?? 0);
		$room = (int) ($this->location['room'] ?? 0);
		$bookcase = (int) ($this->location['bookcase'] ?? 0);
		$shelf = (int) ($this->location['shelf'] ?? 0);
		$pagesVal = ($this->pages !== null && $this->pages !== '' && (int) $this->pages > 0) ? (int) $this->pages : null;
		$yearVal = ($this->publicationYear !== null && (int) $this->publicationYear > 0) ? (int) $this->publicationYear : null;
		$langVal = ($this->language !== null && trim((string) $this->language) !== '') ? trim((string) $this->language) : null;
		$synVal = ($this->synopsis !== null && trim((string) $this->synopsis) !== '') ? trim((string) $this->synopsis) : null;
		$condVal = $this->getCondition();
		$isbnVal = ($this->isbn !== null && trim((string) $this->isbn) !== '') ? self::normalizeIsbn((string) $this->isbn) : null;
		$bid = (int) $this->bookID;
		$stmt->bind_param(
			"sssiisssiiiissi",
			$this->author,
			$this->title,
			$this->publisher,
			$pagesVal,
			$yearVal,
			$langVal,
			$synVal,
			$condVal,
			$sc,
			$room,
			$bookcase,
			$shelf,
			$isbnVal,
			$this->cover,
			$bid
		);
		$stmt->execute();
		$stmt->close();
	}
	
	public function delete() {
		$bid = (int) $this->bookID;

		// Prevent deleting a book that currently has an active loan or pending reservation
		try {
			$loanCheck = $this->datasource->prepare("SELECT COUNT(*) AS cnt FROM rb_loans WHERE bid = ? AND status IN ('reserved', 'active')");
			if ($loanCheck) {
				$loanCheck->bind_param("i", $bid);
				$loanCheck->execute();
				$loanRes = $loanCheck->get_result();
				$loanRow = $loanRes ? $loanRes->fetch_assoc() : null;
				$loanCheck->close();
				if ($loanRow && (int) $loanRow['cnt'] > 0) {
					throw new \RuntimeException('Impossibile eliminare il libro: risulta attualmente prenotato o in prestito.');
				}
			}
		} catch (\RuntimeException $ex) {
			throw $ex;
		} catch (\Throwable $ignore) {
			// If rb_loans does not exist yet, proceed safely
		}

		$stmt = $this->datasource->prepare("DELETE FROM rb_books WHERE bid = ?");
		$stmt->bind_param("i", $bid);
		$stmt->execute();
		$stmt->close();

		$catStmt = $this->datasource->prepare("DELETE FROM rb_categories_book WHERE bid = ?");
		$catStmt->bind_param("i", $bid);
		$catStmt->execute();
		$catStmt->close();

		if (!class_exists(__NAMESPACE__ . '\\TagManager')) {
			require_once __DIR__ . '/TagManager.php';
		}
		$tagManager = new TagManager($this->datasource);
		$tagManager->deleteBookTags($bid);
	}

	public function getWorkId(): ?int {
		return ($this->workId !== null && (int) $this->workId > 0) ? (int) $this->workId : null;
	}

	public function setWorkId($workId): void {
		$w = (int) $workId;
		$this->workId = $w > 0 ? $w : null;
	}

	/**
	 * Returns all physical copies sharing the same work_id as $bid (including $bid itself),
	 * enriched with shelfmark and live loan status (reserved/active/available).
	 */
	public static function getCopiesByBookId($db, int $bid): array {
		if ($bid <= 0) {
			return [];
		}
		self::ensureSchema($db);
		if (!class_exists(__NAMESPACE__ . '\\Archive')) {
			require_once __DIR__ . '/Archive.php';
		}

		$workId = 0;
		try {
			$wStmt = $db->prepare("SELECT work_id FROM rb_books WHERE bid = ? LIMIT 1");
			$wStmt->bind_param("i", $bid);
			$wStmt->execute();
			$wRes = $wStmt->get_result();
			$wRow = $wRes ? $wRes->fetch_assoc() : null;
			$wStmt->close();
			if (!$wRow) {
				return [];
			}
			$workId = !empty($wRow['work_id']) ? (int) $wRow['work_id'] : 0;
		} catch (\Throwable $e) {
			return [];
		}

		$copies = [];
		try {
			if ($workId > 0) {
				$stmt = $db->prepare("
					SELECT b.bid, b.work_id, b.inventory, b.shelf, b.book_condition,
					       v.code AS venue_code, r.code AS room_code, bc.code AS bookcase_code,
					       r.name AS room_name, bc.description AS bookcase_name
					FROM rb_books b
					LEFT JOIN rb_rooms r ON r.rid = b.room
					LEFT JOIN rb_venues v ON v.vid = r.vid
					LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
					WHERE b.work_id = ? OR b.bid = ?
					ORDER BY b.bid ASC
				");
				$stmt->bind_param("ii", $workId, $workId);
			} else {
				$stmt = $db->prepare("
					SELECT b.bid, b.work_id, b.inventory, b.shelf, b.book_condition,
					       v.code AS venue_code, r.code AS room_code, bc.code AS bookcase_code,
					       r.name AS room_name, bc.description AS bookcase_name
					FROM rb_books b
					LEFT JOIN rb_rooms r ON r.rid = b.room
					LEFT JOIN rb_venues v ON v.vid = r.vid
					LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
					WHERE b.bid = ?
					LIMIT 1
				");
				$stmt->bind_param("i", $bid);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			$bids = [];
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['bid'] = (int) $row['bid'];
					$row['shelfmark'] = Archive::formatShelfmark(
						$row['venue_code'] ?? '',
						$row['room_code'] ?? '',
						$row['bookcase_code'] ?? '',
						(int) ($row['shelf'] ?? 0)
					);
					$row['loan_status'] = 'available';
					$copies[$row['bid']] = $row;
					$bids[] = $row['bid'];
				}
			}
			$stmt->close();

			if (!empty($bids)) {
				$ph = implode(',', array_fill(0, count($bids), '?'));
				$tp = str_repeat('i', count($bids));
				$lStmt = $db->prepare("
					SELECT bid, status
					FROM rb_loans
					WHERE bid IN ({$ph}) AND status IN ('reserved', 'active')
					ORDER BY id DESC
				");
				$lStmt->bind_param($tp, ...$bids);
				$lStmt->execute();
				$lRes = $lStmt->get_result();
				if ($lRes) {
					while ($lr = $lRes->fetch_assoc()) {
						$cbid = (int) $lr['bid'];
						if (isset($copies[$cbid]) && $copies[$cbid]['loan_status'] === 'available') {
							$copies[$cbid]['loan_status'] = (string) $lr['status'];
						}
					}
				}
				$lStmt->close();
			}
		} catch (\Throwable $e) {
			return array_values($copies);
		}

		return array_values($copies);
	}

	/**
	 * Duplicates an existing book into 1..20 new physical copies sharing the same work_id.
	 * Copies bibliographic metadata, cover, categories and tags; assigns each new copy its own LIB-NNNNN code.
	 */
	public static function duplicateAsCopy($db, int $sourceBid, int $count = 1, array $overrides = []): array {
		$count = max(1, min(20, $count));
		if ($sourceBid <= 0) {
			return ['ok' => false, 'message' => 'Libro sorgente non valido.'];
		}
		self::ensureSchema($db);
		if (!class_exists(__NAMESPACE__ . '\\Archive')) {
			require_once __DIR__ . '/Archive.php';
		}

		try {
			$db->executeUpdate("BEGIN");

			$sStmt = $db->prepare("SELECT * FROM rb_books WHERE bid = ? LIMIT 1 FOR UPDATE");
			$sStmt->bind_param("i", $sourceBid);
			$sStmt->execute();
			$sRes = $sStmt->get_result();
			$src = $sRes ? $sRes->fetch_assoc() : null;
			$sStmt->close();

			if (!$src) {
				$db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Libro sorgente non trovato.'];
			}

			$workId = !empty($src['work_id']) ? (int) $src['work_id'] : $sourceBid;
			if (empty($src['work_id'])) {
				$uWork = $db->prepare("UPDATE rb_books SET work_id = ? WHERE bid = ?");
				$uWork->bind_param("ii", $workId, $sourceBid);
				$uWork->execute();
				$uWork->close();
			}

			// Categories of source book
			$catIds = [];
			$cStmt = $db->prepare("SELECT cid FROM rb_categories_book WHERE bid = ?");
			$cStmt->bind_param("i", $sourceBid);
			$cStmt->execute();
			$cRes = $cStmt->get_result();
			if ($cRes) {
				while ($cr = $cRes->fetch_assoc()) {
					$catIds[] = (int) $cr['cid'];
				}
			}
			$cStmt->close();

			// Tags of source book (if table exists)
			$tagIds = [];
			try {
				$tStmt = $db->prepare("SELECT tid FROM rb_books_tags WHERE bid = ?");
				$tStmt->bind_param("i", $sourceBid);
				$tStmt->execute();
				$tRes = $tStmt->get_result();
				if ($tRes) {
					while ($tr = $tRes->fetch_assoc()) {
						$tagIds[] = (int) $tr['tid'];
					}
				}
				$tStmt->close();
			} catch (\Throwable $ignore) {
			}

			$room = isset($overrides['room']) && (int) $overrides['room'] > 0
				? (int) $overrides['room']
				: (int) ($src['room'] ?? 0);
			$bookcase = isset($overrides['bookcase']) && (int) $overrides['bookcase'] > 0
				? (int) $overrides['bookcase']
				: (int) ($src['bookcase'] ?? 0);
			$shelf = isset($overrides['shelf']) && (int) $overrides['shelf'] > 0
				? (int) $overrides['shelf']
				: (int) ($src['shelf'] ?? 0);

			$schoolComplex = (int) ($src['school_complex'] ?? 0);
			if ($room > 0) {
				$scStmt = $db->prepare("SELECT vid FROM rb_rooms WHERE rid = ? LIMIT 1");
				$scStmt->bind_param("i", $room);
				$scStmt->execute();
				$scRes = $scStmt->get_result();
				if ($scRes && ($scRow = $scRes->fetch_assoc())) {
					$schoolComplex = (int) $scRow['vid'];
				}
				$scStmt->close();
			}

			$allowedConds = array_keys(self::getConditions());
			$condition = strtolower(trim((string) ($overrides['book_condition'] ?? ($src['book_condition'] ?? 'good'))));
			if (!in_array($condition, $allowedConds, true)) {
				$condition = 'good';
			}

			$author = (string) ($src['author'] ?? '');
			$title = (string) ($src['title'] ?? '');
			$publisher = (string) ($src['publisher'] ?? '');
			$pagesVal = isset($src['pages']) && $src['pages'] !== null ? (int) $src['pages'] : null;
			$yearVal = isset($src['publication_year']) && $src['publication_year'] !== null ? (int) $src['publication_year'] : null;
			$langVal = isset($src['language']) && $src['language'] !== '' ? (string) $src['language'] : null;
			$synVal = isset($src['synopsis']) && $src['synopsis'] !== '' ? (string) $src['synopsis'] : null;
			$isbnVal = isset($src['isbn']) && $src['isbn'] !== '' ? (string) $src['isbn'] : null;
			$cover = (string) ($src['cover'] ?? 'blankbook_th.jpg');
			$placeholderCode = '';

			$created = [];
			$insStmt = $db->prepare("
				INSERT INTO rb_books (work_id, author, title, publisher, pages, publication_year, language, synopsis, book_condition, school_complex, room, bookcase, shelf, inventory, isbn, cover)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
			");
			$invStmt = $db->prepare("UPDATE rb_books SET inventory = ? WHERE bid = ?");
			$catIns = $db->prepare("INSERT INTO rb_categories_book (cid, bid) VALUES (?, ?)");
			$tagIns = null;
			if (!empty($tagIds)) {
				try {
					$tagIns = $db->prepare("INSERT IGNORE INTO rb_books_tags (bid, tid) VALUES (?, ?)");
				} catch (\Throwable $ignore) {
					$tagIns = null;
				}
			}

			for ($i = 0; $i < $count; $i++) {
				$insStmt->bind_param(
					"isssiisssiiiisss",
					$workId,
					$author,
					$title,
					$publisher,
					$pagesVal,
					$yearVal,
					$langVal,
					$synVal,
					$condition,
					$schoolComplex,
					$room,
					$bookcase,
					$shelf,
					$placeholderCode,
					$isbnVal,
					$cover
				);
				$insStmt->execute();
				$newBid = (int) $insStmt->insert_id;
				$newCode = Archive::formatInventoryCode($newBid);

				$invStmt->bind_param("si", $newCode, $newBid);
				$invStmt->execute();

				foreach ($catIds as $cid) {
					$catIns->bind_param("ii", $cid, $newBid);
					$catIns->execute();
				}
				if ($tagIns !== null) {
					foreach ($tagIds as $tid) {
						$tagIns->bind_param("ii", $newBid, $tid);
						$tagIns->execute();
					}
				}

				$created[] = ['bid' => $newBid, 'inventory' => $newCode];
			}

			$insStmt->close();
			$invStmt->close();
			$catIns->close();
			if ($tagIns !== null) {
				$tagIns->close();
			}

			$db->executeUpdate("COMMIT");

			$codes = array_column($created, 'inventory');
			$msg = count($created) === 1
				? ('Nuova copia creata (' . $codes[0] . ').')
				: (count($created) . ' nuove copie create (' . implode(', ', $codes) . ').');

			return [
				'ok' => true,
				'message' => $msg,
				'work_id' => $workId,
				'copies' => $created,
			];
		} catch (\Throwable $e) {
			try {
				$db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante la creazione della copia.'];
		}
	}

}