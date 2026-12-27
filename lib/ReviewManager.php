<?php

namespace elibrary;

/**
 * Manages student book reviews and 1-5 star ratings with librarian moderation.
 * Only students who have borrowed a book (status 'active' or 'returned') may review it.
 */
class ReviewManager {
	const MAX_STANDARD_LENGTH = 600;
	const MAX_EXPERT_LENGTH = 3000;

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Ensures rb_reviews table exists, widens comment to TEXT, and seeds expert_reviews_auto_approve setting.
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
				CREATE TABLE IF NOT EXISTS rb_reviews (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					bid INT UNSIGNED NOT NULL,
					student_uid INT UNSIGNED NOT NULL,
					is_teacher TINYINT(1) NOT NULL DEFAULT 0,
					rating TINYINT UNSIGNED NOT NULL,
					comment TEXT NOT NULL,
					status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
					moderated_by_uid INT UNSIGNED NULL DEFAULT NULL,
					moderated_at DATETIME NULL DEFAULT NULL,
					PRIMARY KEY (id),
					UNIQUE KEY uq_reviews_book_student (bid, student_uid),
					KEY idx_reviews_status_created (status, created_at),
					KEY idx_reviews_bid_status (bid, status)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			// Safely widen legacy VARCHAR(600) column to TEXT for expert long reviews
			try {
				$colRes = $this->db->executeQuery("SHOW COLUMNS FROM rb_reviews LIKE 'comment'");
				if ($colRes && ($col = $colRes->fetch_assoc())) {
					$colType = strtolower((string) ($col['Type'] ?? ''));
					if (strpos($colType, 'varchar') === 0) {
						$this->db->executeUpdate("ALTER TABLE rb_reviews MODIFY comment TEXT NOT NULL");
					}
				}
			} catch (\Throwable $ignore) {}

			// Safely add is_teacher column for teacher reviews
			try {
				$tColRes = $this->db->executeQuery("SHOW COLUMNS FROM rb_reviews LIKE 'is_teacher'");
				if (!$tColRes || $tColRes->num_rows === 0) {
					$this->db->executeUpdate("ALTER TABLE rb_reviews ADD COLUMN is_teacher TINYINT(1) NOT NULL DEFAULT 0 AFTER student_uid");
				}
			} catch (\Throwable $ignore) {}

			// Seed expert_reviews_auto_approve setting (default 0 = moderation required)
			try {
				$chk = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_settings WHERE var = 'expert_reviews_auto_approve'");
				$chk->execute();
				$res = $chk->get_result();
				$row = $res ? $res->fetch_assoc() : null;
				$chk->close();
				if (!$row || (int) $row['cnt'] === 0) {
					$ins = $this->db->prepare("INSERT INTO rb_settings (var, value, readonly) VALUES ('expert_reviews_auto_approve', '0', 0)");
					$ins->execute();
					$ins->close();
					if (isset($_SESSION['__config__']) && is_array($_SESSION['__config__'])) {
						$_SESSION['__config__']['expert_reviews_auto_approve'] = '0';
					}
				}
			} catch (\Throwable $ignore) {}

			// Seed teacher_reviews_auto_approve setting (default 1 = published immediately)
			try {
				$chk = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_settings WHERE var = 'teacher_reviews_auto_approve'");
				$chk->execute();
				$res = $chk->get_result();
				$row = $res ? $res->fetch_assoc() : null;
				$chk->close();
				if (!$row || (int) $row['cnt'] === 0) {
					$ins = $this->db->prepare("INSERT INTO rb_settings (var, value, readonly) VALUES ('teacher_reviews_auto_approve', '1', 0)");
					$ins->execute();
					$ins->close();
					if (isset($_SESSION['__config__']) && is_array($_SESSION['__config__'])) {
						$_SESSION['__config__']['teacher_reviews_auto_approve'] = '1';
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
	 * Reads whether reviews written by 'expert_reviewer' students bypass moderation.
	 */
	public function isExpertAutoApproveEnabled(): bool {
		$this->ensureSchema();
		try {
			$val = $this->db->executeCount("SELECT value FROM rb_settings WHERE var = 'expert_reviews_auto_approve' LIMIT 1");
			return ((int) trim((string) $val)) === 1;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Reads whether reviews written by teachers bypass moderation (default enabled).
	 */
	public function isTeacherAutoApproveEnabled(): bool {
		$this->ensureSchema();
		try {
			$res = $this->db->executeQuery("SELECT value FROM rb_settings WHERE var = 'teacher_reviews_auto_approve' LIMIT 1");
			if ($res && ($row = $res->fetch_assoc())) {
				return ((int) trim((string) $row['value'])) === 1;
			}
			return true;
		} catch (\Throwable $e) {
			return true;
		}
	}

	public static function getStatusLabels(): array {
		return [
			'pending' => 'In attesa',
			'approved' => 'Approvata',
			'rejected' => 'Rifiutata',
		];
	}

	/**
	 * Checks whether the student has borrowed (active or returned) the given book.
	 */
	public function canStudentReview(int $studentUid, int $bid): bool {
		if ($studentUid <= 0 || $bid <= 0) {
			return false;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT id
				FROM rb_loans
				WHERE student_uid = ? AND bid = ? AND status IN ('active', 'returned')
				LIMIT 1
			");
			$stmt->bind_param("ii", $studentUid, $bid);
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
	 * Inserts or updates a student's review for a book.
	 * Expert reviewers may submit longer reviews (up to MAX_EXPERT_LENGTH) and,
	 * when expert_reviews_auto_approve=1, their reviews are published immediately.
	 */
	public function submitReview(int $studentUid, int $bid, int $rating, string $comment = ''): array {
		$this->ensureSchema();
		$rating = (int) $rating;
		$comment = trim($comment);

		$isExpert = false;
		try {
			if (!class_exists(__NAMESPACE__ . '\\BadgeManager')) {
				$bmPath = __DIR__ . '/BadgeManager.php';
				if (file_exists($bmPath)) {
					require_once $bmPath;
				}
			}
			if (class_exists(__NAMESPACE__ . '\\BadgeManager')) {
				$isExpert = (new BadgeManager($this->db))->isExpertReviewer($studentUid);
			}
		} catch (\Throwable $ignore) {}

		$maxLen = $isExpert ? self::MAX_EXPERT_LENGTH : self::MAX_STANDARD_LENGTH;
		if (mb_strlen($comment, 'UTF-8') > $maxLen) {
			$comment = mb_substr($comment, 0, $maxLen, 'UTF-8');
		}

		if ($bid <= 0 || $studentUid <= 0) {
			return ['ok' => false, 'message' => 'Dati non validi.'];
		}
		if ($rating < 1 || $rating > 5) {
			return ['ok' => false, 'message' => 'Seleziona una valutazione da 1 a 5 stelle.'];
		}
		if (!$this->canStudentReview($studentUid, $bid)) {
			return ['ok' => false, 'message' => 'Puoi recensire solo i libri che hai preso in prestito.'];
		}

		$autoApprove = $isExpert && $this->isExpertAutoApproveEnabled();
		$initialStatus = $autoApprove ? 'approved' : 'pending';

		try {
			if ($autoApprove) {
				$stmt = $this->db->prepare("
					INSERT INTO rb_reviews (bid, student_uid, rating, comment, status, created_at, moderated_by_uid, moderated_at)
					VALUES (?, ?, ?, ?, 'approved', NOW(), NULL, NOW())
					ON DUPLICATE KEY UPDATE
						rating = VALUES(rating),
						comment = VALUES(comment),
						status = 'approved',
						moderated_by_uid = NULL,
						moderated_at = NOW()
				");
			} else {
				$stmt = $this->db->prepare("
					INSERT INTO rb_reviews (bid, student_uid, rating, comment, status, created_at)
					VALUES (?, ?, ?, ?, 'pending', NOW())
					ON DUPLICATE KEY UPDATE
						rating = VALUES(rating),
						comment = VALUES(comment),
						status = 'pending',
						moderated_by_uid = NULL,
						moderated_at = NULL
				");
			}
			$stmt->bind_param("iiis", $bid, $studentUid, $rating, $comment);
			$stmt->execute();
			$stmt->close();

			return [
				'ok' => true,
				'status' => $initialStatus,
				'message' => $autoApprove
					? 'Grazie! In quanto Recensore esperto, la tua recensione è stata pubblicata immediatamente.'
					: 'Grazie! La tua recensione è stata inviata ed è in attesa di approvazione del bibliotecario.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante il salvataggio della recensione.'];
		}
	}

	/**
	 * Inserts or updates a teacher's review for any catalog book (no prior loan required).
	 * Supports up to MAX_EXPERT_LENGTH characters, marks is_teacher = 1, and honors teacher_reviews_auto_approve (default 1).
	 */
	public function submitTeacherReview(int $teacherUid, int $bid, int $rating, string $comment = ''): array {
		$this->ensureSchema();
		$rating = (int) $rating;
		$comment = trim($comment);

		if (mb_strlen($comment, 'UTF-8') > self::MAX_EXPERT_LENGTH) {
			$comment = mb_substr($comment, 0, self::MAX_EXPERT_LENGTH, 'UTF-8');
		}

		if ($bid <= 0 || $teacherUid <= 0) {
			return ['ok' => false, 'message' => 'Dati non validi.'];
		}
		if ($rating < 1 || $rating > 5) {
			return ['ok' => false, 'message' => 'Seleziona una valutazione da 1 a 5 stelle.'];
		}

		$autoApprove = $this->isTeacherAutoApproveEnabled();
		$initialStatus = $autoApprove ? 'approved' : 'pending';

		try {
			if ($autoApprove) {
				$stmt = $this->db->prepare("
					INSERT INTO rb_reviews (bid, student_uid, is_teacher, rating, comment, status, created_at, moderated_by_uid, moderated_at)
					VALUES (?, ?, 1, ?, ?, 'approved', NOW(), NULL, NOW())
					ON DUPLICATE KEY UPDATE
						is_teacher = 1,
						rating = VALUES(rating),
						comment = VALUES(comment),
						status = 'approved',
						moderated_by_uid = NULL,
						moderated_at = NOW()
				");
			} else {
				$stmt = $this->db->prepare("
					INSERT INTO rb_reviews (bid, student_uid, is_teacher, rating, comment, status, created_at)
					VALUES (?, ?, 1, ?, ?, 'pending', NOW())
					ON DUPLICATE KEY UPDATE
						is_teacher = 1,
						rating = VALUES(rating),
						comment = VALUES(comment),
						status = 'pending',
						moderated_by_uid = NULL,
						moderated_at = NULL
				");
			}
			$stmt->bind_param("iiis", $bid, $teacherUid, $rating, $comment);
			$stmt->execute();
			$stmt->close();

			return [
				'ok' => true,
				'status' => $initialStatus,
				'message' => $autoApprove
					? 'Recensione docente pubblicata.'
					: 'Recensione docente inviata ed in attesa di moderazione.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante il salvataggio della recensione.'];
		}
	}

	/**
	 * Returns a map bid => review row for the given student.
	 */
	public function getStudentReviewsMap(int $studentUid): array {
		$this->ensureSchema();
		$map = [];
		if ($studentUid <= 0) {
			return $map;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT id, bid, rating, comment, status, created_at, updated_at
				FROM rb_reviews
				WHERE student_uid = ?
			");
			$stmt->bind_param("i", $studentUid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$map[(int) $r['bid']] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $map;
	}

	/**
	 * Returns aggregated approved rating stats: bid => ['avg' => float, 'count' => int].
	 */
	public function getRatingSummaryByBookIds(array $bids): array {
		$this->ensureSchema();
		$clean = array_values(array_unique(array_filter(array_map('intval', $bids), fn($id) => $id > 0)));
		if (empty($clean)) {
			return [];
		}
		$map = [];
		try {
			$ph = implode(',', array_fill(0, count($clean), '?'));
			$types = str_repeat('i', count($clean));
			$stmt = $this->db->prepare("
				SELECT bid, AVG(rating) AS avg_rating, COUNT(*) AS cnt
				FROM rb_reviews
				WHERE status = 'approved' AND bid IN ({$ph})
				GROUP BY bid
			");
			$stmt->bind_param($types, ...$clean);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$map[(int) $r['bid']] = [
						'avg' => round((float) $r['avg_rating'], 1),
						'count' => (int) $r['cnt'],
					];
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {}
		return $map;
	}

	/**
	 * Lists approved reviews for a single book (privacy-safe: first name + last initial only if needed).
	 */
	public function getApprovedReviewsForBook(int $bid, int $limit = 20): array {
		$this->ensureSchema();
		$limit = max(1, min(100, $limit));
		$rows = [];
		try {
			$stmt = $this->db->prepare("
				SELECT r.id, r.bid, r.is_teacher, r.rating, r.comment, r.created_at,
				       u.firstname, u.lastname,
				       CONCAT(c.year, c.section) AS class_label
				FROM rb_reviews r
				LEFT JOIN rb_users u ON u.uid = r.student_uid
				LEFT JOIN rb_classes c ON c.cid = u.class
				WHERE r.bid = ? AND r.status = 'approved'
				ORDER BY r.is_teacher DESC, r.id DESC
				LIMIT ?
			");
			$stmt->bind_param("ii", $bid, $limit);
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

	/**
	 * Counts reviews per status for librarian moderation tabs.
	 */
	public function getCounts(): array {
		$this->ensureSchema();
		$counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
		try {
			$res = $this->db->executeQuery("SELECT status, COUNT(*) AS cnt FROM rb_reviews GROUP BY status");
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$st = (string) ($r['status'] ?? '');
					$c = (int) ($r['cnt'] ?? 0);
					$counts['all'] += $c;
					if (isset($counts[$st])) {
						$counts[$st] += $c;
					}
				}
			}
		} catch (\Throwable $e) {}
		return $counts;
	}

	/**
	 * Lists reviews for the librarian moderation page.
	 */
	public function getReviewsList(string $status = 'pending', int $limit = 150): array {
		$this->ensureSchema();
		$limit = max(1, min(300, $limit));
		$allowed = ['pending', 'approved', 'rejected'];
		$rows = [];
		try {
			$sql = "
				SELECT r.*, b.title, b.author, b.inventory,
				       u.firstname, u.lastname,
				       CONCAT(c.year, c.section) AS class_label
				FROM rb_reviews r
				INNER JOIN rb_books b ON b.bid = r.bid
				LEFT JOIN rb_users u ON u.uid = r.student_uid
				LEFT JOIN rb_classes c ON c.cid = u.class
			";
			if (in_array($status, $allowed, true)) {
				$sql .= " WHERE r.status = ? ORDER BY r.id DESC LIMIT ?";
				$stmt = $this->db->prepare($sql);
				$stmt->bind_param("si", $status, $limit);
			} else {
				$sql .= " ORDER BY FIELD(r.status, 'pending', 'approved', 'rejected'), r.id DESC LIMIT ?";
				$stmt = $this->db->prepare($sql);
				$stmt->bind_param("i", $limit);
			}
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

	/**
	 * Updates moderation status of a review.
	 */
	public function moderate(int $reviewId, string $status, int $moderatorUid): array {
		$this->ensureSchema();
		if ($reviewId <= 0 || !in_array($status, ['approved', 'rejected', 'pending'], true)) {
			return ['ok' => false, 'message' => 'Parametri non validi.'];
		}
		try {
			$stmt = $this->db->prepare("
				UPDATE rb_reviews
				SET status = ?, moderated_by_uid = ?, moderated_at = NOW()
				WHERE id = ?
			");
			$stmt->bind_param("sii", $status, $moderatorUid, $reviewId);
			$stmt->execute();
			$stmt->close();
			$label = $status === 'approved' ? 'approvata' : ($status === 'rejected' ? 'rifiutata' : 'rimessa in attesa');
			return ['ok' => true, 'message' => "Recensione {$label}."];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante la moderazione.'];
		}
	}

	/**
	 * Deletes a review permanently.
	 */
	public function deleteReview(int $reviewId): array {
		$this->ensureSchema();
		if ($reviewId <= 0) {
			return ['ok' => false, 'message' => 'ID recensione non valido.'];
		}
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_reviews WHERE id = ?");
			$stmt->bind_param("i", $reviewId);
			$stmt->execute();
			$stmt->close();
			return ['ok' => true, 'message' => 'Recensione eliminata.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'eliminazione.'];
		}
	}

	/**
	 * Renders a compact 1..5 star string using filled/empty star characters.
	 */
	public static function renderStarsText(float $rating): string {
		$rounded = max(0, min(5, (int) round($rating)));
		return str_repeat('★', $rounded) . str_repeat('☆', 5 - $rounded);
	}
}
