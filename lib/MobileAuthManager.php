<?php

namespace elibrary;

/**
 * Pure-PHP stateless authentication manager for mobile / Android REST API clients.
 * Uses opaque hashed bearer tokens (access + rotatable refresh) and 2FA challenges,
 * with zero external dependencies.
 */
class MobileAuthManager {
	const ACCESS_PREFIX = 'elat_';
	const REFRESH_PREFIX = 'elrt_';
	const CHALLENGE_PREFIX = 'el2fa_';

	const ACCESS_TTL_SECONDS = 3600;        // 1 ora
	const REFRESH_TTL_SECONDS = 2592000;    // 30 giorni
	const CHALLENGE_TTL_SECONDS = 300;      // 5 minuti
	const MAX_2FA_ATTEMPTS = 5;
	const EMAIL_OTP_COOLDOWN_SECONDS = 30;

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Ensures rb_api_tokens and rb_api_2fa_challenges tables exist.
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
				CREATE TABLE IF NOT EXISTS rb_api_tokens (
					id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
					uid INT UNSIGNED NOT NULL,
					access_token_hash CHAR(64) NOT NULL,
					refresh_token_hash CHAR(64) NOT NULL,
					device_name VARCHAR(120) NULL DEFAULT NULL,
					ip_address VARCHAR(45) NULL DEFAULT NULL,
					user_agent VARCHAR(255) NULL DEFAULT NULL,
					access_expires_at DATETIME NOT NULL,
					refresh_expires_at DATETIME NOT NULL,
					revoked TINYINT(1) NOT NULL DEFAULT 0,
					last_used_at DATETIME NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					UNIQUE KEY uq_api_tokens_access (access_token_hash),
					UNIQUE KEY uq_api_tokens_refresh (refresh_token_hash),
					KEY idx_api_tokens_uid_revoked (uid, revoked),
					KEY idx_api_tokens_refresh_exp (refresh_expires_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_api_2fa_challenges (
					id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
					challenge_hash CHAR(64) NOT NULL,
					uid INT UNSIGNED NOT NULL,
					device_name VARCHAR(120) NULL DEFAULT NULL,
					ip_address VARCHAR(45) NULL DEFAULT NULL,
					user_agent VARCHAR(255) NULL DEFAULT NULL,
					attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
					last_email_sent_at DATETIME NULL DEFAULT NULL,
					expires_at DATETIME NOT NULL,
					consumed TINYINT(1) NOT NULL DEFAULT 0,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					UNIQUE KEY uq_api_2fa_challenge (challenge_hash),
					KEY idx_api_2fa_uid (uid),
					KEY idx_api_2fa_expires (expires_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Generates a cryptographically strong opaque token with prefix.
	 */
	public static function generateOpaqueToken(string $prefix, int $bytes = 32): string {
		return $prefix . bin2hex(random_bytes(max(16, $bytes)));
	}

	/**
	 * Returns SHA-256 hex hash of a token for database storage.
	 */
	public static function hashToken(string $token): string {
		return hash('sha256', $token);
	}

	/**
	 * Checks whether a token string matches the access token format.
	 */
	public static function isUserAccessToken(string $token): bool {
		return $token !== '' && strpos($token, self::ACCESS_PREFIX) === 0;
	}

	/**
	 * Extracts a Bearer token from Authorization header.
	 */
	public static function extractBearerToken(): string {
		$authHeader = '';
		if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
			$authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
		} elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
			$authHeader = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
		} elseif (function_exists('apache_request_headers')) {
			$headers = apache_request_headers();
			foreach ($headers as $k => $v) {
				if (strtolower((string) $k) === 'authorization') {
					$authHeader = (string) $v;
					break;
				}
			}
		}
		if ($authHeader !== '' && preg_match('/^\s*Bearer\s+(.+)\s*$/i', $authHeader, $m)) {
			return trim($m[1]);
		}
		return '';
	}

	/**
	 * Verifies username/password against rb_users (with transparent MD5 -> password_hash upgrade).
	 * Returns ['ok' => bool, 'uid' => int, 'username' => string, 'fullname' => string, 'code' => string, 'message' => string].
	 */
	public function verifyCredentials(string $username, string $password): array {
		$uname = trim($username);
		if ($uname === '' || $password === '') {
			return ['ok' => false, 'code' => 'INVALID_CREDENTIALS', 'message' => 'Username e password sono obbligatori.'];
		}

		$stmt = $this->db->prepare("SELECT uid, username, firstname, lastname, password, active FROM rb_users WHERE username = ? LIMIT 1");
		$stmt->bind_param('s', $uname);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		$valid = false;
		$needsUpgrade = false;
		if ($row && isset($row['password'])) {
			$stored = (string) $row['password'];
			if (password_get_info($stored)['algo'] !== null) {
				$valid = password_verify($password, $stored);
				if ($valid && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
					$needsUpgrade = true;
				}
			} elseif (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
				$valid = hash_equals(strtolower($stored), md5($password));
				if ($valid) {
					$needsUpgrade = true;
				}
			}
		}

		if (!$valid) {
			return ['ok' => false, 'code' => 'INVALID_CREDENTIALS', 'message' => 'Username o password errata.'];
		}

		$uid = (int) $row['uid'];
		if ((int) ($row['active'] ?? 0) !== 1) {
			return ['ok' => false, 'code' => 'USER_NOT_ACTIVE', 'message' => 'Utente non attivo.'];
		}

		if ($needsUpgrade) {
			$newHash = password_hash($password, PASSWORD_DEFAULT);
			$rehash = $this->db->prepare("UPDATE rb_users SET password = ? WHERE uid = ?");
			$rehash->bind_param('si', $newHash, $uid);
			$rehash->execute();
			$rehash->close();
		}

		$upd = $this->db->prepare("UPDATE rb_users SET accesses_count = (rb_users.accesses_count + 1), previous_access = last_access, last_access = NOW() WHERE uid = ?");
		$upd->bind_param('i', $uid);
		$upd->execute();
		$upd->close();

		$fullname = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
		return [
			'ok' => true,
			'uid' => $uid,
			'username' => (string) $row['username'],
			'fullname' => $fullname,
		];
	}

	/**
	 * Creates and stores a new access + refresh token pair for a user.
	 */
	public function createTokenPair(int $uid, string $deviceName = '', string $ip = '', string $userAgent = ''): array {
		$this->ensureSchema();
		$accessToken = self::generateOpaqueToken(self::ACCESS_PREFIX, 32);
		$refreshToken = self::generateOpaqueToken(self::REFRESH_PREFIX, 32);
		$accessHash = self::hashToken($accessToken);
		$refreshHash = self::hashToken($refreshToken);

		$accessExp = date('Y-m-d H:i:s', time() + self::ACCESS_TTL_SECONDS);
		$refreshExp = date('Y-m-d H:i:s', time() + self::REFRESH_TTL_SECONDS);
		$device = mb_substr(trim($deviceName), 0, 120, 'UTF-8');
		$ipClean = mb_substr(trim($ip), 0, 45, 'UTF-8');
		$uaClean = mb_substr(trim($userAgent), 0, 255, 'UTF-8');

		$stmt = $this->db->prepare("
			INSERT INTO rb_api_tokens
				(uid, access_token_hash, refresh_token_hash, device_name, ip_address, user_agent, access_expires_at, refresh_expires_at)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?)
		");
		$stmt->bind_param('isssssss', $uid, $accessHash, $refreshHash, $device, $ipClean, $uaClean, $accessExp, $refreshExp);
		$stmt->execute();
		$tokenId = (int) $this->db->getInsertId();
		$stmt->close();

		return [
			'token_id' => $tokenId,
			'token_type' => 'Bearer',
			'access_token' => $accessToken,
			'expires_in' => self::ACCESS_TTL_SECONDS,
			'access_expires_at' => date('c', time() + self::ACCESS_TTL_SECONDS),
			'refresh_token' => $refreshToken,
			'refresh_expires_in' => self::REFRESH_TTL_SECONDS,
			'refresh_expires_at' => date('c', time() + self::REFRESH_TTL_SECONDS),
		];
	}

	/**
	 * Authenticates an opaque access token and returns token metadata + uid, or null.
	 */
	public function authenticateAccessToken(string $accessToken): ?array {
		if (!self::isUserAccessToken($accessToken)) {
			return null;
		}
		$this->ensureSchema();
		$hash = self::hashToken($accessToken);

		$stmt = $this->db->prepare("
			SELECT t.id AS token_id, t.uid, t.access_expires_at, t.revoked, t.device_name,
			       u.username, u.firstname, u.lastname, u.active, u.class
			FROM rb_api_tokens t
			INNER JOIN rb_users u ON u.uid = t.uid
			WHERE t.access_token_hash = ?
			LIMIT 1
		");
		$stmt->bind_param('s', $hash);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		if (!$row) {
			return null;
		}
		if ((int) ($row['revoked'] ?? 1) === 1 || (int) ($row['active'] ?? 0) !== 1) {
			return null;
		}
		$expTs = strtotime((string) ($row['access_expires_at'] ?? ''));
		if ($expTs === false || $expTs < time()) {
			return null;
		}

		// Best-effort touch last_used_at
		try {
			$tid = (int) $row['token_id'];
			$touch = $this->db->prepare("UPDATE rb_api_tokens SET last_used_at = NOW() WHERE id = ?");
			$touch->bind_param('i', $tid);
			$touch->execute();
			$touch->close();
		} catch (\Throwable $e) {
		}

		$uid = (int) $row['uid'];
		$roles = $this->getUserRoles($uid);
		return [
			'token_id' => (int) $row['token_id'],
			'uid' => $uid,
			'username' => (string) $row['username'],
			'firstname' => (string) ($row['firstname'] ?? ''),
			'lastname' => (string) ($row['lastname'] ?? ''),
			'class_id' => $row['class'] !== null ? (int) $row['class'] : null,
			'roles' => $roles,
			'device_name' => (string) ($row['device_name'] ?? ''),
		];
	}

	/**
	 * Rotates a valid refresh token into a new access/refresh pair.
	 */
	public function refreshTokenPair(string $refreshToken, string $ip = '', string $userAgent = ''): array {
		if ($refreshToken === '' || strpos($refreshToken, self::REFRESH_PREFIX) !== 0) {
			return ['ok' => false, 'code' => 'INVALID_REFRESH_TOKEN', 'message' => 'Refresh token non valido.'];
		}
		$this->ensureSchema();
		$hash = self::hashToken($refreshToken);

		$stmt = $this->db->prepare("
			SELECT t.id, t.uid, t.device_name, t.refresh_expires_at, t.revoked, u.active
			FROM rb_api_tokens t
			INNER JOIN rb_users u ON u.uid = t.uid
			WHERE t.refresh_token_hash = ?
			LIMIT 1
		");
		$stmt->bind_param('s', $hash);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		if (!$row || (int) ($row['revoked'] ?? 1) === 1 || (int) ($row['active'] ?? 0) !== 1) {
			return ['ok' => false, 'code' => 'INVALID_REFRESH_TOKEN', 'message' => 'Refresh token scaduto o revocato.'];
		}
		$expTs = strtotime((string) ($row['refresh_expires_at'] ?? ''));
		if ($expTs === false || $expTs < time()) {
			return ['ok' => false, 'code' => 'REFRESH_TOKEN_EXPIRED', 'message' => 'Sessione scaduta. Effettua di nuovo il login.'];
		}

		$oldId = (int) $row['id'];
		$uid = (int) $row['uid'];
		$deviceName = (string) ($row['device_name'] ?? '');

		$rev = $this->db->prepare("UPDATE rb_api_tokens SET revoked = 1 WHERE id = ?");
		$rev->bind_param('i', $oldId);
		$rev->execute();
		$rev->close();

		$pair = $this->createTokenPair($uid, $deviceName, $ip, $userAgent);
		return ['ok' => true, 'uid' => $uid, 'tokens' => $pair];
	}

	/**
	 * Revokes a single token belonging to a user.
	 */
	public function revokeByTokenId(int $tokenId, int $uid): bool {
		$this->ensureSchema();
		$stmt = $this->db->prepare("UPDATE rb_api_tokens SET revoked = 1 WHERE id = ? AND uid = ?");
		$stmt->bind_param('ii', $tokenId, $uid);
		$stmt->execute();
		$ok = ($stmt->affected_rows >= 0);
		$stmt->close();
		return $ok;
	}

	/**
	 * Revokes all active tokens for a user (logout from all devices).
	 */
	public function revokeAllForUser(int $uid): int {
		$this->ensureSchema();
		$stmt = $this->db->prepare("UPDATE rb_api_tokens SET revoked = 1 WHERE uid = ? AND revoked = 0");
		$stmt->bind_param('i', $uid);
		$stmt->execute();
		$count = (int) $stmt->affected_rows;
		$stmt->close();
		return max(0, $count);
	}

	/**
	 * Creates a short-lived 2FA challenge token for mobile login step 2.
	 */
	public function createTwoFactorChallenge(int $uid, string $deviceName = '', string $ip = '', string $userAgent = ''): array {
		$this->ensureSchema();
		$token = self::generateOpaqueToken(self::CHALLENGE_PREFIX, 24);
		$hash = self::hashToken($token);
		$exp = date('Y-m-d H:i:s', time() + self::CHALLENGE_TTL_SECONDS);
		$device = mb_substr(trim($deviceName), 0, 120, 'UTF-8');
		$ipClean = mb_substr(trim($ip), 0, 45, 'UTF-8');
		$uaClean = mb_substr(trim($userAgent), 0, 255, 'UTF-8');

		$stmt = $this->db->prepare("
			INSERT INTO rb_api_2fa_challenges (challenge_hash, uid, device_name, ip_address, user_agent, expires_at)
			VALUES (?, ?, ?, ?, ?, ?)
		");
		$stmt->bind_param('sissss', $hash, $uid, $device, $ipClean, $uaClean, $exp);
		$stmt->execute();
		$stmt->close();

		return [
			'challenge_token' => $token,
			'expires_in' => self::CHALLENGE_TTL_SECONDS,
		];
	}

	/**
	 * Loads a valid (unconsumed, unexpired) 2FA challenge along with user info.
	 */
	public function getValidChallenge(string $challengeToken): ?array {
		if ($challengeToken === '' || strpos($challengeToken, self::CHALLENGE_PREFIX) !== 0) {
			return null;
		}
		$this->ensureSchema();
		$hash = self::hashToken($challengeToken);

		$stmt = $this->db->prepare("
			SELECT c.id, c.uid, c.device_name, c.attempts, c.last_email_sent_at, c.expires_at, c.consumed,
			       u.username, u.firstname, u.lastname, u.active
			FROM rb_api_2fa_challenges c
			INNER JOIN rb_users u ON u.uid = c.uid
			WHERE c.challenge_hash = ?
			LIMIT 1
		");
		$stmt->bind_param('s', $hash);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		if (!$row || (int) ($row['consumed'] ?? 1) === 1 || (int) ($row['active'] ?? 0) !== 1) {
			return null;
		}
		$expTs = strtotime((string) ($row['expires_at'] ?? ''));
		if ($expTs === false || $expTs < time()) {
			return null;
		}
		$row['id'] = (int) $row['id'];
		$row['uid'] = (int) $row['uid'];
		$row['attempts'] = (int) $row['attempts'];
		$row['fullname'] = trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? ''));
		return $row;
	}

	/**
	 * Increments failed attempts counter for a 2FA challenge; marks consumed at MAX_2FA_ATTEMPTS.
	 */
	public function incrementChallengeAttempts(int $challengeId): int {
		$stmt = $this->db->prepare("UPDATE rb_api_2fa_challenges SET attempts = attempts + 1 WHERE id = ?");
		$stmt->bind_param('i', $challengeId);
		$stmt->execute();
		$stmt->close();

		$sel = $this->db->prepare("SELECT attempts FROM rb_api_2fa_challenges WHERE id = ? LIMIT 1");
		$sel->bind_param('i', $challengeId);
		$sel->execute();
		$res = $sel->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$sel->close();

		$attempts = (int) ($row['attempts'] ?? 1);
		if ($attempts >= self::MAX_2FA_ATTEMPTS) {
			$this->consumeChallenge($challengeId);
		}
		return $attempts;
	}

	/**
	 * Updates last_email_sent_at for cooldown enforcement.
	 */
	public function markChallengeEmailSent(int $challengeId): bool {
		$stmt = $this->db->prepare("UPDATE rb_api_2fa_challenges SET last_email_sent_at = NOW() WHERE id = ?");
		$stmt->bind_param('i', $challengeId);
		$ok = $stmt->execute();
		$stmt->close();
		return (bool) $ok;
	}

	/**
	 * Marks a 2FA challenge consumed so it cannot be reused.
	 */
	public function consumeChallenge(int $challengeId): bool {
		$stmt = $this->db->prepare("UPDATE rb_api_2fa_challenges SET consumed = 1 WHERE id = ?");
		$stmt->bind_param('i', $challengeId);
		$ok = $stmt->execute();
		$stmt->close();
		return (bool) $ok;
	}

	/**
	 * Returns array of role IDs assigned to a user.
	 */
	public function getUserRoles(int $uid): array {
		$roles = [];
		try {
			$stmt = $this->db->prepare("SELECT rid FROM rb_user_roles WHERE uid = ? ORDER BY rid ASC");
			$stmt->bind_param('i', $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$roles[] = (int) $r['rid'];
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
		}
		return $roles;
	}

	/**
	 * Maps role IDs to stable API role keys.
	 */
	public static function mapRoleKeys(array $roleIds): array {
		$map = [
			1 => 'admin',
			2 => 'librarian',
			3 => 'student',
			4 => 'class_librarian',
			5 => 'teacher',
		];
		$keys = [];
		foreach ($roleIds as $rid) {
			if (isset($map[$rid])) {
				$keys[] = $map[$rid];
			}
		}
		return $keys;
	}

	/**
	 * Builds the JSON profile payload for /v1/me and login responses.
	 */
	public function buildUserProfile(int $uid, LoanManager $loanManager, TwoFactorManager $tfaManager): ?array {
		$stmt = $this->db->prepare("
			SELECT u.uid, u.username, u.firstname, u.lastname, u.active, u.class,
			       c.year AS class_year, c.section AS class_section
			FROM rb_users u
			LEFT JOIN rb_classes c ON c.cid = u.class
			WHERE u.uid = ?
			LIMIT 1
		");
		$stmt->bind_param('i', $uid);
		$stmt->execute();
		$res = $stmt->get_result();
		$row = $res ? $res->fetch_assoc() : null;
		$stmt->close();

		if (!$row) {
			return null;
		}

		$roles = $this->getUserRoles($uid);
		$managedClass = $loanManager->getManagedClassForUser($uid);
		$isClassLibrarian = ($managedClass !== null);
		$roleKeys = self::mapRoleKeys($roles);
		if ($isClassLibrarian && !in_array('class_librarian', $roleKeys, true)) {
			$roleKeys[] = 'class_librarian';
		}

		$classInfo = null;
		if (!empty($row['class'])) {
			$code = trim((string) ($row['class_year'] ?? '') . (string) ($row['class_section'] ?? ''));
			$classInfo = [
				'cid' => (int) $row['class'],
				'year' => $row['class_year'] !== null ? (int) $row['class_year'] : null,
				'section' => (string) ($row['class_section'] ?? ''),
				'code' => $code,
			];
		}

		$managedClassInfo = null;
		if ($managedClass !== null) {
			$managedClassInfo = [
				'cid' => (int) $managedClass['cid'],
				'year' => isset($managedClass['year']) ? (int) $managedClass['year'] : null,
				'section' => (string) ($managedClass['section'] ?? ''),
				'code' => trim((string) ($managedClass['year'] ?? '') . (string) ($managedClass['section'] ?? '')),
			];
		}

		$cfg = $loanManager->getConfig();
		$studentCanReserve = false;
		try {
			$sc = $this->db->executeCount("SELECT value FROM rb_settings WHERE var = 'student_can_reserve' LIMIT 1");
			$studentCanReserve = ((string) $sc === '1');
		} catch (\Throwable $e) {
		}

		return [
			'uid' => (int) $row['uid'],
			'username' => (string) $row['username'],
			'firstname' => (string) ($row['firstname'] ?? ''),
			'lastname' => (string) ($row['lastname'] ?? ''),
			'fullname' => trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? '')),
			'active' => ((int) ($row['active'] ?? 0) === 1),
			'roles' => $roles,
			'role_keys' => array_values($roleKeys),
			'class' => $classInfo,
			'is_class_librarian' => $isClassLibrarian,
			'managed_class' => $managedClassInfo,
			'two_factor_enabled' => $tfaManager->isUserEnabled($uid),
			'settings' => [
				'student_can_reserve' => $studentCanReserve,
				'max_loans_per_student' => (int) ($cfg['max_loans_per_student'] ?? 1),
				'reservation_days' => (int) ($cfg['reservation_days'] ?? 5),
				'loan_days' => (int) ($cfg['loan_days'] ?? 30),
				'max_renewals_per_loan' => (int) ($cfg['max_renewals_per_loan'] ?? 1),
				'renewal_days' => (int) ($cfg['renewal_days'] ?? 15),
			],
		];
	}
}
