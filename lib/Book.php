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
	private $avalaible;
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
	public static function ensureSchema($db): bool {
		if (self::$schemaChecked) {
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
				'isbn' => "ALTER TABLE rb_books ADD COLUMN isbn VARCHAR(32) NULL DEFAULT NULL AFTER inventory",
				'pages' => "ALTER TABLE rb_books ADD COLUMN pages INT UNSIGNED NULL DEFAULT NULL AFTER publisher",
				'publication_year' => "ALTER TABLE rb_books ADD COLUMN publication_year SMALLINT UNSIGNED NULL DEFAULT NULL AFTER pages",
				'language' => "ALTER TABLE rb_books ADD COLUMN language VARCHAR(32) NULL DEFAULT NULL AFTER publication_year",
				'synopsis' => "ALTER TABLE rb_books ADD COLUMN synopsis TEXT NULL DEFAULT NULL AFTER language",
				'book_condition' => "ALTER TABLE rb_books ADD COLUMN book_condition VARCHAR(20) NOT NULL DEFAULT 'good' AFTER synopsis",
			];

			$addedIsbn = false;
			foreach ($migrations as $colName => $sql) {
				if (!isset($columns[$colName])) {
					$db->executeUpdate($sql);
					if ($colName === 'isbn') {
						$addedIsbn = true;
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
	public function isAvalaible() {
		return $this->avalaible;
	}

	/**
	 * @param mixed $avalaible
	 */
	public function setAvalaible($avalaible) {
		$this->avalaible = $avalaible;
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

}