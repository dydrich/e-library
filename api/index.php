<?php
require_once __DIR__ . '/_bootstrap.php';

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : null;
$queryString = (string) ($_SERVER['QUERY_STRING'] ?? '');

// Determine normalized route path (supports /api/v1/... via rewrite or ?route=...)
$route = '';
if (isset($_GET['route']) && is_string($_GET['route'])) {
	$route = '/' . ltrim($_GET['route'], '/');
} else {
	$uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
	if (preg_match('#/api(/v1(?:/.*)?)$#', $uriPath, $m)) {
		$route = $m[1];
	} else {
		$route = $uriPath;
	}
}
$route = '/' . trim($route, '/');
if ($route === '/') {
	$route = '/v1';
}

// Handle CORS preflight
if ($method === 'OPTIONS') {
	if ($origin !== null && trim($origin) !== '') {
		$apiKey = \elibrary\ApiManager::extractApiKey();
		$client = null;
		if ($apiKey !== '') {
			$authPreflight = $apiManager->authenticate($apiKey, null, $origin, $ip);
			$client = $authPreflight['client'] ?? null;
		}
		\elibrary\ApiManager::applyCorsHeaders($client, $origin, API_PUBLIC_CATALOG);
		if ($client === null && !API_PUBLIC_CATALOG) {
			header('Access-Control-Allow-Origin: ' . rtrim(trim($origin), '/'));
			header('Vary: Origin');
			header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
			header('Access-Control-Allow-Headers: Authorization, X-API-Key, Content-Type');
			header('Access-Control-Max-Age: 600');
		}
	}
	http_response_code(204);
	exit;
}

if (!API_ENABLED) {
	api_error_response(503, 'API_DISABLED', 'Le API esterne sono momentaneamente disabilitate.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime, false);
}

// Public health check endpoint
if ($route === '/v1/health') {
	if ($method !== 'GET') {
		api_error_response(405, 'METHOD_NOT_ALLOWED', 'Metodo HTTP non consentito.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime, false);
	}
	$dbOk = false;
	try {
		$res = $db->executeQuery('SELECT 1 AS ok');
		$dbOk = (bool) $res;
	} catch (\Throwable $e) {
		$dbOk = false;
	}
	\elibrary\ApiManager::applyCorsHeaders(null, $origin, true);
	api_json_response(
		$dbOk ? 200 : 503,
		[
			'ok' => $dbOk,
			'data' => [
				'service' => 'e-library-api',
				'version' => 'v1',
				'status' => $dbOk ? 'ok' : 'degraded',
				'public_catalog' => API_PUBLIC_CATALOG,
				'timestamp' => date('c'),
			],
		],
		$apiManager,
		null,
		$method,
		$route,
		$queryString,
		$dbOk ? null : 'DB_UNAVAILABLE',
		$ip,
		$apiStartTime,
		false
	);
}

// ---- Stateless User / Mobile Authentication (no PHP session, no CSRF) ----
$mobileAuthRoutes = [
	'/v1/auth/login' => 'POST',
	'/v1/auth/2fa/verify' => 'POST',
	'/v1/auth/2fa/email-otp' => 'POST',
	'/v1/auth/activate/students' => 'GET',
	'/v1/auth/activate/request' => 'POST',
	'/v1/auth/activate/confirm' => 'POST',
	'/v1/auth/refresh' => 'POST',
	'/v1/auth/logout' => 'POST',
	'/v1/me' => 'GET',
];
if (isset($mobileAuthRoutes[$route])) {
	$expectedMethod = $mobileAuthRoutes[$route];
	if ($method !== $expectedMethod) {
		header('Allow: ' . $expectedMethod);
		api_error_response(405, 'METHOD_NOT_ALLOWED', "Metodo HTTP non consentito. Metodo ammesso: {$expectedMethod}.", $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}

	\elibrary\ApiManager::applyCorsHeaders(null, $origin, true);
	$userAgent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

	// Rate limit per IP for unauthenticated auth endpoints
	$rl = $apiManager->checkRateLimit('ip:' . $ip, API_DEFAULT_RATE_LIMIT);
	header('X-RateLimit-Limit: ' . $rl['limit']);
	header('X-RateLimit-Remaining: ' . $rl['remaining']);
	if (!$rl['allowed']) {
		header('Retry-After: ' . $rl['retry_after']);
		api_error_response(429, 'RATE_LIMIT_EXCEEDED', 'Limite di richieste al minuto superato. Riprova tra ' . $rl['retry_after'] . ' secondi.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}

	try {
		if ($route === '/v1/auth/login') {
			$body = api_read_json_body();
			$username = trim((string) ($body['username'] ?? $body['email'] ?? ''));
			$password = (string) ($body['password'] ?? '');
			$deviceName = (string) ($body['device_name'] ?? '');

			$lrl = $loginSecurity->checkRateLimit($username, $ip);
			if (!$lrl['allowed']) {
				$retryAfter = (int) $lrl['retry_after'];
				$retryMin = max(1, (int) ceil($retryAfter / 60));
				$loginSecurity->recordAttempt($username, $ip, 'blocked', 'API login rate limit (' . $lrl['scope'] . ')', $userAgent);
				header('Retry-After: ' . $retryAfter);
				api_error_response(429, 'LOGIN_RATE_LIMITED', "Troppi tentativi di accesso falliti. Riprova tra {$retryMin} " . ($retryMin === 1 ? 'minuto' : 'minuti') . '.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			$authRes = $mobileAuthManager->verifyCredentials($username, $password);
			if (!$authRes['ok']) {
				$loginSecurity->recordAttempt($username, $ip, 'failed', 'API: ' . $authRes['message'], $userAgent);
				$statusCode = ($authRes['code'] === 'USER_NOT_ACTIVE') ? 403 : 401;
				api_error_response($statusCode, $authRes['code'], $authRes['message'], $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			$uid = (int) $authRes['uid'];
			if ($tfaManager->isUserEnabled($uid)) {
				$challenge = $mobileAuthManager->createTwoFactorChallenge($uid, $deviceName, $ip, $userAgent);
				$mailEnabled = function_exists('env_value')
					? in_array(strtolower(trim((string) env_value('MAIL_ENABLED', 'false'))), ['1', 'true', 'yes', 'on'], true)
					: false;
				$emailOtpAvailable = ($mailEnabled && filter_var($authRes['username'], FILTER_VALIDATE_EMAIL) !== false);

				api_json_response(200, [
					'ok' => true,
					'data' => [
						'status' => '2fa_required',
						'challenge_token' => $challenge['challenge_token'],
						'expires_in' => $challenge['expires_in'],
						'email_otp_available' => $emailOtpAvailable,
						'message' => 'Inserisci il codice di verifica a due fattori.',
					],
				], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
			}

			$loginSecurity->recordAttempt($authRes['username'], $ip, 'success', 'API login effettuato', $userAgent);
			$tokens = $mobileAuthManager->createTokenPair($uid, $deviceName, $ip, $userAgent);
			$profile = $mobileAuthManager->buildUserProfile($uid, $loanManager, $tfaManager);

			api_json_response(200, [
				'ok' => true,
				'data' => [
					'status' => 'authenticated',
					'token_type' => $tokens['token_type'],
					'access_token' => $tokens['access_token'],
					'expires_in' => $tokens['expires_in'],
					'access_expires_at' => $tokens['access_expires_at'],
					'refresh_token' => $tokens['refresh_token'],
					'refresh_expires_in' => $tokens['refresh_expires_in'],
					'refresh_expires_at' => $tokens['refresh_expires_at'],
					'user' => $profile,
				],
			], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($route === '/v1/auth/2fa/email-otp') {
			$body = api_read_json_body();
			$challengeToken = trim((string) ($body['challenge_token'] ?? ''));
			$ch = $mobileAuthManager->getValidChallenge($challengeToken);
			if (!$ch) {
				api_error_response(401, 'CHALLENGE_EXPIRED', 'Verifica scaduta o non valida. Ripeti il login.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			if (!empty($ch['last_email_sent_at'])) {
				$lastTs = strtotime((string) $ch['last_email_sent_at']);
				if ($lastTs !== false && (time() - $lastTs) < \elibrary\MobileAuthManager::EMAIL_OTP_COOLDOWN_SECONDS) {
					$wait = \elibrary\MobileAuthManager::EMAIL_OTP_COOLDOWN_SECONDS - (time() - $lastTs);
					api_error_response(429, 'OTP_COOLDOWN', "Attendi ancora {$wait} secondi prima di richiedere un nuovo codice.", $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
				}
			}

			$res = $tfaManager->sendEmailOtp($ch['uid'], (string) $ch['username'], (string) $ch['fullname']);
			if (empty($res['ok'])) {
				api_error_response(400, 'OTP_SEND_FAILED', (string) ($res['message'] ?? 'Impossibile inviare il codice via email.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			$mobileAuthManager->markChallengeEmailSent($ch['id']);
			api_json_response(200, [
				'ok' => true,
				'data' => [
					'message' => (string) ($res['message'] ?? 'Codice inviato via email.'),
				],
			], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($route === '/v1/auth/2fa/verify') {
			$body = api_read_json_body();
			$challengeToken = trim((string) ($body['challenge_token'] ?? ''));
			$code = trim((string) ($body['code'] ?? ''));
			$mode = strtolower(trim((string) ($body['mode'] ?? 'totp')));

			$ch = $mobileAuthManager->getValidChallenge($challengeToken);
			if (!$ch) {
				api_error_response(401, 'CHALLENGE_EXPIRED', 'Verifica scaduta o non valida. Ripeti il login.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			if ($code === '') {
				api_error_response(400, 'CODE_REQUIRED', 'Inserisci il codice di verifica.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			$lrl = $loginSecurity->checkRateLimit((string) $ch['username'], $ip);
			if (!$lrl['allowed']) {
				$retryAfter = (int) $lrl['retry_after'];
				$mobileAuthManager->consumeChallenge($ch['id']);
				$loginSecurity->recordAttempt((string) $ch['username'], $ip, 'blocked', 'API 2FA rate limit', $userAgent);
				header('Retry-After: ' . $retryAfter);
				api_error_response(429, 'LOGIN_RATE_LIMITED', 'Troppi tentativi falliti. Riprova più tardi.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			$uid = $ch['uid'];
			$verified = false;
			$methodLabel = 'TOTP';
			if ($mode === 'recovery') {
				$verified = $tfaManager->verifyAndConsumeRecoveryCode($uid, $code);
				$methodLabel = 'Recovery code';
			} elseif ($mode === 'email') {
				$verified = $tfaManager->verifyEmailOtp($uid, $code);
				$methodLabel = 'Email OTP';
			} else {
				if ($tfaManager->verifyLoginTotp($uid, $code)) {
					$verified = true;
					$methodLabel = 'TOTP';
				} elseif ($tfaManager->verifyEmailOtp($uid, $code)) {
					$verified = true;
					$methodLabel = 'Email OTP';
				}
			}

			if (!$verified) {
				$attempts = $mobileAuthManager->incrementChallengeAttempts($ch['id']);
				$loginSecurity->recordAttempt((string) $ch['username'], $ip, 'failed', "API codice 2FA errato ({$mode})", $userAgent);
				if ($attempts >= \elibrary\MobileAuthManager::MAX_2FA_ATTEMPTS) {
					api_error_response(429, 'TOO_MANY_2FA_ATTEMPTS', 'Troppi codici errati. Ripeti il login.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
				}
				$remaining = \elibrary\MobileAuthManager::MAX_2FA_ATTEMPTS - $attempts;
				api_error_response(400, 'INVALID_2FA_CODE', "Codice non valido. Tentativi rimasti: {$remaining}.", $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			$mobileAuthManager->consumeChallenge($ch['id']);
			$loginSecurity->recordAttempt((string) $ch['username'], $ip, 'success', "API login effettuato (2FA: {$methodLabel})", $userAgent);
			$tokens = $mobileAuthManager->createTokenPair($uid, (string) ($ch['device_name'] ?? ''), $ip, $userAgent);
			$profile = $mobileAuthManager->buildUserProfile($uid, $loanManager, $tfaManager);

			api_json_response(200, [
				'ok' => true,
				'data' => [
					'status' => 'authenticated',
					'method' => $methodLabel,
					'token_type' => $tokens['token_type'],
					'access_token' => $tokens['access_token'],
					'expires_in' => $tokens['expires_in'],
					'access_expires_at' => $tokens['access_expires_at'],
					'refresh_token' => $tokens['refresh_token'],
					'refresh_expires_in' => $tokens['refresh_expires_in'],
					'refresh_expires_at' => $tokens['refresh_expires_at'],
					'user' => $profile,
				],
			], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($route === '/v1/auth/refresh') {
			$body = api_read_json_body();
			$refreshToken = trim((string) ($body['refresh_token'] ?? ''));
			$refRes = $mobileAuthManager->refreshTokenPair($refreshToken, $ip, $userAgent);
			if (!$refRes['ok']) {
				api_error_response(401, $refRes['code'], $refRes['message'], $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			$tokens = $refRes['tokens'];
			$profile = $mobileAuthManager->buildUserProfile((int) $refRes['uid'], $loanManager, $tfaManager);
			api_json_response(200, [
				'ok' => true,
				'data' => [
					'status' => 'authenticated',
					'token_type' => $tokens['token_type'],
					'access_token' => $tokens['access_token'],
					'expires_in' => $tokens['expires_in'],
					'access_expires_at' => $tokens['access_expires_at'],
					'refresh_token' => $tokens['refresh_token'],
					'refresh_expires_in' => $tokens['refresh_expires_in'],
					'refresh_expires_at' => $tokens['refresh_expires_at'],
					'user' => $profile,
				],
			], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($route === '/v1/auth/activate/students') {
			$q = strtolower(trim((string) ($_GET['q'] ?? '')));
			$students = [];
			$res = $db->executeQuery("
				SELECT u.uid, u.username, u.firstname, u.lastname, c.year AS class_year, c.section AS class_section
				FROM rb_users u
				INNER JOIN rb_user_roles ur ON u.uid = ur.uid
				LEFT JOIN rb_classes c ON c.cid = u.class
				WHERE ur.rid = 3 AND u.active = 0
				ORDER BY u.lastname, u.firstname
			");
			if ($res) {
				while ($row = $res->fetch_assoc()) {
					$first = (string) ($row['firstname'] ?? '');
					$last = (string) ($row['lastname'] ?? '');
					$uname = (string) ($row['username'] ?? '');
					$classCode = trim((string) ($row['class_year'] ?? '') . (string) ($row['class_section'] ?? ''));
					if ($q !== '') {
						$hay = strtolower($last . ' ' . $first . ' ' . $uname . ' ' . $classCode);
						if (strpos($hay, $q) === false) {
							continue;
						}
					}
					$students[] = [
						'uid' => (int) $row['uid'],
						'firstname' => $first,
						'lastname' => $last,
						'fullname' => trim($first . ' ' . $last),
						'username' => $uname,
						'class_code' => $classCode !== '' ? $classCode : null,
					];
				}
			}
			api_json_response(200, ['ok' => true, 'data' => $students], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($route === '/v1/auth/activate/request') {
			$body = api_read_json_body();
			$studentUid = (int) ($body['uid'] ?? $body['student_uid'] ?? 0);
			if ($studentUid <= 0) {
				api_error_response(400, 'INVALID_STUDENT', 'Il campo uid è obbligatorio.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			require_once __DIR__ . '/../lib/RBUtilities.php';
			require_once __DIR__ . '/../lib/AccountManager.php';
			$rb = \RBUtilities::getInstance($db);
			$targetUser = $rb->loadUserFromUid($studentUid);
			if (!$targetUser) {
				api_error_response(404, 'USER_NOT_FOUND', 'Studente non trovato.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			$roles = $mobileAuthManager->getUserRoles($studentUid);
			if (!in_array(3, $roles, true)) {
				api_error_response(400, 'INVALID_STUDENT', 'La procedura è riservata agli account studente.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			if ($targetUser->isActive()) {
				api_error_response(409, 'ALREADY_ACTIVE', 'Questo account è già attivo.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			$am = new \AccountManager($targetUser, new \MySQLDataLoader($db));
			$am->sendActivationCode();
			api_json_response(200, [
				'ok' => true,
				'data' => [
					'message' => 'Codice di attivazione inviato all\'indirizzo email istituzionale (valido 15 minuti).',
				],
			], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($route === '/v1/auth/activate/confirm') {
			$body = api_read_json_body();
			$studentUid = (int) ($body['uid'] ?? $body['student_uid'] ?? 0);
			$code = trim((string) ($body['code'] ?? ''));
			$newPwd = (string) ($body['new_pwd'] ?? $body['password'] ?? '');
			$confirmPwd = (string) ($body['confirm_pwd'] ?? $newPwd);

			if ($studentUid <= 0 || $code === '') {
				api_error_response(400, 'INVALID_REQUEST', 'I campi uid e code sono obbligatori.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			if (strlen($newPwd) < 8) {
				api_error_response(400, 'WEAK_PASSWORD', 'La password deve contenere almeno 8 caratteri.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			if ($newPwd !== $confirmPwd) {
				api_error_response(400, 'PASSWORD_MISMATCH', 'Le due password non coincidono.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}

			require_once __DIR__ . '/../lib/RBUtilities.php';
			require_once __DIR__ . '/../lib/AccountManager.php';
			$rb = \RBUtilities::getInstance($db);
			$targetUser = $rb->loadUserFromUid($studentUid);
			if (!$targetUser) {
				api_error_response(404, 'USER_NOT_FOUND', 'Studente non trovato.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			$am = new \AccountManager($targetUser, new \MySQLDataLoader($db));
			$out = $am->checkActivationCode($code, $newPwd);
			if ($out === \AccountManager::$EXPIRED_CODE) {
				api_error_response(400, 'CODE_EXPIRED', 'Il codice di attivazione è scaduto. Richiedine uno nuovo.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			if ($out !== \AccountManager::$VALID_CODE) {
				api_error_response(400, 'INVALID_CODE', 'Codice di attivazione non valido.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(200, [
				'ok' => true,
				'data' => [
					'status' => 'activated',
					'message' => 'Account attivato e password impostata.',
				],
			], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		// Endpoints requiring authenticated user Bearer token (elat_...)
		$bearerToken = \elibrary\MobileAuthManager::extractBearerToken();
		$tokenCtx = $mobileAuthManager->authenticateAccessToken($bearerToken);
		if (!$tokenCtx) {
			api_error_response(401, 'UNAUTHORIZED', 'Token di accesso mancante, non valido o scaduto.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}

		if ($route === '/v1/auth/logout') {
			$body = api_read_json_body();
			$allDevices = !empty($body['all_devices']);
			if ($allDevices) {
				$revokedCount = $mobileAuthManager->revokeAllForUser($tokenCtx['uid']);
				api_json_response(200, ['ok' => true, 'data' => ['message' => 'Logout effettuato da tutti i dispositivi.', 'revoked_count' => $revokedCount]], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
			}
			$mobileAuthManager->revokeByTokenId($tokenCtx['token_id'], $tokenCtx['uid']);
			api_json_response(200, ['ok' => true, 'data' => ['message' => 'Logout effettuato.']], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($route === '/v1/me') {
			$profile = $mobileAuthManager->buildUserProfile($tokenCtx['uid'], $loanManager, $tfaManager);
			if (!$profile) {
				api_error_response(404, 'USER_NOT_FOUND', 'Utente non trovato.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(200, ['ok' => true, 'data' => $profile], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}
	} catch (\Throwable $e) {
		$msg = APP_DEBUG ? $e->getMessage() : 'Errore interno durante l\'autenticazione.';
		api_error_response(500, 'INTERNAL_ERROR', $msg, $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}
}

// ---- Mobile user & catalog-enrichment routes (v1.1.2) ----
require_once __DIR__ . '/_mobile_routes.php';
handle_mobile_user_routes($route, $method, $db, $apiManager, $loanManager, $tagManager, $mobileAuthManager, $queryString, $ip, $origin, $apiStartTime);

// ---- Staff (Librarian & Admin) REST routes (v1.1.3) ----
require_once __DIR__ . '/_staff_routes.php';
handle_staff_api_routes($route, $method, $db, $apiManager, $loanManager, $mobileAuthManager, $queryString, $ip, $origin, $apiStartTime);

// Resolve route policy (required scope, allowed HTTP method, public fallback)
$requiredScope = null;
$allowPublic = false;
$routeGroup = null;
$routeParams = [];

if ($route === '/v1/books') {
	$routeGroup = 'books_list';
	$requiredScope = \elibrary\ApiManager::SCOPE_CATALOG_READ;
	$allowPublic = API_PUBLIC_CATALOG;
	$allowedMethods = ['GET'];
} elseif (preg_match('#^/v1/books/by-inventory/([^/]+)$#', $route, $m)) {
	$routeGroup = 'book_by_inventory';
	$routeParams['code'] = urldecode($m[1]);
	$requiredScope = \elibrary\ApiManager::SCOPE_CATALOG_READ;
	$allowPublic = API_PUBLIC_CATALOG;
	$allowedMethods = ['GET'];
} elseif (preg_match('#^/v1/books/(\d+)$#', $route, $m)) {
	$routeGroup = 'book_detail';
	$routeParams['bid'] = (int) $m[1];
	$requiredScope = \elibrary\ApiManager::SCOPE_CATALOG_READ;
	$allowPublic = API_PUBLIC_CATALOG;
	$allowedMethods = ['GET'];
} elseif ($route === '/v1/categories') {
	$routeGroup = 'categories';
	$requiredScope = \elibrary\ApiManager::SCOPE_CATALOG_READ;
	$allowPublic = API_PUBLIC_CATALOG;
	$allowedMethods = ['GET'];
} elseif ($route === '/v1/venues') {
	$routeGroup = 'venues';
	$requiredScope = \elibrary\ApiManager::SCOPE_CATALOG_READ;
	$allowPublic = API_PUBLIC_CATALOG;
	$allowedMethods = ['GET'];
} elseif ($route === '/v1/stats/summary') {
	$routeGroup = 'stats_summary';
	$requiredScope = \elibrary\ApiManager::SCOPE_CATALOG_READ;
	$allowPublic = API_PUBLIC_CATALOG;
	$allowedMethods = ['GET'];
} elseif (preg_match('#^/v1/loans/(\d+)$#', $route, $m)) {
	// Group B: loans read (never public)
	$routeGroup = 'loan_detail';
	$routeParams['id'] = (int) $m[1];
	$requiredScope = \elibrary\ApiManager::SCOPE_LOANS_READ;
	$allowedMethods = ['GET'];
} elseif (preg_match('#^/v1/students/(\d+)/loans$#', $route, $m)) {
	// Group B: student loans read (never public)
	$routeGroup = 'student_loans';
	$routeParams['student_uid'] = (int) $m[1];
	$requiredScope = \elibrary\ApiManager::SCOPE_LOANS_READ;
	$allowedMethods = ['GET'];
} elseif (preg_match('#^/v1/classes/(\d+)/loans$#', $route, $m)) {
	// Group B: class loans read (never public)
	$routeGroup = 'class_loans';
	$routeParams['cid'] = (int) $m[1];
	$requiredScope = \elibrary\ApiManager::SCOPE_LOANS_READ;
	$allowedMethods = ['GET'];
} elseif ($route === '/v1/reservations') {
	// Group C: create reservation (never public)
	$routeGroup = 'reservation_create';
	$requiredScope = \elibrary\ApiManager::SCOPE_RESERVATIONS_WRITE;
	$allowedMethods = ['POST'];
} elseif (preg_match('#^/v1/reservations/(\d+)$#', $route, $m)) {
	// Group C: cancel reservation (never public)
	$routeGroup = 'reservation_cancel';
	$routeParams['id'] = (int) $m[1];
	$requiredScope = \elibrary\ApiManager::SCOPE_RESERVATIONS_WRITE;
	$allowedMethods = ['DELETE'];
} elseif ($route === '/v1/book-requests') {
	// Group D: purchase / title suggestions (never public)
	$routeGroup = ($method === 'POST') ? 'book_request_create' : 'book_request_list';
	$requiredScope = ($method === 'POST')
		? \elibrary\ApiManager::SCOPE_REQUESTS_WRITE
		: \elibrary\ApiManager::SCOPE_REQUESTS_READ;
	$allowedMethods = ['GET', 'POST'];
} else {
	api_error_response(404, 'ENDPOINT_NOT_FOUND', 'Endpoint API non trovato.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
}

if (!in_array($method, $allowedMethods, true)) {
	header('Allow: ' . implode(', ', $allowedMethods));
	api_error_response(
		405,
		'METHOD_NOT_ALLOWED',
		'Metodo HTTP non consentito. Metodi ammessi: ' . implode(', ', $allowedMethods) . '.',
		$apiManager,
		null,
		$method,
		$route,
		$queryString,
		$ip,
		$apiStartTime
	);
}

// Authenticate client (only Group A allows unauthenticated access if API_PUBLIC_CATALOG=true,
// and also accepts a valid mobile user Bearer elat_* access token).
$apiKey = \elibrary\ApiManager::extractApiKey();
$authenticatedClient = null;
$rateBucket = 'ip:' . $ip;
$rateLimit = API_DEFAULT_RATE_LIMIT;

if (\elibrary\MobileAuthManager::isUserAccessToken($apiKey) && $requiredScope === \elibrary\ApiManager::SCOPE_CATALOG_READ) {
	$tokenCtx = $mobileAuthManager->authenticateAccessToken($apiKey);
	\elibrary\ApiManager::applyCorsHeaders(null, $origin, true);
	if (!$tokenCtx) {
		api_error_response(401, 'UNAUTHORIZED', 'Token di accesso utente non valido o scaduto.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}
	$rateBucket = 'user:' . $tokenCtx['uid'];
	$rateLimit = max(60, API_DEFAULT_RATE_LIMIT);
} elseif ($apiKey !== '' || !$allowPublic) {
	$auth = $apiManager->authenticate($apiKey, $requiredScope, $origin, $ip);
	$authenticatedClient = $auth['client'] ?? null;
	$apiClientId = $authenticatedClient ? (int) $authenticatedClient['id'] : null;

	\elibrary\ApiManager::applyCorsHeaders($authenticatedClient, $origin, false);

	if (!$auth['ok']) {
		api_error_response(
			(int) $auth['status'],
			(string) $auth['error_code'],
			(string) $auth['message'],
			$apiManager,
			$apiClientId,
			$method,
			$route,
			$queryString,
			$ip,
			$apiStartTime
		);
	}

	$rateBucket = 'client:' . $apiClientId;
	$rateLimit = max(1, (int) ($authenticatedClient['rate_limit_per_min'] ?? API_DEFAULT_RATE_LIMIT));
} else {
	\elibrary\ApiManager::applyCorsHeaders(null, $origin, true);
}

// Rate limiting check
$rl = $apiManager->checkRateLimit($rateBucket, $rateLimit);
header('X-RateLimit-Limit: ' . $rl['limit']);
header('X-RateLimit-Remaining: ' . $rl['remaining']);
if (!$rl['allowed']) {
	header('Retry-After: ' . $rl['retry_after']);
	api_error_response(
		429,
		'RATE_LIMIT_EXCEEDED',
		'Limite di richieste al minuto superato. Riprova tra ' . $rl['retry_after'] . ' secondi.',
		$apiManager,
		$apiClientId,
		$method,
		$route,
		$queryString,
		$ip,
		$apiStartTime
	);
}

try {
	switch ($routeGroup) {
		// ---- Group A: Catalog (read-only, privacy-safe) ----
		case 'books_list':
			$filters = [
				'q' => $_GET['q'] ?? '',
				'category_id' => $_GET['category_id'] ?? 0,
				'venue' => $_GET['venue'] ?? 0,
				'room' => $_GET['room'] ?? 0,
				'tag_id' => $_GET['tag_id'] ?? 0,
				'available' => $_GET['available'] ?? '',
				'sort' => $_GET['sort'] ?? 'title_asc',
			];
			$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
			$perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 20;
			$result = $catalogService->searchBooks($filters, $page, $perPage);
			api_json_response(200, ['ok' => true, 'data' => $result['items'], 'meta' => $result['meta']], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'book_by_inventory':
			$book = $catalogService->getBookByInventory($routeParams['code']);
			if (!$book) {
				api_error_response(404, 'BOOK_NOT_FOUND', 'Nessun libro trovato con questo codice inventario.', $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(200, ['ok' => true, 'data' => $book], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'book_detail':
			$book = $catalogService->getBookById($routeParams['bid']);
			if (!$book) {
				api_error_response(404, 'BOOK_NOT_FOUND', 'Libro non trovato.', $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(200, ['ok' => true, 'data' => $book], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'categories':
			$categories = $catalogService->listCategories();
			api_json_response(200, ['ok' => true, 'data' => $categories], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'venues':
			$venues = $catalogService->listVenues();
			api_json_response(200, ['ok' => true, 'data' => $venues], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'stats_summary':
			$stats = $catalogService->getSummaryStats();
			api_json_response(200, ['ok' => true, 'data' => $stats], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		// ---- Group B: Loans read (loans:read) ----
		case 'loan_detail':
			$loan = $loanManager->getLoanById($routeParams['id']);
			if (!$loan) {
				api_error_response(404, 'LOAN_NOT_FOUND', 'Prenotazione o prestito non trovato.', $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(200, ['ok' => true, 'data' => $loan], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'student_loans':
			$statusFilter = isset($_GET['status']) ? (string) $_GET['status'] : null;
			$loans = $loanManager->getStudentLoans($routeParams['student_uid'], $statusFilter);
			api_json_response(200, ['ok' => true, 'data' => $loans], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'class_loans':
			$students = $loanManager->getClassStudentsWithLoanStatus($routeParams['cid']);
			api_json_response(200, ['ok' => true, 'data' => $students], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		// ---- Group C: Reservations (reservations:write) ----
		case 'reservation_create':
			$body = api_read_json_body();
			$bid = (int) ($body['bid'] ?? $body['book_id'] ?? 0);
			$studentUid = (int) ($body['student_uid'] ?? 0);
			$requestedByUid = isset($body['requested_by_uid']) ? (int) $body['requested_by_uid'] : $studentUid;
			$cid = (int) ($body['cid'] ?? 0);
			$notes = (string) ($body['notes'] ?? '');

			if ($bid <= 0 || $studentUid <= 0) {
				api_error_response(400, 'INVALID_RESERVATION_DATA', 'I campi bid (o book_id) e student_uid sono obbligatori.', $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
			}

			$res = $loanManager->createReservation($bid, $studentUid, $requestedByUid, $cid, $notes, false);
			if (!$res['ok']) {
				api_error_response(409, 'RESERVATION_FAILED', (string) $res['message'], $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(
				201,
				[
					'ok' => true,
					'data' => [
						'loan_id' => $res['loan_id'] ?? null,
						'message' => $res['message'],
					],
				],
				$apiManager,
				$apiClientId,
				$method,
				$route,
				$queryString,
				null,
				$ip,
				$apiStartTime
			);

		case 'reservation_cancel':
			$res = $loanManager->cancelReservation($routeParams['id'], 0, true, 0);
			if (!$res['ok']) {
				api_error_response(409, 'CANCEL_FAILED', (string) $res['message'], $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(200, ['ok' => true, 'data' => ['message' => $res['message']]], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		// ---- Group D: Book purchase/title requests (requests:read / requests:write) ----
		case 'book_request_create':
			$body = api_read_json_body();
			$res = $apiManager->createBookRequest($body, $apiClientId);
			if (!$res['ok']) {
				api_error_response(400, (string) ($res['code'] ?? 'INVALID_REQUEST'), (string) $res['message'], $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(201, ['ok' => true, 'data' => $res['data'], 'message' => $res['message']], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);

		case 'book_request_list':
			$filters = [
				'status' => $_GET['status'] ?? '',
			];
			$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
			$perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 20;
			$result = $apiManager->listBookRequests($filters, $page, $perPage);
			api_json_response(200, ['ok' => true, 'data' => $result['items'], 'meta' => $result['meta']], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);
	}
} catch (\Throwable $e) {
	$msg = APP_DEBUG ? $e->getMessage() : 'Errore interno durante l\'elaborazione della richiesta.';
	api_error_response(500, 'INTERNAL_ERROR', $msg, $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
}
