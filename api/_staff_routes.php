<?php
/**
 * Stateless staff (Librarian & Admin) REST API routes (v1.1.3).
 * Loaded by api/index.php for desk loan operations, review moderation,
 * purchase request management, badges, advanced stats, and admin settings.
 *
 * Returns true if the route was handled (response already emitted & exited).
 */

function handle_staff_api_routes(
	string $route,
	string $method,
	$db,
	\elibrary\ApiManager $apiManager,
	\elibrary\LoanManager $loanManager,
	\elibrary\MobileAuthManager $mobileAuthManager,
	string $queryString,
	string $ip,
	?string $origin,
	float $apiStartTime
): bool {
	if (strpos($route, '/v1/staff/') !== 0 && strpos($route, '/v1/admin/') !== 0) {
		return false;
	}

	\elibrary\ApiManager::applyCorsHeaders(null, $origin, true);
	$bearer = \elibrary\MobileAuthManager::extractBearerToken();
	$ctx = $mobileAuthManager->authenticateAccessToken($bearer);
	if (!$ctx) {
		api_error_response(401, 'UNAUTHORIZED', 'Token di accesso utente mancante, non valido o scaduto.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}

	$rl = $apiManager->checkRateLimit('user:' . $ctx['uid'], max(60, API_DEFAULT_RATE_LIMIT));
	header('X-RateLimit-Limit: ' . $rl['limit']);
	header('X-RateLimit-Remaining: ' . $rl['remaining']);
	if (!$rl['allowed']) {
		header('Retry-After: ' . $rl['retry_after']);
		api_error_response(429, 'RATE_LIMIT_EXCEEDED', 'Limite di richieste al minuto superato. Riprova tra ' . $rl['retry_after'] . ' secondi.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}

	$roles = $ctx['roles'] ?? [];
	$isAdmin = in_array(1, $roles, true);
	$isLibrarian = in_array(2, $roles, true);

	$checkMethod = static function (array $allowed) use ($method, $apiManager, $route, $queryString, $ip, $apiStartTime): void {
		if (!in_array($method, $allowed, true)) {
			header('Allow: ' . implode(', ', $allowed));
			api_error_response(405, 'METHOD_NOT_ALLOWED', 'Metodo HTTP non consentito. Metodi ammessi: ' . implode(', ', $allowed) . '.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
	};

	// ---- Admin-only routes ----
	if (strpos($route, '/v1/admin/') === 0) {
		if (!$isAdmin) {
			api_error_response(403, 'FORBIDDEN', 'Accesso riservato agli amministratori.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}

		if ($route === '/v1/admin/settings') {
			$checkMethod(['GET', 'PATCH', 'PUT']);
			if ($method === 'GET') {
				$rows = [];
				$res = $db->executeQuery("SELECT var, value, readonly FROM rb_settings ORDER BY var ASC");
				if ($res) {
					while ($r = $res->fetch_assoc()) {
						$rows[] = [
							'var' => (string) $r['var'],
							'value' => (string) $r['value'],
							'readonly' => ((int) ($r['readonly'] ?? 0) === 1),
						];
					}
				}
				api_json_response(200, ['ok' => true, 'data' => $rows], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
			}

			$body = api_read_json_body();
			$var = trim((string) ($body['var'] ?? ''));
			if ($var === '' || !array_key_exists('value', $body)) {
				api_error_response(400, 'INVALID_SETTING', 'I campi var e value sono obbligatori.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			$value = (string) $body['value'];
			$sel = $db->prepare("SELECT readonly FROM rb_settings WHERE var = ? LIMIT 1");
			$sel->bind_param('s', $var);
			$sel->execute();
			$sRes = $sel->get_result();
			$sRow = $sRes ? $sRes->fetch_assoc() : null;
			$sel->close();
			if (!$sRow) {
				api_error_response(404, 'SETTING_NOT_FOUND', 'Impostazione non trovata.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			if ((int) ($sRow['readonly'] ?? 0) === 1) {
				api_error_response(403, 'SETTING_READONLY', 'Questa impostazione è di sola lettura.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			$upd = $db->prepare("UPDATE rb_settings SET value = ? WHERE var = ?");
			$upd->bind_param('ss', $value, $var);
			$upd->execute();
			$upd->close();
			api_json_response(200, ['ok' => true, 'data' => ['var' => $var, 'value' => $value, 'message' => 'Impostazione aggiornata.']], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		api_error_response(404, 'ENDPOINT_NOT_FOUND', 'Endpoint admin non trovato.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}

	// ---- Staff routes (Librarian or Admin) ----
	if (!$isAdmin && !$isLibrarian) {
		api_error_response(403, 'FORBIDDEN', 'Accesso riservato a bibliotecari e amministratori.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
	}

	// Desk loan operations
	if ($route === '/v1/staff/loans') {
		$checkMethod(['POST']);
		$body = api_read_json_body();
		$bid = (int) ($body['bid'] ?? $body['book_id'] ?? 0);
		$studentUid = (int) ($body['student_uid'] ?? 0);
		$notes = (string) ($body['notes'] ?? '');
		if ($bid <= 0 || $studentUid <= 0) {
			api_error_response(400, 'INVALID_LOAN_DATA', 'I campi bid e student_uid sono obbligatori.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$res = $loanManager->createDirectLoan($bid, $studentUid, $ctx['uid'], $notes);
		if (empty($res['ok'])) {
			api_error_response(409, 'LOAN_CREATE_FAILED', (string) ($res['message'] ?? 'Impossibile registrare il prestito.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/staff/loans/(\d+)/(confirm|return|renew)$#', $route, $m)) {
		$checkMethod(['POST']);
		$loanId = (int) $m[1];
		$op = $m[2];
		if ($op === 'confirm') {
			$res = $loanManager->confirmLoan($loanId, $ctx['uid']);
		} elseif ($op === 'return') {
			$res = $loanManager->returnLoan($loanId, $ctx['uid']);
		} else {
			$res = $loanManager->renewLoan($loanId, $ctx['uid']);
		}
		if (empty($res['ok'])) {
			api_error_response(409, 'LOAN_OP_FAILED', (string) ($res['message'] ?? 'Operazione sul prestito non riuscita.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/staff/holds') {
		$checkMethod(['GET']);
		$cid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
		$limit = isset($_GET['limit']) ? max(1, min(200, (int) $_GET['limit'])) : 100;
		$holds = $loanManager->getHoldsList($cid, $limit);
		api_json_response(200, ['ok' => true, 'data' => $holds], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// Reviews moderation
	if ($route === '/v1/staff/reviews') {
		$checkMethod(['GET']);
		require_once __DIR__ . '/../lib/ReviewManager.php';
		$reviewManager = new \elibrary\ReviewManager($db);
		$reviewManager->ensureSchema();
		$status = isset($_GET['status']) ? (string) $_GET['status'] : 'pending';
		$limit = isset($_GET['limit']) ? max(1, min(200, (int) $_GET['limit'])) : 150;
		api_json_response(200, ['ok' => true, 'data' => [
			'counts' => $reviewManager->getCounts(),
			'items' => $reviewManager->getReviewsList($status, $limit),
		]], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/staff/reviews/(\d+)$#', $route, $m)) {
		$checkMethod(['PATCH', 'PUT', 'DELETE']);
		$reviewId = (int) $m[1];
		require_once __DIR__ . '/../lib/ReviewManager.php';
		$reviewManager = new \elibrary\ReviewManager($db);
		$reviewManager->ensureSchema();
		if ($method === 'DELETE') {
			$res = $reviewManager->deleteReview($reviewId);
		} else {
			$body = api_read_json_body();
			$status = trim((string) ($body['status'] ?? ''));
			$res = $reviewManager->moderate($reviewId, $status, $ctx['uid']);
		}
		if (empty($res['ok'])) {
			api_error_response(400, 'REVIEW_MOD_FAILED', (string) ($res['message'] ?? 'Operazione sulla recensione non riuscita.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// Purchase requests management
	if ($route === '/v1/staff/book-requests') {
		$checkMethod(['GET']);
		$status = isset($_GET['status']) ? (string) $_GET['status'] : 'pending';
		$limit = isset($_GET['limit']) ? max(1, min(300, (int) $_GET['limit'])) : 200;
		$items = $apiManager->listBookRequestsForAdmin($status, $limit);
		api_json_response(200, ['ok' => true, 'data' => $items], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/staff/book-requests/(\d+)$#', $route, $m)) {
		$checkMethod(['PATCH', 'PUT']);
		$reqId = (int) $m[1];
		$body = api_read_json_body();
		$status = trim((string) ($body['status'] ?? ''));
		$bookId = isset($body['book_id']) && (int) $body['book_id'] > 0 ? (int) $body['book_id'] : null;
		$res = $apiManager->updateBookRequestStatus($reqId, $status, $ctx['uid'], $bookId);
		if (empty($res['ok'])) {
			api_error_response(400, 'BOOK_REQUEST_UPDATE_FAILED', (string) ($res['message'] ?? 'Impossibile aggiornare la richiesta.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// Badges / Expert reviewer management
	if ($route === '/v1/staff/students/expert') {
		$checkMethod(['GET']);
		require_once __DIR__ . '/../lib/BadgeManager.php';
		$badgeManager = new \elibrary\BadgeManager($db);
		$badgeManager->ensureSchema();
		$search = isset($_GET['q']) ? (string) $_GET['q'] : '';
		$filter = isset($_GET['filter']) ? (string) $_GET['filter'] : 'all';
		$limit = isset($_GET['limit']) ? max(1, min(300, (int) $_GET['limit'])) : 150;
		$students = $badgeManager->getStudentsWithExpertStatus($search, $filter, $limit);
		api_json_response(200, ['ok' => true, 'data' => $students], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/staff/users/(\d+)/badges$#', $route, $m)) {
		$checkMethod(['POST']);
		$targetUid = (int) $m[1];
		$body = api_read_json_body();
		$code = trim((string) ($body['badge_code'] ?? $body['code'] ?? ''));
		$notes = (string) ($body['notes'] ?? '');
		require_once __DIR__ . '/../lib/BadgeManager.php';
		$badgeManager = new \elibrary\BadgeManager($db);
		$badgeManager->ensureSchema();
		$res = $badgeManager->awardBadge($targetUid, $code, $ctx['uid'], $notes);
		if (empty($res['ok'])) {
			api_error_response(400, 'BADGE_AWARD_FAILED', (string) ($res['message'] ?? 'Impossibile assegnare il badge.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/staff/users/(\d+)/badges/([a-z0-9_]+)$#i', $route, $m)) {
		$checkMethod(['DELETE']);
		$targetUid = (int) $m[1];
		$code = (string) $m[2];
		require_once __DIR__ . '/../lib/BadgeManager.php';
		$badgeManager = new \elibrary\BadgeManager($db);
		$badgeManager->ensureSchema();
		$res = $badgeManager->revokeBadge($targetUid, $code);
		if (empty($res['ok'])) {
			api_error_response(400, 'BADGE_REVOKE_FAILED', (string) ($res['message'] ?? 'Impossibile revocare il badge.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// Advanced statistics
	if ($route === '/v1/staff/stats') {
		$checkMethod(['GET']);
		require_once __DIR__ . '/../lib/StatsService.php';
		$statsService = new \elibrary\StatsService($db);
		$months = isset($_GET['months']) ? max(1, min(36, (int) $_GET['months'])) : 12;
		api_json_response(200, ['ok' => true, 'data' => [
			'summary' => $statsService->getSummary($months),
			'monthly_trend' => $statsService->getMonthlyTrend($months),
			'top_books' => $statsService->getTopBooks(10, $months),
			'top_categories' => $statsService->getTopCategories(10, $months),
			'top_tags' => $statsService->getTopTags(10, $months),
			'top_classes' => $statsService->getTopClasses(12, $months),
			'never_loaned' => $statsService->getNeverLoanedBooks(15),
		]], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	api_error_response(404, 'ENDPOINT_NOT_FOUND', 'Endpoint staff non trovato.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
}
