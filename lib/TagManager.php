<?php

namespace elibrary;

class TagManager {
	const DEFAULT_COLOR = '#5e35b1';

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Palette predefinita di colori accessibili per i badge dei tag.
	 */
	public static function getPalette(): array {
		return [
			'#5e35b1' => 'Viola',
			'#1565c0' => 'Blu',
			'#00796b' => 'Verde acqua',
			'#2e7d32' => 'Verde',
			'#b85600' => 'Arancione',
			'#c62828' => 'Rosso',
			'#ad1457' => 'Magenta',
			'#455a64' => 'Grigio ardesia',
		];
	}

	/**
	 * Normalizza il nome del tag in uno slug univoco minuscolo.
	 */
	public static function slugify(string $name): string {
		$slug = trim($name);
		if (function_exists('mb_strtolower')) {
			$slug = mb_strtolower($slug, 'UTF-8');
		} else {
			$slug = strtolower($slug);
		}
		$trans = [
			'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
			'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
			'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
			'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
			'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
			'ç' => 'c', 'ñ' => 'n',
		];
		$slug = strtr($slug, $trans);
		$slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
		$slug = trim((string) $slug, '-');
		if (strlen($slug) > 60) {
			$slug = rtrim(substr($slug, 0, 60), '-');
		}
		return $slug;
	}

	/**
	 * Valida un codice colore esadecimale (#RRGGBB).
	 */
	public static function normalizeColor(?string $color): string {
		$c = trim((string) $color);
		if (preg_match('/^#[0-9a-fA-F]{6}$/', $c)) {
			return strtolower($c);
		}
		return self::DEFAULT_COLOR;
	}

	/**
	 * Crea o aggiorna automaticamente le tabelle rb_tags e rb_books_tags se necessario.
	 * Sicuro da richiamare più volte; fallisce senza errori fatali se mancano privilegi DDL.
	 */
	public function ensureSchema(bool $force = false): bool {
		if (!$force && defined('AUTO_MIGRATE_SCHEMA') && !AUTO_MIGRATE_SCHEMA) {
			return true;
		}
		if (!$force && self::$schemaChecked) {
			return true;
		}
		try {
			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_tags (
					tid INT UNSIGNED NOT NULL AUTO_INCREMENT,
					name VARCHAR(60) NOT NULL,
					slug VARCHAR(60) NOT NULL,
					color VARCHAR(7) NOT NULL DEFAULT '#5e35b1',
					PRIMARY KEY (tid),
					UNIQUE KEY uq_tags_slug (slug)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_books_tags (
					bid INT UNSIGNED NOT NULL,
					tid INT UNSIGNED NOT NULL,
					PRIMARY KEY (bid, tid),
					KEY idx_books_tags_tid (tid)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			// Migrazione automatica se rb_tags esisteva già senza le colonne name, slug o color
			$columns = [];
			$colRes = $this->db->executeQuery("SHOW COLUMNS FROM rb_tags");
			if ($colRes) {
				while ($col = $colRes->fetch_assoc()) {
					$columns[strtolower((string) $col['Field'])] = true;
				}
			}

			if (!empty($columns) && !isset($columns['name'])) {
				$this->db->executeUpdate("ALTER TABLE rb_tags ADD COLUMN name VARCHAR(60) NOT NULL DEFAULT ''");
				foreach (['tag', 'tag_name', 'label', 'title', 'description'] as $legacyCol) {
					if (isset($columns[$legacyCol])) {
						try {
							$this->db->executeUpdate("UPDATE rb_tags SET name = LEFT(TRIM(`{$legacyCol}`), 60) WHERE name = '' AND `{$legacyCol}` IS NOT NULL");
						} catch (\Throwable $copyEx) {
							// Ignora se la colonna legacy non è copiabile
						}
						break;
					}
				}
				$columns['name'] = true;
			}

			$addedSlug = false;
			if (!empty($columns) && !isset($columns['slug'])) {
				$this->db->executeUpdate("ALTER TABLE rb_tags ADD COLUMN slug VARCHAR(60) NOT NULL DEFAULT ''");
				$columns['slug'] = true;
				$addedSlug = true;
			}
			if (!empty($columns) && !isset($columns['color'])) {
				$this->db->executeUpdate("ALTER TABLE rb_tags ADD COLUMN color VARCHAR(7) NOT NULL DEFAULT '#5e35b1'");
				$columns['color'] = true;
			}

			if ($addedSlug || (!empty($columns) && isset($columns['slug']))) {
				$this->backfillEmptySlugs($columns);
			}
			if ($addedSlug) {
				try {
					$this->db->executeUpdate("ALTER TABLE rb_tags ADD UNIQUE KEY uq_tags_slug (slug)");
				} catch (\Throwable $idxEx) {
					// Indice già presente o permessi insufficienti
				}
			}

			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Popola eventuali slug vuoti su record preesistenti di rb_tags garantendo l'univocità.
	 */
	private function backfillEmptySlugs(array $columns): void {
		if (!isset($columns['tid']) || !isset($columns['name'])) {
			return;
		}
		try {
			$res = $this->db->executeQuery("SELECT tid, name, slug FROM rb_tags ORDER BY tid ASC");
			if (!$res) {
				return;
			}
			$used = [];
			$toUpdate = [];
			while ($row = $res->fetch_assoc()) {
				$tid = (int) $row['tid'];
				$existingSlug = trim((string) ($row['slug'] ?? ''));
				if ($existingSlug !== '') {
					$used[$existingSlug] = true;
				} else {
					$toUpdate[] = [
						'tid' => $tid,
						'name' => (string) ($row['name'] ?? ''),
					];
				}
			}
			if (empty($toUpdate)) {
				return;
			}
			$upd = $this->db->prepare("UPDATE rb_tags SET slug = ? WHERE tid = ?");
			foreach ($toUpdate as $item) {
				$base = self::slugify($item['name']);
				if ($base === '') {
					$base = 'tag-' . $item['tid'];
				}
				$candidate = $base;
				$suffix = 2;
				while (isset($used[$candidate])) {
					$tail = '-' . $suffix;
					$candidate = rtrim(substr($base, 0, 60 - strlen($tail)), '-') . $tail;
					$suffix++;
				}
				$used[$candidate] = true;
				$tid = $item['tid'];
				$upd->bind_param("si", $candidate, $tid);
				$upd->execute();
			}
			$upd->close();
		} catch (\Throwable $e) {
			// Ignora eventuali errori di backfill
		}
	}

	/**
	 * Restituisce tutti i tag con il numero di libri associati.
	 */
	public function getAllTagsWithCounts(): array {
		$this->ensureSchema();
		$tags = [];
		try {
			$res = $this->db->executeQuery("
				SELECT t.tid, t.name, t.slug, t.color, COUNT(bt.bid) AS books
				FROM rb_tags t
				LEFT JOIN rb_books_tags bt ON t.tid = bt.tid
				GROUP BY t.tid, t.name, t.slug, t.color
				ORDER BY t.name ASC
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$tags[] = [
						'tid' => (int) $row['tid'],
						'name' => (string) $row['name'],
						'slug' => (string) $row['slug'],
						'color' => self::normalizeColor($row['color'] ?? ''),
						'books' => (int) ($row['books'] ?? 0),
					];
				}
			}
		} catch (\Throwable $e) {
			return [];
		}
		return $tags;
	}

	/**
	 * Restituisce un singolo tag dato il suo ID.
	 */
	public function getTagById(int $tid): ?array {
		if ($tid <= 0) {
			return null;
		}
		$this->ensureSchema();
		try {
			$stmt = $this->db->prepare("SELECT tid, name, slug, color FROM rb_tags WHERE tid = ? LIMIT 1");
			$stmt->bind_param("i", $tid);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();
			if (!$row) {
				return null;
			}
			return [
				'tid' => (int) $row['tid'],
				'name' => (string) $row['name'],
				'slug' => (string) $row['slug'],
				'color' => self::normalizeColor($row['color'] ?? ''),
			];
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * Crea un nuovo tag verificando che non esista già uno slug identico.
	 */
	public function createTag(string $name, string $color = ''): array {
		$this->ensureSchema();
		$cleanName = trim(preg_replace('/\s+/', ' ', $name));
		if ($cleanName === '') {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Inserisci il nome del tag.'];
		}
		if (function_exists('mb_strlen') ? mb_strlen($cleanName, 'UTF-8') > 60 : strlen($cleanName) > 60) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Il nome del tag non può superare i 60 caratteri.'];
		}
		$slug = self::slugify($cleanName);
		if ($slug === '') {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Nome tag non valido.'];
		}
		$cleanColor = self::normalizeColor($color);

		$check = $this->db->prepare("SELECT tid FROM rb_tags WHERE slug = ? LIMIT 1");
		$check->bind_param("s", $slug);
		$check->execute();
		$res = $check->get_result();
		$existing = $res ? $res->fetch_assoc() : null;
		$check->close();
		if ($existing) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Esiste già un tag con questo nome.'];
		}

		$stmt = $this->db->prepare("INSERT INTO rb_tags (name, slug, color) VALUES (?, ?, ?)");
		$stmt->bind_param("sss", $cleanName, $slug, $cleanColor);
		$stmt->execute();
		$newId = (int) $stmt->insert_id;
		$stmt->close();

		return [
			'ok' => true,
			'status' => 'ok',
			'message' => 'Tag creato',
			'tag' => [
				'tid' => $newId,
				'name' => $cleanName,
				'slug' => $slug,
				'color' => $cleanColor,
				'books' => 0,
			],
		];
	}

	/**
	 * Aggiorna nome e colore di un tag esistente.
	 */
	public function updateTag(int $tid, string $name, string $color = ''): array {
		$this->ensureSchema();
		if ($tid <= 0) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Tag non valido.'];
		}
		$cleanName = trim(preg_replace('/\s+/', ' ', $name));
		if ($cleanName === '') {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Inserisci il nome del tag.'];
		}
		if (function_exists('mb_strlen') ? mb_strlen($cleanName, 'UTF-8') > 60 : strlen($cleanName) > 60) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Il nome del tag non può superare i 60 caratteri.'];
		}
		$slug = self::slugify($cleanName);
		if ($slug === '') {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Nome tag non valido.'];
		}
		$cleanColor = self::normalizeColor($color);

		$check = $this->db->prepare("SELECT tid FROM rb_tags WHERE slug = ? AND tid <> ? LIMIT 1");
		$check->bind_param("si", $slug, $tid);
		$check->execute();
		$res = $check->get_result();
		$existing = $res ? $res->fetch_assoc() : null;
		$check->close();
		if ($existing) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Esiste già un altro tag con questo nome.'];
		}

		$stmt = $this->db->prepare("UPDATE rb_tags SET name = ?, slug = ?, color = ? WHERE tid = ?");
		$stmt->bind_param("sssi", $cleanName, $slug, $cleanColor, $tid);
		$stmt->execute();
		$stmt->close();

		return [
			'ok' => true,
			'status' => 'ok',
			'message' => 'Tag aggiornato',
			'tag' => [
				'tid' => $tid,
				'name' => $cleanName,
				'slug' => $slug,
				'color' => $cleanColor,
			],
		];
	}

	/**
	 * Elimina un tag e tutte le associazioni con i libri.
	 */
	public function deleteTag(int $tid): array {
		$this->ensureSchema();
		if ($tid <= 0) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Tag non valido.'];
		}
		$delLinks = $this->db->prepare("DELETE FROM rb_books_tags WHERE tid = ?");
		$delLinks->bind_param("i", $tid);
		$delLinks->execute();
		$delLinks->close();

		$delTag = $this->db->prepare("DELETE FROM rb_tags WHERE tid = ?");
		$delTag->bind_param("i", $tid);
		$delTag->execute();
		$delTag->close();

		return ['ok' => true, 'status' => 'ok', 'message' => 'Tag eliminato'];
	}

	/**
	 * Restituisce i tag associati a un singolo libro.
	 */
	public function getTagsForBook(int $bid): array {
		if ($bid <= 0) {
			return [];
		}
		$this->ensureSchema();
		$tags = [];
		try {
			$stmt = $this->db->prepare("
				SELECT t.tid, t.name, t.slug, t.color
				FROM rb_tags t
				INNER JOIN rb_books_tags bt ON bt.tid = t.tid
				WHERE bt.bid = ?
				ORDER BY t.name ASC
			");
			$stmt->bind_param("i", $bid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$tags[] = [
						'tid' => (int) $row['tid'],
						'name' => (string) $row['name'],
						'slug' => (string) $row['slug'],
						'color' => self::normalizeColor($row['color'] ?? ''),
					];
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
			return [];
		}
		return $tags;
	}

	/**
	 * Restituisce una mappa [bid => [tag, ...]] per una lista di libri in un'unica query.
	 */
	public function getTagsMapForBooks(array $bids): array {
		$this->ensureSchema();
		$cleanIds = [];
		foreach ($bids as $id) {
			$intId = (int) $id;
			if ($intId > 0) {
				$cleanIds[$intId] = $intId;
			}
		}
		if (empty($cleanIds)) {
			return [];
		}
		$map = [];
		$inList = implode(',', array_values($cleanIds));
		try {
			$res = $this->db->executeQuery("
				SELECT bt.bid, t.tid, t.name, t.slug, t.color
				FROM rb_books_tags bt
				INNER JOIN rb_tags t ON t.tid = bt.tid
				WHERE bt.bid IN ({$inList})
				ORDER BY t.name ASC
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$bid = (int) $row['bid'];
					if (!isset($map[$bid])) {
						$map[$bid] = [];
					}
					$map[$bid][] = [
						'tid' => (int) $row['tid'],
						'name' => (string) $row['name'],
						'slug' => (string) $row['slug'],
						'color' => self::normalizeColor($row['color'] ?? ''),
					];
				}
			}
		} catch (\Throwable $e) {
			return [];
		}
		return $map;
	}

	/**
	 * Sostituisce l'elenco dei tag associati a un libro.
	 */
	public function setBookTags(int $bid, array $tids): void {
		if ($bid <= 0) {
			return;
		}
		$this->ensureSchema();

		$cleanTids = [];
		foreach ($tids as $tid) {
			$intTid = (int) $tid;
			if ($intTid > 0) {
				$cleanTids[$intTid] = $intTid;
			}
		}

		$del = $this->db->prepare("DELETE FROM rb_books_tags WHERE bid = ?");
		$del->bind_param("i", $bid);
		$del->execute();
		$del->close();

		if (empty($cleanTids)) {
			return;
		}

		$inList = implode(',', array_values($cleanTids));
		$validTids = [];
		$res = $this->db->executeQuery("SELECT tid FROM rb_tags WHERE tid IN ({$inList})");
		if ($res) {
			while ($row = $res->fetch_assoc()) {
				$validTids[] = (int) $row['tid'];
			}
		}

		if (empty($validTids)) {
			return;
		}

		$ins = $this->db->prepare("INSERT INTO rb_books_tags (bid, tid) VALUES (?, ?)");
		foreach ($validTids as $tid) {
			$ins->bind_param("ii", $bid, $tid);
			$ins->execute();
		}
		$ins->close();
	}

	/**
	 * Rimuove tutte le associazioni tag di un libro.
	 */
	public function deleteBookTags(int $bid): void {
		if ($bid <= 0) {
			return;
		}
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_books_tags WHERE bid = ?");
			$stmt->bind_param("i", $bid);
			$stmt->execute();
			$stmt->close();
		} catch (\Throwable $e) {
			// Ignora se la tabella non è ancora presente
		}
	}
}
