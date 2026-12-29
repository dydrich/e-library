<?php

namespace elibrary;

/**
 * Manages external API clients (API keys, scopes, CORS origins, IP allowlists),
 * rate limiting and audit logging.
 */
class ApiManager {
	const SCOPE_CATALOG_READ = 'catalog:read';
	const SCOPE_LOANS_READ = 'loans:read';
	const SCOPE_RESERVATIONS_WRITE = 'reservations:write';
	const SCOPE_REQUESTS_READ = 'requests:read';
	const SCOPE_REQUESTS_WRITE = 'requests:write';

	const REQUEST_STATUS_PENDING = 'pending';
	const REQUEST_STATUS_APPROVED = 'approved';
	const REQUEST_STATUS_REJECTED = 'rejected';
	const REQUEST_STATUS_ACQUIRED = 'acquired';

	private $db;
	private static $schemaChecked = false;

	public function __construct($db) {
		$this->db = $db;
	}

	/**
	 * Returns supported API scopes with human-readable labels.
	 */
	public static function getAvailableScopes(): array {
		return [
			self::SCOPE_CATALOG_READ => 'Lettura catalogo (libri, categorie, plessi, statistiche)',
			self::SCOPE_LOANS_READ => 'Consultazione prestiti e prenotazioni (singolo prestito, studente, classe)',
			self::SCOPE_RESERVATIONS_WRITE => 'Creazione e annullamento prenotazioni',
			self::SCOPE_REQUESTS_READ => 'Consultazione richieste di acquisto libri',
			self::SCOPE_REQUESTS_WRITE => 'Invio richieste di acquisto / suggerimenti titolo',
		];
	}

	/**
	 * Ensures API tables exist. Safe to call repeatedly; fails gracefully if DB lacks DDL privilege.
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
				CREATE TABLE IF NOT EXISTS rb_api_clients (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					name VARCHAR(120) NOT NULL,
					description VARCHAR(255) NULL DEFAULT NULL,
					key_prefix VARCHAR(24) NOT NULL,
					key_hash CHAR(64) NOT NULL,
					scopes VARCHAR(255) NOT NULL DEFAULT 'catalog:read',
					allowed_origins TEXT NULL DEFAULT NULL,
					allowed_ips TEXT NULL DEFAULT NULL,
					rate_limit_per_min INT UNSIGNED NOT NULL DEFAULT 60,
					active TINYINT(1) NOT NULL DEFAULT 1,
					expires_at DATETIME NULL DEFAULT NULL,
					last_used_at DATETIME NULL DEFAULT NULL,
					created_by_uid INT UNSIGNED NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					UNIQUE KEY uq_api_clients_key_hash (key_hash),
					KEY idx_api_clients_prefix (key_prefix),
					KEY idx_api_clients_active (active, expires_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_api_logs (
					id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
					client_id INT UNSIGNED NULL DEFAULT NULL,
					method VARCHAR(10) NOT NULL,
					endpoint VARCHAR(190) NOT NULL,
					query_string VARCHAR(255) NULL DEFAULT NULL,
					status_code SMALLINT UNSIGNED NOT NULL,
					error_code VARCHAR(60) NULL DEFAULT NULL,
					ip_address VARCHAR(45) NULL DEFAULT NULL,
					duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					KEY idx_api_logs_client_date (client_id, created_at),
					KEY idx_api_logs_status_date (status_code, created_at),
					KEY idx_api_logs_created_at (created_at)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_api_rate_limits (
					bucket_key VARCHAR(80) NOT NULL,
					window_start DATETIME NOT NULL,
					request_count INT UNSIGNED NOT NULL DEFAULT 1,
					PRIMARY KEY (bucket_key, window_start),
					KEY idx_api_rate_limits_window (window_start)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			$this->db->executeUpdate("
				CREATE TABLE IF NOT EXISTS rb_book_requests (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT,
					client_id INT UNSIGNED NULL DEFAULT NULL,
					requester_uid INT UNSIGNED NULL DEFAULT NULL,
					book_id INT UNSIGNED NULL DEFAULT NULL,
					title VARCHAR(200) NOT NULL,
					author VARCHAR(160) NULL DEFAULT NULL,
					isbn VARCHAR(32) NULL DEFAULT NULL,
					requester_name VARCHAR(120) NULL DEFAULT NULL,
					requester_email VARCHAR(160) NULL DEFAULT NULL,
					notes VARCHAR(500) NULL DEFAULT NULL,
					status VARCHAR(20) NOT NULL DEFAULT 'pending',
					handled_by_uid INT UNSIGNED NULL DEFAULT NULL,
					handled_at DATETIME NULL DEFAULT NULL,
					created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
					PRIMARY KEY (id),
					KEY idx_book_requests_status_date (status, created_at),
					KEY idx_book_requests_client (client_id),
					KEY idx_book_requests_requester (requester_uid),
					KEY idx_book_requests_book (book_id)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
			");

			// Migrazione automatica se rb_book_requests esisteva senza requester_uid o book_id
			try {
				$reqCols = [];
				$rcRes = $this->db->executeQuery("SHOW COLUMNS FROM rb_book_requests");
				if ($rcRes) {
					while ($rc = $rcRes->fetch_assoc()) {
						$reqCols[strtolower((string) $rc['Field'])] = true;
					}
				}
				if (!empty($reqCols) && !isset($reqCols['requester_uid'])) {
					$this->db->executeUpdate("ALTER TABLE rb_book_requests ADD COLUMN requester_uid INT UNSIGNED NULL DEFAULT NULL AFTER client_id");
					try {
						$this->db->executeUpdate("ALTER TABLE rb_book_requests ADD KEY idx_book_requests_requester (requester_uid)");
					} catch (\Throwable $idxEx) {
						// Ignora se indice già presente
					}
				}
				if (!empty($reqCols) && !isset($reqCols['book_id'])) {
					$this->db->executeUpdate("ALTER TABLE rb_book_requests ADD COLUMN book_id INT UNSIGNED NULL DEFAULT NULL AFTER requester_uid");
					try {
						$this->db->executeUpdate("ALTER TABLE rb_book_requests ADD KEY idx_book_requests_book (book_id)");
					} catch (\Throwable $idxEx) {
						// Ignora se indice già presente
					}
				}
			} catch (\Throwable $migEx) {
				// Ignora se permessi DDL insufficienti
			}

			self::$schemaChecked = true;
			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Generates a cryptographically secure API key with visible prefix and SHA-256 hash.
	 */
	public static function generateApiKey(): array {
		$secret = bin2hex(random_bytes(24));
		$plain = 'elib_' . $secret;
		return [
			'plain' => $plain,
			'prefix' => substr($plain, 0, 12),
			'hash' => hash('sha256', $plain),
		];
	}

	/**
	 * Extracts API key from Authorization: Bearer or X-API-Key headers.
	 */
	public static function extractApiKey(): string {
		$authHeader = '';
		if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
			$authHeader = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
		} else if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
			$authHeader = trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
		}

		$apiKeyHeader = '';
		if (!empty($_SERVER['HTTP_X_API_KEY'])) {
			$apiKeyHeader = trim((string) $_SERVER['HTTP_X_API_KEY']);
		}

		if ($authHeader === '' && $apiKeyHeader === '' && function_exists('getallheaders')) {
			foreach (getallheaders() as $hName => $hVal) {
				$lower = strtolower((string) $hName);
				if ($lower === 'authorization') {
					$authHeader = trim((string) $hVal);
				} else if ($lower === 'x-api-key') {
					$apiKeyHeader = trim((string) $hVal);
				}
			}
		}

		if ($authHeader !== '' && preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
			return trim($matches[1]);
		}
		if ($apiKeyHeader !== '') {
			return $apiKeyHeader;
		}
		return '';
	}

	/**
	 * Normalizes a comma/newline separated list (origins, IPs or scopes).
	 */
	public static function parseList(?string $raw): array {
		if ($raw === null || trim($raw) === '') {
			return [];
		}
		$parts = preg_split('/[\r\n,;]+/', $raw);
		$items = [];
		foreach ($parts as $part) {
			$v = trim($part);
			if ($v !== '' && !in_array($v, $items, true)) {
				$items[] = $v;
			}
		}
		return $items;
	}

	public static function normalizeScopes(array $scopes): array {
		$allowed = array_keys(self::getAvailableScopes());
		$clean = [];
		foreach ($scopes as $scope) {
			$s = trim((string) $scope);
			if ($s !== '' && in_array($s, $allowed, true) && !in_array($s, $clean, true)) {
				$clean[] = $s;
			}
		}
		return $clean;
	}

	public static function clientHasScope(array $client, string $scope): bool {
		$scopes = self::parseList($client['scopes'] ?? '');
		return in_array('*', $scopes, true) || in_array($scope, $scopes, true);
	}

	public static function isOriginAllowed(array $client, ?string $origin): bool {
		if ($origin === null || trim($origin) === '') {
			// Server-to-server request without Origin header
			return true;
		}
		$allowed = self::parseList($client['allowed_origins'] ?? '');
		if (count($allowed) === 0) {
			return true;
		}
		$normalizedOrigin = rtrim(strtolower(trim($origin)), '/');
		foreach ($allowed as $entry) {
			$normEntry = rtrim(strtolower($entry), '/');
			if ($normEntry === '*' || $normEntry === $normalizedOrigin) {
				return true;
			}
		}
		return false;
	}

	public static function isIpAllowed(array $client, string $ip): bool {
		$allowed = self::parseList($client['allowed_ips'] ?? '');
		if (count($allowed) === 0) {
			return true;
		}
		return in_array(trim($ip), $allowed, true);
	}

	/**
	 * Applies CORS headers when Origin matches the client's allowed_origins (if configured).
	 */
	public static function applyCorsHeaders(?array $client, ?string $origin, bool $publicCatalog = false): void {
		$normOrigin = ($origin !== null) ? rtrim(trim($origin), '/') : '';
		if ($normOrigin === '') {
			return;
		}

		$allowOrigin = null;
		if ($client !== null) {
			$allowed = self::parseList($client['allowed_origins'] ?? '');
			if (count($allowed) > 0) {
				$lowerOrigin = strtolower($normOrigin);
				foreach ($allowed as $entry) {
					$normEntry = rtrim(strtolower($entry), '/');
					if ($normEntry === '*') {
						$allowOrigin = '*';
						break;
					}
					if ($normEntry === $lowerOrigin) {
						$allowOrigin = $normOrigin;
						break;
					}
				}
			}
		} else if ($publicCatalog) {
			$allowOrigin = '*';
		}

		if ($allowOrigin !== null) {
			header('Access-Control-Allow-Origin: ' . $allowOrigin);
			header('Vary: Origin');
			header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
			header('Access-Control-Allow-Headers: Authorization, X-API-Key, Content-Type');
			header('Access-Control-Max-Age: 600');
		}
	}

	/**
	 * Authenticates an API request.
	 * Returns ['ok' => bool, 'status' => int, 'error_code' => string|null, 'message' => string, 'client' => array|null].
	 */
	public function authenticate(string $plainKey, ?string $requiredScope, ?string $origin, string $ip): array {
		$this->ensureSchema();

		if ($plainKey === '') {
			return [
				'ok' => false,
				'status' => 401,
				'error_code' => 'MISSING_API_KEY',
				'message' => 'API key mancante. Invia header Authorization: Bearer <chiave> o X-API-Key.',
				'client' => null,
			];
		}

		$prefix = substr($plainKey, 0, 12);
		$hash = hash('sha256', $plainKey);

		try {
			$stmt = $this->db->prepare("
				SELECT id, name, description, key_prefix, key_hash, scopes, allowed_origins, allowed_ips,
				       rate_limit_per_min, active, expires_at, last_used_at
				FROM rb_api_clients
				WHERE key_prefix = ?
				LIMIT 10
			");
			$stmt->bind_param("s", $prefix);
			$stmt->execute();
			$res = $stmt->get_result();
			$matched = null;
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					if (isset($row['key_hash']) && hash_equals((string) $row['key_hash'], $hash)) {
						$matched = $row;
						break;
					}
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
			return [
				'ok' => false,
				'status' => 500,
				'error_code' => 'AUTH_BACKEND_ERROR',
				'message' => 'Errore interno durante la verifica della chiave API.',
				'client' => null,
			];
		}

		if (!$matched) {
			return [
				'ok' => false,
				'status' => 401,
				'error_code' => 'INVALID_API_KEY',
				'message' => 'API key non valida.',
				'client' => null,
			];
		}

		if ((int) $matched['active'] !== 1) {
			return [
				'ok' => false,
				'status' => 401,
				'error_code' => 'CLIENT_DISABLED',
				'message' => 'Client API sospeso o disabilitato.',
				'client' => $matched,
			];
		}

		if (!empty($matched['expires_at']) && strtotime((string) $matched['expires_at']) < time()) {
			return [
				'ok' => false,
				'status' => 401,
				'error_code' => 'API_KEY_EXPIRED',
				'message' => 'API key scaduta.',
				'client' => $matched,
			];
		}

		if ($requiredScope !== null && $requiredScope !== '' && !self::clientHasScope($matched, $requiredScope)) {
			return [
				'ok' => false,
				'status' => 403,
				'error_code' => 'INSUFFICIENT_SCOPE',
				'message' => 'Permessi insufficienti per questo endpoint.',
				'client' => $matched,
			];
		}

		if (!self::isOriginAllowed($matched, $origin)) {
			return [
				'ok' => false,
				'status' => 403,
				'error_code' => 'ORIGIN_NOT_ALLOWED',
				'message' => 'Origine CORS non autorizzata per questo client API.',
				'client' => $matched,
			];
		}

		if (!self::isIpAllowed($matched, $ip)) {
			return [
				'ok' => false,
				'status' => 403,
				'error_code' => 'IP_NOT_ALLOWED',
				'message' => 'Indirizzo IP non autorizzato per questo client API.',
				'client' => $matched,
			];
		}

		return [
			'ok' => true,
			'status' => 200,
			'error_code' => null,
			'message' => 'OK',
			'client' => $matched,
		];
	}

	/**
	 * Increments the per-minute rate limit counter for a bucket.
	 * Returns ['allowed' => bool, 'limit' => int, 'remaining' => int, 'retry_after' => int].
	 */
	public function checkRateLimit(string $bucketKey, int $limitPerMin): array {
		$limitPerMin = max(1, $limitPerMin);
		$now = time();
		$windowStart = date('Y-m-d H:i:00', $now);
		$retryAfter = max(1, 60 - (int) date('s', $now));
		$bucketKey = substr($bucketKey, 0, 80);

		try {
			$stmt = $this->db->prepare("
				INSERT INTO rb_api_rate_limits (bucket_key, window_start, request_count)
				VALUES (?, ?, 1)
				ON DUPLICATE KEY UPDATE request_count = request_count + 1
			");
			$stmt->bind_param("ss", $bucketKey, $windowStart);
			$stmt->execute();
			$stmt->close();

			$sel = $this->db->prepare("
				SELECT request_count
				FROM rb_api_rate_limits
				WHERE bucket_key = ? AND window_start = ?
				LIMIT 1
			");
			$sel->bind_param("ss", $bucketKey, $windowStart);
			$sel->execute();
			$res = $sel->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$sel->close();

			$count = $row ? (int) $row['request_count'] : 1;

			// Opportunistic cleanup of expired buckets (~1% of calls)
			if (mt_rand(1, 100) === 1) {
				$this->db->executeUpdate("DELETE FROM rb_api_rate_limits WHERE window_start < DATE_SUB(NOW(), INTERVAL 2 HOUR)");
			}

			return [
				'allowed' => $count <= $limitPerMin,
				'limit' => $limitPerMin,
				'remaining' => max(0, $limitPerMin - $count),
				'retry_after' => $retryAfter,
			];
		} catch (\Throwable $e) {
			// Fail open on rate limit storage error to avoid breaking reads
			return [
				'allowed' => true,
				'limit' => $limitPerMin,
				'remaining' => $limitPerMin,
				'retry_after' => $retryAfter,
			];
		}
	}

	/**
	 * Logs an API call and updates client last_used_at.
	 */
	public function logRequest(?int $clientId, string $method, string $endpoint, string $queryString, int $statusCode, ?string $errorCode, string $ip, int $durationMs): void {
		try {
			$method = substr(strtoupper($method), 0, 10);
			$endpoint = substr($endpoint, 0, 190);
			$queryString = $queryString !== '' ? substr($queryString, 0, 255) : null;
			$errorCode = ($errorCode !== null && $errorCode !== '') ? substr($errorCode, 0, 60) : null;
			$ip = $ip !== '' ? substr($ip, 0, 45) : null;
			$durationMs = max(0, $durationMs);

			$stmt = $this->db->prepare("
				INSERT INTO rb_api_logs (client_id, method, endpoint, query_string, status_code, error_code, ip_address, duration_ms)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?)
			");
			$stmt->bind_param("isssissi", $clientId, $method, $endpoint, $queryString, $statusCode, $errorCode, $ip, $durationMs);
			$stmt->execute();
			$stmt->close();

			if ($clientId !== null && $clientId > 0) {
				$upd = $this->db->prepare("UPDATE rb_api_clients SET last_used_at = NOW() WHERE id = ?");
				$upd->bind_param("i", $clientId);
				$upd->execute();
				$upd->close();
			}
		} catch (\Throwable $e) {
			// Logging must never break the API response
		}
	}

	/**
	 * Lists all API clients for the admin UI (never returns key_hash).
	 */
	public function listClients(): array {
		$this->ensureSchema();
		$clients = [];
		try {
			$res = $this->db->executeQuery("
				SELECT c.id, c.name, c.description, c.key_prefix, c.scopes, c.allowed_origins, c.allowed_ips,
				       c.rate_limit_per_min, c.active, c.expires_at, c.last_used_at, c.created_at, c.updated_at,
				       (SELECT COUNT(*) FROM rb_api_logs l WHERE l.client_id = c.id AND l.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS calls_24h
				FROM rb_api_clients c
				ORDER BY c.active DESC, c.name ASC
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['id'] = (int) $row['id'];
					$row['active'] = (int) $row['active'];
					$row['rate_limit_per_min'] = (int) $row['rate_limit_per_min'];
					$row['calls_24h'] = (int) ($row['calls_24h'] ?? 0);
					$row['scopes_list'] = self::parseList($row['scopes'] ?? '');
					$clients[] = $row;
				}
			}
		} catch (\Throwable $e) {
			return [];
		}
		return $clients;
	}

	public function getClient(int $id): ?array {
		$this->ensureSchema();
		if ($id <= 0) {
			return null;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT id, name, description, key_prefix, scopes, allowed_origins, allowed_ips,
				       rate_limit_per_min, active, expires_at, last_used_at, created_at, updated_at
				FROM rb_api_clients
				WHERE id = ?
				LIMIT 1
			");
			$stmt->bind_param("i", $id);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();
			if (!$row) {
				return null;
			}
			$row['id'] = (int) $row['id'];
			$row['active'] = (int) $row['active'];
			$row['rate_limit_per_min'] = (int) $row['rate_limit_per_min'];
			$row['scopes_list'] = self::parseList($row['scopes'] ?? '');
			return $row;
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * Creates a new API client and returns its one-time plaintext API key.
	 */
	public function createClient(array $data, int $createdByUid): array {
		$this->ensureSchema();

		$name = trim((string) ($data['name'] ?? ''));
		$description = trim((string) ($data['description'] ?? ''));
		$scopes = self::normalizeScopes($data['scopes'] ?? [self::SCOPE_CATALOG_READ]);
		$allowedOrigins = trim((string) ($data['allowed_origins'] ?? ''));
		$allowedIps = trim((string) ($data['allowed_ips'] ?? ''));
		$rateLimit = max(1, (int) ($data['rate_limit_per_min'] ?? API_DEFAULT_RATE_LIMIT));
		$expiresAtRaw = trim((string) ($data['expires_at'] ?? ''));

		if ($name === '') {
			return ['ok' => false, 'message' => 'Inserisci un nome per il client API.'];
		}
		if (count($scopes) === 0) {
			return ['ok' => false, 'message' => 'Seleziona almeno un permesso (scope).'];
		}

		$expiresAt = null;
		if ($expiresAtRaw !== '') {
			$ts = strtotime($expiresAtRaw . (strlen($expiresAtRaw) === 10 ? ' 23:59:59' : ''));
			if (!$ts) {
				return ['ok' => false, 'message' => 'Data di scadenza non valida.'];
			}
			$expiresAt = date('Y-m-d H:i:s', $ts);
		}

		$key = self::generateApiKey();
		$name = mb_substr($name, 0, 120, 'UTF-8');
		$descParam = $description !== '' ? mb_substr($description, 0, 255, 'UTF-8') : null;
		$scopesStr = implode(',', $scopes);
		$originsParam = $allowedOrigins !== '' ? $allowedOrigins : null;
		$ipsParam = $allowedIps !== '' ? $allowedIps : null;

		try {
			$stmt = $this->db->prepare("
				INSERT INTO rb_api_clients (name, description, key_prefix, key_hash, scopes, allowed_origins, allowed_ips, rate_limit_per_min, active, expires_at, created_by_uid)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
			");
			$stmt->bind_param(
				"sssssssisi",
				$name,
				$descParam,
				$key['prefix'],
				$key['hash'],
				$scopesStr,
				$originsParam,
				$ipsParam,
				$rateLimit,
				$expiresAt,
				$createdByUid
			);
			$stmt->execute();
			$id = (int) $stmt->insert_id;
			$stmt->close();

			return [
				'ok' => true,
				'id' => $id,
				'api_key' => $key['plain'],
				'key_prefix' => $key['prefix'],
				'message' => 'Client API creato. Copia subito la chiave: non sarà più visibile.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante la creazione del client API.'];
		}
	}

	public function updateClient(int $id, array $data): array {
		$this->ensureSchema();
		if ($id <= 0) {
			return ['ok' => false, 'message' => 'Client API non valido.'];
		}

		$name = trim((string) ($data['name'] ?? ''));
		$description = trim((string) ($data['description'] ?? ''));
		$scopes = self::normalizeScopes($data['scopes'] ?? []);
		$allowedOrigins = trim((string) ($data['allowed_origins'] ?? ''));
		$allowedIps = trim((string) ($data['allowed_ips'] ?? ''));
		$rateLimit = max(1, (int) ($data['rate_limit_per_min'] ?? API_DEFAULT_RATE_LIMIT));
		$expiresAtRaw = trim((string) ($data['expires_at'] ?? ''));

		if ($name === '') {
			return ['ok' => false, 'message' => 'Inserisci un nome per il client API.'];
		}
		if (count($scopes) === 0) {
			return ['ok' => false, 'message' => 'Seleziona almeno un permesso (scope).'];
		}

		$expiresAt = null;
		if ($expiresAtRaw !== '') {
			$ts = strtotime($expiresAtRaw . (strlen($expiresAtRaw) === 10 ? ' 23:59:59' : ''));
			if (!$ts) {
				return ['ok' => false, 'message' => 'Data di scadenza non valida.'];
			}
			$expiresAt = date('Y-m-d H:i:s', $ts);
		}

		$name = mb_substr($name, 0, 120, 'UTF-8');
		$descParam = $description !== '' ? mb_substr($description, 0, 255, 'UTF-8') : null;
		$scopesStr = implode(',', $scopes);
		$originsParam = $allowedOrigins !== '' ? $allowedOrigins : null;
		$ipsParam = $allowedIps !== '' ? $allowedIps : null;

		try {
			$stmt = $this->db->prepare("
				UPDATE rb_api_clients
				SET name = ?, description = ?, scopes = ?, allowed_origins = ?, allowed_ips = ?, rate_limit_per_min = ?, expires_at = ?
				WHERE id = ?
			");
			$stmt->bind_param(
				"sssssisi",
				$name,
				$descParam,
				$scopesStr,
				$originsParam,
				$ipsParam,
				$rateLimit,
				$expiresAt,
				$id
			);
			$stmt->execute();
			$stmt->close();
			return ['ok' => true, 'message' => 'Configurazione client API aggiornata.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'aggiornamento del client API.'];
		}
	}

	public function regenerateKey(int $id): array {
		$this->ensureSchema();
		if ($id <= 0) {
			return ['ok' => false, 'message' => 'Client API non valido.'];
		}
		$key = self::generateApiKey();
		try {
			$stmt = $this->db->prepare("UPDATE rb_api_clients SET key_prefix = ?, key_hash = ? WHERE id = ?");
			$stmt->bind_param("ssi", $key['prefix'], $key['hash'], $id);
			$stmt->execute();
			$affected = $stmt->affected_rows;
			$stmt->close();
			if ($affected === 0) {
				return ['ok' => false, 'message' => 'Client API non trovato.'];
			}
			return [
				'ok' => true,
				'api_key' => $key['plain'],
				'key_prefix' => $key['prefix'],
				'message' => 'Nuova chiave generata. La chiave precedente è stata invalidata.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante la rigenerazione della chiave.'];
		}
	}

	public function setClientActive(int $id, bool $active): array {
		$this->ensureSchema();
		if ($id <= 0) {
			return ['ok' => false, 'message' => 'Client API non valido.'];
		}
		$flag = $active ? 1 : 0;
		try {
			$stmt = $this->db->prepare("UPDATE rb_api_clients SET active = ? WHERE id = ?");
			$stmt->bind_param("ii", $flag, $id);
			$stmt->execute();
			$stmt->close();
			return [
				'ok' => true,
				'active' => $flag,
				'message' => $active ? 'Client API riattivato.' : 'Client API sospeso.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'aggiornamento dello stato.'];
		}
	}

	public function deleteClient(int $id): array {
		$this->ensureSchema();
		if ($id <= 0) {
			return ['ok' => false, 'message' => 'Client API non valido.'];
		}
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_api_clients WHERE id = ?");
			$stmt->bind_param("i", $id);
			$stmt->execute();
			$stmt->close();
			return ['ok' => true, 'message' => 'Client API eliminato.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => 'Errore durante l\'eliminazione del client API.'];
		}
	}

	/**
	 * Lists API logs with optional filters.
	 */
	public function listLogs(array $filters = [], int $limit = 100): array {
		$this->ensureSchema();
		$limit = max(1, min(500, $limit));
		$where = [];
		$types = '';
		$params = [];

		if (!empty($filters['client_id'])) {
			$where[] = 'l.client_id = ?';
			$types .= 'i';
			$params[] = (int) $filters['client_id'];
		}
		if (!empty($filters['status_group'])) {
			$group = (string) $filters['status_group'];
			if ($group === '2xx') {
				$where[] = 'l.status_code BETWEEN 200 AND 299';
			} else if ($group === '4xx') {
				$where[] = 'l.status_code BETWEEN 400 AND 499';
			} else if ($group === '5xx') {
				$where[] = 'l.status_code >= 500';
			}
		}
		if (!empty($filters['q'])) {
			$where[] = '(l.endpoint LIKE ? OR l.error_code LIKE ? OR l.ip_address LIKE ?)';
			$like = '%' . trim((string) $filters['q']) . '%';
			$types .= 'sss';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql = "
			SELECT l.id, l.client_id, c.name AS client_name, c.key_prefix,
			       l.method, l.endpoint, l.query_string, l.status_code,
			       l.error_code, l.ip_address, l.duration_ms, l.created_at
			FROM rb_api_logs l
			LEFT JOIN rb_api_clients c ON c.id = l.client_id
		";
		if (count($where) > 0) {
			$sql .= ' WHERE ' . implode(' AND ', $where);
		}
		$sql .= ' ORDER BY l.id DESC LIMIT ?';
		$types .= 'i';
		$params[] = $limit;

		$logs = [];
		try {
			$stmt = $this->db->prepare($sql);
			$stmt->bind_param($types, ...$params);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$logs[] = $row;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
			return [];
		}
		return $logs;
	}

	public function getLogStats(): array {
		$this->ensureSchema();
		$stats = [
			'calls_today' => 0,
			'errors_today' => 0,
			'rate_limited_today' => 0,
			'avg_ms_today' => 0,
		];
		try {
			$res = $this->db->executeQuery("
				SELECT COUNT(*) AS total,
				       SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) AS errors,
				       SUM(CASE WHEN status_code = 429 THEN 1 ELSE 0 END) AS limited,
				       COALESCE(AVG(duration_ms), 0) AS avg_ms
				FROM rb_api_logs
				WHERE created_at >= CURDATE()
			");
			if ($res && ($row = $res->fetch_assoc())) {
				$stats['calls_today'] = (int) ($row['total'] ?? 0);
				$stats['errors_today'] = (int) ($row['errors'] ?? 0);
				$stats['rate_limited_today'] = (int) ($row['limited'] ?? 0);
				$stats['avg_ms_today'] = (int) round((float) ($row['avg_ms'] ?? 0));
			}
		} catch (\Throwable $e) {
			// Ignore
		}
		return $stats;
	}

	public function purgeOldLogs(int $days): int {
		$this->ensureSchema();
		$days = max(1, $days);
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_api_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
			$stmt->bind_param("i", $days);
			$stmt->execute();
			$deleted = max(0, (int) $stmt->affected_rows);
			$stmt->close();
			return $deleted;
		} catch (\Throwable $e) {
			return 0;
		}
	}

	/**
	 * Creates a purchase/title suggestion request (Group D).
	 */
	public function createBookRequest(array $data, ?int $clientId = null): array {
		$this->ensureSchema();

		$title = trim((string) ($data['title'] ?? ''));
		$author = trim((string) ($data['author'] ?? ''));
		$isbn = trim((string) ($data['isbn'] ?? ''));
		$requesterName = trim((string) ($data['requester_name'] ?? ''));
		$requesterEmail = trim((string) ($data['requester_email'] ?? ''));
		$notes = trim((string) ($data['notes'] ?? ''));
		$requesterUid = isset($data['requester_uid']) && (int) $data['requester_uid'] > 0
			? (int) $data['requester_uid']
			: null;

		if ($title === '') {
			return ['ok' => false, 'code' => 'INVALID_TITLE', 'message' => 'Il campo titolo è obbligatorio.'];
		}
		if ($requesterEmail !== '' && !filter_var($requesterEmail, FILTER_VALIDATE_EMAIL)) {
			return ['ok' => false, 'code' => 'INVALID_EMAIL', 'message' => 'L\'indirizzo email non è valido.'];
		}

		$title = mb_substr($title, 0, 200, 'UTF-8');
		$authorParam = $author !== '' ? mb_substr($author, 0, 160, 'UTF-8') : null;
		$isbnParam = $isbn !== '' ? mb_substr($isbn, 0, 32, 'UTF-8') : null;
		$nameParam = $requesterName !== '' ? mb_substr($requesterName, 0, 120, 'UTF-8') : null;
		$emailParam = $requesterEmail !== '' ? mb_substr($requesterEmail, 0, 160, 'UTF-8') : null;
		$notesParam = $notes !== '' ? mb_substr($notes, 0, 500, 'UTF-8') : null;

		try {
			$stmt = $this->db->prepare("
				INSERT INTO rb_book_requests (client_id, requester_uid, title, author, isbn, requester_name, requester_email, notes, status)
				VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
			");
			$stmt->bind_param("iissssss", $clientId, $requesterUid, $title, $authorParam, $isbnParam, $nameParam, $emailParam, $notesParam);
			$stmt->execute();
			$id = (int) $stmt->insert_id;
			$stmt->close();

			return [
				'ok' => true,
				'data' => [
					'id' => $id,
					'title' => $title,
					'author' => $authorParam,
					'isbn' => $isbnParam,
					'requester_name' => $nameParam,
					'requester_email' => $emailParam,
					'notes' => $notesParam,
					'status' => 'pending',
				],
				'message' => 'Richiesta registrata correttamente.',
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'code' => 'BOOK_REQUEST_ERROR', 'message' => 'Errore durante la registrazione della richiesta.'];
		}
	}

	/**
	 * Lists purchase/title suggestion requests with optional status filter and pagination.
	 */
	public function listBookRequests(array $filters = [], int $page = 1, int $perPage = 20): array {
		$this->ensureSchema();
		$page = max(1, $page);
		$perPage = max(1, min(100, $perPage));
		$offset = ($page - 1) * $perPage;

		$allowedStatuses = ['pending', 'approved', 'rejected', 'acquired'];
		$where = [];
		$types = '';
		$params = [];

		$status = strtolower(trim((string) ($filters['status'] ?? '')));
		if ($status !== '' && in_array($status, $allowedStatuses, true)) {
			$where[] = 'r.status = ?';
			$types .= 's';
			$params[] = $status;
		}
		if (!empty($filters['client_id'])) {
			$where[] = 'r.client_id = ?';
			$types .= 'i';
			$params[] = (int) $filters['client_id'];
		}

		$whereSql = count($where) > 0 ? (' WHERE ' . implode(' AND ', $where)) : '';

		$total = 0;
		$items = [];
		try {
			$cStmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rb_book_requests r{$whereSql}");
			if ($types !== '') {
				$cStmt->bind_param($types, ...$params);
			}
			$cStmt->execute();
			$cRes = $cStmt->get_result();
			if ($cRes && ($cRow = $cRes->fetch_assoc())) {
				$total = (int) $cRow['cnt'];
			}
			$cStmt->close();

			$sql = "
				SELECT r.id, r.client_id, r.title, r.author, r.isbn,
				       r.requester_name, r.requester_email, r.notes,
				       r.status, r.handled_at, r.created_at
				FROM rb_book_requests r
				{$whereSql}
				ORDER BY r.id DESC
				LIMIT ? OFFSET ?
			";
			$stmt = $this->db->prepare($sql);
			$qTypes = $types . 'ii';
			$qParams = array_merge($params, [$perPage, $offset]);
			$stmt->bind_param($qTypes, ...$qParams);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['id'] = (int) $row['id'];
					$row['client_id'] = $row['client_id'] !== null ? (int) $row['client_id'] : null;
					$items[] = $row;
				}
			}
			$stmt->close();
		} catch (\Throwable $e) {
			return [
				'items' => [],
				'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 0],
			];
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

	/**
	 * Returns supported book request statuses with Italian labels.
	 */
	public static function getBookRequestStatuses(): array {
		return [
			self::REQUEST_STATUS_PENDING => 'In attesa',
			self::REQUEST_STATUS_APPROVED => 'Approvata',
			self::REQUEST_STATUS_ACQUIRED => 'Acquisita',
			self::REQUEST_STATUS_REJECTED => 'Rifiutata',
		];
	}

	/**
	 * Returns counts per status for rb_book_requests.
	 */
	public function getBookRequestCounts(): array {
		$this->ensureSchema();
		$counts = [
			'all' => 0,
			self::REQUEST_STATUS_PENDING => 0,
			self::REQUEST_STATUS_APPROVED => 0,
			self::REQUEST_STATUS_ACQUIRED => 0,
			self::REQUEST_STATUS_REJECTED => 0,
		];
		try {
			$res = $this->db->executeQuery("SELECT status, COUNT(*) AS cnt FROM rb_book_requests GROUP BY status");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$st = strtolower(trim((string) ($row['status'] ?? '')));
					$cnt = (int) ($row['cnt'] ?? 0);
					$counts['all'] += $cnt;
					if (array_key_exists($st, $counts)) {
						$counts[$st] += $cnt;
					}
				}
			}
		} catch (\Throwable $e) {
			return $counts;
		}
		return $counts;
	}

	/**
	 * Returns a single book request by ID, or null if not found.
	 */
	public function getBookRequestById(int $id): ?array {
		$this->ensureSchema();
		if ($id <= 0) {
			return null;
		}
		try {
			$stmt = $this->db->prepare("
				SELECT r.id, r.client_id, r.book_id, r.title, r.author, r.isbn,
				       r.requester_name, r.requester_email, r.notes,
				       r.status, r.handled_by_uid, r.handled_at, r.created_at,
				       c.name AS client_name,
				       u.firstname AS handled_first, u.lastname AS handled_last,
				       b.inventory AS book_inventory
				FROM rb_book_requests r
				LEFT JOIN rb_api_clients c ON c.id = r.client_id
				LEFT JOIN rb_users u ON u.uid = r.handled_by_uid
				LEFT JOIN rb_books b ON b.bid = r.book_id
				WHERE r.id = ?
				LIMIT 1
			");
			$stmt->bind_param("i", $id);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();
			if (!$row) {
				return null;
			}
			$row['id'] = (int) $row['id'];
			$row['client_id'] = $row['client_id'] !== null ? (int) $row['client_id'] : null;
			$row['book_id'] = $row['book_id'] !== null ? (int) $row['book_id'] : null;
			$row['handled_by_uid'] = $row['handled_by_uid'] !== null ? (int) $row['handled_by_uid'] : null;
			return $row;
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * Lists book requests for the internal librarian UI (includes API client name, handler name and linked book).
	 */
	public function listBookRequestsForAdmin(string $status = 'pending', int $limit = 300): array {
		$this->ensureSchema();
		$limit = max(1, min(1000, $limit));
		$allowed = array_keys(self::getBookRequestStatuses());
		$status = strtolower(trim($status));
		$filterByStatus = in_array($status, $allowed, true);

		$rows = [];
		try {
			$sql = "
				SELECT r.id, r.client_id, r.book_id, r.title, r.author, r.isbn,
				       r.requester_name, r.requester_email, r.notes,
				       r.status, r.handled_by_uid, r.handled_at, r.created_at,
				       c.name AS client_name,
				       u.firstname AS handled_first, u.lastname AS handled_last,
				       b.inventory AS book_inventory
				FROM rb_book_requests r
				LEFT JOIN rb_api_clients c ON c.id = r.client_id
				LEFT JOIN rb_users u ON u.uid = r.handled_by_uid
				LEFT JOIN rb_books b ON b.bid = r.book_id
			";
			if ($filterByStatus) {
				$sql .= " WHERE r.status = ? ORDER BY r.id DESC LIMIT ?";
				$stmt = $this->db->prepare($sql);
				$stmt->bind_param("si", $status, $limit);
			} else {
				$sql .= " ORDER BY FIELD(r.status, 'pending', 'approved', 'acquired', 'rejected'), r.id DESC LIMIT ?";
				$stmt = $this->db->prepare($sql);
				$stmt->bind_param("i", $limit);
			}
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['id'] = (int) $row['id'];
					$row['client_id'] = $row['client_id'] !== null ? (int) $row['client_id'] : null;
					$row['book_id'] = $row['book_id'] !== null ? (int) $row['book_id'] : null;
					$row['handled_by_uid'] = $row['handled_by_uid'] !== null ? (int) $row['handled_by_uid'] : null;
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
	 * Updates the workflow status of a book request (optionally linking the created catalog book_id).
	 */
	public function updateBookRequestStatus(int $id, string $status, int $handledByUid, ?int $bookId = null): array {
		$this->ensureSchema();
		$status = strtolower(trim($status));
		$labels = self::getBookRequestStatuses();
		if ($id <= 0 || !array_key_exists($status, $labels)) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Parametri richiesta non validi.'];
		}

		try {
			$check = $this->db->prepare("SELECT id, status FROM rb_book_requests WHERE id = ? LIMIT 1");
			$check->bind_param("i", $id);
			$check->execute();
			$res = $check->get_result();
			$existing = $res ? $res->fetch_assoc() : null;
			$check->close();
			if (!$existing) {
				return ['ok' => false, 'status' => 'ko', 'message' => 'Richiesta non trovata.'];
			}

			$handlerParam = $handledByUid > 0 ? $handledByUid : null;
			if ($bookId !== null && $bookId > 0) {
				$stmt = $this->db->prepare("
					UPDATE rb_book_requests
					SET status = ?, handled_by_uid = ?, handled_at = NOW(), book_id = ?
					WHERE id = ?
				");
				$stmt->bind_param("siii", $status, $handlerParam, $bookId, $id);
			} else {
				$stmt = $this->db->prepare("
					UPDATE rb_book_requests
					SET status = ?, handled_by_uid = ?, handled_at = NOW()
					WHERE id = ?
				");
				$stmt->bind_param("sii", $status, $handlerParam, $id);
			}
			$stmt->execute();
			$stmt->close();

			return [
				'ok' => true,
				'status' => 'ok',
				'message' => 'Stato aggiornato a "' . $labels[$status] . '".',
				'new_status' => $status,
			];
		} catch (\Throwable $e) {
			return ['ok' => false, 'status' => 'kosql', 'message' => "Errore durante l'aggiornamento della richiesta."];
		}
	}

	/**
	 * Deletes a book request by ID.
	 */
	public function deleteBookRequest(int $id): array {
		$this->ensureSchema();
		if ($id <= 0) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'ID richiesta non valido.'];
		}
		try {
			$stmt = $this->db->prepare("DELETE FROM rb_book_requests WHERE id = ?");
			$stmt->bind_param("i", $id);
			$stmt->execute();
			$affected = $stmt->affected_rows;
			$stmt->close();
			if ($affected <= 0) {
				return ['ok' => false, 'status' => 'ko', 'message' => 'Richiesta non trovata.'];
			}
			return ['ok' => true, 'status' => 'ok', 'message' => 'Richiesta eliminata.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'status' => 'kosql', 'message' => "Errore durante l'eliminazione della richiesta."];
		}
	}

	/**
	 * Lists purchase requests submitted by a specific user (student area).
	 */
	public function listBookRequestsByUser(int $uid, int $limit = 50): array {
		$this->ensureSchema();
		if ($uid <= 0) {
			return [];
		}
		$limit = max(1, min(200, $limit));
		$rows = [];
		try {
			$stmt = $this->db->prepare("
				SELECT r.id, r.requester_uid, r.title, r.author, r.isbn, r.notes,
				       r.status, r.handled_at, r.created_at
				FROM rb_book_requests r
				WHERE r.requester_uid = ?
				ORDER BY r.id DESC
				LIMIT ?
			");
			$stmt->bind_param("ii", $uid, $limit);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['id'] = (int) $row['id'];
					$row['requester_uid'] = $row['requester_uid'] !== null ? (int) $row['requester_uid'] : null;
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
	 * Lists purchase requests submitted by students of a specific class (class librarian area).
	 */
	public function listBookRequestsByClass(int $cid, int $limit = 100): array {
		$this->ensureSchema();
		if ($cid <= 0) {
			return [];
		}
		$limit = max(1, min(300, $limit));
		$rows = [];
		try {
			$stmt = $this->db->prepare("
				SELECT r.id, r.requester_uid, r.title, r.author, r.isbn,
				       r.requester_name, r.notes, r.status, r.handled_at, r.created_at,
				       u.firstname AS student_first, u.lastname AS student_last
				FROM rb_book_requests r
				INNER JOIN rb_users u ON u.uid = r.requester_uid
				WHERE u.class = ?
				ORDER BY FIELD(r.status, 'pending', 'approved', 'acquired', 'rejected'), r.id DESC
				LIMIT ?
			");
			$stmt->bind_param("ii", $cid, $limit);
			$stmt->execute();
			$res = $stmt->get_result();
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$row['id'] = (int) $row['id'];
					$row['requester_uid'] = $row['requester_uid'] !== null ? (int) $row['requester_uid'] : null;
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
	 * Allows a student (or class librarian for a classmate) to delete their own pending request.
	 */
	public function cancelOwnBookRequest(int $id, int $actorUid, int $managedCid = 0): array {
		$this->ensureSchema();
		if ($id <= 0 || $actorUid <= 0) {
			return ['ok' => false, 'status' => 'ko', 'message' => 'Richiesta non valida.'];
		}
		try {
			$stmt = $this->db->prepare("
				SELECT r.id, r.requester_uid, r.status, u.class AS requester_class
				FROM rb_book_requests r
				LEFT JOIN rb_users u ON u.uid = r.requester_uid
				WHERE r.id = ?
				LIMIT 1
			");
			$stmt->bind_param("i", $id);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res ? $res->fetch_assoc() : null;
			$stmt->close();

			if (!$row) {
				return ['ok' => false, 'status' => 'ko', 'message' => 'Richiesta non trovata.'];
			}
			if ((string) $row['status'] !== self::REQUEST_STATUS_PENDING) {
				return ['ok' => false, 'status' => 'ko', 'message' => 'Solo le richieste in attesa possono essere annullate.'];
			}

			$ownerUid = (int) ($row['requester_uid'] ?? 0);
			$ownerClass = (int) ($row['requester_class'] ?? 0);
			$allowed = ($ownerUid === $actorUid) || ($managedCid > 0 && $ownerClass === $managedCid);
			if (!$allowed) {
				return ['ok' => false, 'status' => 'ko', 'message' => 'Non sei autorizzato ad annullare questa richiesta.'];
			}

			$del = $this->db->prepare("DELETE FROM rb_book_requests WHERE id = ? AND status = 'pending'");
			$del->bind_param("i", $id);
			$del->execute();
			$affected = $del->affected_rows;
			$del->close();

			if ($affected <= 0) {
				return ['ok' => false, 'status' => 'ko', 'message' => 'Impossibile annullare la richiesta.'];
			}
			return ['ok' => true, 'status' => 'ok', 'message' => 'Richiesta annullata.'];
		} catch (\Throwable $e) {
			return ['ok' => false, 'status' => 'kosql', 'message' => "Errore durante l'annullamento della richiesta."];
		}
	}
}
