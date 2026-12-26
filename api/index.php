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
			// Echo requested origin on preflight only to allow browser to send Authorization header;
			// actual request will still enforce client allowed_origins strictly.
			header('Access-Control-Allow-Origin: ' . rtrim(trim($origin), '/'));
			header('Vary: Origin');
			header('Access-Control-Allow-Methods: GET, OPTIONS');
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

// Enforce GET for Group A read-only endpoints
if ($method !== 'GET') {
	api_error_response(405, 'METHOD_NOT_ALLOWED', 'Metodo HTTP non consentito. Gli endpoint catalogo accettano solo GET.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
}

// Authenticate client (unless API_PUBLIC_CATALOG=true and no key was provided)
$apiKey = \elibrary\ApiManager::extractApiKey();
$authenticatedClient = null;
$rateBucket = 'ip:' . $ip;
$rateLimit = API_DEFAULT_RATE_LIMIT;

if ($apiKey !== '' || !API_PUBLIC_CATALOG) {
	$auth = $apiManager->authenticate($apiKey, \elibrary\ApiManager::SCOPE_CATALOG_READ, $origin, $ip);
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
	// GET /v1/books
	if ($route === '/v1/books') {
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
		api_json_response(
			200,
			[
				'ok' => true,
				'data' => $result['items'],
				'meta' => $result['meta'],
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
	}

	// GET /v1/books/by-inventory/{code}
	if (preg_match('#^/v1/books/by-inventory/([^/]+)$#', $route, $m)) {
		$code = urldecode($m[1]);
		$book = $catalogService->getBookByInventory($code);
		if (!$book) {
			api_error_response(404, 'BOOK_NOT_FOUND', 'Nessun libro trovato con questo codice inventario.', $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $book], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// GET /v1/books/{bid}
	if (preg_match('#^/v1/books/(\d+)$#', $route, $m)) {
		$bid = (int) $m[1];
		$book = $catalogService->getBookById($bid);
		if (!$book) {
			api_error_response(404, 'BOOK_NOT_FOUND', 'Libro non trovato.', $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $book], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// GET /v1/categories
	if ($route === '/v1/categories') {
		$categories = $catalogService->listCategories();
		api_json_response(200, ['ok' => true, 'data' => $categories], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// GET /v1/venues
	if ($route === '/v1/venues') {
		$venues = $catalogService->listVenues();
		api_json_response(200, ['ok' => true, 'data' => $venues], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// GET /v1/stats/summary
	if ($route === '/v1/stats/summary') {
		$stats = $catalogService->getSummaryStats();
		api_json_response(200, ['ok' => true, 'data' => $stats], $apiManager, $apiClientId, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	api_error_response(404, 'ENDPOINT_NOT_FOUND', 'Endpoint API non trovato.', $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
} catch (\Throwable $e) {
	$msg = APP_DEBUG ? $e->getMessage() : 'Errore interno durante l\'elaborazione della richiesta.';
	api_error_response(500, 'INTERNAL_ERROR', $msg, $apiManager, $apiClientId, $method, $route, $queryString, $ip, $apiStartTime);
}
