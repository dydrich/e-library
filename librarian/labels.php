<?php

require_once "../lib/start.php";
require_once "../lib/Archive.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

/**
 * Generates an inline SVG Code 39 barcode without external dependencies.
 * Supports A-Z, 0-9, space and - . $ / + % (covers LIB-NNNNN inventory codes natively).
 */
function renderCode39Svg(string $value, int $height = 38): string {
	static $patterns = [
		'0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
		'4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
		'8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', 'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw',
		'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn',
		'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
		'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww',
		'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn',
		'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn', 'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw',
		'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn', 'Z' => 'nwwnwnnnn',
		'-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '$' => 'nwnwnwnnn',
		'/' => 'nwnwnnnwn', '+' => 'nwnnnwnwn', '%' => 'nnnwnwnwn', '*' => 'nwnnwnwnn',
	];

	$clean = strtoupper(trim($value));
	$filtered = '';
	for ($i = 0, $len = strlen($clean); $i < $len; $i++) {
		$ch = $clean[$i];
		if ($ch !== '*' && isset($patterns[$ch])) {
			$filtered .= $ch;
		}
	}
	if ($filtered === '') {
		return '';
	}

	$encoded = '*' . $filtered . '*';
	$narrow = 1;
	$wide = 3;
	$gap = 1;

	$x = 2;
	$rects = [];
	$totalChars = strlen($encoded);
	for ($i = 0; $i < $totalChars; $i++) {
		$pat = $patterns[$encoded[$i]];
		for ($j = 0; $j < 9; $j++) {
			$w = ($pat[$j] === 'w') ? $wide : $narrow;
			if ($j % 2 === 0) {
				$rects[] = '<rect x="' . $x . '" y="0" width="' . $w . '" height="' . $height . '" fill="#111827"/>';
			}
			$x += $w;
		}
		if ($i < $totalChars - 1) {
			$x += $gap;
		}
	}
	$totalWidth = $x + 2;

	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $totalWidth . ' ' . $height . '" width="100%" height="' . $height . '" preserveAspectRatio="none" role="img" aria-label="Barcode ' . htmlspecialchars($filtered, ENT_QUOTES, 'UTF-8') . '">' . implode('', $rects) . '</svg>';
}

$filterCid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$filterRoom = isset($_GET['room']) ? (int) $_GET['room'] : 0;
$filterQuery = trim((string) ($_GET['q'] ?? ''));
$format = (string) ($_GET['format'] ?? 'both');
if (!in_array($format, ['both', 'qr', 'barcode', 'shelfmark'], true)) {
	$format = 'both';
}
$cols = isset($_GET['cols']) ? (int) $_GET['cols'] : 3;
if (!in_array($cols, [2, 3, 4], true)) {
	$cols = 3;
}

$categories = [];
$rooms = [];
$books = [];

try {
	$resCats = $db->executeQuery("SELECT cid, category FROM rb_categories ORDER BY category ASC");
	if ($resCats) {
		while ($c = $resCats->fetch_assoc()) {
			$categories[] = $c;
		}
	}

	$resRooms = $db->executeQuery("
		SELECT r.rid, r.name, v.name AS venue_name
		FROM rb_rooms r
		LEFT JOIN rb_venues v ON v.vid = r.vid
		ORDER BY v.name ASC, r.name ASC
	");
	if ($resRooms) {
		while ($r = $resRooms->fetch_assoc()) {
			$rooms[] = $r;
		}
	}

	$where = [];
	$types = '';
	$params = [];

	if ($filterCid > 0) {
		$where[] = 'EXISTS (SELECT 1 FROM rb_categories_book cb2 WHERE cb2.bid = b.bid AND cb2.cid = ?)';
		$types .= 'i';
		$params[] = $filterCid;
	}
	if ($filterRoom > 0) {
		$where[] = 'b.room = ?';
		$types .= 'i';
		$params[] = $filterRoom;
	}
	if ($filterQuery !== '') {
		$where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.inventory LIKE ?)';
		$like = '%' . $filterQuery . '%';
		$types .= 'sss';
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
	}

	$whereSql = count($where) > 0 ? (' WHERE ' . implode(' AND ', $where)) : '';

	$sql = "
		SELECT b.bid, b.title, b.author, b.inventory, b.shelf,
		       v.code AS venue_code, r.code AS room_code, bc.code AS bookcase_code,
		       MIN(c.category) AS category_name
		FROM rb_books b
		LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
		LEFT JOIN rb_categories c ON c.cid = cb.cid
		LEFT JOIN rb_rooms r ON r.rid = b.room
		LEFT JOIN rb_venues v ON v.vid = r.vid
		LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
		{$whereSql}
		GROUP BY b.bid, b.title, b.author, b.inventory, b.shelf, v.code, r.code, bc.code
		ORDER BY b.inventory ASC, b.bid ASC
		LIMIT 500
	";
	$stmt = $db->prepare($sql);
	if ($types !== '') {
		$stmt->bind_param($types, ...$params);
	}
	$stmt->execute();
	$res = $stmt->get_result();
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$inv = trim((string) ($row['inventory'] ?? ''));
			if ($inv === '') {
				$inv = \elibrary\Archive::formatInventoryCode((int) $row['bid']);
			}
			$row['inventory_display'] = $inv;
			$row['shelfmark'] = \elibrary\Archive::formatShelfmark(
				$row['venue_code'] ?? '',
				$row['room_code'] ?? '',
				$row['bookcase_code'] ?? '',
				(int) ($row['shelf'] ?? 0)
			);
			$books[] = $row;
		}
	}
	$stmt->close();
} catch (\Throwable $e) {
}

$drawer_label = "Etichette QR / Barcode";

include "labels.html.php";
