<?php

namespace elibrary;

/**
 * Manages user-owned favorite books and custom reading lists.
 * Respects AUTO_MIGRATE_SCHEMA unless $force is passed to ensureSchema().
 */
class ReadingListManager {
	const DEFAULT_LIST_NAME = 'Preferiti';

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	public function ensureSchema(bool $force = false): bool {
		if (!$force && defined('AUTO_MIGRATE_SCHEMA') && !AUTO_MIGRATE_SCHEMA) {
			return true;
		}
		if (!$force && self::$schemaChecked) {
			return true;
		}
		try {
			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_reading_lists (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					owner_uid INT UNSIGNED NOT NULL,
					name VARCHAR(80) NOT NULL,
					description VARCHAR(255) NULL DEFAULT NULL,
					is_default TINYINT(1) NOT NULL DEFAULT 0,
					is_shared TINYINT(1) NOT NULL DEFAULT 0,
					target_class_id INT UNSIGNED NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					UNIQUE KEY uq_owner_list_name (owner_uid, name),
					KEY idx_reading_lists_owner (owner_uid),
					KEY idx_reading_lists_shared (is_shared, target_class_id)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_reading_list_items (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					list_id INT UNSIGNED NOT NULL,
					bid INT UNSIGNED NULL DEFAULT NULL,
					ext_title VARCHAR(255) NULL DEFAULT NULL,
					ext_author VARCHAR(255) NULL DEFAULT NULL,
					ext_isbn VARCHAR(32) NULL DEFAULT NULL,
					ext_notes VARCHAR(255) NULL DEFAULT NULL,
					added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					UNIQUE KEY uq_list_book (list_id, bid),
					KEY idx_rli_bid (bid)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_reading_list_targets (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					list_id INT UNSIGNED NOT NULL,
					target_type ENUM('year', 'class') NOT NULL,
					target_value INT UNSIGNED NOT NULL,
					PRIMARY KEY (id),
					UNIQUE KEY uq_rlt_target (list_id, target_type, target_value),
					KEY idx_rlt_lookup (target_type, target_value),
					KEY idx_rlt_list (list_id)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			// Migrate existing rb_reading_lists without sharing columns
			try {
				$rlCols = [];
				$rlColRes = $this->db->executeQuery("SHOW COLUMNS FROM rb_reading_lists");
				if ($rlColRes instanceof \mysqli_result) {
					while ($c = $rlColRes->fetch_assoc()) {
						$rlCols[strtolower((string) $c['Field'])] = $c;
					}
				}
				$rlAlters = [
					'description' => "ADD COLUMN description VARCHAR(255) NULL DEFAULT NULL AFTER name",
					'is_shared' => "ADD COLUMN is_shared TINYINT(1) NOT NULL DEFAULT 0 AFTER is_default",
					'target_class_id' => "ADD COLUMN target_class_id INT UNSIGNED NULL DEFAULT NULL AFTER is_shared",
				];
				foreach ($rlAlters as $colName => $ddl) {
					if (!isset($rlCols[$colName])) {
						$this->db->executeUpdate("ALTER TABLE rb_reading_lists {$ddl}");
					}
				}
			} catch (\Throwable $ignore) {}

			// Migrate existing tables without external book columns
			try {
				$cols = [];
				$colRes = $this->db->executeQuery("SHOW COLUMNS FROM rb_reading_list_items");
				if ($colRes instanceof \mysqli_result) {
					while ($c = $colRes->fetch_assoc()) {
						$cols[strtolower((string) $c['Field'])] = $c;
					}
				}
				if (isset($cols['bid']) && strtoupper((string) ($cols['bid']['Null'] ?? '')) !== 'YES') {
					$this->db->executeUpdate("ALTER TABLE rb_reading_list_items MODIFY bid INT UNSIGNED NULL DEFAULT NULL");
				}
				$alters = [
					'ext_title' => "ADD COLUMN ext_title VARCHAR(255) NULL DEFAULT NULL AFTER bid",
					'ext_author' => "ADD COLUMN ext_author VARCHAR(255) NULL DEFAULT NULL AFTER ext_title",
					'ext_isbn' => "ADD COLUMN ext_isbn VARCHAR(32) NULL DEFAULT NULL AFTER ext_author",
					'ext_notes' => "ADD COLUMN ext_notes VARCHAR(255) NULL DEFAULT NULL AFTER ext_isbn",
				];
				foreach ($alters as $colName => $ddl) {
					if (!isset($cols[$colName])) {
						$this->db->executeUpdate("ALTER TABLE rb_reading_list_items {$ddl}");
					}
				}
			} catch (\Throwable $ignore) {}

			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Ensures the user's default "Preferiti" list exists and returns its ID.
	 */
	public function ensureDefaultList(int $uid): int {
		$this->ensureSchema();
		if ($uid <= 0) {
			return 0;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT id FROM rb_reading_lists
				WHERE owner_uid = ? AND is_default = 1
				LIMIT 1
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res && ($row = $res->fetch_assoc())) {
				$stmt->close();
				return (int) $row['id'];
			}
			$stmt->close();

			$defaultName = self::DEFAULT_LIST_NAME;
			$ins = $this->db->prepare("
				INSERT IGNORE INTO rb_reading_lists (owner_uid, name, is_default)
				VALUES (?, ?, 1)
			");
			$ins->bind_param("is", $uid, $defaultName);
			$ins->execute();
			$newId = (int) $ins->insert_id;
			$ins->close();
			if ($newId > 0) {
				return $newId;
			}

			$stmt2 = $this->db->prepare("SELECT id FROM rb_reading_lists WHERE owner_uid = ? AND name = ? LIMIT 1");
			$stmt2->bind_param("is", $uid, $defaultName);
			$stmt2->execute();
			$res2 = $stmt2->get_result();
			$id = ($res2 && ($r2 = $res2->fetch_assoc())) ? (int) $r2['id'] : 0;
			$stmt2->close();
			return $id;
		} catch (\Throwable $e) {
			return 0;
		}
	}

	/**
	 * Returns all lists owned by the user with item counts (default list first).
	 */
	public function getUserLists(int $uid): array {
		$this->ensureSchema();
		if ($uid <= 0) {
			return [];
		}
		$this->ensureDefaultList($uid);
		$queries = [
			"
				SELECT rl.id, rl.owner_uid, rl.name, rl.description, rl.is_default, rl.is_shared, rl.target_class_id, rl.created_at,
				       c.year AS target_class_year, c.section AS target_class_section,
				       (SELECT COUNT(*) FROM rb_reading_list_items rli WHERE rli.list_id = rl.id) AS item_count
				FROM rb_reading_lists rl
				LEFT JOIN rb_classes c ON c.cid = rl.target_class_id
				WHERE rl.owner_uid = ?
				ORDER BY rl.is_default DESC, rl.name ASC
			",
			"
				SELECT rl.id, rl.owner_uid, rl.name, NULL AS description, rl.is_default, 0 AS is_shared, NULL AS target_class_id, rl.created_at,
				       NULL AS target_class_year, NULL AS target_class_section,
				       (SELECT COUNT(*) FROM rb_reading_list_items rli WHERE rli.list_id = rl.id) AS item_count
				FROM rb_reading_lists rl
				WHERE rl.owner_uid = ?
				ORDER BY rl.is_default DESC, rl.name ASC
			",
		];
		foreach ($queries as $sql) {
			try {
				$stmt = $this->db->prepare($sql);
				if (!$stmt) {
					continue;
				}
				$stmt->bind_param("i", $uid);
				$stmt->execute();
				$res = $stmt->get_result();
				$rows = [];
				if ($res) {
					while ($r = $res->fetch_assoc()) {
						$r['target_class_code'] = trim((string) ($r['target_class_year'] ?? '') . (string) ($r['target_class_section'] ?? ''));
						$rows[] = $r;
					}
				}
				$stmt->close();
				if (!empty($rows)) {
					$listIds = array_map(fn($x) => (int) ($x['id'] ?? 0), $rows);
					$targetsMap = $this->getTargetsForLists($listIds);
					foreach ($rows as &$r) {
						$lid = (int) ($r['id'] ?? 0);
						$t = $targetsMap[$lid] ?? null;
						if ($t && (!empty($t['years']) || !empty($t['class_ids']))) {
							$r['target_years'] = $t['years'];
							$r['target_class_ids'] = $t['class_ids'];
							$r['target_labels'] = $t['labels'];
							$r['target_summary'] = $t['summary'];
						} else if (!empty($r['target_class_id']) && $r['target_class_code'] !== '') {
							$r['target_years'] = [];
							$r['target_class_ids'] = [(int) $r['target_class_id']];
							$r['target_labels'] = ['Classe ' . $r['target_class_code']];
							$r['target_summary'] = 'Classe ' . $r['target_class_code'];
						} else {
							$r['target_years'] = [];
							$r['target_class_ids'] = [];
							$r['target_labels'] = [];
							$r['target_summary'] = '';
						}
					}
					unset($r);
				}
				return $rows;
			} catch (\Throwable $e) {
			}
		}
		return [];
	}

	/**
	 * Returns a fast lookup map bid => true for books in the user's "Preferiti" list.
	 */
	public function getFavoriteBookIdsMap(int $uid): array {
		$this->ensureSchema();
		$map = [];
		if ($uid <= 0) {
			return $map;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT rli.bid
				FROM rb_reading_list_items rli
				INNER JOIN rb_reading_lists rl ON rl.id = rli.list_id
				WHERE rl.owner_uid = ? AND rl.is_default = 1
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$map[(int) $r['bid']] = true;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $map;
	}

	/**
	 * Toggles a book inside the user's default "Preferiti" list.
	 */
	public function toggleFavorite(int $uid, int $bid): array {
		$this->ensureSchema();
		if ($uid <= 0 || $bid <= 0) {
			return ['ok' => false, 'message' => 'Parametri non validi.'];
		}
		$listId = $this->ensureDefaultList($uid);
		if ($listId <= 0) {
			return ['ok' => false, 'message' => 'Impossibile inizializzare la lista Preferiti.'];
		}
		try {
			$chk = $this->db->prepare("SELECT id FROM rb_reading_list_items WHERE list_id = ? AND bid = ? LIMIT 1");
			$chk->bind_param("ii", $listId, $bid);
			$chk->execute();
			$res = $chk->get_result();
			$exists = (bool) ($res && $res->fetch_assoc());
			$chk->close();

			if ($exists) {
				$del = $this->db->prepare("DELETE FROM rb_reading_list_items WHERE list_id = ? AND bid = ?");
				$del->bind_param("ii", $listId, $bid);
				$del->execute();
				$del->close();
				return ['ok' => true, 'favorited' => false, 'message' => 'Libro rimosso dai preferiti.'];
			}

			$ins = $this->db->prepare("INSERT IGNORE INTO rb_reading_list_items (list_id, bid) VALUES (?, ?)");
			$ins->bind_param("ii", $listId, $bid);
			$ins->execute();
			$ins->close();
			return ['ok' => true, 'favorited' => true, 'message' => 'Libro aggiunto ai preferiti!'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'aggiornamento dei preferiti.'];
		}
	}

	/**
	 * Creates a new custom reading list for the user.
	 */
	public function createList(int $uid, string $name): array {
		$this->ensureSchema();
		$name = trim($name);
		if ($uid <= 0 || $name === '') {
			return ['ok' => false, 'message' => 'Inserisci un nome valido per la lista.'];
		}
		if (mb_strlen($name, 'UTF-8') > 80) {
			$name = mb_substr($name, 0, 80, 'UTF-8');
		}
		try {
			$stmt = $this->db->prepare("INSERT INTO rb_reading_lists (owner_uid, name, is_default) VALUES (?, ?, 0)");
			$stmt->bind_param("is", $uid, $name);
			$stmt->execute();
			$newId = (int) $stmt->insert_id;
			$stmt->close();
			return ['ok' => true, 'list_id' => $newId, 'message' => "Lista \"{$name}\" creata."];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Esiste già una lista con questo nome.'];
		}
	}

	/**
	 * Renames a custom reading list owned by the user (cannot rename default list).
	 */
	public function renameList(int $uid, int $listId, string $name): array {
		$this->ensureSchema();
		$name = trim($name);
		if ($uid <= 0 || $listId <= 0 || $name === '') {
			return ['ok' => false, 'message' => 'Nome lista non valido.'];
		}
		if (mb_strlen($name, 'UTF-8') > 80) {
			$name = mb_substr($name, 0, 80, 'UTF-8');
		}
		try {
			$stmt = $this->db->prepare("
				UPDATE rb_reading_lists
				SET name = ?
				WHERE id = ? AND owner_uid = ? AND is_default = 0
			");
			$stmt->bind_param("sii", $name, $listId, $uid);
			$stmt->execute();
			$affected = (int) $stmt->affected_rows;
			$stmt->close();
			if ($affected === 0) {
				return ['ok' => false, 'message' => 'Impossibile rinominare questa lista.'];
			}
			return ['ok' => true, 'message' => "Lista rinominata in \"{$name}\"."];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Nome già utilizzato da un\'altra lista.'];
		}
	}

	/**
	 * Deletes a custom reading list and all its items (cannot delete default list).
	 */
	public function deleteList(int $uid, int $listId): array {
		$this->ensureSchema();
		if ($uid <= 0 || $listId <= 0) {
			return ['ok' => false, 'message' => 'Lista non valida.'];
		}
		try {
			$chk = $this->db->prepare("SELECT id, is_default FROM rb_reading_lists WHERE id = ? AND owner_uid = ? LIMIT 1");
			$chk->bind_param("ii", $listId, $uid);
			$chk->execute();
			$res = $chk->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$chk->close();
			if (!$row || (int) $row['is_default'] === 1) {
				return ['ok' => false, 'message' => 'La lista Preferiti non può essere eliminata.'];
			}

			$delItems = $this->db->prepare("DELETE FROM rb_reading_list_items WHERE list_id = ?");
			$delItems->bind_param("i", $listId);
			$delItems->execute();
			$delItems->close();

			try {
				$delTargets = $this->db->prepare("DELETE FROM rb_reading_list_targets WHERE list_id = ?");
				$delTargets->bind_param("i", $listId);
				$delTargets->execute();
				$delTargets->close();
			} catch (\Throwable $ignore) {}

			$delList = $this->db->prepare("DELETE FROM rb_reading_lists WHERE id = ? AND owner_uid = ?");
			$delList->bind_param("ii", $listId, $uid);
			$delList->execute();
			$delList->close();

			return ['ok' => true, 'message' => 'Lista eliminata.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'eliminazione della lista.'];
		}
	}

	/**
	 * Verifies list ownership before mutating items.
	 */
	private function ownsList(int $uid, int $listId): bool {
		try {
			$stmt = $this->db->prepare("SELECT id FROM rb_reading_lists WHERE id = ? AND owner_uid = ? LIMIT 1");
			$stmt->bind_param("ii", $listId, $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			$ok = (bool) ($res && $res->fetch_assoc());
			$stmt->close();
			return $ok;
		} catch (\Throwable $e) {
			return false;
		}
	}

	public function addBookToList(int $uid, int $listId, int $bid): array {
		$this->ensureSchema();
		if ($uid <= 0 || $listId <= 0 || $bid <= 0 || !$this->ownsList($uid, $listId)) {
			return ['ok' => false, 'message' => 'Lista o libro non valido.'];
		}
		try {
			$stmt = $this->db->prepare("INSERT IGNORE INTO rb_reading_list_items (list_id, bid) VALUES (?, ?)");
			$stmt->bind_param("ii", $listId, $bid);
			$stmt->execute();
			$stmt->close();
			return ['ok' => true, 'message' => 'Libro aggiunto alla lista.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'aggiunta del libro.'];
		}
	}

	/**
	 * Adds an off-catalog (external) book to a list owned by the user.
	 */
	public function addExternalBookToList(int $uid, int $listId, string $title, string $author = '', string $isbn = '', string $notes = ''): array {
		$this->ensureSchema();
		$title = mb_substr(trim($title), 0, 255, 'UTF-8');
		$author = mb_substr(trim($author), 0, 255, 'UTF-8');
		$isbn = mb_substr(preg_replace('/[^0-9Xx\-]/', '', trim($isbn)), 0, 32, 'UTF-8');
		$notes = mb_substr(trim($notes), 0, 255, 'UTF-8');

		if ($uid <= 0 || $listId <= 0 || !$this->ownsList($uid, $listId)) {
			return ['ok' => false, 'message' => 'Lista non valida.'];
		}
		if ($title === '') {
			return ['ok' => false, 'message' => 'Inserisci almeno il titolo del libro.'];
		}

		try {
			$titleLower = mb_strtolower($title, 'UTF-8');
			$chk = $this->db->prepare("
				SELECT id FROM rb_reading_list_items
				WHERE list_id = ? AND bid IS NULL AND LOWER(ext_title) = ?
				LIMIT 1
			");
			$chk->bind_param("is", $listId, $titleLower);
			$chk->execute();
			$res = $chk->get_result();
			$exists = (bool) ($res && $res->fetch_assoc());
			$chk->close();
			if ($exists) {
				return ['ok' => false, 'message' => 'Questo titolo è già presente in questa lista.'];
			}

			$authorVal = $author !== '' ? $author : null;
			$isbnVal = $isbn !== '' ? $isbn : null;
			$notesVal = $notes !== '' ? $notes : null;

			$stmt = $this->db->prepare("
				INSERT INTO rb_reading_list_items (list_id, bid, ext_title, ext_author, ext_isbn, ext_notes)
				VALUES (?, NULL, ?, ?, ?, ?)
			");
			$stmt->bind_param("issss", $listId, $title, $authorVal, $isbnVal, $notesVal);
			$stmt->execute();
			$itemId = (int) $stmt->insert_id;
			$stmt->close();
			return ['ok' => true, 'item_id' => $itemId, 'message' => 'Libro esterno aggiunto alla lista.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'aggiunta del libro esterno.'];
		}
	}

	/**
	 * Removes an entry by its rb_reading_list_items.id (works for both catalog and external books).
	 */
	public function removeItemFromList(int $uid, int $listId, int $itemId): array {
		$this->ensureSchema();
		if ($uid <= 0 || $listId <= 0 || $itemId <= 0 || !$this->ownsList($uid, $listId)) {
			return ['ok' => false, 'message' => 'Lista o elemento non valido.'];
		}
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_reading_list_items WHERE id = ? AND list_id = ?");
			$stmt->bind_param("ii", $itemId, $listId);
			$stmt->execute();
			$stmt->close();
			return ['ok' => true, 'message' => 'Libro rimosso dalla lista.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante la rimozione del libro.'];
		}
	}

	public function removeBookFromList(int $uid, int $listId, int $bid): array {
		$this->ensureSchema();
		if ($uid <= 0 || $listId <= 0 || $bid <= 0 || !$this->ownsList($uid, $listId)) {
			return ['ok' => false, 'message' => 'Lista o libro non valido.'];
		}
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_reading_list_items WHERE list_id = ? AND bid = ?");
			$stmt->bind_param("ii", $listId, $bid);
			$stmt->execute();
			$stmt->close();
			return ['ok' => true, 'message' => 'Libro rimosso dalla lista.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante la rimozione del libro.'];
		}
	}

	/**
	 * Lists books (both catalog and off-catalog external books) contained in a list owned by the user.
	 * Avoids cross-table COALESCE() in SQL to prevent MySQL collation mismatch errors
	 * between legacy rb_books and utf8mb4 rb_reading_list_items.
	 */
	public function getListBooks(int $uid, int $listId): array {
		$this->ensureSchema();
		if ($uid <= 0 || $listId <= 0 || !$this->ownsList($uid, $listId)) {
			return [];
		}
		$rows = [];
		$queries = [
			"
				SELECT rli.id AS item_id,
				       rli.bid,
				       rli.ext_title,
				       rli.ext_author,
				       rli.ext_isbn,
				       rli.ext_notes,
				       rli.added_at,
				       b.title AS book_title,
				       b.author AS book_author,
				       b.publisher AS book_publisher,
				       b.inventory AS book_inventory,
				       b.isbn AS book_isbn,
				       b.cover AS book_cover,
				       MIN(c.category) AS category_name
				FROM rb_reading_list_items rli
				LEFT JOIN rb_books b ON b.bid = rli.bid
				LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
				LEFT JOIN rb_categories c ON c.cid = cb.cid
				WHERE rli.list_id = ?
				GROUP BY rli.id, rli.bid, rli.ext_title, rli.ext_author, rli.ext_isbn, rli.ext_notes, rli.added_at,
				         b.title, b.author, b.publisher, b.inventory, b.isbn, b.cover
				ORDER BY rli.added_at DESC, rli.id DESC
			",
			"
				SELECT rli.id AS item_id,
				       rli.bid,
				       NULL AS ext_title,
				       NULL AS ext_author,
				       NULL AS ext_isbn,
				       NULL AS ext_notes,
				       rli.added_at,
				       b.title AS book_title,
				       b.author AS book_author,
				       b.publisher AS book_publisher,
				       b.inventory AS book_inventory,
				       b.isbn AS book_isbn,
				       b.cover AS book_cover,
				       MIN(c.category) AS category_name
				FROM rb_reading_list_items rli
				LEFT JOIN rb_books b ON b.bid = rli.bid
				LEFT JOIN rb_categories_book cb ON cb.bid = b.bid
				LEFT JOIN rb_categories c ON c.cid = cb.cid
				WHERE rli.list_id = ?
				GROUP BY rli.id, rli.bid, rli.added_at,
				         b.title, b.author, b.publisher, b.inventory, b.isbn, b.cover
				ORDER BY rli.added_at DESC, rli.id DESC
			",
		];

		foreach ($queries as $sql) {
			try {
				$stmt = $this->db->prepare($sql);
				if (!$stmt) {
					continue;
				}
				$stmt->bind_param("i", $listId);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res) {
					while ($r = $res->fetch_assoc()) {
						$bid = !empty($r['bid']) ? (int) $r['bid'] : 0;
						$isExternal = ($bid <= 0);
						$bookTitle = trim((string) ($r['book_title'] ?? ''));
						$extTitle = trim((string) ($r['ext_title'] ?? ''));
						$bookAuthor = trim((string) ($r['book_author'] ?? ''));
						$extAuthor = trim((string) ($r['ext_author'] ?? ''));
						$bookIsbn = trim((string) ($r['book_isbn'] ?? ''));
						$extIsbn = trim((string) ($r['ext_isbn'] ?? ''));
						$bookCover = trim((string) ($r['book_cover'] ?? ''));

						$rows[] = [
							'item_id' => (int) ($r['item_id'] ?? 0),
							'bid' => $bid > 0 ? $bid : null,
							'is_external' => $isExternal,
							'ext_title' => $extTitle,
							'ext_author' => $extAuthor,
							'ext_isbn' => $extIsbn,
							'ext_notes' => trim((string) ($r['ext_notes'] ?? '')),
							'title' => $bookTitle !== '' ? $bookTitle : $extTitle,
							'author' => $bookAuthor !== '' ? $bookAuthor : $extAuthor,
							'publisher' => trim((string) ($r['book_publisher'] ?? '')),
							'inventory' => trim((string) ($r['book_inventory'] ?? '')),
							'isbn' => $bookIsbn !== '' ? $bookIsbn : $extIsbn,
							'cover' => $bookCover !== '' ? $bookCover : 'blankbook_th.jpg',
							'category_name' => trim((string) ($r['category_name'] ?? '')),
							'added_at' => (string) ($r['added_at'] ?? ''),
						];
					}
				}
				$stmt->close();
				return $rows;
			} catch (\Throwable $e) {
				// Try fallback query if ext_* columns are not yet present
				$rows = [];
			}
		}

		return $rows;
	}

	/**
	 * Normalizes an ISBN string (keeps digits and uppercase X only).
	 */
	public static function normalizeIsbn(string $isbn): string {
		return strtoupper((string) preg_replace('/[^0-9Xx]/', '', trim($isbn)));
	}

	/**
	 * Checks external (off-catalog) items with an ISBN against rb_books.
	 * Returns map: item_id => ['bid' => int, 'title' => string, 'author' => string, 'inventory' => string, 'isbn' => string].
	 */
	public function findCatalogMatchesByIsbn(array $items): array {
		$this->ensureSchema();
		$isbnByItem = [];
		$uniqueIsbns = [];

		foreach ($items as $item) {
			if (empty($item['is_external'])) {
				continue;
			}
			$itemId = (int) ($item['item_id'] ?? 0);
			$norm = self::normalizeIsbn((string) ($item['ext_isbn'] ?? ($item['isbn'] ?? '')));
			if ($itemId > 0 && strlen($norm) >= 10) {
				$isbnByItem[$itemId] = $norm;
				$uniqueIsbns[$norm] = true;
			}
		}

		if (empty($uniqueIsbns)) {
			return [];
		}

		$catalogByIsbn = [];
		try {
			$res = $this->db->executeQuery("
				SELECT bid, title, author, inventory, isbn
				FROM rb_books
				WHERE isbn IS NOT NULL AND isbn <> ''
				ORDER BY bid ASC
			");
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$norm = self::normalizeIsbn((string) ($r['isbn'] ?? ''));
					if ($norm !== '' && isset($uniqueIsbns[$norm]) && !isset($catalogByIsbn[$norm])) {
						$catalogByIsbn[$norm] = [
							'bid' => (int) $r['bid'],
							'title' => (string) ($r['title'] ?? ''),
							'author' => (string) ($r['author'] ?? ''),
							'inventory' => (string) ($r['inventory'] ?? ''),
							'isbn' => (string) ($r['isbn'] ?? ''),
						];
					}
				}
			}
		} catch (\Throwable $e) {
			return [];
		}

		$matches = [];
		foreach ($isbnByItem as $itemId => $norm) {
			if (isset($catalogByIsbn[$norm])) {
				$matches[$itemId] = $catalogByIsbn[$norm];
			}
		}
		return $matches;
	}

	/**
	 * Links an external (off-catalog) list entry to a real book in rb_books.
	 * If that book is already present in the same list, removes the duplicate external row.
	 */
	public function linkExternalItemToBook(int $uid, int $listId, int $itemId, int $bid): array {
		$this->ensureSchema();
		if ($uid <= 0 || $listId <= 0 || $itemId <= 0 || $bid <= 0 || !$this->ownsList($uid, $listId)) {
			return ['ok' => false, 'message' => 'Parametri non validi.'];
		}
		try {
			// Verify item belongs to list
			$chkItem = $this->db->prepare("SELECT id FROM rb_reading_list_items WHERE id = ? AND list_id = ? LIMIT 1");
			$chkItem->bind_param("ii", $itemId, $listId);
			$chkItem->execute();
			$rItem = $chkItem->get_result();
			$itemExists = (bool) ($rItem && $rItem->fetch_assoc());
			$chkItem->close();
			if (!$itemExists) {
				return ['ok' => false, 'message' => 'Voce non trovata nella lista.'];
			}

			// Verify book exists in rb_books
			$chkBook = $this->db->prepare("SELECT bid FROM rb_books WHERE bid = ? LIMIT 1");
			$chkBook->bind_param("i", $bid);
			$chkBook->execute();
			$rBook = $chkBook->get_result();
			$bookExists = (bool) ($rBook && $rBook->fetch_assoc());
			$chkBook->close();
			if (!$bookExists) {
				return ['ok' => false, 'message' => 'Libro non trovato nel catalogo.'];
			}

			// Avoid unique key conflict if the book is already in the list
			$chkDup = $this->db->prepare("SELECT id FROM rb_reading_list_items WHERE list_id = ? AND bid = ? AND id <> ? LIMIT 1");
			$chkDup->bind_param("iii", $listId, $bid, $itemId);
			$chkDup->execute();
			$rDup = $chkDup->get_result();
			$dupExists = (bool) ($rDup && $rDup->fetch_assoc());
			$chkDup->close();

			if ($dupExists) {
				$del = $this->db->prepare("DELETE FROM rb_reading_list_items WHERE id = ? AND list_id = ?");
				$del->bind_param("ii", $itemId, $listId);
				$del->execute();
				$del->close();
				return [
					'ok' => true,
					'deduplicated' => true,
					'message' => 'Il libro era già presente in questa lista: voce esterna unita al catalogo.',
				];
			}

			$upd = $this->db->prepare("
				UPDATE rb_reading_list_items
				SET bid = ?, ext_title = NULL, ext_author = NULL, ext_isbn = NULL, ext_notes = NULL
				WHERE id = ? AND list_id = ?
			");
			$upd->bind_param("iii", $bid, $itemId, $listId);
			$upd->execute();
			$upd->close();

			return [
				'ok' => true,
				'deduplicated' => false,
				'message' => 'Voce collegata con successo al libro in catalogo!',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante il collegamento al catalogo.'];
		}
	}

	/**
	 * Formats a school grade/year number into a readable Italian label.
	 */
	public static function formatYearLabel(int $year): string {
		$map = [
			1 => 'Classi prime',
			2 => 'Classi seconde',
			3 => 'Classi terze',
			4 => 'Classi quarte',
			5 => 'Classi quinte',
		];
		return $map[$year] ?? ('Classi ' . $year . 'ª');
	}

	/**
	 * Loads normalized target years and class IDs for the given list IDs.
	 */
	public function getTargetsForLists(array $listIds): array {
		$this->ensureSchema();
		$listIds = array_values(array_unique(array_filter(array_map('intval', $listIds), fn($id) => $id > 0)));
		if (empty($listIds)) {
			return [];
		}

		$out = [];
		foreach ($listIds as $lid) {
			$out[$lid] = ['years' => [], 'class_ids' => [], 'labels' => [], 'summary' => ''];
		}

		$placeholders = implode(',', array_fill(0, count($listIds), '?'));
		$types = str_repeat('i', count($listIds));

		$classCodeMap = [];
		try {
			$clsRes = $this->db->executeQuery("SELECT cid, year, section FROM rb_classes");
			if ($clsRes) {
				while ($c = $clsRes->fetch_assoc()) {
					$code = trim((string) ($c['year'] ?? '') . (string) ($c['section'] ?? ''));
					if ($code !== '') {
						$classCodeMap[(int) $c['cid']] = $code;
					}
				}
			}
		} catch (\Throwable $e) {
		}

		try {
			$stmt = $this->db->prepare("
				SELECT list_id, target_type, target_value
				FROM rb_reading_list_targets
				WHERE list_id IN ({$placeholders})
				ORDER BY target_type ASC, target_value ASC
			");
			if ($stmt) {
				$stmt->bind_param($types, ...$listIds);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res) {
					while ($r = $res->fetch_assoc()) {
						$lid = (int) ($r['list_id'] ?? 0);
						$tType = (string) ($r['target_type'] ?? '');
						$tVal = (int) ($r['target_value'] ?? 0);
						if (!isset($out[$lid]) || $tVal <= 0) {
							continue;
						}
						if ($tType === 'year') {
							$out[$lid]['years'][] = $tVal;
							$out[$lid]['labels'][] = self::formatYearLabel($tVal);
						} else if ($tType === 'class') {
							$out[$lid]['class_ids'][] = $tVal;
							$code = $classCodeMap[$tVal] ?? ('#' . $tVal);
							$out[$lid]['labels'][] = $code;
						}
					}
				}
				$stmt->close();
			}
		} catch (\Throwable $e) {
		}

		foreach ($out as $lid => &$entry) {
			$entry['summary'] = implode(', ', $entry['labels']);
		}
		unset($entry);

		return $out;
	}

	/**
	 * Persists normalized targets in rb_reading_list_targets and mirrors single-class targets to target_class_id.
	 */
	private function saveListTargets(int $listId, bool $allSchool, array $targetYears, array $targetClassIds): ?int {
		$targetYears = array_values(array_unique(array_filter(array_map('intval', $targetYears), fn($y) => $y > 0)));
		$targetClassIds = array_values(array_unique(array_filter(array_map('intval', $targetClassIds), fn($c) => $c > 0)));

		try {
			$del = $this->db->prepare("DELETE FROM rb_reading_list_targets WHERE list_id = ?");
			if ($del) {
				$del->bind_param("i", $listId);
				$del->execute();
				$del->close();
			}
		} catch (\Throwable $e) {
		}

		if ($allSchool || (empty($targetYears) && empty($targetClassIds))) {
			return null;
		}

		try {
			$ins = $this->db->prepare("INSERT IGNORE INTO rb_reading_list_targets (list_id, target_type, target_value) VALUES (?, ?, ?)");
			if ($ins) {
				foreach ($targetYears as $yr) {
					$t = 'year';
					$ins->bind_param("isi", $listId, $t, $yr);
					$ins->execute();
				}
				foreach ($targetClassIds as $cid) {
					$t = 'class';
					$ins->bind_param("isi", $listId, $t, $cid);
					$ins->execute();
				}
				$ins->close();
			}
		} catch (\Throwable $e) {
		}

		// Mirror single-class target into legacy column for backward compatibility
		if (empty($targetYears) && count($targetClassIds) === 1) {
			return $targetClassIds[0];
		}
		return null;
	}

	/**
	 * Creates a reading list with optional description and sharing scope (teacher area).
	 * Supports school-wide ($allSchool = true or empty targets), multiple grades ($targetYears), and multiple classes ($targetClassIds).
	 */
	public function createTeacherList(
		int $uid,
		string $name,
		string $description = '',
		int $isShared = 1,
		?int $targetClassId = null,
		array $targetYears = [],
		array $targetClassIds = [],
		bool $allSchool = false
	): array {
		$this->ensureSchema();
		$name = trim($name);
		$description = mb_substr(trim($description), 0, 255, 'UTF-8');
		$isShared = $isShared ? 1 : 0;

		if (!$allSchool && empty($targetYears) && empty($targetClassIds) && $targetClassId !== null && $targetClassId > 0) {
			$targetClassIds = [(int) $targetClassId];
		}
		if ($allSchool || (empty($targetYears) && empty($targetClassIds))) {
			$allSchool = true;
		}
		$mirrorClassId = (!$allSchool && empty($targetYears) && count($targetClassIds) === 1) ? (int) $targetClassIds[0] : null;

		if ($uid <= 0 || $name === '') {
			return ['ok' => false, 'message' => 'Inserisci un nome valido per la lista.'];
		}
		if (mb_strlen($name, 'UTF-8') > 80) {
			$name = mb_substr($name, 0, 80, 'UTF-8');
		}
		try {
			$descVal = $description !== '' ? $description : null;
			$stmt = $this->db->prepare("
				INSERT INTO rb_reading_lists (owner_uid, name, description, is_default, is_shared, target_class_id)
				VALUES (?, ?, ?, 0, ?, ?)
			");
			$stmt->bind_param("issii", $uid, $name, $descVal, $isShared, $mirrorClassId);
			$stmt->execute();
			$newId = (int) $stmt->insert_id;
			$stmt->close();

			$this->saveListTargets($newId, $allSchool, $targetYears, $targetClassIds);

			return ['ok' => true, 'list_id' => $newId, 'message' => "Lista \"{$name}\" creata."];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Esiste già una lista con questo nome.'];
		}
	}

	/**
	 * Updates name, description, and sharing visibility/targets for a non-default list owned by the user.
	 */
	public function updateListSharing(
		int $uid,
		int $listId,
		string $name,
		string $description = '',
		int $isShared = 1,
		?int $targetClassId = null,
		array $targetYears = [],
		array $targetClassIds = [],
		bool $allSchool = false
	): array {
		$this->ensureSchema();
		$name = trim($name);
		$description = mb_substr(trim($description), 0, 255, 'UTF-8');
		$isShared = $isShared ? 1 : 0;

		if (!$allSchool && empty($targetYears) && empty($targetClassIds) && $targetClassId !== null && $targetClassId > 0) {
			$targetClassIds = [(int) $targetClassId];
		}
		if ($allSchool || (empty($targetYears) && empty($targetClassIds))) {
			$allSchool = true;
		}
		$mirrorClassId = (!$allSchool && empty($targetYears) && count($targetClassIds) === 1) ? (int) $targetClassIds[0] : null;

		if ($uid <= 0 || $listId <= 0 || $name === '') {
			return ['ok' => false, 'message' => 'Dati lista non validi.'];
		}
		if (!$this->ownsList($uid, $listId)) {
			return ['ok' => false, 'message' => 'Lista non trovata o non di tua proprietà.'];
		}
		if (mb_strlen($name, 'UTF-8') > 80) {
			$name = mb_substr($name, 0, 80, 'UTF-8');
		}
		try {
			$descVal = $description !== '' ? $description : null;
			$stmt = $this->db->prepare("
				UPDATE rb_reading_lists
				SET name = ?, description = ?, is_shared = ?, target_class_id = ?
				WHERE id = ? AND owner_uid = ? AND is_default = 0
			");
			$stmt->bind_param("ssiiii", $name, $descVal, $isShared, $mirrorClassId, $listId, $uid);
			$stmt->execute();
			$stmt->close();

			$this->saveListTargets($listId, $allSchool, $targetYears, $targetClassIds);

			return ['ok' => true, 'message' => 'Impostazioni lista aggiornate.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Impossibile aggiornare la lista (nome già in uso?).'];
		}
	}

	/**
	 * Returns all teacher-shared reading lists visible to a student (school-wide, matching grade/year, or matching class).
	 */
	public function getSharedListsForStudent(int $studentCid, int $studentYear = 0): array {
		$this->ensureSchema();
		$rows = [];
		try {
			$stmt = $this->db->prepare("
				SELECT rl.id, rl.owner_uid, rl.name, rl.description, rl.is_shared, rl.target_class_id, rl.created_at,
				       u.firstname AS owner_firstname, u.lastname AS owner_lastname,
				       c.year AS target_class_year, c.section AS target_class_section,
				       (SELECT COUNT(*) FROM rb_reading_list_items rli WHERE rli.list_id = rl.id) AS item_count
				FROM rb_reading_lists rl
				LEFT JOIN rb_users u ON u.uid = rl.owner_uid
				LEFT JOIN rb_classes c ON c.cid = rl.target_class_id
				WHERE rl.is_shared = 1 AND rl.is_default = 0
				ORDER BY rl.name ASC
			");
			$stmt->execute();
			$res = $stmt->get_result();
			$candidates = [];
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$r['owner_name'] = trim((string) ($r['owner_firstname'] ?? '') . ' ' . (string) ($r['owner_lastname'] ?? ''));
					$r['target_class_code'] = trim((string) ($r['target_class_year'] ?? '') . (string) ($r['target_class_section'] ?? ''));
					$candidates[] = $r;
				}
			}
			$stmt->close();

			if (!empty($candidates)) {
				$listIds = array_map(fn($x) => (int) ($x['id'] ?? 0), $candidates);
				$targetsMap = $this->getTargetsForLists($listIds);

				foreach ($candidates as $r) {
					$lid = (int) ($r['id'] ?? 0);
					$t = $targetsMap[$lid] ?? ['years' => [], 'class_ids' => [], 'labels' => [], 'summary' => ''];
					$legacyCid = !empty($r['target_class_id']) ? (int) $r['target_class_id'] : 0;

					$hasMultiTargets = !empty($t['years']) || !empty($t['class_ids']);
					$isSchoolWide = (!$hasMultiTargets && $legacyCid <= 0);
					$visible = $isSchoolWide;

					if (!$visible && $hasMultiTargets) {
						if ($studentCid > 0 && in_array($studentCid, $t['class_ids'], true)) {
							$visible = true;
						} else if ($studentYear > 0 && in_array($studentYear, $t['years'], true)) {
							$visible = true;
						}
					} else if (!$visible && $legacyCid > 0 && $studentCid > 0 && $legacyCid === $studentCid) {
						$visible = true;
					}

					if (!$visible) {
						continue;
					}

					$r['target_years'] = $t['years'];
					$r['target_class_ids'] = $hasMultiTargets ? $t['class_ids'] : ($legacyCid > 0 ? [$legacyCid] : []);
					$r['target_labels'] = $hasMultiTargets ? $t['labels'] : ($r['target_class_code'] !== '' ? ['Classe ' . $r['target_class_code']] : []);
					$r['target_summary'] = $hasMultiTargets ? $t['summary'] : ($r['target_class_code'] !== '' ? ('Classe ' . $r['target_class_code']) : '');
					$r['_is_targeted'] = !$isSchoolWide ? 0 : 1;
					$rows[] = $r;
				}

				usort($rows, function ($a, $b) {
					if ($a['_is_targeted'] !== $b['_is_targeted']) {
						return $a['_is_targeted'] <=> $b['_is_targeted'];
					}
					return strcasecmp((string) $a['name'], (string) $b['name']);
				});
			}
		} catch (\Throwable $e) {
		}
		return $rows;
	}

	/**
	 * Returns books in a teacher-shared list if it is visible to the student's class/year (or school-wide).
	 */
	public function getSharedListBooks(int $listId, int $studentCid, int $studentYear = 0): array {
		$this->ensureSchema();
		if ($listId <= 0) {
			return [];
		}
		$visibleLists = $this->getSharedListsForStudent($studentCid, $studentYear);
		$ownerUid = 0;
		foreach ($visibleLists as $vl) {
			if ((int) ($vl['id'] ?? 0) === $listId) {
				$ownerUid = (int) ($vl['owner_uid'] ?? 0);
				break;
			}
		}
		if ($ownerUid <= 0) {
			return [];
		}
		return $this->getListBooks($ownerUid, $listId);
	}
}
