<?php

namespace elibrary;

/**
 * Provides MySQL-backed rate limiting and failed attempt logging for web login.
 * Never stores plaintext passwords.
 */
class LoginSecurityManager {
	const MAX_FAILED_PER_USERNAME = 5;
	const MAX_FAILED_PER_IP = 10;
	const WINDOW_MINUTES = 15;

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Ensures rb_login_attempts table exists. Respects AUTO_MIGRATE_SCHEMA unless $force is true.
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
				CREATE TABLE IF NOT EXISTS rb_login_attempts (
					id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
					username VARCHAR(160) NOT NULL DEFAULT '',
					ip_address VARCHAR(45) NOT NULL DEFAULT '',
					user_agent VARCHAR(255) NOT NULL DEFAULT '',
					status ENUM('failed', 'blocked', 'success') NOT NULL DEFAULT 'failed',
					reason VARCHAR(120) NOT NULL DEFAULT '',
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					KEY idx_login_att_ip (ip_address, status, created_at),
					KEY idx_login_att_user (username, status, created_at),
					KEY idx_login_att_created (created_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Checks whether login attempts for the given username or IP are within limits.
	 */
	public function checkRateLimit(string $username, string $ip): array {
		$this->ensureSchema();
		$usernameNorm = mb_strtolower(trim($username), 'UTF-8');
		$ip = trim($ip);
		$window = self::WINDOW_MINUTES;

		$failedUser = 0;
		$failedIp = 0;
		$oldestUserTs = null;
		$oldestIpTs = null;

		try {
			if ($usernameNorm !== '') {
				$stmt = $this->db->prepare("
					SELECT COUNT(*) AS cnt, MIN(created_at) AS oldest
					FROM rb_login_attempts
					WHERE username = ?
					  AND status = 'failed'
					  AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
				");
				$stmt->bind_param("si", $usernameNorm, $window);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res && ($row = $res->fetch_assoc())) {
					$failedUser = (int) ($row['cnt'] ?? 0);
					$oldestUserTs = !empty($row['oldest']) ? strtotime((string) $row['oldest']) : null;
				}
				$stmt->close();
			}

			if ($ip !== '') {
				$stmt = $this->db->prepare("
					SELECT COUNT(*) AS cnt, MIN(created_at) AS oldest
					FROM rb_login_attempts
					WHERE ip_address = ?
					  AND status = 'failed'
					  AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
				");
				$stmt->bind_param("si", $ip, $window);
				$stmt->execute();
				$res = $stmt->get_result();
				if ($res && ($row = $res->fetch_assoc())) {
					$failedIp = (int) ($row['cnt'] ?? 0);
					$oldestIpTs = !empty($row['oldest']) ? strtotime((string) $row['oldest']) : null;
				}
				$stmt->close();
			}
		} catch (\Throwable $e) {
			// Fail open on DB hiccup so legitimate users are not locked out
			return ['allowed' => true, 'retry_after' => 0, 'scope' => null, 'failed_user' => 0, 'failed_ip' => 0];
		}

		$now = time();
		if ($failedUser >= self::MAX_FAILED_PER_USERNAME) {
			$retry = $oldestUserTs ? max(60, ($oldestUserTs + ($window * 60)) - $now) : ($window * 60);
			return [
				'allowed' => false,
				'retry_after' => $retry,
				'scope' => 'username',
				'failed_user' => $failedUser,
				'failed_ip' => $failedIp,
			];
		}

		if ($failedIp >= self::MAX_FAILED_PER_IP) {
			$retry = $oldestIpTs ? max(60, ($oldestIpTs + ($window * 60)) - $now) : ($window * 60);
			return [
				'allowed' => false,
				'retry_after' => $retry,
				'scope' => 'ip',
				'failed_user' => $failedUser,
				'failed_ip' => $failedIp,
			];
		}

		return [
			'allowed' => true,
			'retry_after' => 0,
			'scope' => null,
			'failed_user' => $failedUser,
			'failed_ip' => $failedIp,
		];
	}

	/**
	 * Records a login attempt (failed, blocked, or success).
	 */
	public function recordAttempt(string $username, string $ip, string $status, string $reason = '', string $userAgent = ''): void {
		$this->ensureSchema();
		if (!in_array($status, ['failed', 'blocked', 'success'], true)) {
			$status = 'failed';
		}
		$u = mb_substr(mb_strtolower(trim($username), 'UTF-8'), 0, 160, 'UTF-8');
		$ip = mb_substr(trim($ip), 0, 45, 'UTF-8');
		$reason = mb_substr(trim($reason), 0, 120, 'UTF-8');
		$ua = mb_substr(trim($userAgent), 0, 255, 'UTF-8');

		try {
			$stmt = $this->db->prepare("
				INSERT INTO rb_login_attempts (username, ip_address, user_agent, status, reason)
				VALUES (?, ?, ?, ?, ?)
			");
			$stmt->bind_param("sssss", $u, $ip, $ua, $status, $reason);
			$stmt->execute();
			$stmt->close();
		} catch (\Throwable $e) {}
	}

	public static function getStatusLabels(): array {
		return [
			'failed' => 'Fallito',
			'blocked' => 'Bloccato (rate limit)',
			'success' => 'Riuscito',
		];
	}

	/**
	 * Returns counts grouped by status for the admin log view.
	 */
	public function getCounts(): array {
		$this->ensureSchema();
		$counts = ['all' => 0, 'failed' => 0, 'blocked' => 0, 'success' => 0];
		try {
			$res = $this->db->executeQuery("SELECT status, COUNT(*) AS cnt FROM rb_login_attempts GROUP BY status");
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
	 * Lists login attempt log entries for the admin UI.
	 */
	public function getAttempts(string $status = 'failed', int $limit = 150): array {
		$this->ensureSchema();
		$limit = max(1, min(500, $limit));
		$allowed = ['failed', 'blocked', 'success'];
		$rows = [];
		try {
			if (in_array($status, $allowed, true)) {
				$stmt = $this->db->prepare("
					SELECT id, username, ip_address, user_agent, status, reason, created_at
					FROM rb_login_attempts
					WHERE status = ?
					ORDER BY id DESC
					LIMIT ?
				");
				$stmt->bind_param("si", $status, $limit);
			} else {
				$stmt = $this->db->prepare("
					SELECT id, username, ip_address, user_agent, status, reason, created_at
					FROM rb_login_attempts
					ORDER BY id DESC
					LIMIT ?
				");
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
	 * Deletes log entries older than $days days.
	 */
	public function purgeOlderThanDays(int $days = 30): int {
		$this->ensureSchema();
		$days = max(1, min(365, $days));
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
			$stmt->bind_param("i", $days);
			$stmt->execute();
			$deleted = (int) $stmt->affected_rows;
			$stmt->close();
			return max(0, $deleted);
		} catch (\Throwable $e) {
			return 0;
		}
	}
}
