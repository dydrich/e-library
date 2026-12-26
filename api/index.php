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
			header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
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

// Authenticate client (only Group A allows unauthenticated access if API_PUBLIC_CATALOG=true)
$apiKey = \elibrary\ApiManager::extractApiKey();
$authenticatedClient = null;
$rateBucket = 'ip:' . $ip;
$rateLimit = API_DEFAULT_RATE_LIMIT;

if ($apiKey !== '' || !$allowPublic) {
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
