<?php
/**
 * Created by VS Code
 * User: riccardo
 * Date: 03/08/23
 * Time: 15:20
 */

namespace elibrary;

class Archive
{

    public static $INSERT_ROOM = 1;
    public static $DELETE_ROOM = 2;
    public static $INSERT_BOOKCASE = 3;
    public static $DELETE_BOOKCASE = 4;

    private $venues;
    private $rooms;
    private $bookcases;
    private static $instance;
	private $datasource;
	
	private function __construct($conn){
		$this->datasource = $conn;
	}

    public static function getInstance($conn){
		if(empty(self::$instance)){
			self::$instance = new Archive($conn);
		}
		return self::$instance;
	}

    public function update($action, $object){
        switch($action){
            case Archive::$INSERT_ROOM:
                $this->updateRooms($object, "add");
                break;
            case Archive::$DELETE_ROOM:
                $this->updateRooms($object, "del");
                break;
            default:
            break;
        }
    }

    /**
     * Normalizes query results from either MySQLDataLoader (array) or MySQLConnection (mysqli_result)
     * into a list of associative row arrays.
     */
    public static function normalizeRows($result): array {
        if ($result instanceof \mysqli_result) {
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            return $rows;
        }
        if (!is_array($result) || empty($result)) {
            return [];
        }
        // Single associative row vs numeric list of rows
        if (array_keys($result) !== range(0, count($result) - 1)) {
            return [$result];
        }
        return $result;
    }

    /**
     * Normalizes query results from either MySQLDataLoader or MySQLConnection into a single associative row.
     */
    public static function normalizeSingleRow($result): ?array {
        $rows = self::normalizeRows($result);
        return (isset($rows[0]) && is_array($rows[0])) ? $rows[0] : null;
    }

    protected function updateRooms($room, $operation){
        $vid = $room->getVenue();
        $venue = new Venue($vid, null, null, $this->datasource);
        $venue->loadFields();

        $sel = "SELECT rid FROM rb_rooms WHERE vid = {$venue->getID()}";
        $rids = self::normalizeRows($this->datasource->executeQuery($sel));
        $rooms = count($rids);
        $prog = $venue->getProgRooms();
        if($operation == "add") {
            $prog++;
        }
        else {
            $prog--;
        }
        
        $upd = "UPDATE rb_venues SET rooms = {$rooms}, progressive = {$prog} WHERE vid = {$venue->getId()}";
        $this->datasource->executeUpdate($upd);
    }

    public function getBookFromId($bookId) {
        $bookId = (int) $bookId;
        if ($bookId <= 0) {
            return null;
        }
        $select = "SELECT * FROM rb_books WHERE bid = {$bookId}";
        $res = self::normalizeSingleRow($this->datasource->executeQuery($select));
        if (!$res) {
            return null;
        }
        $sel_cat = "SELECT rb_categories.* FROM rb_categories JOIN `rb_categories_book` ON rb_categories.cid = rb_categories_book.cid WHERE bid = {$bookId}";
        $cat = self::normalizeSingleRow($this->datasource->executeQuery($sel_cat));
        $catId = ($cat && isset($cat['cid'])) ? (int) $cat['cid'] : 0;
        $location = [
            'school_complex' => $res['school_complex'] ?? '',
            'room' => $res['room'] ?? '',
            'bookcase' => $res['bookcase'] ?? '',
            'shelf' => $res['shelf'] ?? '',
        ];
        $book = new Book($bookId, $res['title'], $res['author'], $res['publisher'], $catId, $res['cover'], $res['pages'] ?? null, $location, $this->datasource, $res['inventory']);
        $book->setIsbn($res['isbn'] ?? null);
        $book->setPublicationYear(isset($res['publication_year']) && $res['publication_year'] !== null ? (int) $res['publication_year'] : null);
        $book->setLanguage($res['language'] ?? null);
        $book->setSynopsis($res['synopsis'] ?? null);
        $book->setCondition($res['book_condition'] ?? 'good');
        $book->setWorkId(isset($res['work_id']) && $res['work_id'] !== null ? (int) $res['work_id'] : null);
        return $book;
    }

    public const INVENTORY_PREFIX = 'LIB';
    public const INVENTORY_DIGITS = 5;

    public static function formatInventoryCode(int $bookId): string {
        if ($bookId <= 0) {
            return '';
        }
        return self::INVENTORY_PREFIX . '-' . str_pad((string) $bookId, self::INVENTORY_DIGITS, '0', STR_PAD_LEFT);
    }

    public static function formatShelfmark(?string $venueCode, ?string $roomCode, ?string $bookcaseCode, int $shelf = 0): string {
        $venueCode = trim((string) $venueCode);
        $roomCode = trim((string) $roomCode);
        $bookcaseCode = trim((string) $bookcaseCode);

        $base = '';
        if ($bookcaseCode !== '') {
            $base = $bookcaseCode;
        } else if ($roomCode !== '') {
            $base = $roomCode;
        } else if ($venueCode !== '') {
            $base = $venueCode;
        }

        if ($shelf > 0) {
            return $base !== '' ? ($base . '-S' . $shelf) : ('S' . $shelf);
        }

        return $base;
    }

    public function getBookCode($bookId, $category = 0) {
        $bookId = (int) $bookId;
        if ($bookId > 0) {
            return self::formatInventoryCode($bookId);
        }
        $max = (int) $this->datasource->executeCount("SELECT COALESCE(MAX(bid), 0) FROM rb_books");
        return self::formatInventoryCode($max + 1);
    }

}