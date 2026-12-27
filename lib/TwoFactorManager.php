<?php

namespace elibrary;

/**
 * Pure-PHP Two-Factor Authentication manager (no Composer dependencies):
 *  - TOTP RFC 6238 (HMAC-SHA1, 30s period, 6 digits, anti-replay last_used_timestep)
 *  - Encrypted secrets at rest (AES-256-GCM using APP_2FA_KEY from .env)
 *  - Single-use recovery codes (password_hash)
 *  - Email OTP fallback (6-digit code, 10-minute TTL, single-use, password_hash)
 *
 * Respects AUTO_MIGRATE_SCHEMA unless $force is passed to ensureSchema().
 */
class TwoFactorManager {
	const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	const TOTP_PERIOD = 30;
	const TOTP_DIGITS = 6;
	const TOTP_WINDOW = 1;
	const RECOVERY_CODE_COUNT = 8;
	const EMAIL_OTP_TTL_MINUTES = 10;

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Ensures 2FA tables exist and seeds two_factor_mode='optional' in rb_settings.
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
				CREATE TABLE IF NOT EXISTS rb_user_2fa (
					uid INT UNSIGNED NOT NULL,
					secret_enc TEXT NOT NULL,
					enabled TINYINT(1) NOT NULL DEFAULT 0,
					confirmed_at DATETIME NULL DEFAULT NULL,
					last_used_timestep BIGINT NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
					PRIMARY KEY (uid),
					KEY idx_user_2fa_enabled (enabled)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_user_2fa_recovery_codes (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					uid INT UNSIGNED NOT NULL,
					code_hash VARCHAR(255) NOT NULL,
					used_at DATETIME NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					KEY idx_2fa_rec_uid (uid, used_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");
			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_user_2fa_email_otp (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					uid INT UNSIGNED NOT NULL,
					code_hash VARCHAR(255) NOT NULL,
					expires_at DATETIME NOT NULL,
					used_at DATETIME NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					KEY idx_2fa_email_uid (uid, used_at, expires_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			try {
				$chk = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_settings WHERE var = 'two_factor_mode'");
				$chk->execute();
				$res = $chk->get_result();
				$row = $res ? $res->fetch_assoc() : null;
				$chk->close();
				if (!$row || (int) $row['cnt'] === 0) {
					$ins = $this->db->prepare("INSERT INTO rb_settings (var, value, readonly) VALUES ('two_factor_mode', 'optional', 0)");
					$ins->execute();
					$ins->close();
					if (isset($_SESSION['__config__']) && is_array($_SESSION['__config__'])) {
						$_SESSION['__config__']['two_factor_mode'] = 'optional';
					}
				}
			} catch (\Throwable $ignore) {
			}

			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Reads current policy mode: 'off' | 'optional' | 'admin_librarian' | 'all'.
	 */
	public function getPolicyMode(): string {
		$this->ensureSchema();
		$allowed = ['off', 'optional', 'admin_librarian', 'all'];
		try {
			$res = $this->db->executeQuery("SELECT value FROM rb_settings WHERE var = 'two_factor_mode' LIMIT 1");
			if ($res && ($row = $res->fetch_assoc())) {
				$val = strtolower(trim((string) ($row['value'] ?? 'optional')));
				if (in_array($val, $allowed, true)) {
					return $val;
				}
			}
		} catch (\Throwable $e) {
		}
		return 'optional';
	}

	/**
	 * Returns true if the given user roles require 2FA under current policy mode.
	 */
	public function isPolicyRequiredForRoles(array $roleIds): bool {
		$mode = $this->getPolicyMode();
		if ($mode === 'off' || $mode === 'optional') {
			return false;
		}
		if ($mode === 'all') {
			return true;
		}
		if ($mode === 'admin_librarian') {
			$ints = array_map('intval', $roleIds);
			return in_array(1, $ints, true) || in_array(2, $ints, true);
		}
		return false;
	}

	// -------------------------------------------------------------------------
	// Base32 & TOTP (RFC 6238) pure-PHP helpers
	// -------------------------------------------------------------------------

	public static function base32Encode(string $binary): string {
		if ($binary === '') {
			return '';
		}
		$alphabet = self::BASE32_ALPHABET;
		$bits = '';
		$len = strlen($binary);
		for ($i = 0; $i < $len; $i++) {
			$bits .= str_pad(decbin(ord($binary[$i])), 8, '0', STR_PAD_LEFT);
		}
		$output = '';
		$bitLen = strlen($bits);
		for ($i = 0; $i < $bitLen; $i += 5) {
			$chunk = substr($bits, $i, 5);
			if (strlen($chunk) < 5) {
				$chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
			}
			$output .= $alphabet[bindec($chunk)];
		}
		return $output;
	}

	public static function base32Decode(string $base32): string {
		$clean = strtoupper((string) preg_replace('/[^A-Z2-7]/', '', $base32));
		if ($clean === '') {
			return '';
		}
		$alphabet = self::BASE32_ALPHABET;
		$bits = '';
		$len = strlen($clean);
		for ($i = 0; $i < $len; $i++) {
			$pos = strpos($alphabet, $clean[$i]);
			if ($pos === false) {
				return '';
			}
			$bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
		}
		$output = '';
		$bitLen = strlen($bits);
		for ($i = 0; $i + 8 <= $bitLen; $i += 8) {
			$output .= chr(bindec(substr($bits, $i, 8)));
		}
		return $output;
	}

	public static function generateSecret(int $bytes = 20): string {
		$bytes = max(16, min(32, $bytes));
		return self::base32Encode(random_bytes($bytes));
	}

	public static function getTotpCode(string $base32Secret, ?int $timestamp = null, int $period = self::TOTP_PERIOD, int $digits = self::TOTP_DIGITS): string {
		$key = self::base32Decode($base32Secret);
		if ($key === '') {
			return '';
		}
		$ts = ($timestamp !== null) ? $timestamp : time();
		$counter = (int) floor($ts / $period);
		$binCounter = pack('N*', 0) . pack('N*', $counter);
		$hash = hash_hmac('sha1', $binCounter, $key, true);
		$offset = ord(substr($hash, -1)) & 0x0F;
		$value = (
			((ord($hash[$offset]) & 0x7F) << 24) |
			((ord($hash[$offset + 1]) & 0xFF) << 16) |
			((ord($hash[$offset + 2]) & 0xFF) << 8) |
			(ord($hash[$offset + 3]) & 0xFF)
		);
		$mod = (int) pow(10, $digits);
		return str_pad((string) ($value % $mod), $digits, '0', STR_PAD_LEFT);
	}

	public static function verifyTotpCode(string $base32Secret, string $code, int $window = self::TOTP_WINDOW, ?int $timestamp = null, ?int &$matchedTimestep = null): bool {
		$cleanCode = preg_replace('/\D/', '', $code);
		if (strlen((string) $cleanCode) !== self::TOTP_DIGITS) {
			return false;
		}
		$ts = ($timestamp !== null) ? $timestamp : time();
		$currentStep = (int) floor($ts / self::TOTP_PERIOD);
		for ($i = -$window; $i <= $window; $i++) {
			$stepTs = ($currentStep + $i) * self::TOTP_PERIOD;
			$expected = self::getTotpCode($base32Secret, $stepTs, self::TOTP_PERIOD, self::TOTP_DIGITS);
			if ($expected !== '' && hash_equals($expected, (string) $cleanCode)) {
				$matchedTimestep = $currentStep + $i;
				return true;
			}
		}
		return false;
	}

	public static function buildOtpAuthUri(string $issuer, string $account, string $base32Secret): string {
		$issuerEnc = rawurlencode($issuer);
		$accountEnc = rawurlencode($account);
		$label = $issuerEnc . ':' . $accountEnc;
		return sprintf(
			'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
			$label,
			rawurlencode($base32Secret),
			$issuerEnc,
			self::TOTP_DIGITS,
			self::TOTP_PERIOD
		);
	}

	// -------------------------------------------------------------------------
	// Secret encryption at rest (AES-256-GCM)
	// -------------------------------------------------------------------------

	private static function getEncryptionKey(): string {
		$raw = '';
		if (function_exists('env_value')) {
			$raw = (string) env_value('APP_2FA_KEY', '');
			if ($raw === '') {
				$raw = (string) env_value('DB_PASS', '') . '|' . (string) env_value('DB_NAME', '') . '|e-library-2fa';
			}
		}
		if ($raw === '') {
			$raw = __FILE__ . '|e-library-2fa-fallback';
		}
		return hash('sha256', $raw, true);
	}

	public static function encryptSecret(string $plain): string {
		$key = self::getEncryptionKey();
		$iv = random_bytes(12);
		$tag = '';
		$cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
		if ($cipher === false) {
			return '';
		}
		return base64_encode($iv . $tag . $cipher);
	}

	public static function decryptSecret(string $encoded): string {
		$raw = base64_decode($encoded, true);
		if ($raw === false || strlen($raw) < 28) {
			return '';
		}
		$iv = substr($raw, 0, 12);
		$tag = substr($raw, 12, 16);
		$cipher = substr($raw, 28);
		$key = self::getEncryptionKey();
		$plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
		return $plain !== false ? $plain : '';
	}

	// -------------------------------------------------------------------------
	// User 2FA state & enrollment
	// -------------------------------------------------------------------------

	public function getUserRecord(int $uid): ?array {
		$this->ensureSchema();
		if ($uid <= 0) {
			return null;
		}
		try {
			$stmt = $this->db->prepare("SELECT uid, secret_enc, enabled, confirmed_at, last_used_timestep FROM rb_user_2fa WHERE uid = ? LIMIT 1");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = ($res && ($r = $res->fetch_assoc())) ? $r : null;
			$stmt->close();
			return $row;
		} catch (\Throwable $e) {
			return null;
		}
	}

	public function isUserEnabled(int $uid): bool {
		if ($this->getPolicyMode() === 'off') {
			return false;
		}
		$rec = $this->getUserRecord($uid);
		return (bool) ($rec && (int) ($rec['enabled'] ?? 0) === 1);
	}

	/**
	 * Returns map uid => bool (true if 2FA is enabled).
	 */
	public function getEnabledMapForUsers(array $uids): array {
		$this->ensureSchema();
		$clean = array_values(array_unique(array_filter(array_map('intval', $uids), fn($id) => $id > 0)));
		if (empty($clean)) {
			return [];
		}
		$map = [];
		try {
			$ph = implode(',', array_fill(0, count($clean), '?'));
			$types = str_repeat('i', count($clean));
			$stmt = $this->db->prepare("SELECT uid, enabled FROM rb_user_2fa WHERE uid IN ({$ph})");
			$stmt->bind_param($types, ...$clean);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($r = $res->fetch_assoc()) {
					$map[(int) $r['uid']] = ((int) ($r['enabled'] ?? 0) === 1);
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
		}
		return $map;
	}

	/**
	 * Starts or restarts pending TOTP enrollment for a user (keeps enabled = 0 until verified).
	 */
	public function startEnrollment(int $uid, string $accountLabel, string $issuer = 'e-Library'): array {
		$this->ensureSchema();
		if ($uid <= 0) {
			return ['ok' => false, 'message' => 'Utente non valido.'];
		}
		$secret = self::generateSecret(20);
		$enc = self::encryptSecret($secret);
		if ($enc === '') {
			return ['ok' => false, 'message' => 'Errore cifratura chiave 2FA.'];
		}
		try {
			$stmt = $this->db->prepare("
				INSERT INTO rb_user_2fa (uid, secret_enc, enabled, confirmed_at, last_used_timestep)
				VALUES (?, ?, 0, NULL, NULL)
				ON DUPLICATE KEY UPDATE
					secret_enc = VALUES(secret_enc),
					enabled = 0,
					confirmed_at = NULL,
					last_used_timestep = NULL
			");
			$stmt->bind_param("is", $uid, $enc);
			$stmt->execute();
			$stmt->close();

			return [
				'ok' => true,
				'secret' => $secret,
				'otpauth_uri' => self::buildOtpAuthUri($issuer, $accountLabel, $secret),
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante la preparazione della 2FA.'];
		}
	}

	/**
	 * Confirms TOTP enrollment by verifying the first 6-digit code and returns single-use recovery codes.
	 */
	public function confirmEnrollment(int $uid, string $code): array {
		$this->ensureSchema();
		$rec = $this->getUserRecord($uid);
		if (!$rec || empty($rec['secret_enc'])) {
			return ['ok' => false, 'message' => 'Nessuna configurazione 2FA in corso.'];
		}
		$secret = self::decryptSecret((string) $rec['secret_enc']);
		if ($secret === '') {
			return ['ok' => false, 'message' => 'Chiave 2FA illeggibile. Riavvia la configurazione.'];
		}
		$matchedStep = null;
		if (!self::verifyTotpCode($secret, $code, self::TOTP_WINDOW, null, $matchedStep)) {
			return ['ok' => false, 'message' => 'Codice non valido. Verifica l\'orario del dispositivo e riprova.'];
		}
		try {
			$stmt = $this->db->prepare("
				UPDATE rb_user_2fa
				SET enabled = 1, confirmed_at = NOW(), last_used_timestep = ?
				WHERE uid = ?
			");
			$stmt->bind_param("ii", $matchedStep, $uid);
			$stmt->execute();
			$stmt->close();

			$recoveryCodes = $this->generateRecoveryCodes($uid, self::RECOVERY_CODE_COUNT);
			return [
				'ok' => true,
				'recovery_codes' => $recoveryCodes,
				'message' => 'Autenticazione a due fattori attivata! Salva subito i codici di recupero in un luogo sicuro.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'attivazione della 2FA.'];
		}
	}

	/**
	 * Disables 2FA and removes recovery codes / pending email OTPs for a user.
	 */
	public function disable(int $uid): bool {
		$this->ensureSchema();
		if ($uid <= 0) {
			return false;
		}
		try {
			foreach (['rb_user_2fa_recovery_codes', 'rb_user_2fa_email_otp', 'rb_user_2fa'] as $tbl) {
				$stmt = $this->db->prepare("DELETE FROM {$tbl} WHERE uid = ?");
				$stmt->bind_param("i", $uid);
				$stmt->execute();
				$stmt->close();
			}
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Verifies a 6-digit TOTP code with anti-replay protection.
	 */
	public function verifyLoginTotp(int $uid, string $code): bool {
		$this->ensureSchema();
		$rec = $this->getUserRecord($uid);
		if (!$rec || (int) ($rec['enabled'] ?? 0) !== 1 || empty($rec['secret_enc'])) {
			return false;
		}
		$secret = self::decryptSecret((string) $rec['secret_enc']);
		if ($secret === '') {
			return false;
		}
		$matchedStep = null;
		if (!self::verifyTotpCode($secret, $code, self::TOTP_WINDOW, null, $matchedStep)) {
			return false;
		}
		$lastUsed = isset($rec['last_used_timestep']) && $rec['last_used_timestep'] !== null
			? (int) $rec['last_used_timestep']
			: null;
		if ($lastUsed !== null && $matchedStep !== null && $matchedStep <= $lastUsed) {
			return false;
		}
		try {
			$upd = $this->db->prepare("UPDATE rb_user_2fa SET last_used_timestep = ? WHERE uid = ?");
			$upd->bind_param("ii", $matchedStep, $uid);
			$upd->execute();
			$upd->close();
		} catch (\Throwable $e) {
		}
		return true;
	}

	// -------------------------------------------------------------------------
	// Recovery codes (single-use, hashed)
	// -------------------------------------------------------------------------

	public function generateRecoveryCodes(int $uid, int $count = self::RECOVERY_CODE_COUNT): array {
		$this->ensureSchema();
		$count = max(4, min(16, $count));
		$plainCodes = [];
		try {
			$del = $this->db->prepare("DELETE FROM rb_user_2fa_recovery_codes WHERE uid = ?");
			$del->bind_param("i", $uid);
			$del->execute();
			$del->close();

			$ins = $this->db->prepare("INSERT INTO rb_user_2fa_recovery_codes (uid, code_hash) VALUES (?, ?)");
			for ($i = 0; $i < $count; $i++) {
				$raw = strtoupper(bin2hex(random_bytes(5))); // 10 hex chars
				$formatted = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
				$hash = password_hash($raw, PASSWORD_DEFAULT);
				$ins->bind_param("is", $uid, $hash);
				$ins->execute();
				$plainCodes[] = $formatted;
			}
			$ins->close();
		} catch (\Throwable $e) {
			return [];
		}
		return $plainCodes;
	}

	public function verifyAndConsumeRecoveryCode(int $uid, string $inputCode): bool {
		$this->ensureSchema();
		$normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $inputCode));
		if (strlen($normalized) < 8) {
			return false;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT id, code_hash
				FROM rb_user_2fa_recovery_codes
				WHERE uid = ? AND used_at IS NULL
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			$matchedId = 0;
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					if (password_verify($normalized, (string) $row['code_hash'])) {
						$matchedId = (int) $row['id'];
						break;
					}
				}
			}
			$stmt->close();

			if ($matchedId > 0) {
				$upd = $this->db->prepare("UPDATE rb_user_2fa_recovery_codes SET used_at = NOW() WHERE id = ? AND used_at IS NULL");
				$upd->bind_param("i", $matchedId);
				$upd->execute();
				$affected = (int) $upd->affected_rows;
				$upd->close();
				return $affected > 0;
			}
		} catch (\Throwable $e) {
		}
		return false;
	}

	public function countUnusedRecoveryCodes(int $uid): int {
		$this->ensureSchema();
		try {
			$stmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_user_2fa_recovery_codes WHERE uid = ? AND used_at IS NULL");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();
			return (int) ($row['cnt'] ?? 0);
		} catch (\Throwable $e) {
			return 0;
		}
	}

	// -------------------------------------------------------------------------
	// Email OTP fallback (6-digit, 10-minute TTL, single-use)
	// -------------------------------------------------------------------------

	public function sendEmailOtp(int $uid, string $toEmail, string $userName = ''): array {
		$this->ensureSchema();
		$toEmail = trim($toEmail);
		if ($uid <= 0 || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
			return ['ok' => false, 'message' => 'Indirizzo email non valido per l\'invio del codice.'];
		}

		$mailEnabled = true;
		$from = 'noreply@e-library.local';
		$fromName = 'e-Library Biblioteca Scolastica';
		if (function_exists('env_value')) {
			$enabledRaw = strtolower(trim((string) env_value('MAIL_ENABLED', 'false')));
			$mailEnabled = in_array($enabledRaw, ['1', 'true', 'yes', 'on'], true);
			$from = trim((string) env_value('MAIL_FROM', $from)) ?: $from;
			$fromName = trim((string) env_value('MAIL_FROM_NAME', $fromName)) ?: $fromName;
		}
		if (!$mailEnabled) {
			return ['ok' => false, 'message' => 'Invio email disabilitato (MAIL_ENABLED=false in .env). Usa l\'app Authenticator o un codice di recupero.'];
		}

		$code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
		$hash = password_hash($code, PASSWORD_DEFAULT);
		$ttl = self::EMAIL_OTP_TTL_MINUTES;

		try {
			// Invalidate previous unused email OTPs for this user
			$del = $this->db->prepare("DELETE FROM rb_user_2fa_email_otp WHERE uid = ? AND used_at IS NULL");
			$del->bind_param("i", $uid);
			$del->execute();
			$del->close();

			$ins = $this->db->prepare("
				INSERT INTO rb_user_2fa_email_otp (uid, code_hash, expires_at)
				VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))
			");
			$ins->bind_param("isi", $uid, $hash, $ttl);
			$ins->execute();
			$ins->close();
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore generazione codice email.'];
		}

		$subject = 'Codice di verifica 2FA — e-Library';
		$encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
		$encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
		$greeting = $userName !== '' ? "Ciao {$userName}," : "Ciao,";
		$body = "{$greeting}\n\n"
			. "Il tuo codice di verifica a due fattori per accedere a e-Library è:\n\n"
			. "    {$code}\n\n"
			. "Il codice è valido per {$ttl} minuti ed è monouso.\n"
			. "Se non hai richiesto l'accesso, ti consigliamo di cambiare subito la password.\n";
		$headers = "From: {$encodedFromName} <{$from}>\r\n"
			. "Reply-To: {$from}\r\n"
			. "MIME-Version: 1.0\r\n"
			. "Content-Type: text/plain; charset=UTF-8\r\n";

		$sent = @mail($toEmail, $encodedSubject, $body, $headers);
		if (!$sent) {
			return ['ok' => false, 'message' => 'Impossibile inviare l\'email con il codice. Verifica la configurazione mail del server.'];
		}
		return ['ok' => true, 'message' => 'Codice di verifica inviato al tuo indirizzo email.'];
	}

	public function verifyEmailOtp(int $uid, string $inputCode): bool {
		$this->ensureSchema();
		$clean = preg_replace('/\D/', '', $inputCode);
		if (strlen((string) $clean) !== 6) {
			return false;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT id, code_hash
				FROM rb_user_2fa_email_otp
				WHERE uid = ? AND used_at IS NULL AND expires_at >= NOW()
				ORDER BY id DESC
				LIMIT 5
			");
			$stmt->bind_param("i", $uid);
			$stmt->execute();
			$res = $stmt->get_result();
			$matchedId = 0;
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					if (password_verify((string) $clean, (string) $row['code_hash'])) {
						$matchedId = (int) $row['id'];
						break;
					}
				}
			}
			$stmt->close();

			if ($matchedId > 0) {
				$upd = $this->db->prepare("UPDATE rb_user_2fa_email_otp SET used_at = NOW() WHERE id = ? AND used_at IS NULL");
				$upd->bind_param("i", $matchedId);
				$upd->execute();
				$affected = (int) $upd->affected_rows;
				$upd->close();
				return $affected > 0;
			}
		} catch (\Throwable $e) {
		}
		return false;
	}
}
