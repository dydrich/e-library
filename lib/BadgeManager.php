<?php

namespace elibrary;

/**
 * Manages automatic reading achievement badges and librarian-assigned special badges
 * (including 'expert_reviewer' which unlocks long reviews and optional auto-approval).
 */
class BadgeManager {
	const BADGE_EXPERT_REVIEWER = 'expert_reviewer';

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Ensures rb_user_badges table exists. Safe to call repeatedly.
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
				CREATE TABLE IF NOT EXISTS rb_user_badges (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					uid INT UNSIGNED NOT NULL,
					badge_code VARCHAR(48) NOT NULL,
					awarded_by_uid INT UNSIGNED NULL DEFAULT NULL,
					awarded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					notes VARCHAR(255) NOT NULL DEFAULT '',
					PRIMARY KEY (id),
					UNIQUE KEY uq_user_badge (uid, badge_code),
					KEY idx_user_badges_code (badge_code)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Static definitions for all automatic and special badges.
	 */
	public static function getBadgeDefinitions(): array {
		return [
			'first_loan' => [
				'code' => 'first_loan',
				'name' => 'Prima lettura',
				'description' => 'Hai preso in prestito il tuo primo libro.',
				'icon' => 'menu_book',
				'color' => '#26a69a',
				'type' => 'auto',
				'goal' => 1,
				'metric' => 'loans',
			],
			'reader_3' => [
				'code' => 'reader_3',
				'name' => 'Lettore costante',
				'description' => 'Hai raggiunto 3 libri presi in prestito.',
				'icon' => 'auto_stories',
				'color' => '#1e88e5',
				'type' => 'auto',
				'goal' => 3,
				'metric' => 'loans',
			],
			'reader_5' => [
				'code' => 'reader_5',
				'name' => 'Lettore appassionato',
				'description' => 'Hai raggiunto 5 libri presi in prestito.',
				'icon' => 'local_library',
				'color' => '#5e35b1',
				'type' => 'auto',
				'goal' => 5,
				'metric' => 'loans',
			],
			'reader_10' => [
				'code' => 'reader_10',
				'name' => 'Divoratore di libri',
				'description' => 'Hai raggiunto 10 libri presi in prestito.',
				'icon' => 'emoji_events',
				'color' => '#d97706',
				'type' => 'auto',
				'goal' => 10,
				'metric' => 'loans',
			],
			'explorer_3' => [
				'code' => 'explorer_3',
				'name' => 'Esploratore di generi',
				'description' => 'Hai letto libri di almeno 3 categorie diverse.',
				'icon' => 'explore',
				'color' => '#00897b',
				'type' => 'auto',
				'goal' => 3,
				'metric' => 'categories',
			],
			'reviewer_1' => [
				'code' => 'reviewer_1',
				'name' => 'Prima voce',
				'description' => 'Hai pubblicato la tua prima recensione approvata.',
				'icon' => 'rate_review',
				'color' => '#ec407a',
				'type' => 'auto',
				'goal' => 1,
				'metric' => 'reviews',
			],
			'reviewer_3' => [
				'code' => 'reviewer_3',
				'name' => 'Critico in erba',
				'description' => 'Hai pubblicato almeno 3 recensioni approvate.',
				'icon' => 'reviews',
				'color' => '#8e24aa',
				'type' => 'auto',
				'goal' => 3,
				'metric' => 'reviews',
			],
			self::BADGE_EXPERT_REVIEWER => [
				'code' => self::BADGE_EXPERT_REVIEWER,
				'name' => 'Recensore esperto',
				'description' => 'Badge speciale assegnato dal bibliotecario: consente recensioni lunghe (fino a 3000 caratteri).',
				'icon' => 'workspace_premium',
				'color' => '#b45309',
				'type' => 'special',
				'goal' => 1,
				'metric' => 'manual',
			],
		];
	}

	/**
	 * Checks whether a student holds a specific manually assigned badge.
	 */
	public function hasBadge(int $uid, string $badgeCode): bool {
		$this->ensureSchema();
		if ($uid <= 0 || trim($badgeCode) === '') {
			return false;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT id
				FROM rb_user_badges
				WHERE uid = ? AND badge_code = ?
				LIMIT 1
			");
			$stmt->bind_param("is", $uid, $badgeCode);
			$stmt->execute();
			$res = $stmt->get_result();
			$ok = (bool) ($res && $res->fetch_assoc());
			$stmt->close();
			return $ok;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Shortcut to check if the student holds the special 'expert_reviewer' badge.
	 */
	public function isExpertReviewer(int $uid): bool {
		return $this->hasBadge($uid, self::BADGE_EXPERT_REVIEWER);
	}

	/**
	 * Assigns a special badge to a student (librarian/admin only).
	 */
	public function awardBadge(int $uid, string $badgeCode, int $awardedByUid, string $notes = ''): array {
		$this->ensureSchema();
		$defs = self::getBadgeDefinitions();
		if ($uid <= 0 || !isset($defs[$badgeCode]) || $defs[$badgeCode]['type'] !== 'special') {
			return ['ok' => false, 'message' => 'Badge speciale o studente non valido.'];
		}
		$notes = mb_substr(trim($notes), 0, 255, 'UTF-8');
		try {
			$stmt = $this->db->prepare("
				INSERT INTO rb_user_badges (uid, badge_code, awarded_by_uid, awarded_at, notes)
				VALUES (?, ?, ?, NOW(), ?)
				ON DUPLICATE KEY UPDATE
					awarded_by_uid = VALUES(awarded_by_uid),
					notes = VALUES(notes)
			");
			$stmt->bind_param("isis", $uid, $badgeCode, $awardedByUid, $notes);
			$stmt->execute();
			$stmt->close();
			return [
				'ok' => true,
				'message' => 'Badge "' . $defs[$badgeCode]['name'] . '" assegnato con successo.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'assegnazione del badge.'];
		}
	}

	/**
	 * Revokes a special badge from a student.
	 */
	public function revokeBadge(int $uid, string $badgeCode): array {
		$this->ensureSchema();
		$defs = self::getBadgeDefinitions();
		if ($uid <= 0 || !isset($defs[$badgeCode])) {
			return ['ok' => false, 'message' => 'Parametri non validi.'];
		}
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_user_badges WHERE uid = ? AND badge_code = ?");
			$stmt->bind_param("is", $uid, $badgeCode);
			$stmt->execute();
			$stmt->close();
			return [
				'ok' => true,
				'message' => 'Badge "' . $defs[$badgeCode]['name'] . '" revocato.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante la revoca del badge.'];
		}
	}

	/**
	 * Computes automatic progress and manually assigned badges for a student.
	 */
	public function getStudentBadges(int $uid): array {
		$this->ensureSchema();
		$metrics = [
			'loans' => 0,
			'categories' => 0,
			'reviews' => 0,
		];
		$manualMap = [];

		try {
			$stmt = $this->db->prepare("
				SELECT COUNT(*) AS cnt
				FROM rb_loans
				WHERE student_uid = ? AND status IN ('active', 'returned')
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res && ($r = $res->fetch_assoc())) {
				$metrics['loans'] = (int) ($r['cnt'] ?? 0);
			}
			$stmt->close();
		} catch (\Throwable $e) {}

		try {
			$stmt = $this->db->prepare("
				SELECT COUNT(DISTINCT cb.cid) AS cnt
				FROM rb_loans l
				INNER JOIN rb_categories_book cb ON cb.bid = l.bid
				WHERE l.student_uid = ? AND l.status IN ('active', 'returned')
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res && ($r = $res->fetch_assoc())) {
				$metrics['categories'] = (int) ($r['cnt'] ?? 0);
			}
			$stmt->close();
		} catch (\Throwable $e) {}

		try {
			$stmt = $this->db->prepare("
				SELECT COUNT(*) AS cnt
				FROM rb_reviews
				WHERE student_uid = ? AND status = 'approved'
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res && ($r = $res->fetch_assoc())) {
				$metrics['reviews'] = (int) ($r['cnt'] ?? 0);
			}
			$stmt->close();
		} catch (\Throwable $e) {}

		try {
			$stmt = $this->db->prepare("
				SELECT badge_code, awarded_at, notes
				FROM rb_user_badges
				WHERE uid = ?
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$manualMap[(string) $r['badge_code']] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}

		$badges = [];
		$earnedCount = 0;
		foreach (self::getBadgeDefinitions() as $code => $def) {
			if ($def['type'] === 'special') {
				$earned = isset($manualMap[$code]);
				$progress = $earned ? 1 : 0;
				$awardedAt = $earned ? (string) ($manualMap[$code]['awarded_at'] ?? '') : '';
				$notes = $earned ? (string) ($manualMap[$code]['notes'] ?? '') : '';
			} else {
				$progress = (int) ($metrics[$def['metric']] ?? 0);
				$earned = ($progress >= (int) $def['goal']);
				$awardedAt = '';
				$notes = '';
			}
			if ($earned) {
				$earnedCount++;
			}
			$badges[] = array_merge($def, [
				'earned' => $earned,
				'progress' => min($progress, (int) $def['goal']),
				'raw_progress' => $progress,
				'awarded_at' => $awardedAt,
				'notes' => $notes,
			]);
		}

		return [
			'metrics' => $metrics,
			'earned_count' => $earnedCount,
			'total_count' => count($badges),
			'is_expert' => isset($manualMap[self::BADGE_EXPERT_REVIEWER]),
			'badges' => $badges,
		];
	}

	/**
	 * Lists active students with their loan/review stats and expert_reviewer status
	 * for the librarian badge management page.
	 */
	public function getStudentsWithExpertStatus(string $search = '', string $filter = 'all', int $limit = 150): array {
		$this->ensureSchema();
		$limit = max(1, min(300, $limit));
		$search = trim($search);
		$rows = [];
		try {
			$where = ["u.active = 1", "EXISTS (SELECT 1 FROM rb_user_roles ur WHERE ur.uid = u.uid AND ur.rid = 3)"];
			$params = [];
			$types = "";

			if ($search !== '') {
				$like = '%' . $search . '%';
				$where[] = "(u.firstname LIKE ? OR u.lastname LIKE ? OR u.username LIKE ? OR CONCAT(c.year, c.section) LIKE ?)";
				$params = [$like, $like, $like, $like];
				$types = "ssss";
			}
			if ($filter === 'expert') {
				$where[] = "ub.id IS NOT NULL";
			} elseif ($filter === 'standard') {
				$where[] = "ub.id IS NULL";
			}

			$sql = "
				SELECT u.uid, u.firstname, u.lastname, u.username,
				       CONCAT(c.year, c.section) AS class_label,
				       ub.id AS expert_badge_id, ub.awarded_at AS expert_awarded_at, ub.notes AS expert_notes,
				       (SELECT COUNT(*) FROM rb_loans l WHERE l.student_uid = u.uid AND l.status IN ('active', 'returned')) AS loans_count,
				       (SELECT COUNT(*) FROM rb_reviews r WHERE r.student_uid = u.uid AND r.status = 'approved') AS approved_reviews
				FROM rb_users u
				LEFT JOIN rb_classes c ON c.cid = u.class
				LEFT JOIN rb_user_badges ub ON ub.uid = u.uid AND ub.badge_code = 'expert_reviewer'
				WHERE " . implode(' AND ', $where) . "
				ORDER BY (ub.id IS NOT NULL) DESC, approved_reviews DESC, loans_count DESC, u.lastname ASC, u.firstname ASC
				LIMIT ?
			";
			$types .= "i";
			$params[] = $limit;
			$stmt = $this->db->prepare($sql);
			$stmt->bind_param($types, ...$params);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$rows[] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $rows;
	}
}
