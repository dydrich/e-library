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
	
	public function insert() {
		$stmt = $this->datasource->prepare(
			"INSERT INTO rb_books (author, title, publisher, school_complex, room, bookcase, shelf, inventory, cover)
			 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
		);
		$sc = (int) ($this->location['school_complex'] ?? 0);
		$room = (int) ($this->location['room'] ?? 0);
		$bookcase = (int) ($this->location['bookcase'] ?? 0);
		$shelf = (int) ($this->location['shelf'] ?? 0);
		$placeholderCode = '';
		$stmt->bind_param("sssiiiiss", $this->author, $this->title, $this->publisher, $sc, $room, $bookcase, $shelf, $placeholderCode, $this->cover);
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
		$stmt = $this->datasource->prepare(
			"UPDATE rb_books SET author = ?, title = ?, publisher = ?, school_complex = ?,
			 room = ?, bookcase = ?, shelf = ?, cover = ?
			 WHERE bid = ?"
		);
		$sc = (int) ($this->location['school_complex'] ?? 0);
		$room = (int) ($this->location['room'] ?? 0);
		$bookcase = (int) ($this->location['bookcase'] ?? 0);
		$shelf = (int) ($this->location['shelf'] ?? 0);
		$bid = (int) $this->bookID;
		$stmt->bind_param("sssiiiisi", $this->author, $this->title, $this->publisher, $sc, $room, $bookcase, $shelf, $this->cover, $bid);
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