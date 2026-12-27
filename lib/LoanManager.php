<?php

namespace elibrary;

class LoanManager {
	const STATUS_RESERVED  = 'reserved';
	const STATUS_ACTIVE    = 'active';
	const STATUS_RETURNED  = 'returned';
	const STATUS_CANCELLED = 'cancelled';
	const STATUS_EXPIRED   = 'expired';

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Ensures rb_loans table and default rb_settings keys exist.
	 * Safe to call repeatedly; fails gracefully if DB user lacks DDL privilege.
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
				CREATE TABLE IF NOT EXISTS rb_loans (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					bid INT UNSIGNED NOT NULL,
					student_uid INT UNSIGNED NOT NULL,
					requested_by_uid INT UNSIGNED NOT NULL,
					handled_by_uid INT UNSIGNED NULL DEFAULT NULL,
					cid INT UNSIGNED NULL DEFAULT NULL,
					status VARCHAR(20) NOT NULL DEFAULT 'reserved',
					reserved_at DATETIME NULL DEFAULT NULL,
					expires_at DATETIME NULL DEFAULT NULL,
					loan_date DATETIME NULL DEFAULT NULL,
					due_date DATETIME NULL DEFAULT NULL,
					return_date DATETIME NULL DEFAULT NULL,
					renewals_count INT UNSIGNED NOT NULL DEFAULT 0,
					notes VARCHAR(255) NULL DEFAULT NULL,
					PRIMARY KEY (id),
					KEY idx_loans_bid_status (bid, status),
					KEY idx_loans_student_status (student_uid, status),
					KEY idx_loans_cid_status (cid, status),
					KEY idx_loans_status_expires (status, expires_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			// Migrazione automatica se rb_loans esisteva senza renewals_count
			try {
				$cols = [];
				$colRes = $this->db->executeQuery("SHOW COLUMNS FROM rb_loans");
				if ($colRes) {
					while ($col = $colRes->fetch_assoc()) {
						$cols[strtolower((string) $col['Field'])] = true;
					}
				}
				if (!empty($cols) && !isset($cols['renewals_count'])) {
					$this->db->executeUpdate("ALTER TABLE rb_loans ADD COLUMN renewals_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER return_date");
				}
			} catch (\Throwable $migEx) {
				// Ignora se permessi DDL insufficienti
			}

			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_holds (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					bid INT UNSIGNED NOT NULL,
					student_uid INT UNSIGNED NOT NULL,
					requested_by_uid INT UNSIGNED NOT NULL,
					cid INT UNSIGNED NULL DEFAULT NULL,
					status VARCHAR(20) NOT NULL DEFAULT 'waiting',
					notes VARCHAR(255) NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					promoted_at DATETIME NULL DEFAULT NULL,
					promoted_loan_id INT UNSIGNED NULL DEFAULT NULL,
					PRIMARY KEY (id),
					KEY idx_holds_bid_status_created (bid, status, created_at),
					KEY idx_holds_student_status (student_uid, status),
					KEY idx_holds_cid_status (cid, status)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			$defaults = [
				'max_loans_per_student' => '1',
				'reservation_days' => '5',
				'loan_days' => '30',
				'max_renewals_per_loan' => '1',
				'renewal_days' => '15',
				'student_can_reserve' => '0',
			];
			$checkStmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_settings WHERE var = ?");
			$insStmt = $this->db->prepare("INSERT INTO rb_settings (var, value, readonly) VALUES (?, ?, 0)");
			foreach ($defaults as $var => $val) {
				$checkStmt->bind_param("s", $var);
				$checkStmt->execute();
				$res = $checkStmt->get_result();
				$row = $res ? $res->fetch_assoc() : null;
				if (!$row || (int) $row['cnt'] === 0) {
					$insStmt->bind_param("ss", $var, $val);
					$insStmt->execute();
					if (isset($_SESSION['__config__']) && is_array($_SESSION['__config__'])) {
						$_SESSION['__config__'][$var] = $val;
					}
				}
			}
			$checkStmt->close();
			$insStmt->close();

			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Reads configurable limits from rb_settings with safe defaults.
	 */
	public function getConfig(): array {
		$config = [
			'max_loans_per_student' => 1,
			'reservation_days' => 5,
			'loan_days' => 30,
			'max_renewals_per_loan' => 1,
			'renewal_days' => 15,
			'student_can_reserve' => 0,
		];
		try {
			$res = $this->db->executeQuery("
				SELECT var, value
				FROM rb_settings
				WHERE var IN ('max_loans_per_student', 'reservation_days', 'loan_days', 'max_renewals_per_loan', 'renewal_days', 'student_can_reserve')
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$key = (string) $row['var'];
					$val = (int) trim((string) $row['value']);
					if ($key === 'student_can_reserve') {
						$config[$key] = ($val === 1) ? 1 : 0;
					} else if ($key === 'max_loans_per_student' || $key === 'max_renewals_per_loan') {
						$config[$key] = max(0, $val);
					} else if ($val > 0) {
						$config[$key] = $val;
					}
				}
			}
		} catch (\Throwable $e) {
			// Fall back to defaults
		}
		return $config;
	}

	/**
	 * Marks reservations past their expires_at timestamp as expired.
	 * Throttled per session by LOAN_EXPIRE_THROTTLE_SECONDS (default 300s) unless $force is true.
	 */
	public function expireStaleReservations(bool $force = false): void {
		static $checkedInRequest = false;
		if (!$force && $checkedInRequest) {
			return;
		}
		$throttle = defined('LOAN_EXPIRE_THROTTLE_SECONDS') ? (int) LOAN_EXPIRE_THROTTLE_SECONDS : 300;
		if (!$force && $throttle > 0 && isset($_SESSION['__loans_expired_at__'])) {
			if ((time() - (int) $_SESSION['__loans_expired_at__']) < $throttle) {
				$checkedInRequest = true;
				return;
			}
		}
		try {
			$this->db->executeUpdate("
				UPDATE rb_loans
				SET status = 'expired'
				WHERE status = 'reserved'
				  AND expires_at IS NOT NULL
				  AND expires_at < NOW()
			");
			$checkedInRequest = true;
			if (isset($_SESSION) && is_array($_SESSION)) {
				$_SESSION['__loans_expired_at__'] = time();
			}
		} catch (\Throwable $e) {
			// Ignore if table not yet present
		}
	}

	/**
	 * Returns the active class row managed by the given user (via rb_classes.charged), or null.
	 */
	public function getManagedClassForUser(int $uid): ?array {
		if ($uid <= 0) {
			return null;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT cid, year, section, start, active, charged
				FROM rb_classes
				WHERE charged = ? AND active = 1
				ORDER BY cid ASC
				LIMIT 1
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();
			return $row ?: null;
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * Returns map [bid => loan row] for all currently reserved or active books.
	 */
	public function getBookAvailabilityMap(): array {
		$this->expireStaleReservations();
		$map = [];
		try {
			$res = $this->db->executeQuery("
				SELECT l.id, l.bid, l.student_uid, l.cid, l.status, l.reserved_at, l.expires_at, l.loan_date, l.due_date,
				       u.firstname AS student_first, u.lastname AS student_last
				FROM rb_loans l
				LEFT JOIN rb_users u ON u.uid = l.student_uid
				WHERE l.status IN ('reserved', 'active')
				ORDER BY l.id DESC
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$bid = (int) $row['bid'];
					if (!isset($map[$bid])) {
						$map[$bid] = $row;
					}
				}
			}
		} catch (\Throwable $e) {
			// Return empty availability map
		}
		return $map;
	}

	/**
	 * Returns map [bid => loan row] only for the specified book IDs.
	 * When $includeStudent is false, skips JOIN rb_users and omits personal data.
	 */
	public function getBookAvailabilityByIds(array $bids, bool $includeStudent = false): array {
		$cleanIds = [];
		foreach ($bids as $bid) {
			$id = (int) $bid;
			if ($id > 0) {
				$cleanIds[$id] = $id;
			}
		}
		if (count($cleanIds) === 0) {
			return [];
		}

		$this->expireStaleReservations();
		$ids = array_values($cleanIds);
		$placeholders = implode(',', array_fill(0, count($ids), '?'));
		$types = str_repeat('i', count($ids));

		$map = [];
		try {
			if ($includeStudent) {
				$sql = "
					SELECT l.id, l.bid, l.student_uid, l.cid, l.status, l.reserved_at, l.expires_at, l.loan_date, l.due_date,
					       u.firstname AS student_first, u.lastname AS student_last
					FROM rb_loans l
					LEFT JOIN rb_users u ON u.uid = l.student_uid
					WHERE l.bid IN ({$placeholders}) AND l.status IN ('reserved', 'active')
					ORDER BY l.id DESC
				";
			} else {
				$sql = "
					SELECT l.id, l.bid, l.status, l.reserved_at, l.expires_at, l.loan_date, l.due_date
					FROM rb_loans l
					WHERE l.bid IN ({$placeholders}) AND l.status IN ('reserved', 'active')
					ORDER BY l.id DESC
				";
			}

			$stmt = $this->db->prepare($sql);
			$stmt->bind_param($types, ...$ids);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$bid = (int) $row['bid'];
					if (!isset($map[$bid])) {
						$map[$bid] = $row;
					}
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
			return [];
		}
		return $map;
	}

	/**
	 * Returns classmates of a class with their current active/reserved loan count and active book title.
	 */
	public function getClassStudentsWithLoanStatus(int $cid): array {
		$this->expireStaleReservations();
		$students = [];
		try {
			$stmt = $this->db->prepare("
				SELECT u.uid, u.firstname, u.lastname, u.username, u.active
				FROM rb_users u
				WHERE u.class = ?
				ORDER BY u.lastname ASC, u.firstname ASC
			");
			$stmt->bind_param("i", $cid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$uid = (int) $row['uid'];
					$row['uid'] = $uid;
					$row['reserved_count'] = 0;
					$row['active_count'] = 0;
					$row['total_open'] = 0;
					$row['open_books'] = [];
					$students[$uid] = $row;
				}
			}
			$stmt->close();

			if (count($students) > 0) {
				$lStmt = $this->db->prepare("
					SELECT l.id, l.bid, l.student_uid, l.status, l.expires_at, l.due_date, b.title
					FROM rb_loans l
					INNER JOIN rb_books b ON b.bid = l.bid
					INNER JOIN rb_users u ON u.uid = l.student_uid
					WHERE u.class = ? AND l.status IN ('reserved', 'active')
					ORDER BY l.id DESC
				");
				$lStmt->bind_param("i", $cid);
				$lStmt->execute();
				$lRes = $lStmt->get_result();
				if ($lRes) {
					while ($lr = $lRes->fetch_assoc()) {
						$suid = (int) $lr['student_uid'];
						if (!isset($students[$suid])) {
							continue;
						}
						if ($lr['status'] === self::STATUS_RESERVED) {
							$students[$suid]['reserved_count']++;
						} else if ($lr['status'] === self::STATUS_ACTIVE) {
							$students[$suid]['active_count']++;
						}
						$students[$suid]['total_open']++;
						$students[$suid]['open_books'][] = $lr;
					}
				}
				$lStmt->close();
			}
		} catch (\Throwable $e) {
			// Return whatever was loaded
		}
		return array_values($students);
	}

	/**
	 * Read-only summary report of active loans, reservations, and overdue items for a class.
	 * Returns ['students' => array, 'summary' => array].
	 */
	public function getClassLoansReport(int $cid): array {
		$this->expireStaleReservations();
		$students = [];
		$summary = [
			'total_students' => 0,
			'students_with_loans' => 0,
			'active_loans' => 0,
			'reserved_loans' => 0,
			'overdue_loans' => 0,
		];
		if ($cid <= 0) {
			return ['students' => [], 'summary' => $summary];
		}
		try {
			$stmt = $this->db->prepare("
				SELECT u.uid, u.firstname, u.lastname, u.username, u.active
				FROM rb_users u
				WHERE u.class = ?
				ORDER BY u.lastname ASC, u.firstname ASC
			");
			$stmt->bind_param("i", $cid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$uid = (int) $row['uid'];
					$row['uid'] = $uid;
					$row['reserved_count'] = 0;
					$row['active_count'] = 0;
					$row['overdue_count'] = 0;
					$row['total_open'] = 0;
					$row['open_books'] = [];
					$students[$uid] = $row;
				}
			}
			$stmt->close();

			$summary['total_students'] = count($students);

			if (count($students) > 0) {
				$lStmt = $this->db->prepare("
					SELECT l.id, l.bid, l.student_uid, l.status, l.requested_at, l.expires_at, l.loaned_at, l.due_date,
					       b.title, b.author, b.inventory AS inventory_code,
					       CASE
					           WHEN l.status = 'active' AND l.due_date IS NOT NULL AND l.due_date < NOW() THEN 1
					           ELSE 0
					       END AS is_overdue,
					       CASE
					           WHEN l.status = 'active' AND l.due_date IS NOT NULL AND l.due_date < NOW() THEN DATEDIFF(NOW(), l.due_date)
					           ELSE 0
					       END AS days_overdue
					FROM rb_loans l
					INNER JOIN rb_books b ON b.bid = l.bid
					INNER JOIN rb_users u ON u.uid = l.student_uid
					WHERE u.class = ? AND l.status IN ('reserved', 'active')
					ORDER BY is_overdue DESC, l.due_date ASC, l.id DESC
				");
				$lStmt->bind_param("i", $cid);
				$lStmt->execute();
				$lRes = $lStmt->get_result();
				if ($lRes) {
					while ($lr = $lRes->fetch_assoc()) {
						$suid = (int) $lr['student_uid'];
						if (!isset($students[$suid])) {
							continue;
						}
						$isOverdue = ((int) ($lr['is_overdue'] ?? 0) === 1);
						$lr['is_overdue'] = $isOverdue;
						$lr['days_overdue'] = max(0, (int) ($lr['days_overdue'] ?? 0));
						if ($lr['status'] === self::STATUS_RESERVED) {
							$students[$suid]['reserved_count']++;
							$summary['reserved_loans']++;
						} else if ($lr['status'] === self::STATUS_ACTIVE) {
							$students[$suid]['active_count']++;
							$summary['active_loans']++;
							if ($isOverdue) {
								$students[$suid]['overdue_count']++;
								$summary['overdue_loans']++;
							}
						}
						$students[$suid]['total_open']++;
						$students[$suid]['open_books'][] = $lr;
					}
				}
				$lStmt->close();
			}

			foreach ($students as $st) {
				if ($st['total_open'] > 0) {
					$summary['students_with_loans']++;
				}
			}
		} catch (\Throwable $e) {
			// Return whatever was loaded
		}
		return ['students' => array_values($students), 'summary' => $summary];
	}

	/**
	 * Creates a reservation on behalf of a classmate.
	 * Returns ['ok' => bool, 'message' => string, 'loan_id' => int|null].
	 */
	public function createReservation(int $bid, int $studentUid, int $requestedByUid, int $cid, string $notes = '', bool $enforceClassScope = true): array {
		$this->ensureSchema();
		$this->expireStaleReservations();
		$cfg = $this->getConfig();
		$maxLoans = $cfg['max_loans_per_student'];
		$reservationDays = $cfg['reservation_days'];
		$notes = mb_substr(trim($notes), 0, 250, 'UTF-8');

		if ($bid <= 0 || $studentUid <= 0 || ($enforceClassScope && $cid <= 0)) {
			return ['ok' => false, 'message' => 'Dati prenotazione non validi.'];
		}

		try {
			$this->db->executeUpdate("BEGIN");

			// Verify book exists
			$bStmt = $this->db->prepare("SELECT bid, title FROM rb_books WHERE bid = ? LIMIT 1");
			$bStmt->bind_param("i", $bid);
			$bStmt->execute();
			$bRes = $bStmt->get_result();
			$bookRow = $bRes ? $bRes->fetch_assoc() : null;
			$bStmt->close();
			if (!$bookRow) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Il libro selezionato non esiste in catalogo.'];
			}

			// Verify student exists (and belongs to the managed class when enforceClassScope is true)
			if ($enforceClassScope) {
				$sStmt = $this->db->prepare("SELECT uid, firstname, lastname, class FROM rb_users WHERE uid = ? AND class = ? LIMIT 1");
				$sStmt->bind_param("ii", $studentUid, $cid);
			} else {
				$sStmt = $this->db->prepare("SELECT uid, firstname, lastname, class FROM rb_users WHERE uid = ? LIMIT 1");
				$sStmt->bind_param("i", $studentUid);
			}
			$sStmt->execute();
			$sRes = $sStmt->get_result();
			$studRow = $sRes ? $sRes->fetch_assoc() : null;
			$sStmt->close();
			if (!$studRow) {
				$this->db->executeUpdate("ROLLBACK");
				$msg = $enforceClassScope
					? 'Puoi prenotare libri solo per gli studenti della tua classe.'
					: 'Studente non trovato.';
				return ['ok' => false, 'message' => $msg];
			}
			if (!$enforceClassScope && $cid <= 0) {
				$cid = !empty($studRow['class']) ? (int) $studRow['class'] : 0;
			}

			// Lock & check book availability
			$availStmt = $this->db->prepare("SELECT id, status FROM rb_loans WHERE bid = ? AND status IN ('reserved', 'active') LIMIT 1 FOR UPDATE");
			$availStmt->bind_param("i", $bid);
			$availStmt->execute();
			$availRes = $availStmt->get_result();
			$existing = $availRes ? $availRes->fetch_assoc() : null;
			$availStmt->close();
			if ($existing) {
				$this->db->executeUpdate("ROLLBACK");
				$msg = ($existing['status'] === self::STATUS_ACTIVE)
					? 'Questo libro risulta attualmente in prestito.'
					: 'Questo libro è già stato prenotato.';
				return ['ok' => false, 'message' => $msg];
			}

			// Check per-student active + reserved limit
			if ($maxLoans > 0) {
				$cntStmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_loans WHERE student_uid = ? AND status IN ('reserved', 'active')");
				$cntStmt->bind_param("i", $studentUid);
				$cntStmt->execute();
				$cntRes = $cntStmt->get_result();
				$cntRow = $cntRes ? $cntRes->fetch_assoc() : null;
				$cntStmt->close();
				$openCount = $cntRow ? (int) $cntRow['cnt'] : 0;
				if ($openCount >= $maxLoans) {
					$this->db->executeUpdate("ROLLBACK");
					$studName = trim($studRow['firstname'] . ' ' . $studRow['lastname']);
					$limitWord = $maxLoans === 1 ? '1 libro' : ($maxLoans . ' libri');
					return ['ok' => false, 'message' => $studName . ' ha già raggiunto il limite massimo di ' . $limitWord . ' tra prestiti e prenotazioni.'];
				}
			}

			$insStmt = $this->db->prepare("
				INSERT INTO rb_loans (bid, student_uid, requested_by_uid, cid, status, reserved_at, expires_at, notes)
				VALUES (?, ?, ?, ?, 'reserved', NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), ?)
			");
			$notesParam = ($notes !== '') ? $notes : null;
			$insStmt->bind_param("iiiiis", $bid, $studentUid, $requestedByUid, $cid, $reservationDays, $notesParam);
			$insStmt->execute();
			$loanId = (int) $insStmt->insert_id;
			$insStmt->close();

			$this->db->executeUpdate("COMMIT");
			$studName = trim($studRow['firstname'] . ' ' . $studRow['lastname']);
			return [
				'ok' => true,
				'loan_id' => $loanId,
				'message' => 'Prenotazione registrata per ' . $studName . ' (valida ' . $reservationDays . ' giorni).',
			];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante la registrazione della prenotazione.'];
		}
	}

	/**
	 * Cancels a pending reservation (reserved -> cancelled).
	 */
	public function cancelReservation(int $loanId, int $actorUid, bool $isLibrarian = false, int $managedCid = 0): array {
		$this->ensureSchema();
		if ($loanId <= 0) {
			return ['ok' => false, 'message' => 'Prenotazione non valida.'];
		}

		try {
			$this->db->executeUpdate("BEGIN");
			$stmt = $this->db->prepare("SELECT id, cid, status FROM rb_loans WHERE id = ? LIMIT 1 FOR UPDATE");
			$stmt->bind_param("i", $loanId);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();

			if (!$row) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Prenotazione non trovata.'];
			}
			if ($row['status'] !== self::STATUS_RESERVED) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Solo le prenotazioni in attesa possono essere annullate.'];
			}
			if (!$isLibrarian && (int) $row['cid'] !== $managedCid) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Non sei autorizzato ad annullare questa prenotazione.'];
			}

			$upd = $this->db->prepare("UPDATE rb_loans SET status = 'cancelled', handled_by_uid = ? WHERE id = ?");
			$upd->bind_param("ii", $actorUid, $loanId);
			$upd->execute();
			$upd->close();

			$this->db->executeUpdate("COMMIT");
			return ['ok' => true, 'message' => 'Prenotazione annullata. Il libro è di nuovo disponibile.'];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => "Errore durante l'annullamento della prenotazione."];
		}
	}

	/**
	 * Confirms physical handover of a reserved book (reserved -> active).
	 */
	public function confirmLoan(int $loanId, int $librarianUid): array {
		$this->ensureSchema();
		$this->expireStaleReservations();
		$cfg = $this->getConfig();
		$loanDays = $cfg['loan_days'];

		if ($loanId <= 0) {
			return ['ok' => false, 'message' => 'Richiesta non valida.'];
		}

		try {
			$this->db->executeUpdate("BEGIN");
			$stmt = $this->db->prepare("SELECT id, status FROM rb_loans WHERE id = ? LIMIT 1 FOR UPDATE");
			$stmt->bind_param("i", $loanId);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();

			if (!$row) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Prenotazione non trovata.'];
			}
			if ($row['status'] !== self::STATUS_RESERVED) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Questa prenotazione non è più attiva o è scaduta.'];
			}

			$upd = $this->db->prepare("
				UPDATE rb_loans
				SET status = 'active',
				    loan_date = NOW(),
				    due_date = DATE_ADD(NOW(), INTERVAL ? DAY),
				    handled_by_uid = ?
				WHERE id = ?
			");
			$upd->bind_param("iii", $loanDays, $librarianUid, $loanId);
			$upd->execute();
			$upd->close();

			$this->db->executeUpdate("COMMIT");
			return ['ok' => true, 'message' => 'Consegna confermata: prestito avviato (' . $loanDays . ' giorni).'];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante la conferma del prestito.'];
		}
	}

	/**
	 * Registers book return (active -> returned).
	 */
	public function returnLoan(int $loanId, int $librarianUid): array {
		$this->ensureSchema();
		if ($loanId <= 0) {
			return ['ok' => false, 'message' => 'Prestito non valido.'];
		}

		try {
			$this->db->executeUpdate("BEGIN");
			$stmt = $this->db->prepare("SELECT id, bid, status FROM rb_loans WHERE id = ? LIMIT 1 FOR UPDATE");
			$stmt->bind_param("i", $loanId);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();

			if (!$row) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Prestito non trovato.'];
			}
			if ($row['status'] !== self::STATUS_ACTIVE) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Questo prestito non risulta in corso.'];
			}

			$bid = (int) $row['bid'];
			$upd = $this->db->prepare("
				UPDATE rb_loans
				SET status = 'returned',
				    return_date = NOW(),
				    handled_by_uid = ?
				WHERE id = ?
			");
			$upd->bind_param("ii", $librarianUid, $loanId);
			$upd->execute();
			$upd->close();

			// Auto-promote oldest waiting hold in FIFO queue if present
			$promotedStudent = '';
			$promotedLoanId = null;
			try {
				$hStmt = $this->db->prepare("
					SELECT h.id, h.student_uid, h.requested_by_uid, h.cid, h.notes,
					       u.firstname, u.lastname
					FROM rb_holds h
					INNER JOIN rb_users u ON u.uid = h.student_uid
					WHERE h.bid = ? AND h.status = 'waiting'
					ORDER BY h.created_at ASC, h.id ASC
					LIMIT 1
					FOR UPDATE
				");
				$hStmt->bind_param("i", $bid);
				$hStmt->execute();
				$hRes = $hStmt->get_result();
				$nextHold = $hRes ? $hRes->fetch_assoc() : null;
				$hStmt->close();

				if ($nextHold) {
					$cfg = $this->getConfig();
					$reservationDays = max(1, (int) ($cfg['reservation_days'] ?? 5));
					$holdNotes = trim((string) ($nextHold['notes'] ?? ''));
					$resNotes = $holdNotes !== '' ? ('[Lista d\'attesa] ' . $holdNotes) : 'Promosso automaticamente dalla lista d\'attesa';
					$resNotes = mb_substr($resNotes, 0, 250, 'UTF-8');

					$pCid = $nextHold['cid'] !== null ? (int) $nextHold['cid'] : null;
					$insRes = $this->db->prepare("
						INSERT INTO rb_loans (bid, student_uid, requested_by_uid, handled_by_uid, cid, status, reserved_at, expires_at, notes)
						VALUES (?, ?, ?, ?, ?, 'reserved', NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), ?)
					");
					$pStudentUid = (int) $nextHold['student_uid'];
					$pReqUid = (int) $nextHold['requested_by_uid'];
					$insRes->bind_param("iiiiiis", $bid, $pStudentUid, $pReqUid, $librarianUid, $pCid, $reservationDays, $resNotes);
					$insRes->execute();
					$promotedLoanId = (int) $insRes->insert_id;
					$insRes->close();

					$pHoldId = (int) $nextHold['id'];
					$uHold = $this->db->prepare("
						UPDATE rb_holds
						SET status = 'promoted', promoted_at = NOW(), promoted_loan_id = ?
						WHERE id = ?
					");
					$uHold->bind_param("ii", $promotedLoanId, $pHoldId);
					$uHold->execute();
					$uHold->close();

					$promotedStudent = trim((string) ($nextHold['firstname'] ?? '') . ' ' . (string) ($nextHold['lastname'] ?? ''));
				}
			} catch (\Throwable $ignore) {
				// If rb_holds does not exist yet, keep return successful
			}

			$this->db->executeUpdate("COMMIT");
			if ($promotedStudent !== '') {
				if ($promotedLoanId > 0) {
					try {
						if (!class_exists(__NAMESPACE__ . '\\NotificationManager')) {
							$nmPath = __DIR__ . '/NotificationManager.php';
							if (file_exists($nmPath)) {
								require_once $nmPath;
							}
						}
						if (class_exists(__NAMESPACE__ . '\\NotificationManager')) {
							(new NotificationManager($this->db))->notifyReservationReady((int) $promotedLoanId, true);
						}
					} catch (\Throwable $ignore) {
						// Mail/notification errors must never break book return
					}
				}
				return [
					'ok' => true,
					'message' => 'Restituzione registrata. Libro automaticamente prenotato per ' . $promotedStudent . ' (dalla lista d\'attesa).',
					'promoted_loan_id' => $promotedLoanId,
				];
			}
			return ['ok' => true, 'message' => 'Restituzione registrata. Il libro è di nuovo disponibile.'];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante la registrazione della restituzione.'];
		}
	}

	/**
	 * Renews an active loan by extending due_date (active -> active, renewals_count + 1).
	 * Blocks renewal if disabled in config, max renewals reached, or another reservation/hold is pending.
	 */
	public function renewLoan(int $loanId, int $librarianUid): array {
		$this->ensureSchema();
		$this->expireStaleReservations();
		$cfg = $this->getConfig();
		$maxRenewals = (int) ($cfg['max_renewals_per_loan'] ?? 1);
		$renewalDays = (int) ($cfg['renewal_days'] ?? 15);

		if ($loanId <= 0) {
			return ['ok' => false, 'message' => 'Prestito non valido.'];
		}
		if ($maxRenewals <= 0) {
			return ['ok' => false, 'message' => 'I rinnovi dei prestiti sono disabilitati nelle impostazioni.'];
		}
		if ($renewalDays <= 0) {
			$renewalDays = 15;
		}

		try {
			$this->db->executeUpdate("BEGIN");
			$stmt = $this->db->prepare("
				SELECT id, bid, status, due_date, renewals_count
				FROM rb_loans
				WHERE id = ?
				LIMIT 1
				FOR UPDATE
			");
			$stmt->bind_param("i", $loanId);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();

			if (!$row) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Prestito non trovato.'];
			}
			if ($row['status'] !== self::STATUS_ACTIVE) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Solo i prestiti in corso possono essere rinnovati.'];
			}

			$currentRenewals = (int) ($row['renewals_count'] ?? 0);
			if ($currentRenewals >= $maxRenewals) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Limite massimo di rinnovi raggiunto (' . $currentRenewals . '/' . $maxRenewals . ').'];
			}

			$bid = (int) $row['bid'];
			$resStmt = $this->db->prepare("SELECT id FROM rb_loans WHERE bid = ? AND status = 'reserved' AND id <> ? LIMIT 1 FOR UPDATE");
			$resStmt->bind_param("ii", $bid, $loanId);
			$resStmt->execute();
			$resCheck = $resStmt->get_result();
			$hasPendingReservation = ($resCheck && $resCheck->fetch_assoc());
			$resStmt->close();

			if ($hasPendingReservation) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Impossibile rinnovare: il libro ha già una prenotazione in attesa.'];
			}

			// Also block renewal if someone is waiting in the hold queue
			$hasHold = false;
			try {
				$hqStmt = $this->db->prepare("SELECT id FROM rb_holds WHERE bid = ? AND status = 'waiting' LIMIT 1 FOR UPDATE");
				$hqStmt->bind_param("i", $bid);
				$hqStmt->execute();
				$hqRes = $hqStmt->get_result();
				$hasHold = ($hqRes && $hqRes->fetch_assoc());
				$hqStmt->close();
			} catch (\Throwable $ignore) {
			}

			if ($hasHold) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Impossibile rinnovare: ci sono studenti in lista d\'attesa per questo libro.'];
			}

			// Extend from due_date if still in the future, otherwise from NOW()
			$upd = $this->db->prepare("
				UPDATE rb_loans
				SET due_date = DATE_ADD(
					CASE WHEN due_date IS NOT NULL AND due_date > NOW() THEN due_date ELSE NOW() END,
					INTERVAL ? DAY
				),
				    renewals_count = renewals_count + 1,
				    handled_by_uid = ?
				WHERE id = ?
			");
			$upd->bind_param("iii", $renewalDays, $librarianUid, $loanId);
			$upd->execute();
			$upd->close();

			$afterStmt = $this->db->prepare("SELECT due_date, renewals_count FROM rb_loans WHERE id = ? LIMIT 1");
			$afterStmt->bind_param("i", $loanId);
			$afterStmt->execute();
			$afterRes = $afterStmt->get_result();
			$afterRow = $afterRes ? $afterRes->fetch_assoc() : null;
			$afterStmt->close();

			$this->db->executeUpdate("COMMIT");

			$newDueDate = $afterRow['due_date'] ?? null;
			$newRenewals = (int) ($afterRow['renewals_count'] ?? ($currentRenewals + 1));
			$dueFormatted = self::formatDate($newDueDate);
			$msg = $dueFormatted !== ''
				? ('Prestito rinnovato fino al ' . $dueFormatted . ' (+' . $renewalDays . ' gg).')
				: ('Prestito rinnovato (+' . $renewalDays . ' gg).');

			return [
				'ok' => true,
				'message' => $msg,
				'due_date' => $newDueDate,
				'renewals_count' => $newRenewals,
			];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante il rinnovo del prestito.'];
		}
	}

	/**
	 * Creates an immediate active loan at the librarian desk.
	 */
	public function createDirectLoan(int $bid, int $studentUid, int $librarianUid, string $notes = ''): array {
		$this->ensureSchema();
		$this->expireStaleReservations();
		$cfg = $this->getConfig();
		$maxLoans = $cfg['max_loans_per_student'];
		$loanDays = $cfg['loan_days'];
		$notes = mb_substr(trim($notes), 0, 250, 'UTF-8');

		if ($bid <= 0 || $studentUid <= 0) {
			return ['ok' => false, 'message' => 'Seleziona un libro e uno studente validi.'];
		}

		try {
			$this->db->executeUpdate("BEGIN");

			$bStmt = $this->db->prepare("SELECT bid, title FROM rb_books WHERE bid = ? LIMIT 1");
			$bStmt->bind_param("i", $bid);
			$bStmt->execute();
			$bRes = $bStmt->get_result();
			$bookRow = $bRes ? $bRes->fetch_assoc() : null;
			$bStmt->close();
			if (!$bookRow) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Libro non trovato.'];
			}

			$sStmt = $this->db->prepare("SELECT uid, firstname, lastname, class FROM rb_users WHERE uid = ? LIMIT 1");
			$sStmt->bind_param("i", $studentUid);
			$sStmt->execute();
			$sRes = $sStmt->get_result();
			$studRow = $sRes ? $sRes->fetch_assoc() : null;
			$sStmt->close();
			if (!$studRow) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Studente non trovato.'];
			}

			$availStmt = $this->db->prepare("SELECT id, status FROM rb_loans WHERE bid = ? AND status IN ('reserved', 'active') LIMIT 1 FOR UPDATE");
			$availStmt->bind_param("i", $bid);
			$availStmt->execute();
			$availRes = $availStmt->get_result();
			$existing = $availRes ? $availRes->fetch_assoc() : null;
			$availStmt->close();
			if ($existing) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Questo libro è già prenotato o in prestito.'];
			}

			if ($maxLoans > 0) {
				$cntStmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_loans WHERE student_uid = ? AND status IN ('reserved', 'active')");
				$cntStmt->bind_param("i", $studentUid);
				$cntStmt->execute();
				$cntRes = $cntStmt->get_result();
				$cntRow = $cntRes ? $cntRes->fetch_assoc() : null;
				$cntStmt->close();
				$openCount = $cntRow ? (int) $cntRow['cnt'] : 0;
				if ($openCount >= $maxLoans) {
					$this->db->executeUpdate("ROLLBACK");
					$studName = trim($studRow['firstname'] . ' ' . $studRow['lastname']);
					$limitWord = $maxLoans === 1 ? '1 libro' : ($maxLoans . ' libri');
					return ['ok' => false, 'message' => $studName . ' ha già raggiunto il limite massimo di ' . $limitWord . '.'];
				}
			}

			$cid = !empty($studRow['class']) ? (int) $studRow['class'] : null;
			$notesParam = ($notes !== '') ? $notes : null;
			$insStmt = $this->db->prepare("
				INSERT INTO rb_loans (bid, student_uid, requested_by_uid, handled_by_uid, cid, status, loan_date, due_date, notes)
				VALUES (?, ?, ?, ?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), ?)
			");
			$insStmt->bind_param("iiiiiis", $bid, $studentUid, $librarianUid, $librarianUid, $cid, $loanDays, $notesParam);
			$insStmt->execute();
			$loanId = (int) $insStmt->insert_id;
			$insStmt->close();

			$this->db->executeUpdate("COMMIT");
			return ['ok' => true, 'loan_id' => $loanId, 'message' => 'Prestito registrato (' . $loanDays . ' giorni).'];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante la registrazione del prestito.'];
		}
	}

	/**
	 * Returns a single loan/reservation row with basic book details, or null.
	 */
	public function getLoanById(int $loanId): ?array {
		$this->ensureSchema();
		$this->expireStaleReservations();
		if ($loanId <= 0) {
			return null;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT l.id, l.bid, l.student_uid, l.requested_by_uid, l.handled_by_uid, l.cid,
				       l.status, l.reserved_at, l.expires_at, l.loan_date, l.due_date, l.return_date, l.renewals_count, l.notes,
				       b.title AS book_title, b.author AS book_author, b.inventory AS book_inventory
				FROM rb_loans l
				LEFT JOIN rb_books b ON b.bid = l.bid
				WHERE l.id = ?
				LIMIT 1
			");
			$stmt->bind_param("i", $loanId);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();
			if (!$row) {
				return null;
			}
			$row['id'] = (int) $row['id'];
			$row['bid'] = (int) $row['bid'];
			$row['student_uid'] = (int) $row['student_uid'];
			$row['cid'] = $row['cid'] !== null ? (int) $row['cid'] : null;
			$row['renewals_count'] = (int) ($row['renewals_count'] ?? 0);
			return $row;
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * Returns loans and reservations for a student, optionally filtered by status.
	 */
	public function getStudentLoans(int $studentUid, ?string $status = null): array {
		$this->ensureSchema();
		$this->expireStaleReservations();
		if ($studentUid <= 0) {
			return [];
		}

		$allowedStatuses = [
			self::STATUS_RESERVED,
			self::STATUS_ACTIVE,
			self::STATUS_RETURNED,
			self::STATUS_CANCELLED,
			self::STATUS_EXPIRED,
		];
		$filterStatus = ($status !== null && trim($status) !== '') ? strtolower(trim($status)) : null;
		if ($filterStatus !== null && !in_array($filterStatus, $allowedStatuses, true)) {
			return [];
		}

		$rows = [];
		try {
			if ($filterStatus !== null) {
				$stmt = $this->db->prepare("
					SELECT l.id, l.bid, l.student_uid, l.cid, l.status,
					       l.reserved_at, l.expires_at, l.loan_date, l.due_date, l.return_date, l.renewals_count, l.notes,
					       b.title AS book_title, b.author AS book_author, b.inventory AS book_inventory
					FROM rb_loans l
					LEFT JOIN rb_books b ON b.bid = l.bid
					WHERE l.student_uid = ? AND l.status = ?
					ORDER BY l.id DESC
				");
				$stmt->bind_param("is", $studentUid, $filterStatus);
			} else {
				$stmt = $this->db->prepare("
					SELECT l.id, l.bid, l.student_uid, l.cid, l.status,
					       l.reserved_at, l.expires_at, l.loan_date, l.due_date, l.return_date, l.renewals_count, l.notes,
					       b.title AS book_title, b.author AS book_author, b.inventory AS book_inventory
					FROM rb_loans l
					LEFT JOIN rb_books b ON b.bid = l.bid
					WHERE l.student_uid = ?
					ORDER BY l.id DESC
				");
				$stmt->bind_param("i", $studentUid);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['id'] = (int) $row['id'];
					$row['bid'] = (int) $row['bid'];
					$row['student_uid'] = (int) $row['student_uid'];
					$row['cid'] = $row['cid'] !== null ? (int) $row['cid'] : null;
					$row['renewals_count'] = (int) ($row['renewals_count'] ?? 0);
					$rows[] = $row;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
			return [];
		}
		return $rows;
	}

	/**
	 * Places a student in the FIFO hold queue (rb_holds) for a book that is currently borrowed or reserved.
	 */
	public function createHold(int $bid, int $studentUid, int $requestedByUid, int $cid = 0, string $notes = '', bool $enforceClassScope = true): array {
		$this->ensureSchema();
		$this->expireStaleReservations();
		$notes = mb_substr(trim($notes), 0, 250, 'UTF-8');

		if ($bid <= 0 || $studentUid <= 0 || ($enforceClassScope && $cid <= 0)) {
			return ['ok' => false, 'message' => 'Dati lista d\'attesa non validi.'];
		}

		try {
			$this->db->executeUpdate("BEGIN");

			$bStmt = $this->db->prepare("SELECT bid, title FROM rb_books WHERE bid = ? LIMIT 1");
			$bStmt->bind_param("i", $bid);
			$bStmt->execute();
			$bRes = $bStmt->get_result();
			$bookRow = $bRes ? $bRes->fetch_assoc() : null;
			$bStmt->close();
			if (!$bookRow) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Il libro selezionato non esiste in catalogo.'];
			}

			if ($enforceClassScope) {
				$sStmt = $this->db->prepare("SELECT uid, firstname, lastname, class FROM rb_users WHERE uid = ? AND class = ? LIMIT 1");
				$sStmt->bind_param("ii", $studentUid, $cid);
			} else {
				$sStmt = $this->db->prepare("SELECT uid, firstname, lastname, class FROM rb_users WHERE uid = ? LIMIT 1");
				$sStmt->bind_param("i", $studentUid);
			}
			$sStmt->execute();
			$sRes = $sStmt->get_result();
			$studRow = $sRes ? $sRes->fetch_assoc() : null;
			$sStmt->close();
			if (!$studRow) {
				$this->db->executeUpdate("ROLLBACK");
				$msg = $enforceClassScope
					? 'Puoi inserire in lista d\'attesa solo gli studenti della tua classe.'
					: 'Studente non trovato.';
				return ['ok' => false, 'message' => $msg];
			}
			if (!$enforceClassScope && $cid <= 0) {
				$cid = !empty($studRow['class']) ? (int) $studRow['class'] : 0;
			}

			// Verify book is currently unavailable (otherwise normal reservation should be used)
			$availStmt = $this->db->prepare("SELECT id, student_uid, status FROM rb_loans WHERE bid = ? AND status IN ('reserved', 'active') LIMIT 1 FOR UPDATE");
			$availStmt->bind_param("i", $bid);
			$availStmt->execute();
			$availRes = $availStmt->get_result();
			$activeLoan = $availRes ? $availRes->fetch_assoc() : null;
			$availStmt->close();
			if (!$activeLoan) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Il libro è già disponibile: effettua una normale prenotazione o prestito.'];
			}
			if ((int) $activeLoan['student_uid'] === $studentUid) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Lo studente ha già in prestito o prenotato questo libro.'];
			}

			// Avoid duplicate waiting hold for same student & book
			$dupStmt = $this->db->prepare("SELECT id FROM rb_holds WHERE bid = ? AND student_uid = ? AND status = 'waiting' LIMIT 1 FOR UPDATE");
			$dupStmt->bind_param("ii", $bid, $studentUid);
			$dupStmt->execute();
			$dupRes = $dupStmt->get_result();
			$dupRow = $dupRes ? $dupRes->fetch_assoc() : null;
			$dupStmt->close();
			if ($dupRow) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Lo studente è già in lista d\'attesa per questo libro.'];
			}

			$cidParam = $cid > 0 ? $cid : null;
			$notesParam = $notes !== '' ? $notes : null;
			$ins = $this->db->prepare("
				INSERT INTO rb_holds (bid, student_uid, requested_by_uid, cid, status, notes)
				VALUES (?, ?, ?, ?, 'waiting', ?)
			");
			$ins->bind_param("iiiis", $bid, $studentUid, $requestedByUid, $cidParam, $notesParam);
			$ins->execute();
			$holdId = (int) $ins->insert_id;
			$ins->close();

			// Compute FIFO position
			$posStmt = $this->db->prepare("SELECT COUNT(*) AS pos FROM rb_holds WHERE bid = ? AND status = 'waiting' AND id <= ?");
			$posStmt->bind_param("ii", $bid, $holdId);
			$posStmt->execute();
			$posRes = $posStmt->get_result();
			$posRow = $posRes ? $posRes->fetch_assoc() : null;
			$posStmt->close();
			$position = max(1, (int) ($posRow['pos'] ?? 1));

			$this->db->executeUpdate("COMMIT");
			$studName = trim((string) ($studRow['firstname'] ?? '') . ' ' . (string) ($studRow['lastname'] ?? ''));
			return [
				'ok' => true,
				'hold_id' => $holdId,
				'position' => $position,
				'message' => $studName . ' aggiunto alla lista d\'attesa (posizione #' . $position . ').',
			];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante l\'inserimento in lista d\'attesa.'];
		}
	}

	/**
	 * Cancels a waiting hold (waiting -> cancelled).
	 */
	public function cancelHold(int $holdId, int $actorUid, bool $isLibrarian = false, int $managedCid = 0): array {
		$this->ensureSchema();
		if ($holdId <= 0) {
			return ['ok' => false, 'message' => 'Richiesta lista d\'attesa non valida.'];
		}
		try {
			$this->db->executeUpdate("BEGIN");
			$stmt = $this->db->prepare("SELECT id, cid, status FROM rb_holds WHERE id = ? LIMIT 1 FOR UPDATE");
			$stmt->bind_param("i", $holdId);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();

			if (!$row) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Voce in lista d\'attesa non trovata.'];
			}
			if ((string) $row['status'] !== 'waiting') {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Solo le voci in attesa possono essere annullate.'];
			}
			if (!$isLibrarian && (int) ($row['cid'] ?? 0) !== $managedCid) {
				$this->db->executeUpdate("ROLLBACK");
				return ['ok' => false, 'message' => 'Non sei autorizzato ad annullare questa voce.'];
			}

			$upd = $this->db->prepare("UPDATE rb_holds SET status = 'cancelled' WHERE id = ?");
			$upd->bind_param("i", $holdId);
			$upd->execute();
			$upd->close();

			$this->db->executeUpdate("COMMIT");
			return ['ok' => true, 'message' => 'Voce rimossa dalla lista d\'attesa.'];
		} catch (\Throwable $e) {
			try {
				$this->db->executeUpdate("ROLLBACK");
			} catch (\Throwable $ignore) {}
			return ['ok' => false, 'message' => 'Errore durante la rimozione dalla lista d\'attesa.'];
		}
	}

	/**
	 * Counts waiting holds globally (cid=0) or for a specific class.
	 */
	public function getWaitingHoldsCount(int $cid = 0): int {
		$this->ensureSchema();
		try {
			if ($cid > 0) {
				$stmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_holds WHERE status = 'waiting' AND cid = ?");
				$stmt->bind_param("i", $cid);
				$stmt->execute();
				$res = $stmt->get_result();
				$row = $res ? $res->fetch_assoc() : null;
				$stmt->close();
				return (int) ($row['cnt'] ?? 0);
			}
			$res = $this->db->executeQuery("SELECT COUNT(*) AS cnt FROM rb_holds WHERE status = 'waiting'");
			if ($res && ($row = $res->fetch_assoc())) {
				return (int) ($row['cnt'] ?? 0);
			}
		} catch (\Throwable $e) {
			return 0;
		}
		return 0;
	}

	/**
	 * Lists waiting holds enriched with book, student, class and FIFO position per book.
	 */
	public function getHoldsList(int $cid = 0, int $limit = 100): array {
		$this->ensureSchema();
		$limit = max(1, min(500, $limit));
		$rows = [];
		try {
			$sql = "
				SELECT h.*,
				       b.title, b.author, b.inventory, b.shelf,
				       COALESCE(NULLIF(b.cover, ''), 'blankbook_th.jpg') AS cover,
				       u.firstname AS student_first, u.lastname AS student_last,
				       cl.year AS class_year, cl.section AS class_section,
				       (SELECT COUNT(*) FROM rb_holds h2 WHERE h2.bid = h.bid AND h2.status = 'waiting' AND h2.id <= h.id) AS queue_position
				FROM rb_holds h
				INNER JOIN rb_books b ON b.bid = h.bid
				INNER JOIN rb_users u ON u.uid = h.student_uid
				LEFT JOIN rb_classes cl ON cl.cid = COALESCE(h.cid, u.class)
				WHERE h.status = 'waiting'
			";
			if ($cid > 0) {
				$sql .= " AND h.cid = ? ORDER BY h.created_at ASC, h.id ASC LIMIT ?";
				$stmt = $this->db->prepare($sql);
				$stmt->bind_param("ii", $cid, $limit);
			} else {
				$sql .= " ORDER BY h.bid ASC, h.created_at ASC, h.id ASC LIMIT ?";
				$stmt = $this->db->prepare($sql);
				$stmt->bind_param("i", $limit);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['id'] = (int) $row['id'];
					$row['bid'] = (int) $row['bid'];
					$row['student_uid'] = (int) $row['student_uid'];
					$row['queue_position'] = max(1, (int) ($row['queue_position'] ?? 1));
					$rows[] = $row;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
			return [];
		}
		return $rows;
	}

	/**
	 * Formats a MySQL DATETIME string as Italian dd/mm/yyyy.
	 */
	public static function formatDate(?string $dt): string {
		if (!$dt) {
			return '';
		}
		$ts = strtotime($dt);
		return $ts ? date('d/m/Y', $ts) : '';
	}
}
