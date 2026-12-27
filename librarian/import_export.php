<?php
require_once "../lib/start.php";
require_once "../lib/Book.php";
require_once "../lib/Archive.php";
require_once "../lib/TagManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

\elibrary\Book::ensureSchema($db);

/**
 * Prevents spreadsheet formula injection (CSV Excel safety).
 */
function csv_safe($value): string {
	$s = (string) ($value ?? '');
	if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
		return "'" . $s;
	}
	return $s;
}

/**
 * Sends UTF-8 BOM CSV headers and streams rows using ';' delimiter for Excel (IT).
 */
function stream_csv_download(string $filename, array $headers, callable $writer): void {
	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="' . $filename . '"');
	header('Pragma: no-cache');
	header('Expires: 0');

	$out = fopen('php://output', 'w');
	fwrite($out, "\xEF\xBB\xBF");
	fputcsv($out, $headers, ';');
	$writer($out);
	fclose($out);
	exit;
}

// =========================================================================
// 1. EXPORT CSV / REPORTS (GET ?export=...)
// =========================================================================
$exportType = strtolower(trim((string) ($_GET['export'] ?? '')));
if ($exportType !== '') {
	$today = date('Y-m-d');
	$condLabels = \elibrary\Book::getConditions();

	if ($exportType === 'template') {
		stream_csv_download(
			"template_import_libri.csv",
			['title', 'author', 'publisher', 'isbn', 'publication_year', 'pages', 'language', 'book_condition', 'category', 'tags', 'synopsis'],
			function ($out) {
				fputcsv($out, [
					'Il piccolo principe',
					'Antoine de Saint-Exupéry',
					'Bompiani',
					'9788845292613',
					'1943',
					'136',
					'it',
					'good',
					'Narrativa',
					'classici|ragazzi',
					'Una favola filosofica senza tempo.'
				], ';');
				fputcsv($out, [
					'I promessi sposi',
					'Alessandro Manzoni',
					'Feltrinelli',
					'9788807900570',
					'1827',
					'720',
					'it',
					'good',
					'Classici',
					'scuola|storia',
					''
				], ';');
			}
		);
	}

	if ($exportType === 'catalog') {
		stream_csv_download(
			"catalogo_libri_{$today}.csv",
			[
				'ID', 'Inventario', 'ID Opera', 'Titolo', 'Autore', 'Editore',
				'ISBN', 'Anno', 'Pagine', 'Lingua', 'Conservazione',
				'Categoria', 'Tag', 'Sede', 'Locale', 'Armadio', 'Ripiano', 'Sinossi'
			],
			function ($out) use ($db, $condLabels) {
				$res = $db->executeQuery("
					SELECT b.bid, b.inventory, b.work_id, b.title, b.author, b.publisher,
					       b.isbn, b.publication_year, b.pages, b.language, b.book_condition,
					       b.shelf, b.synopsis,
					       v.name AS school_complex_name, r.name AS room_name,
					       COALESCE(NULLIF(bc.description, ''), bc.code) AS bookcase_name,
					       GROUP_CONCAT(DISTINCT c.category ORDER BY c.category SEPARATOR ', ') AS categories_list,
					       GROUP_CONCAT(DISTINCT t.name ORDER BY t.name SEPARATOR ', ') AS tags_list
					FROM rb_books b
					LEFT JOIN rb_venues v ON v.vid = b.school_complex
					LEFT JOIN rb_rooms r ON r.rid = b.room
					LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
					LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
					LEFT JOIN rb_categories c ON c.cid = cb.cid
					LEFT JOIN rb_books_tags bt ON bt.bid = b.bid
					LEFT JOIN rb_tags t ON t.tid = bt.tid
					GROUP BY b.bid
					ORDER BY b.bid ASC
				");
				if ($res) {
					while ($row = $res->fetch_assoc()) {
						$cond = (string) ($row['book_condition'] ?? 'good');
						fputcsv($out, [
							(int) $row['bid'],
							csv_safe($row['inventory']),
							(int) ($row['work_id'] ?? $row['bid']),
							csv_safe($row['title']),
							csv_safe($row['author']),
							csv_safe($row['publisher']),
							csv_safe($row['isbn']),
							csv_safe($row['publication_year']),
							csv_safe($row['pages']),
							csv_safe($row['language']),
							csv_safe($condLabels[$cond] ?? $cond),
							csv_safe($row['categories_list']),
							csv_safe($row['tags_list']),
							csv_safe($row['school_complex_name']),
							csv_safe($row['room_name']),
							csv_safe($row['bookcase_name']),
							csv_safe($row['shelf']),
							csv_safe($row['synopsis']),
						], ';');
					}
				}
			}
		);
	}

	if ($exportType === 'active_loans') {
		stream_csv_download(
			"prestiti_attivi_{$today}.csv",
			[
				'ID Prestito', 'Stato', 'Inventario', 'Titolo', 'Autore',
				'Studente', 'Email', 'Classe', 'Richiesto il', 'Consegnato il', 'Scadenza', 'Rinnovi'
			],
			function ($out) use ($db) {
				$res = $db->executeQuery("
					SELECT l.id, l.status, l.requested_at, l.loaned_at, l.due_date, l.renewals_count,
					       b.inventory, b.title, b.author,
					       u.firstname, u.lastname, u.username,
					       CONCAT(c.year, c.section) AS class_label
					FROM rb_loans l
					INNER JOIN rb_books b ON b.bid = l.bid
					INNER JOIN rb_users u ON u.uid = l.student_uid
					LEFT JOIN rb_classes c ON c.cid = u.class
					WHERE l.status IN ('active', 'reserved')
					ORDER BY l.status ASC, l.due_date ASC, l.id DESC
				");
				if ($res) {
					while ($row = $res->fetch_assoc()) {
						$st = $row['status'] === 'active' ? 'In prestito' : 'Prenotato';
						$stud = trim((string) $row['firstname'] . ' ' . (string) $row['lastname']);
						fputcsv($out, [
							(int) $row['id'],
							$st,
							csv_safe($row['inventory']),
							csv_safe($row['title']),
							csv_safe($row['author']),
							csv_safe($stud),
							csv_safe($row['username']),
							csv_safe($row['class_label']),
							!empty($row['requested_at']) ? date('d/m/Y H:i', strtotime((string) $row['requested_at'])) : '',
							!empty($row['loaned_at']) ? date('d/m/Y H:i', strtotime((string) $row['loaned_at'])) : '',
							!empty($row['due_date']) ? date('d/m/Y', strtotime((string) $row['due_date'])) : '',
							(int) ($row['renewals_count'] ?? 0),
						], ';');
					}
				}
			}
		);
	}

	if ($exportType === 'overdue_loans') {
		stream_csv_download(
			"ritardi_prestiti_{$today}.csv",
			[
				'ID Prestito', 'Classe', 'Studente', 'Email',
				'Inventario', 'Titolo', 'Scadenza', 'Giorni di ritardo'
			],
			function ($out) use ($db) {
				$res = $db->executeQuery("
					SELECT l.id, l.due_date, DATEDIFF(NOW(), l.due_date) AS days_late,
					       b.inventory, b.title,
					       u.firstname, u.lastname, u.username,
					       CONCAT(c.year, c.section) AS class_label
					FROM rb_loans l
					INNER JOIN rb_books b ON b.bid = l.bid
					INNER JOIN rb_users u ON u.uid = l.student_uid
					LEFT JOIN rb_classes c ON c.cid = u.class
					WHERE l.status = 'active' AND l.due_date IS NOT NULL AND l.due_date < NOW()
					ORDER BY c.year ASC, c.section ASC, days_late DESC
				");
				if ($res) {
					while ($row = $res->fetch_assoc()) {
						$stud = trim((string) $row['firstname'] . ' ' . (string) $row['lastname']);
						fputcsv($out, [
							(int) $row['id'],
							csv_safe($row['class_label']),
							csv_safe($stud),
							csv_safe($row['username']),
							csv_safe($row['inventory']),
							csv_safe($row['title']),
							!empty($row['due_date']) ? date('d/m/Y', strtotime((string) $row['due_date'])) : '',
							max(0, (int) $row['days_late']),
						], ';');
					}
				}
			}
		);
	}

	if ($exportType === 'annual_inventory') {
		stream_csv_download(
			"inventario_annuale_{$today}.csv",
			[
				'Inventario', 'Titolo', 'Autore', 'ISBN', 'Conservazione',
				'Categoria', 'Collocazione', 'Stato disponibilità'
			],
			function ($out) use ($db, $condLabels) {
				$res = $db->executeQuery("
					SELECT b.bid, b.inventory, b.title, b.author, b.isbn, b.book_condition,
					       b.school_complex, b.room, b.bookcase, b.shelf,
					       GROUP_CONCAT(DISTINCT c.category ORDER BY c.category SEPARATOR ', ') AS categories_list,
					       (SELECT l.status FROM rb_loans l WHERE l.bid = b.bid AND l.status IN ('active', 'reserved') ORDER BY l.id DESC LIMIT 1) AS loan_status
					FROM rb_books b
					LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
					LEFT JOIN rb_categories c ON c.cid = cb.cid
					GROUP BY b.bid
					ORDER BY b.inventory ASC, b.bid ASC
				");
				if ($res) {
					while ($row = $res->fetch_assoc()) {
						$cond = (string) ($row['book_condition'] ?? 'good');
						$ls = (string) ($row['loan_status'] ?? '');
						$avail = $ls === 'active' ? 'In prestito' : ($ls === 'reserved' ? 'Prenotato' : 'Disponibile');
						$loc = 'S' . (int) $row['school_complex'] . '-L' . (int) $row['room'] . '-A' . (int) $row['bookcase'] . '-R' . (int) $row['shelf'];
						fputcsv($out, [
							csv_safe($row['inventory']),
							csv_safe($row['title']),
							csv_safe($row['author']),
							csv_safe($row['isbn']),
							csv_safe($condLabels[$cond] ?? $cond),
							csv_safe($row['categories_list']),
							$loc,
							$avail,
						], ';');
					}
				}
			}
		);
	}
}

// =========================================================================
// 2. LOOKUPS FOR IMPORT FORM
// =========================================================================
$categories = [];
$catMapByName = [];
try {
	$resCat = $db->executeQuery("SELECT cid, category FROM rb_categories ORDER BY category ASC");
	if ($resCat) {
		while ($r = $resCat->fetch_assoc()) {
			$categories[] = $r;
			$catMapByName[mb_strtolower(trim((string) $r['category']), 'UTF-8')] = (int) $r['cid'];
		}
	}
} catch (\Throwable $e) {}

$venues = [];
try {
	$resV = $db->executeQuery("SELECT vid AS id, name FROM rb_venues ORDER BY name ASC");
	if ($resV) {
		while ($r = $resV->fetch_assoc()) {
			$venues[] = $r;
		}
	}
} catch (\Throwable $e) {}

$rooms = [];
try {
	$resR = $db->executeQuery("SELECT rid AS id, name, vid AS school_complex FROM rb_rooms ORDER BY name ASC");
	if ($resR) {
		while ($r = $resR->fetch_assoc()) {
			$rooms[] = $r;
		}
	}
} catch (\Throwable $e) {}

$bookcases = [];
try {
	$resB = $db->executeQuery("SELECT bid AS id, COALESCE(NULLIF(description, ''), code) AS name, room FROM rb_bookcases ORDER BY code ASC, bid ASC");
	if ($resB) {
		while ($r = $resB->fetch_assoc()) {
			$bookcases[] = $r;
		}
	}
} catch (\Throwable $e) {}

// Existing tags map
$tagMapByName = [];
try {
	$resT = $db->executeQuery("SELECT tid, name FROM rb_tags");
	if ($resT) {
		while ($r = $resT->fetch_assoc()) {
			$tagMapByName[mb_strtolower(trim((string) $r['name']), 'UTF-8')] = (int) $r['tid'];
		}
	}
} catch (\Throwable $e) {}

// =========================================================================
// 3. IMPORT CSV BOOKS (POST)
// =========================================================================
$importResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_csv') {
	verify_csrf_token(NORMAL_CALL);

	$dryRun = !empty($_POST['dry_run']);
	$skipDuplicates = !empty($_POST['skip_duplicates']);
	$defaultCatId = (int) ($_POST['default_category'] ?? 0);
	$defaultVenue = (int) ($_POST['default_venue'] ?? 0);
	$defaultRoom = (int) ($_POST['default_room'] ?? 0);
	$defaultBookcase = (int) ($_POST['default_bookcase'] ?? 0);
	$defaultShelf = max(0, (int) ($_POST['default_shelf'] ?? 0));

	$importResult = [
		'dry_run' => $dryRun,
		'total_rows' => 0,
		'imported' => 0,
		'skipped' => 0,
		'errors' => [],
		'preview' => [],
	];

	if (!isset($_FILES['csv_file']) || (int) ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
		$importResult['errors'][] = 'Seleziona un file CSV valido da caricare.';
	} else {
		$tmpPath = $_FILES['csv_file']['tmp_name'];
		$fh = @fopen($tmpPath, 'r');
		if (!$fh) {
			$importResult['errors'][] = 'Impossibile leggere il file CSV caricato.';
		} else {
			$firstLine = fgets($fh);
			if ($firstLine === false) {
				$importResult['errors'][] = 'Il file CSV è vuoto.';
			} else {
				// Strip UTF-8 BOM if present
				$firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
				$delimiter = (substr_count($firstLine, ';') >= substr_count($firstLine, ',')) ? ';' : ',';
				$rawHeaders = str_getcsv($firstLine, $delimiter);
				$headers = [];
				foreach ($rawHeaders as $idx => $h) {
					$key = mb_strtolower(trim((string) $h), 'UTF-8');
					$headers[$key] = $idx;
				}

				// Italian header aliases
				$aliases = [
					'title' => ['title', 'titolo'],
					'author' => ['author', 'autore'],
					'publisher' => ['publisher', 'editore'],
					'isbn' => ['isbn'],
					'publication_year' => ['publication_year', 'anno', 'anno_pubblicazione', 'year'],
					'pages' => ['pages', 'pagine'],
					'language' => ['language', 'lingua'],
					'synopsis' => ['synopsis', 'sinossi', 'descrizione'],
					'book_condition' => ['book_condition', 'condition', 'conservazione', 'stato'],
					'category' => ['category', 'categoria'],
					'tags' => ['tags', 'tag'],
				];

				$colIdx = [];
				foreach ($aliases as $field => $names) {
					$colIdx[$field] = null;
					foreach ($names as $n) {
						if (array_key_exists($n, $headers)) {
							$colIdx[$field] = $headers[$n];
							break;
						}
					}
				}

				if ($colIdx['title'] === null) {
					$importResult['errors'][] = 'Colonna obbligatoria "title" (o "Titolo") non trovata nell\'intestazione CSV.';
				} else {
					$allowedCond = array_keys(\elibrary\Book::getConditions());
					$lineNum = 1;
					$existingIsbns = [];
					if ($skipDuplicates) {
						try {
							$rI = $db->executeQuery("SELECT isbn FROM rb_books WHERE isbn IS NOT NULL AND isbn <> ''");
							if ($rI) {
								while ($rowI = $rI->fetch_assoc()) {
									$existingIsbns[\elibrary\Book::normalizeIsbn((string) $rowI['isbn'])] = true;
								}
							}
						} catch (\Throwable $e) {}
					}

					$insStmt = null;
					$invStmt = null;
					$catStmt = null;
					$tagStmt = null;
					if (!$dryRun) {
						$insStmt = $db->prepare("
							INSERT INTO rb_books (author, title, publisher, pages, publication_year, language, synopsis, book_condition, school_complex, room, bookcase, shelf, inventory, isbn, cover)
							VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
						");
						$invStmt = $db->prepare("UPDATE rb_books SET inventory = ? WHERE bid = ?");
						$catStmt = $db->prepare("INSERT INTO rb_categories_book (cid, bid) VALUES (?, ?)");
						try {
							$tagStmt = $db->prepare("INSERT IGNORE INTO rb_books_tags (bid, tid) VALUES (?, ?)");
						} catch (\Throwable $ignore) {
							$tagStmt = null;
						}
					}

					while (($cols = fgetcsv($fh, 0, $delimiter)) !== false) {
						$lineNum++;
						// Skip completely empty rows
						if (count(array_filter($cols, fn($v) => trim((string) $v) !== '')) === 0) {
							continue;
						}
						$importResult['total_rows']++;

						$get = function (string $field) use ($colIdx, $cols): string {
							$i = $colIdx[$field];
							return ($i !== null && isset($cols[$i])) ? trim((string) $cols[$i]) : '';
						};

						$title = $get('title');
						if ($title === '') {
							$importResult['errors'][] = "Riga {$lineNum}: titolo mancante (saltata).";
							$importResult['skipped']++;
							continue;
						}

						$author = $get('author');
						$publisher = $get('publisher');
						$rawIsbn = $get('isbn');
						$isbnNorm = $rawIsbn !== '' ? \elibrary\Book::normalizeIsbn($rawIsbn) : '';
						$isbnVal = $isbnNorm !== '' ? $isbnNorm : null;

						if ($skipDuplicates && $isbnVal !== null && isset($existingIsbns[$isbnVal])) {
							$importResult['skipped']++;
							continue;
						}

						$yearRaw = (int) $get('publication_year');
						$yearVal = ($yearRaw > 0 && $yearRaw <= (int) date('Y') + 2) ? $yearRaw : null;
						$pagesRaw = (int) $get('pages');
						$pagesVal = $pagesRaw > 0 ? $pagesRaw : null;
						$langVal = $get('language') !== '' ? mb_substr($get('language'), 0, 16, 'UTF-8') : null;
						$synVal = $get('synopsis') !== '' ? $get('synopsis') : null;
						$condRaw = mb_strtolower($get('book_condition'), 'UTF-8');
						$condVal = in_array($condRaw, $allowedCond, true) ? $condRaw : 'good';

						$catRaw = mb_strtolower($get('category'), 'UTF-8');
						$cidVal = ($catRaw !== '' && isset($catMapByName[$catRaw])) ? $catMapByName[$catRaw] : $defaultCatId;

						$tagRaw = $get('tags');
						$rowTagIds = [];
						if ($tagRaw !== '') {
							$parts = preg_split('/[|,]/', $tagRaw);
							foreach ($parts as $p) {
								$tn = mb_strtolower(trim((string) $p), 'UTF-8');
								if ($tn !== '' && isset($tagMapByName[$tn])) {
									$rowTagIds[] = $tagMapByName[$tn];
								}
							}
						}

						if ($dryRun) {
							$importResult['imported']++;
							if (count($importResult['preview']) < 15) {
								$importResult['preview'][] = [
									'line' => $lineNum,
									'title' => $title,
									'author' => $author,
									'isbn' => $isbnVal ?? '',
									'category' => $get('category') !== '' ? $get('category') : '—',
								];
							}
							if ($isbnVal !== null) {
								$existingIsbns[$isbnVal] = true;
							}
							continue;
						}

						try {
							$placeholderCode = '';
							$cover = 'blankbook_th.jpg';
							$insStmt->bind_param(
								"sssiisssiiiisss",
								$author,
								$title,
								$publisher,
								$pagesVal,
								$yearVal,
								$langVal,
								$synVal,
								$condVal,
								$defaultVenue,
								$defaultRoom,
								$defaultBookcase,
								$defaultShelf,
								$placeholderCode,
								$isbnVal,
								$cover
							);
							$insStmt->execute();
							$newBid = (int) $insStmt->insert_id;

							$code = \elibrary\Archive::formatInventoryCode($newBid);
							$invStmt->bind_param("si", $code, $newBid);
							$invStmt->execute();

							if ($cidVal > 0) {
								$catStmt->bind_param("ii", $cidVal, $newBid);
								$catStmt->execute();
							}

							if ($tagStmt && !empty($rowTagIds)) {
								foreach (array_unique($rowTagIds) as $tid) {
									$tagStmt->bind_param("ii", $newBid, $tid);
									$tagStmt->execute();
								}
							}

							if ($isbnVal !== null) {
								$existingIsbns[$isbnVal] = true;
							}
							$importResult['imported']++;
						} catch (\Throwable $e) {
							$importResult['errors'][] = "Riga {$lineNum} ({$title}): errore DB durante l'inserimento.";
							$importResult['skipped']++;
						}
					}

					if ($insStmt) $insStmt->close();
					if ($invStmt) $invStmt->close();
					if ($catStmt) $catStmt->close();
					if ($tagStmt) $tagStmt->close();
				}
			}
			fclose($fh);
		}
	}
}

$drawer_label = "Import / Export e Reportistica";

include "import_export.html.php";
