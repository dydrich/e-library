<?php
/**
 * Stateless bootstrap for /api/v1 endpoints.
 * Intentionally skips PHP sessions and CSRF checks used by browser pages.
 */

ini_set('default_charset', 'utf-8');
date_default_timezone_set('Europe/Rome');

require_once __DIR__ . '/../lib/database.lib.php';
require_once __DIR__ . '/../lib/MySQLException.php';
require_once __DIR__ . '/../lib/define.php';
require_once __DIR__ . '/../lib/conn.php';
require_once __DIR__ . '/../lib/LoanManager.php';
require_once __DIR__ . '/../lib/TagManager.php';
require_once __DIR__ . '/../lib/ApiManager.php';
require_once __DIR__ . '/../lib/CatalogService.php';
require_once __DIR__ . '/../lib/LoginSecurityManager.php';
require_once __DIR__ . '/../lib/TwoFactorManager.php';
require_once __DIR__ . '/../lib/MobileAuthManager.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$apiManager = new \elibrary\ApiManager($db);
$loanManager = new \elibrary\LoanManager($db);
$tagManager = new \elibrary\TagManager($db);
$catalogService = new \elibrary\CatalogService($db, $loanManager, $tagManager);
$loginSecurity = new \elibrary\LoginSecurityManager($db);
$tfaManager = new \elibrary\TwoFactorManager($db);
$mobileAuthManager = new \elibrary\MobileAuthManager($db);

$apiStartTime = microtime(true);
$apiClientId = null;

function api_json_response(int $status, array $payload, ?\elibrary\ApiManager $apiManager = null, ?int $clientId = null, string $method = '', string $endpoint = '', string $queryString = '', ?string $errorCode = null, string $ip = '', float $startTime = 0.0, bool $shouldLog = true): void {
	http_response_code($status);
	echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

	if ($shouldLog && $apiManager !== null) {
		$durationMs = (int) round((microtime(true) - $startTime) * 1000);
		$apiManager->logRequest($clientId, $method, $endpoint, $queryString, $status, $errorCode, $ip, $durationMs);
	}
	exit;
}

function api_error_response(int $status, string $errorCode, string $message, ?\elibrary\ApiManager $apiManager = null, ?int $clientId = null, string $method = '', string $endpoint = '', string $queryString = '', string $ip = '', float $startTime = 0.0, bool $shouldLog = true): void {
	api_json_response(
		$status,
		[
			'ok' => false,
			'error' => [
				'code' => $errorCode,
				'message' => $message,
			],
		],
		$apiManager,
		$clientId,
		$method,
		$endpoint,
		$queryString,
		$errorCode,
		$ip,
		$startTime,
		$shouldLog
	);
}

function api_read_json_body(): array {
	$raw = file_get_contents('php://input');
	if ($raw !== false && trim($raw) !== '') {
		$decoded = json_decode($raw, true);
		if (is_array($decoded)) {
			return $decoded;
		}
	}
	return is_array($_POST) ? $_POST : [];
}
