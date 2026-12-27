<?php

namespace elibrary;

/**
 * Manages outbound email notifications (due soon, overdue, reservation ready, hold promoted)
 * with audit logging in rb_notifications and deduplication to prevent spam.
 */
class NotificationManager {
	const TYPE_DUE_SOON = 'due_soon';
	const TYPE_OVERDUE = 'overdue';
	const TYPE_RESERVATION_READY = 'reservation_ready';
	const TYPE_HOLD_PROMOTED = 'hold_promoted';

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	public static function getTypeLabels(): array {
		return [
			self::TYPE_DUE_SOON => 'Scadenza imminente',
			self::TYPE_OVERDUE => 'Prestito in ritardo',
			self::TYPE_RESERVATION_READY => 'Promemoria ritiro',
			self::TYPE_HOLD_PROMOTED => 'Libro disponibile (coda)',
		];
	}

	public static function getStatusLabels(): array {
		return [
			'sent' => 'Inviata',
			'skipped' => 'Simulata / disattivata',
			'failed' => 'Fallita',
			'queued' => 'In coda',
		];
	}

	/**
	 * Ensures rb_notifications table exists. Safe to call repeatedly.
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
				CREATE TABLE IF NOT EXISTS rb_notifications (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					type VARCHAR(40) NOT NULL,
					loan_id INT UNSIGNED NULL DEFAULT NULL,
					recipient_uid INT UNSIGNED NOT NULL,
					recipient_email VARCHAR(160) NOT NULL,
					subject VARCHAR(200) NOT NULL,
					body TEXT NOT NULL,
					status VARCHAR(20) NOT NULL DEFAULT 'skipped',
					error_message VARCHAR(255) NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					sent_at DATETIME NULL DEFAULT NULL,
					PRIMARY KEY (id),
					KEY idx_notif_type_loan_user (type, loan_id, recipient_uid),
					KEY idx_notif_status_date (status, created_at),
					KEY idx_notif_recipient (recipient_uid, created_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Checks whether a notification of the same type/loan/user was already logged
	 * (within $withinDays days if specified, or ever if $withinDays === 0).
	 */
	private function alreadyNotified(string $type, int $loanId, int $uid, int $withinDays = 0): bool {
		try {
			if ($withinDays > 0) {
				$stmt = $this->db->prepare("
					SELECT id
					FROM rb_notifications
					WHERE type = ? AND loan_id = ? AND recipient_uid = ?
					  AND status IN ('sent', 'queued')
					  AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
					LIMIT 1
				");
				$stmt->bind_param("siii", $type, $loanId, $uid, $withinDays);
			} else {
				$stmt = $this->db->prepare("
					SELECT id
					FROM rb_notifications
					WHERE type = ? AND loan_id = ? AND recipient_uid = ?
					  AND status IN ('sent', 'queued')
					LIMIT 1
				");
				$stmt->bind_param("sii", $type, $loanId, $uid);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			$exists = ($res && $res->fetch_assoc());
			$stmt->close();
			return (bool) $exists;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Dispatches a single notification and records it in rb_notifications.
	 */
	public function dispatch(string $type, ?int $loanId, int $recipientUid, string $recipientEmail, string $subject, string $body, bool $dryRun = false): array {
		$this->ensureSchema();
		$email = trim($recipientEmail);
		$mailEnabled = defined('MAIL_ENABLED') && MAIL_ENABLED;
		$from = defined('MAIL_FROM') ? MAIL_FROM : 'noreply@e-library.rbachis.net';
		$fromName = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'e-Library Biblioteca Scolastica';

		$status = 'skipped';
		$errorMsg = null;
		$sentAtSql = null;

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			$status = 'skipped';
			$errorMsg = 'Indirizzo email mancante o non valido.';
		} elseif ($dryRun) {
			$status = 'skipped';
			$errorMsg = 'Simulazione (dry-run): email non inviata.';
		} elseif (!$mailEnabled) {
			$status = 'skipped';
			$errorMsg = 'Invio email disabilitato (MAIL_ENABLED=false).';
		} else {
			$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
			$encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
			$headers = "MIME-Version: 1.0\r\n"
				. "Content-Type: text/plain; charset=UTF-8\r\n"
				. "From: {$encodedFromName} <{$from}>\r\n"
				. "Reply-To: {$from}\r\n"
				. "X-Mailer: PHP/" . phpversion();

			$sent = @mail($email, $encodedSubject, $body, $headers);
			if ($sent) {
				$status = 'sent';
				$sentAtSql = date('Y-m-d H:i:s');
			} else {
				$status = 'failed';
				$errorMsg = 'La funzione mail() ha restituito false (verificare configurazione SMTP/sendmail).';
			}
		}

		// Record in audit log (skip persisting dry-run entries)
		if (!$dryRun) {
			try {
				$stmt = $this->db->prepare("
					INSERT INTO rb_notifications (type, loan_id, recipient_uid, recipient_email, subject, body, status, error_message, sent_at)
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
				");
				$subjTrunc = mb_substr($subject, 0, 200, 'UTF-8');
				$errTrunc = $errorMsg !== null ? mb_substr($errorMsg, 0, 255, 'UTF-8') : null;
				$emailTrunc = mb_substr($email, 0, 160, 'UTF-8');
				$stmt->bind_param("siissssss", $type, $loanId, $recipientUid, $emailTrunc, $subjTrunc, $body, $status, $errTrunc, $sentAtSql);
				$stmt->execute();
				$stmt->close();
			} catch (\Throwable $e) {
				// Ignore logging failure
			}
		}

		return [
			'status' => $status,
			'type' => $type,
			'email' => $email,
			'subject' => $subject,
			'error' => $errorMsg,
		];
	}

	/**
	 * Sends an immediate notification when a reservation is ready (e.g. promoted from hold queue).
	 */
	public function notifyReservationReady(int $loanId, bool $isHoldPromotion = false): array {
		$this->ensureSchema();
		if ($loanId <= 0) {
			return ['status' => 'skipped', 'error' => 'Loan ID non valido.'];
		}
		try {
			$stmt = $this->db->prepare("
				SELECT l.id, l.student_uid, l.expires_at,
				       b.title, b.author, b.inventory,
				       u.firstname, u.lastname, u.username
				FROM rb_loans l
				INNER JOIN rb_books b ON b.bid = l.bid
				INNER JOIN rb_users u ON u.uid = l.student_uid
				WHERE l.id = ?
				LIMIT 1
			");
			$stmt->bind_param("i", $loanId);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();
			if (!$row) {
				return ['status' => 'skipped', 'error' => 'Prenotazione non trovata.'];
			}

			$type = $isHoldPromotion ? self::TYPE_HOLD_PROMOTED : self::TYPE_RESERVATION_READY;
			$uid = (int) $row['student_uid'];
			if ($this->alreadyNotified($type, $loanId, $uid, 0)) {
				return ['status' => 'skipped', 'error' => 'Già notificato.'];
			}

			$name = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
			$title = (string) ($row['title'] ?? '');
			$inv = (string) ($row['inventory'] ?? '');
			$exp = !empty($row['expires_at']) ? date('d/m/Y', strtotime((string) $row['expires_at'])) : '';

			$subject = $isHoldPromotion
				? ('e-Library: libro disponibile dalla lista d\'attesa — ' . $title)
				: ('e-Library: promemoria ritiro libro — ' . $title);

			$body = "Ciao {$name},\n\n"
				. ($isHoldPromotion
					? "buone notizie! Il libro che attendevi in lista d'attesa è ora disponibile e ti è stato riservato:\n\n"
					: "ti ricordiamo che il seguente libro è pronto per il ritiro in biblioteca:\n\n")
				. "- Titolo: {$title}\n"
				. ($inv !== '' ? "- Codice inventario: {$inv}\n" : '')
				. ($exp !== '' ? "- Ritiro entro il: {$exp}\n" : '')
				. "\nPassa in biblioteca per ritirare il volume.\n\n"
				. "Messaggio automatico inviato da e-Library.\n";

			return $this->dispatch($type, $loanId, $uid, (string) ($row['username'] ?? ''), $subject, $body, false);
		} catch (\Throwable $e) {
			return ['status' => 'failed', 'error' => $e->getMessage()];
		}
	}

	/**
	 * Scans active loans and reservations and sends due-soon, overdue (weekly), and pickup reminders.
	 */
	public function processLoanReminders(bool $dryRun = false): array {
		$this->ensureSchema();
		$dueSoonDays = defined('MAIL_DUE_SOON_DAYS') ? (int) MAIL_DUE_SOON_DAYS : 3;
		$summary = [
			'dry_run' => $dryRun,
			'mail_enabled' => defined('MAIL_ENABLED') && MAIL_ENABLED,
			'checked' => 0,
			'sent' => 0,
			'skipped' => 0,
			'failed' => 0,
			'items' => [],
		];

		// 1. Due soon active loans (due within next $dueSoonDays days)
		try {
			$stmt = $this->db->prepare("
				SELECT l.id, l.student_uid, l.due_date,
				       b.title, b.inventory,
				       u.firstname, u.lastname, u.username
				FROM rb_loans l
				INNER JOIN rb_books b ON b.bid = l.bid
				INNER JOIN rb_users u ON u.uid = l.student_uid
				WHERE l.status = 'active'
				  AND l.due_date IS NOT NULL
				  AND l.due_date >= NOW()
				  AND l.due_date <= DATE_ADD(NOW(), INTERVAL ? DAY)
			");
			$stmt->bind_param("i", $dueSoonDays);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$summary['checked']++;
					$loanId = (int) $row['id'];
					$uid = (int) $row['student_uid'];
					if ($this->alreadyNotified(self::TYPE_DUE_SOON, $loanId, $uid, 0)) {
						continue;
					}
					$name = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
					$title = (string) ($row['title'] ?? '');
					$inv = (string) ($row['inventory'] ?? '');
					$dueFmt = date('d/m/Y', strtotime((string) $row['due_date']));
					$subject = 'e-Library: scadenza prestito vicina — ' . $title;
					$body = "Ciao {$name},\n\n"
						. "ti ricordiamo che il prestito del seguente libro scade il {$dueFmt}:\n\n"
						. "- Titolo: {$title}\n"
						. ($inv !== '' ? "- Codice inventario: {$inv}\n" : '')
						. "\nRicorda di restituirlo in biblioteca o chiedere un rinnovo al docente bibliotecario.\n\n"
						. "Messaggio automatico inviato da e-Library.\n";
					$r = $this->dispatch(self::TYPE_DUE_SOON, $loanId, $uid, (string) ($row['username'] ?? ''), $subject, $body, $dryRun);
					$summary[$r['status']] = ($summary[$r['status']] ?? 0) + 1;
					$summary['items'][] = $r;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
		}

		// 2. Overdue active loans (max 1 reminder every 7 days per loan)
		try {
			$res = $this->db->executeQuery("
				SELECT l.id, l.student_uid, l.due_date,
				       b.title, b.inventory,
				       u.firstname, u.lastname, u.username
				FROM rb_loans l
				INNER JOIN rb_books b ON b.bid = l.bid
				INNER JOIN rb_users u ON u.uid = l.student_uid
				WHERE l.status = 'active'
				  AND l.due_date IS NOT NULL
				  AND l.due_date < NOW()
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$summary['checked']++;
					$loanId = (int) $row['id'];
					$uid = (int) $row['student_uid'];
					if ($this->alreadyNotified(self::TYPE_OVERDUE, $loanId, $uid, 7)) {
						continue;
					}
					$name = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
					$title = (string) ($row['title'] ?? '');
					$inv = (string) ($row['inventory'] ?? '');
					$dueFmt = date('d/m/Y', strtotime((string) $row['due_date']));
					$subject = 'e-Library: prestito scaduto — ' . $title;
					$body = "Ciao {$name},\n\n"
						. "il prestito del seguente libro risulta scaduto dal {$dueFmt}:\n\n"
						. "- Titolo: {$title}\n"
						. ($inv !== '' ? "- Codice inventario: {$inv}\n" : '')
						. "\nTi invitiamo a restituirlo appena possibile in biblioteca.\n\n"
						. "Messaggio automatico inviato da e-Library.\n";
					$r = $this->dispatch(self::TYPE_OVERDUE, $loanId, $uid, (string) ($row['username'] ?? ''), $subject, $body, $dryRun);
					$summary[$r['status']] = ($summary[$r['status']] ?? 0) + 1;
					$summary['items'][] = $r;
				}
			}
		} catch (\Throwable $e) {
		}

		// 3. Pending reservations expiring within 24 hours
		try {
			$res = $this->db->executeQuery("
				SELECT l.id, l.student_uid, l.expires_at,
				       b.title, b.inventory,
				       u.firstname, u.lastname, u.username
				FROM rb_loans l
				INNER JOIN rb_books b ON b.bid = l.bid
				INNER JOIN rb_users u ON u.uid = l.student_uid
				WHERE l.status = 'reserved'
				  AND l.expires_at IS NOT NULL
				  AND l.expires_at >= NOW()
				  AND l.expires_at <= DATE_ADD(NOW(), INTERVAL 1 DAY)
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$summary['checked']++;
					$loanId = (int) $row['id'];
					$uid = (int) $row['student_uid'];
					if ($this->alreadyNotified(self::TYPE_RESERVATION_READY, $loanId, $uid, 0)) {
						continue;
					}
					$name = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
					$title = (string) ($row['title'] ?? '');
					$inv = (string) ($row['inventory'] ?? '');
					$expFmt = date('d/m/Y', strtotime((string) $row['expires_at']));
					$subject = 'e-Library: ultima chiamata ritiro prenotazione — ' . $title;
					$body = "Ciao {$name},\n\n"
						. "la tua prenotazione per il seguente libro scade il {$expFmt}:\n\n"
						. "- Titolo: {$title}\n"
						. ($inv !== '' ? "- Codice inventario: {$inv}\n" : '')
						. "\nSe sei ancora interessato, passa in biblioteca a ritirarlo prima della scadenza.\n\n"
						. "Messaggio automatico inviato da e-Library.\n";
					$r = $this->dispatch(self::TYPE_RESERVATION_READY, $loanId, $uid, (string) ($row['username'] ?? ''), $subject, $body, $dryRun);
					$summary[$r['status']] = ($summary[$r['status']] ?? 0) + 1;
					$summary['items'][] = $r;
				}
			}
		} catch (\Throwable $e) {
		}

		return $summary;
	}

	/**
	 * Counts logged notifications per status.
	 */
	public function getCounts(): array {
		$this->ensureSchema();
		$counts = ['all' => 0, 'sent' => 0, 'skipped' => 0, 'failed' => 0];
		try {
			$res = $this->db->executeQuery("SELECT status, COUNT(*) AS cnt FROM rb_notifications GROUP BY status");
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
		} catch (\Throwable $e) {
		}
		return $counts;
	}

	/**
	 * Lists logged notifications for the librarian UI.
	 */
	public function getNotificationsLog(string $status = 'all', int $limit = 100): array {
		$this->ensureSchema();
		$limit = max(1, min(300, $limit));
		$allowed = ['sent', 'skipped', 'failed', 'queued'];
		$rows = [];
		try {
			$sql = "
				SELECT n.*, u.firstname, u.lastname
				FROM rb_notifications n
				LEFT JOIN rb_users u ON u.uid = n.recipient_uid
			";
			if (in_array($status, $allowed, true)) {
				$sql .= " WHERE n.status = ? ORDER BY n.id DESC LIMIT ?";
				$stmt = $this->db->prepare($sql);
				$stmt->bind_param("si", $status, $limit);
			} else {
				$sql .= " ORDER BY n.id DESC LIMIT ?";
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
		} catch (\Throwable $e) {
			return [];
		}
		return $rows;
	}
}
