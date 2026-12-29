<?php

namespace elibrary;

/**
 * Read-only, privacy-safe catalog query service shared by the external API.
 * Never exposes student personal data.
 */
class CatalogService {
	private $db;
	private $loanManager;
	private $tagManager;

	public function __construct($db, ?LoanManager $loanManager = null, ?TagManager $tagManager = null) {
		$this->db = $db;
		$this->loanManager = $loanManager ?: new LoanManager($db);
		$this->tagManager = $tagManager;
	}

	/**
	 * Searches books with filters and pagination.
	 */
	public function searchBooks(array $filters = [], int $page = 1, int $perPage = 20): array {
		$page = max(1, $page);
		$perPage = max(1, min(100, $perPage));
		$offset = ($page - 1) * $perPage;

		if (!class_exists(__NAMESPACE__ . '\\Book')) {
			require_once __DIR__ . '/Book.php';
		}
		Book::ensureSchema($this->db);

		$this->loanManager->expireStaleReservations();
		$where = [];
		$types = '';
		$params = [];

		$q = trim((string) ($filters['q'] ?? ''));
		if ($q !== '') {
			$where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.publisher LIKE ? OR b.inventory LIKE ? OR b.isbn LIKE ?)';
			$like = '%' . $q . '%';
			$types .= 'sssss';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$categoryId = (int) ($filters['category_id'] ?? 0);
		if ($categoryId > 0) {
			$where[] = 'EXISTS (SELECT 1 FROM rb_categories_book cb2 WHERE cb2.bid = b.bid AND cb2.cid = ?)';
			$types .= 'i';
			$params[] = $categoryId;
		}

		$venueId = (int) ($filters['venue'] ?? 0);
		if ($venueId > 0) {
			$where[] = 'r.vid = ?';
			$types .= 'i';
			$params[] = $venueId;
		}

		$roomId = (int) ($filters['room'] ?? 0);
		if ($roomId > 0) {
			$where[] = 'b.room = ?';
			$types .= 'i';
			$params[] = $roomId;
		}

		$tagId = (int) ($filters['tag_id'] ?? 0);
		if ($tagId > 0 && $this->tagManager !== null) {
			$where[] = 'EXISTS (SELECT 1 FROM rb_books_tags bt2 WHERE bt2.bid = b.bid AND bt2.tid = ?)';
			$types .= 'i';
			$params[] = $tagId;
		}

		$availableFilter = isset($filters['available']) ? strtolower(trim((string) $filters['available'])) : '';
		if ($availableFilter === 'true' || $availableFilter === '1') {
			$where[] = 'NOT EXISTS (SELECT 1 FROM rb_loans l2 WHERE l2.bid = b.bid AND l2.status IN (\'reserved\', \'active\'))';
		} else if ($availableFilter === 'false' || $availableFilter === '0') {
			$where[] = 'EXISTS (SELECT 1 FROM rb_loans l2 WHERE l2.bid = b.bid AND l2.status IN (\'reserved\', \'active\'))';
		}

		$whereSql = count($where) > 0 ? (' WHERE ' . implode(' AND ', $where)) : '';

		$sort = strtolower(trim((string) ($filters['sort'] ?? 'title_asc')));
		switch ($sort) {
			case 'title_desc':
				$orderBy = 'b.title DESC, b.bid DESC';
				break;
			case 'author_asc':
				$orderBy = 'b.author ASC, b.title ASC';
				break;
			case 'newest':
				$orderBy = 'b.bid DESC';
				break;
			case 'title_asc':
			default:
				$orderBy = 'b.title ASC, b.bid ASC';
				break;
		}

		$total = 0;
		$countSql = "
			SELECT COUNT(DISTINCT b.bid) AS cnt
			FROM rb_books b
			LEFT JOIN rb_rooms r ON r.rid = b.room
			{$whereSql}
		";
		$countStmt = $this->db->prepare($countSql);
		if ($types !== '') {
			$countStmt->bind_param($types, ...$params);
		}
		$countStmt->execute();
		$countRes = $countStmt->get_result();
		if ($countRes && ($cRow = $countRes->fetch_assoc())) {
			$total = (int) $cRow['cnt'];
		}
		$countStmt->close();

		$sql = "
			SELECT b.bid, b.work_id, b.author, b.title, b.publisher, b.inventory, b.isbn, b.pages,
			       b.publication_year, b.language, b.synopsis, b.book_condition, b.shelf,
			       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
			       MIN(c.cid) AS category_id, MIN(c.category) AS category_name,
			       v.vid AS venue_id, v.code AS venue_code, v.name AS venue_name,
			       r.rid AS room_id, r.code AS room_code, r.name AS room_name,
			       bc.bid AS bookcase_id, bc.code AS bookcase_code, bc.description AS bookcase_name
			FROM rb_books b
			LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
			LEFT JOIN rb_categories c ON c.cid = cb.cid
			LEFT JOIN rb_rooms r ON r.rid = b.room
			LEFT JOIN rb_venues v ON v.vid = r.vid
			LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
			{$whereSql}
			GROUP BY b.bid, b.work_id, b.author, b.title, b.publisher, b.inventory, b.isbn, b.pages,
			         b.publication_year, b.language, b.synopsis, b.book_condition, b.shelf, b.cover,
			         v.vid, v.code, v.name, r.rid, r.code, r.name, bc.bid, bc.code, bc.description
			ORDER BY {$orderBy}
			LIMIT ? OFFSET ?
		";
		$stmt = $this->db->prepare($sql);
		$queryTypes = $types . 'ii';
		$queryParams = array_merge($params, [$perPage, $offset]);
		$stmt->bind_param($queryTypes, ...$queryParams);
		$stmt->execute();
		$res = $stmt->get_result();

		$rows = [];
		$bids = [];
		if ($res) {
			while ($row = $res->fetch_assoc()) {
				$rows[] = $row;
				$bids[] = (int) $row['bid'];
			}
		}
		$stmt->close();

		$tagsMap = [];
		if ($this->tagManager !== null && count($bids) > 0) {
			try {
				$tagsMap = $this->tagManager->getTagsMapForBooks($bids);
			} catch (\Throwable $e) {
				$tagsMap = [];
			}
		}

		$availability = [];
		if (count($bids) > 0) {
			try {
				$availability = $this->loanManager->getBookAvailabilityByIds($bids, false);
			} catch (\Throwable $e) {
				$availability = [];
			}
		}

		$items = [];
		foreach ($rows as $row) {
			$bid = (int) $row['bid'];
			$items[] = $this->formatBookRow($row, $availability[$bid] ?? null, $tagsMap[$bid] ?? []);
		}

		return [
			'items' => $items,
			'meta' => [
				'page' => $page,
				'per_page' => $perPage,
				'total' => $total,
				'total_pages' => (int) ceil($total / $perPage),
			],
		];
	}

	public function getBookById(int $bid): ?array {
		if ($bid <= 0) {
			return null;
		}
		return $this->fetchSingleBook('b.bid = ?', 'i', [$bid]);
	}

	public function getBookByInventory(string $code): ?array {
		$code = trim($code);
		if ($code === '') {
			return null;
		}
		return $this->fetchSingleBook('b.inventory = ?', 's', [$code]);
	}

	private function fetchSingleBook(string $condition, string $types, array $params): ?array {
		if (!class_exists(__NAMESPACE__ . '\\Book')) {
			require_once __DIR__ . '/Book.php';
		}
		Book::ensureSchema($this->db);

		$sql = "
			SELECT b.bid, b.work_id, b.author, b.title, b.publisher, b.inventory, b.isbn, b.pages,
			       b.publication_year, b.language, b.synopsis, b.book_condition, b.shelf,
			       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
			       MIN(c.cid) AS category_id, MIN(c.category) AS category_name,
			       v.vid AS venue_id, v.code AS venue_code, v.name AS venue_name,
			       r.rid AS room_id, r.code AS room_code, r.name AS room_name,
			       bc.bid AS bookcase_id, bc.code AS bookcase_code, bc.description AS bookcase_name
			FROM rb_books b
			LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
			LEFT JOIN rb_categories c ON c.cid = cb.cid
			LEFT JOIN rb_rooms r ON r.rid = b.room
			LEFT JOIN rb_venues v ON v.vid = r.vid
			LEFT JOIN rb_bookcases bc ON bc.bid = b.bookcase
			WHERE {$condition}
			GROUP BY b.bid, b.work_id, b.author, b.title, b.publisher, b.inventory, b.isbn, b.pages,
			         b.publication_year, b.language, b.synopsis, b.book_condition, b.shelf, b.cover,
			         v.vid, v.code, v.name, r.rid, r.code, r.name, bc.bid, bc.code, bc.description
			LIMIT 1
		";
		$stmt = $this->db->prepare($sql);
		$stmt->bind_param($types, ...$params);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		if (!$row) {
			return null;
		}

		$bid = (int) $row['bid'];
		$availability = $this->loanManager->getBookAvailabilityByIds([$bid], false);
		$tags = [];
		if ($this->tagManager !== null) {
			try {
				$tags = $this->tagManager->getTagsForBook($bid);
			} catch (\Throwable $e) {
				$tags = [];
			}
		}

		return $this->formatBookRow($row, $availability[$bid] ?? null, $tags);
	}

	private function formatBookRow(array $row, ?array $loanRow, array $tags): array {
		$coverFile = (string) ($row['cover'] ?? 'blankbook_th.jpg');
		$coverUrl = ROOT_SITE . '/images/covers/' . rawurlencode($coverFile);

		$status = 'available';
		$expectedReturn = null;
		if ($loanRow !== null) {
			$loanStatus = (string) ($loanRow['status'] ?? '');
			if ($loanStatus === LoanManager::STATUS_ACTIVE) {
				$status = 'active';
				$expectedReturn = $loanRow['due_date'] ?? null;
			} else if ($loanStatus === LoanManager::STATUS_RESERVED) {
				$status = 'reserved';
				$expectedReturn = $loanRow['expires_at'] ?? null;
			}
		}

		$formattedTags = [];
		foreach ($tags as $tag) {
			$formattedTags[] = [
				'id' => (int) ($tag['tid'] ?? $tag['id'] ?? 0),
				'name' => (string) ($tag['name'] ?? ''),
				'slug' => (string) ($tag['slug'] ?? ''),
				'color' => (string) ($tag['color'] ?? ''),
			];
		}

		return [
			'id' => (int) $row['bid'],
			'work_id' => isset($row['work_id']) && $row['work_id'] !== null ? (int) $row['work_id'] : null,
			'inventory' => (string) ($row['inventory'] ?? ''),
			'isbn' => isset($row['isbn']) && $row['isbn'] !== '' ? (string) $row['isbn'] : null,
			'title' => (string) ($row['title'] ?? ''),
			'author' => (string) ($row['author'] ?? ''),
			'publisher' => (string) ($row['publisher'] ?? ''),
			'pages' => isset($row['pages']) && $row['pages'] !== null ? (int) $row['pages'] : null,
			'publication_year' => isset($row['publication_year']) && $row['publication_year'] !== null ? (int) $row['publication_year'] : null,
			'language' => isset($row['language']) && $row['language'] !== '' ? (string) $row['language'] : null,
			'synopsis' => isset($row['synopsis']) && $row['synopsis'] !== '' ? (string) $row['synopsis'] : null,
			'condition' => (string) ($row['book_condition'] ?? 'good'),
			'cover_url' => $coverUrl,
			'category' => $row['category_id'] ? [
				'id' => (int) $row['category_id'],
				'name' => (string) ($row['category_name'] ?? ''),
			] : null,
			'tags' => $formattedTags,
			'location' => [
				'venue' => $row['venue_id'] ? [
					'id' => (int) $row['venue_id'],
					'code' => (string) ($row['venue_code'] ?? ''),
					'name' => (string) ($row['venue_name'] ?? ''),
				] : null,
				'room' => $row['room_id'] ? [
					'id' => (int) $row['room_id'],
					'code' => (string) ($row['room_code'] ?? ''),
					'name' => (string) ($row['room_name'] ?? ''),
				] : null,
				'bookcase' => $row['bookcase_id'] ? [
					'id' => (int) $row['bookcase_id'],
					'code' => (string) ($row['bookcase_code'] ?? ''),
					'description' => (string) ($row['bookcase_name'] ?? ''),
				] : null,
				'shelf' => $row['shelf'] !== null ? (int) $row['shelf'] : null,
			],
			'availability' => [
				'available' => ($status === 'available'),
				'status' => $status,
				'until' => $expectedReturn,
			],
		];
	}

	/**
	 * Lists categories with total and available book counts.
	 */
	public function listCategories(): array {
		$this->loanManager->expireStaleReservations();
		$categories = [];
		$res = $this->db->executeQuery("
			SELECT c.cid, c.category,
			       COUNT(DISTINCT cb.bid) AS total_books,
			       COUNT(DISTINCT CASE
			           WHEN NOT EXISTS (
			               SELECT 1 FROM rb_loans l
			               WHERE l.bid = cb.bid AND l.status IN ('reserved', 'active')
			           ) THEN cb.bid
			           ELSE NULL
			       END) AS available_books
			FROM rb_categories c
			LEFT JOIN rb_categories_book cb ON cb.cid = c.cid
			GROUP BY c.cid, c.category
			ORDER BY c.category ASC
		");
		if ($res) {
			while ($row = $res->fetch_assoc()) {
				$categories[] = [
					'id' => (int) $row['cid'],
					'name' => (string) ($row['category'] ?? ''),
					'total_books' => (int) ($row['total_books'] ?? 0),
					'available_books' => (int) ($row['available_books'] ?? 0),
				];
			}
		}
		return $categories;
	}

	/**
	 * Lists venues with nested rooms and bookcases.
	 */
	public function listVenues(): array {
		$venues = [];
		$resV = $this->db->executeQuery("SELECT vid, name, code FROM rb_venues ORDER BY name ASC");
		if ($resV) {
			while ($v = $resV->fetch_assoc()) {
				$vid = (int) $v['vid'];
				$venues[$vid] = [
					'id' => $vid,
					'code' => (string) ($v['code'] ?? ''),
					'name' => (string) ($v['name'] ?? ''),
					'rooms' => [],
				];
			}
		}

		$roomsById = [];
		$resR = $this->db->executeQuery("SELECT rid, vid, name, code FROM rb_rooms ORDER BY name ASC");
		if ($resR) {
			while ($r = $resR->fetch_assoc()) {
				$vid = (int) $r['vid'];
				$rid = (int) $r['rid'];
				if (!isset($venues[$vid])) {
					continue;
				}
				$roomObj = [
					'id' => $rid,
					'code' => (string) ($r['code'] ?? ''),
					'name' => (string) ($r['name'] ?? ''),
					'bookcases' => [],
				];
				$venues[$vid]['rooms'][] = $roomObj;
				$roomsById[$rid] = ['vid' => $vid, 'idx' => count($venues[$vid]['rooms']) - 1];
			}
		}

		$resB = $this->db->executeQuery("SELECT bid, room, code, description, shelves FROM rb_bookcases ORDER BY code ASC, bid ASC");
		if ($resB) {
			while ($b = $resB->fetch_assoc()) {
				$rid = (int) $b['room'];
				if (!isset($roomsById[$rid])) {
					continue;
				}
				$ref = $roomsById[$rid];
				$venues[$ref['vid']]['rooms'][$ref['idx']]['bookcases'][] = [
					'id' => (int) $b['bid'],
					'code' => (string) ($b['code'] ?? ''),
					'description' => (string) ($b['description'] ?? ''),
					'shelves' => isset($b['shelves']) ? (int) $b['shelves'] : null,
				];
			}
		}

		return array_values($venues);
	}

	/**
	 * Returns aggregate privacy-safe catalog statistics.
	 */
	public function getSummaryStats(): array {
		$availability = $this->loanManager->getBookAvailabilityMap();
		$totalBooks = (int) $this->db->executeCount("SELECT COUNT(*) FROM rb_books");
		$categoriesCount = (int) $this->db->executeCount("SELECT COUNT(*) FROM rb_categories");
		$venuesCount = (int) $this->db->executeCount("SELECT COUNT(*) FROM rb_venues");

		$unavailableCount = count($availability);
		$availableBooks = max(0, $totalBooks - $unavailableCount);

		return [
			'total_books' => $totalBooks,
			'available_books' => $availableBooks,
			'unavailable_books' => $unavailableCount,
			'categories_count' => $categoriesCount,
			'venues_count' => $venuesCount,
		];
	}
}
