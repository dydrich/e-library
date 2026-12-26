<?php

require_once "../lib/start.php";
require_once "../lib/Book.php";

check_session(AJAX_CALL);
check_role($user, [User::$LIBRARIAN, User::$ADMIN], AJAX_CALL);

header("Content-type: application/json");

$rawIsbn = (string) ($_GET['isbn'] ?? ($_POST['isbn'] ?? ''));
$isbn = \elibrary\Book::normalizeIsbn($rawIsbn);

if (!preg_match('/^(?:\d{9}[\dX]|\d{13})$/', $isbn)) {
	echo json_encode([
		'status' => 'ko',
		'message' => 'Inserisci un codice ISBN-10 o ISBN-13 valido (solo cifre, eventuale X finale).',
	]);
	exit;
}

$url = 'https://openlibrary.org/api/books?bibkeys=ISBN:' . rawurlencode($isbn) . '&format=json&jscmd=data';
$rawBody = false;

if (function_exists('curl_init')) {
	$ch = curl_init($url);
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_TIMEOUT => 8,
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_MAXREDIRS => 3,
		CURLOPT_HTTPHEADER => ['Accept: application/json'],
		CURLOPT_USERAGENT => 'e-Library/0.9.8.4 (school-library)',
	]);
	$rawBody = curl_exec($ch);
	$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	if ($rawBody === false || $httpCode >= 400) {
		$rawBody = false;
	}
} else {
	$ctx = stream_context_create([
		'http' => [
			'method' => 'GET',
			'timeout' => 8,
			'header' => "Accept: application/json\r\nUser-Agent: e-Library/0.9.8.4 (school-library)\r\n",
		],
	]);
	$rawBody = @file_get_contents($url, false, $ctx);
}

if ($rawBody === false || trim($rawBody) === '') {
	echo json_encode([
		'status' => 'ko',
		'message' => 'Impossibile contattare il servizio esterno Open Library al momento.',
	]);
	exit;
}

$decoded = json_decode($rawBody, true);
$key = 'ISBN:' . $isbn;
if (!is_array($decoded) || empty($decoded[$key]) || !is_array($decoded[$key])) {
	echo json_encode([
		'status' => 'not_found',
		'message' => 'Nessun libro trovato su Open Library per ISBN ' . $isbn . '.',
	]);
	exit;
}

$entry = $decoded[$key];

$title = trim((string) ($entry['title'] ?? ''));
if (!empty($entry['subtitle'])) {
	$subtitle = trim((string) $entry['subtitle']);
	if ($subtitle !== '') {
		$title = $title !== '' ? ($title . ' — ' . $subtitle) : $subtitle;
	}
}

$authors = [];
if (!empty($entry['authors']) && is_array($entry['authors'])) {
	foreach ($entry['authors'] as $a) {
		if (is_array($a) && !empty($a['name'])) {
			$authors[] = trim((string) $a['name']);
		}
	}
}

$publisher = '';
if (!empty($entry['publishers']) && is_array($entry['publishers'])) {
	$firstPub = $entry['publishers'][0] ?? null;
	if (is_array($firstPub) && !empty($firstPub['name'])) {
		$publisher = trim((string) $firstPub['name']);
	}
}

$publicationYear = null;
if (!empty($entry['publish_date'])) {
	if (preg_match('/\b(1[5-9]\d{2}|20\d{2})\b/', (string) $entry['publish_date'], $m)) {
		$publicationYear = (int) $m[1];
	}
}

$pages = null;
if (!empty($entry['number_of_pages']) && (int) $entry['number_of_pages'] > 0) {
	$pages = (int) $entry['number_of_pages'];
}

$synopsis = '';
if (!empty($entry['notes'])) {
	$synopsis = trim((string) $entry['notes']);
} elseif (!empty($entry['excerpts'][0]['text'])) {
	$synopsis = trim((string) $entry['excerpts'][0]['text']);
}

$language = '';
if (!empty($entry['languages'][0]['key'])) {
	$langCode = strtolower(basename((string) $entry['languages'][0]['key']));
	$langMap = [
		'ita' => 'Italiano',
		'eng' => 'Inglese',
		'fra' => 'Francese',
		'spa' => 'Spagnolo',
		'deu' => 'Tedesco',
		'por' => 'Portoghese',
		'lat' => 'Latino',
	];
	$language = $langMap[$langCode] ?? strtoupper($langCode);
}

echo json_encode([
	'status' => 'ok',
	'message' => 'Dati recuperati da Open Library.',
	'source' => 'openlibrary',
	'data' => [
		'isbn' => $isbn,
		'title' => $title,
		'author' => implode(', ', $authors),
		'publisher' => $publisher,
		'publication_year' => $publicationYear,
		'pages' => $pages,
		'language' => $language,
		'synopsis' => $synopsis,
	],
]);
exit;
