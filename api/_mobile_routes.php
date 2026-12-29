<?php
/**
 * Stateless mobile / user REST API routes (v1.1.2).
 * Loaded by api/index.php for catalog enrichments (/v1/tags, /v1/books/{bid}/reviews),
 * authenticated self-service (/v1/me/*), and RBAC-protected class/teacher endpoints.
 *
 * Returns true if the route was handled (response already emitted & exited).
 */

function handle_mobile_user_routes(
	string $route,
	string $method,
	$db,
	\elibrary\ApiManager $apiManager,
	\elibrary\LoanManager $loanManager,
	\elibrary\TagManager $tagManager,
	\elibrary\MobileAuthManager $mobileAuthManager,
	string $queryString,
	string $ip,
	?string $origin,
	float $apiStartTime
): bool {
	// Helper: enforce Bearer elat_* user token and rate limit
	$requireUser = static function () use ($apiManager, $mobileAuthManager, $method, $route, $queryString, $ip, $origin, $apiStartTime): array {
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
		return $ctx;
	};

	$isRole = static function (array $ctx, int $roleId): bool {
		return in_array($roleId, $ctx['roles'] ?? [], true);
	};

	$checkMethod = static function (array $allowed) use ($method, $apiManager, $route, $queryString, $ip, $apiStartTime): void {
		if (!in_array($method, $allowed, true)) {
			header('Allow: ' . implode(', ', $allowed));
			api_error_response(405, 'METHOD_NOT_ALLOWED', 'Metodo HTTP non consentito. Metodi ammessi: ' . implode(', ', $allowed) . '.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
	};

	// ---- 1) Public/Catalog enrichments ----
	if ($route === '/v1/tags') {
		$checkMethod(['GET']);
		\elibrary\ApiManager::applyCorsHeaders(null, $origin, API_PUBLIC_CATALOG);
		if (!API_PUBLIC_CATALOG) {
			$bearer = \elibrary\MobileAuthManager::extractBearerToken();
			$ctx = $mobileAuthManager->authenticateAccessToken($bearer);
			if (!$ctx) {
				$apiKey = \elibrary\ApiManager::extractApiKey();
				$auth = $apiManager->authenticate($apiKey, \elibrary\ApiManager::SCOPE_CATALOG_READ, $origin, $ip);
				if (!$auth['ok']) {
					api_error_response((int) $auth['status'], (string) $auth['error_code'], (string) $auth['message'], $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
				}
			}
		}
		$tags = $tagManager->getAllTagsWithCounts();
		api_json_response(200, ['ok' => true, 'data' => $tags], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/books/(\d+)/reviews$#', $route, $m)) {
		$bid = (int) $m[1];
		require_once __DIR__ . '/../lib/ReviewManager.php';
		$reviewManager = new \elibrary\ReviewManager($db);
		$reviewManager->ensureSchema();

		if ($method === 'GET') {
			\elibrary\ApiManager::applyCorsHeaders(null, $origin, API_PUBLIC_CATALOG);
			if (!API_PUBLIC_CATALOG) {
				$bearer = \elibrary\MobileAuthManager::extractBearerToken();
				$ctx = $mobileAuthManager->authenticateAccessToken($bearer);
				if (!$ctx) {
					$apiKey = \elibrary\ApiManager::extractApiKey();
					$auth = $apiManager->authenticate($apiKey, \elibrary\ApiManager::SCOPE_CATALOG_READ, $origin, $ip);
					if (!$auth['ok']) {
						api_error_response((int) $auth['status'], (string) $auth['error_code'], (string) $auth['message'], $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
					}
				}
			}
			$limit = isset($_GET['limit']) ? max(1, min(100, (int) $_GET['limit'])) : 20;
			$reviews = $reviewManager->getApprovedReviewsForBook($bid, $limit);
			$summaryMap = $reviewManager->getRatingSummaryByBookIds([$bid]);
			$summary = $summaryMap[$bid] ?? ['avg_rating' => 0.0, 'reviews_count' => 0];
			api_json_response(200, ['ok' => true, 'data' => ['summary' => $summary, 'items' => $reviews]], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		if ($method === 'POST') {
			$ctx = $requireUser();
			$body = api_read_json_body();
			$rating = (int) ($body['rating'] ?? 0);
			$comment = (string) ($body['comment'] ?? '');
			$isTeacher = $isRole($ctx, 5); // User::$TEACHER

			if ($isTeacher) {
				$res = $reviewManager->submitTeacherReview($ctx['uid'], $bid, $rating, $comment);
			} else {
				$res = $reviewManager->submitReview($ctx['uid'], $bid, $rating, $comment);
			}
			if (empty($res['ok'])) {
				api_error_response(400, 'REVIEW_REJECTED', (string) ($res['message'] ?? 'Impossibile salvare la recensione.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		$checkMethod(['GET', 'POST']);
	}

	// ---- 2) Self-service /v1/me/* (Bearer elat_* required) ----
	if ($route === '/v1/me/loans') {
		$checkMethod(['GET']);
		$ctx = $requireUser();
		$statusFilter = isset($_GET['status']) ? trim((string) $_GET['status']) : null;
		if ($statusFilter === '') {
			$statusFilter = null;
		}
		$loans = $loanManager->getStudentLoans($ctx['uid'], $statusFilter);
		api_json_response(200, ['ok' => true, 'data' => $loans], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/reservations') {
		$checkMethod(['POST']);
		$ctx = $requireUser();
		$canReserve = ($isRole($ctx, 1) || $isRole($ctx, 2));
		if (!$canReserve) {
			$sc = $db->executeCount("SELECT value FROM rb_settings WHERE var = 'student_can_reserve' LIMIT 1");
			$canReserve = ((string) $sc === '1');
		}
		if (!$canReserve) {
			api_error_response(403, 'SELF_RESERVE_DISABLED', 'La prenotazione self-service non è abilitata.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$body = api_read_json_body();
		$bid = (int) ($body['bid'] ?? $body['book_id'] ?? 0);
		$notes = (string) ($body['notes'] ?? '');
		if ($bid <= 0) {
			api_error_response(400, 'INVALID_BOOK_ID', 'Il campo bid è obbligatorio.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$res = $loanManager->createReservation($bid, $ctx['uid'], $ctx['uid'], (int) ($ctx['class_id'] ?? 0), $notes, false);
		if (empty($res['ok'])) {
			api_error_response(409, 'RESERVATION_FAILED', (string) ($res['message'] ?? 'Prenotazione non riuscita.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/me/reservations/(\d+)$#', $route, $m)) {
		$checkMethod(['DELETE']);
		$ctx = $requireUser();
		$loanId = (int) $m[1];
		$res = $loanManager->cancelReservation($loanId, $ctx['uid'], ($isRole($ctx, 1) || $isRole($ctx, 2)), 0);
		if (empty($res['ok'])) {
			api_error_response(409, 'CANCEL_FAILED', (string) ($res['message'] ?? 'Impossibile annullare la prenotazione.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/holds') {
		$checkMethod(['GET', 'POST']);
		$ctx = $requireUser();
		if ($method === 'GET') {
			$holds = [];
			try {
				$hStmt = $db->prepare("
					SELECT h.id, h.bid, h.student_uid, h.requested_by_uid, h.cid, h.status, h.notes,
					       h.created_at, h.promoted_at, h.promoted_loan_id,
					       b.title, b.author, b.inventory
					FROM rb_holds h
					INNER JOIN rb_books b ON b.bid = h.bid
					WHERE h.student_uid = ?
					ORDER BY h.created_at DESC, h.id DESC
				");
				$hStmt->bind_param('i', $ctx['uid']);
				$hStmt->execute();
				$hRes = $hStmt->get_result();
				if ($hRes) {
					while ($hr = $hRes->fetch_assoc()) {
						$hr['id'] = (int) $hr['id'];
						$hr['bid'] = (int) $hr['bid'];
						$hr['student_uid'] = (int) $hr['student_uid'];
						$hr['cid'] = $hr['cid'] !== null ? (int) $hr['cid'] : null;
						$hr['promoted_loan_id'] = $hr['promoted_loan_id'] !== null ? (int) $hr['promoted_loan_id'] : null;
						$holds[] = $hr;
					}
				}
				$hStmt->close();
			} catch (\Throwable $e) {
				$holds = [];
			}
			api_json_response(200, ['ok' => true, 'data' => $holds], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		$canReserve = ($isRole($ctx, 1) || $isRole($ctx, 2));
		if (!$canReserve) {
			$sc = $db->executeCount("SELECT value FROM rb_settings WHERE var = 'student_can_reserve' LIMIT 1");
			$canReserve = ((string) $sc === '1');
		}
		if (!$canReserve) {
			api_error_response(403, 'SELF_RESERVE_DISABLED', 'La lista d\'attesa self-service non è abilitata.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$body = api_read_json_body();
		$bid = (int) ($body['bid'] ?? $body['book_id'] ?? 0);
		$notes = (string) ($body['notes'] ?? '');
		if ($bid <= 0) {
			api_error_response(400, 'INVALID_BOOK_ID', 'Il campo bid è obbligatorio.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$res = $loanManager->createHold($bid, $ctx['uid'], $ctx['uid'], (int) ($ctx['class_id'] ?? 0), $notes, false);
		if (empty($res['ok'])) {
			api_error_response(409, 'HOLD_FAILED', (string) ($res['message'] ?? 'Impossibile entrare in lista d\'attesa.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/book-requests') {
		$checkMethod(['GET', 'POST']);
		$ctx = $requireUser();
		if ($method === 'GET') {
			$limit = isset($_GET['limit']) ? max(1, min(200, (int) $_GET['limit'])) : 50;
			$items = $apiManager->listBookRequestsByUser($ctx['uid'], $limit);
			api_json_response(200, ['ok' => true, 'data' => $items], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		$body = api_read_json_body();
		$body['requester_uid'] = $ctx['uid'];
		if (empty($body['requester_name'])) {
			$body['requester_name'] = trim((string) ($ctx['firstname'] ?? '') . ' ' . (string) ($ctx['lastname'] ?? ''));
		}
		if (empty($body['requester_email'])) {
			$body['requester_email'] = (string) ($ctx['username'] ?? '');
		}
		$res = $apiManager->createBookRequest($body, null);
		if (empty($res['ok'])) {
			api_error_response(400, (string) ($res['code'] ?? 'INVALID_REQUEST'), (string) ($res['message'] ?? 'Impossibile registrare la richiesta.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res['data'], 'message' => $res['message']], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/me/holds/(\d+)$#', $route, $m)) {
		$checkMethod(['DELETE']);
		$ctx = $requireUser();
		$holdId = (int) $m[1];
		$res = $loanManager->cancelHold($holdId, $ctx['uid'], ($isRole($ctx, 1) || $isRole($ctx, 2)), 0);
		if (empty($res['ok'])) {
			api_error_response(409, 'HOLD_CANCEL_FAILED', (string) ($res['message'] ?? 'Impossibile uscire dalla lista d\'attesa.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/badges') {
		$checkMethod(['GET']);
		$ctx = $requireUser();
		require_once __DIR__ . '/../lib/BadgeManager.php';
		$badgeManager = new \elibrary\BadgeManager($db);
		$badgeManager->ensureSchema();
		$badges = $badgeManager->getStudentBadges($ctx['uid']);
		api_json_response(200, ['ok' => true, 'data' => [
			'is_expert_reviewer' => $badgeManager->isExpertReviewer($ctx['uid']),
			'badges' => $badges,
		]], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/reviews') {
		$checkMethod(['GET']);
		$ctx = $requireUser();
		require_once __DIR__ . '/../lib/ReviewManager.php';
		$reviewManager = new \elibrary\ReviewManager($db);
		$reviewManager->ensureSchema();
		$reviews = $reviewManager->getStudentReviewsMap($ctx['uid']);
		api_json_response(200, ['ok' => true, 'data' => array_values($reviews)], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/favorites/toggle') {
		$checkMethod(['POST']);
		$ctx = $requireUser();
		require_once __DIR__ . '/../lib/ReadingListManager.php';
		$listManager = new \elibrary\ReadingListManager($db);
		$listManager->ensureSchema();
		$body = api_read_json_body();
		$bid = (int) ($body['bid'] ?? $body['book_id'] ?? 0);
		if ($bid <= 0) {
			api_error_response(400, 'INVALID_BOOK_ID', 'Il campo bid è obbligatorio.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$res = $listManager->toggleFavorite($ctx['uid'], $bid);
		api_json_response(200, ['ok' => !empty($res['ok']), 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/lists') {
		$checkMethod(['GET', 'POST']);
		$ctx = $requireUser();
		require_once __DIR__ . '/../lib/ReadingListManager.php';
		$listManager = new \elibrary\ReadingListManager($db);
		$listManager->ensureSchema();

		if ($method === 'GET') {
			$lists = $listManager->getUserLists($ctx['uid']);
			$favMap = $listManager->getFavoriteBookIdsMap($ctx['uid']);
			api_json_response(200, ['ok' => true, 'data' => [
				'lists' => $lists,
				'favorite_book_ids' => array_keys($favMap),
			]], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		$body = api_read_json_body();
		$name = trim((string) ($body['name'] ?? ''));
		$isTeacher = $isRole($ctx, 5);
		if ($isTeacher && array_key_exists('is_shared', $body)) {
			$desc = (string) ($body['description'] ?? '');
			$isShared = !empty($body['is_shared']);
			$targetClassId = isset($body['target_class_id']) ? (int) $body['target_class_id'] : null;
			$targetClassIds = isset($body['target_class_ids']) && is_array($body['target_class_ids']) ? $body['target_class_ids'] : [];
			$targetYears = isset($body['target_years']) && is_array($body['target_years']) ? $body['target_years'] : [];
			$res = $listManager->createTeacherList($ctx['uid'], $name, $desc, $isShared, $targetClassId, $targetClassIds, $targetYears);
		} else {
			$res = $listManager->createList($ctx['uid'], $name);
		}
		if (empty($res['ok'])) {
			api_error_response(400, 'LIST_CREATE_FAILED', (string) ($res['message'] ?? 'Impossibile creare la lista.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/me/lists/(\d+)$#', $route, $m)) {
		$checkMethod(['PATCH', 'PUT', 'DELETE']);
		$ctx = $requireUser();
		$listId = (int) $m[1];
		require_once __DIR__ . '/../lib/ReadingListManager.php';
		$listManager = new \elibrary\ReadingListManager($db);
		$listManager->ensureSchema();

		if ($method === 'DELETE') {
			$res = $listManager->deleteList($ctx['uid'], $listId);
			if (empty($res['ok'])) {
				api_error_response(400, 'LIST_DELETE_FAILED', (string) ($res['message'] ?? 'Impossibile eliminare la lista.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
			}
			api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		$body = api_read_json_body();
		$isTeacher = $isRole($ctx, 5);
		if ($isTeacher && (array_key_exists('is_shared', $body) || array_key_exists('target_class_ids', $body) || array_key_exists('target_years', $body))) {
			$name = trim((string) ($body['name'] ?? ''));
			$desc = (string) ($body['description'] ?? '');
			$isShared = !empty($body['is_shared']);
			$targetClassId = isset($body['target_class_id']) ? (int) $body['target_class_id'] : null;
			$targetClassIds = isset($body['target_class_ids']) && is_array($body['target_class_ids']) ? $body['target_class_ids'] : [];
			$targetYears = isset($body['target_years']) && is_array($body['target_years']) ? $body['target_years'] : [];
			$res = $listManager->updateListSharing($ctx['uid'], $listId, $name, $desc, $isShared, $targetClassId, $targetClassIds, $targetYears);
		} else {
			$res = $listManager->renameList($ctx['uid'], $listId, (string) ($body['name'] ?? ''));
		}
		if (empty($res['ok'])) {
			api_error_response(400, 'LIST_UPDATE_FAILED', (string) ($res['message'] ?? 'Impossibile aggiornare la lista.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/me/lists/(\d+)/items$#', $route, $m)) {
		$checkMethod(['GET', 'POST']);
		$ctx = $requireUser();
		$listId = (int) $m[1];
		require_once __DIR__ . '/../lib/ReadingListManager.php';
		$listManager = new \elibrary\ReadingListManager($db);
		$listManager->ensureSchema();

		if ($method === 'GET') {
			$items = $listManager->getListBooks($ctx['uid'], $listId);
			$isbnMatches = !empty($items) ? $listManager->findCatalogMatchesByIsbn($items) : [];
			api_json_response(200, ['ok' => true, 'data' => ['items' => $items, 'isbn_matches' => $isbnMatches]], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}

		$body = api_read_json_body();
		$bid = (int) ($body['bid'] ?? $body['book_id'] ?? 0);
		if ($bid > 0) {
			$res = $listManager->addBookToList($ctx['uid'], $listId, $bid);
		} else {
			$extTitle = (string) ($body['ext_title'] ?? $body['title'] ?? '');
			$extAuthor = (string) ($body['ext_author'] ?? $body['author'] ?? '');
			$extIsbn = (string) ($body['ext_isbn'] ?? $body['isbn'] ?? '');
			$extNotes = (string) ($body['ext_notes'] ?? $body['notes'] ?? '');
			$res = $listManager->addExternalBookToList($ctx['uid'], $listId, $extTitle, $extAuthor, $extIsbn, $extNotes);
		}
		if (empty($res['ok'])) {
			api_error_response(400, 'LIST_ITEM_ADD_FAILED', (string) ($res['message'] ?? 'Impossibile aggiungere la voce alla lista.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/me/lists/(\d+)/items/(\d+)$#', $route, $m)) {
		$checkMethod(['DELETE']);
		$ctx = $requireUser();
		$listId = (int) $m[1];
		$itemId = (int) $m[2];
		require_once __DIR__ . '/../lib/ReadingListManager.php';
		$listManager = new \elibrary\ReadingListManager($db);
		$listManager->ensureSchema();
		$res = $listManager->removeItemFromList($ctx['uid'], $listId, $itemId);
		if (empty($res['ok'])) {
			api_error_response(400, 'LIST_ITEM_REMOVE_FAILED', (string) ($res['message'] ?? 'Impossibile rimuovere la voce dalla lista.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(200, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if ($route === '/v1/me/shared-lists' || preg_match('#^/v1/me/shared-lists/(\d+)/items$#', $route, $slm)) {
		$checkMethod(['GET']);
		$ctx = $requireUser();
		require_once __DIR__ . '/../lib/ReadingListManager.php';
		$listManager = new \elibrary\ReadingListManager($db);
		$listManager->ensureSchema();
		$studentCid = (int) ($ctx['class_id'] ?? 0);
		$studentYear = 0;
		if ($studentCid > 0) {
			$studentYear = (int) $db->executeCount("SELECT year FROM rb_classes WHERE cid = {$studentCid} LIMIT 1");
		}
		if ($route === '/v1/me/shared-lists') {
			$lists = $listManager->getSharedListsForStudent($studentCid, $studentYear);
			api_json_response(200, ['ok' => true, 'data' => $lists], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
		}
		$items = $listManager->getSharedListBooks((int) $slm[1], $studentCid, $studentYear);
		api_json_response(200, ['ok' => true, 'data' => $items], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	// ---- 3) RBAC Class / Teacher / Class-Librarian endpoints ----
	if ($route === '/v1/classes') {
		$checkMethod(['GET']);
		$ctx = $requireUser();
		$isPrivileged = ($isRole($ctx, 1) || $isRole($ctx, 2) || $isRole($ctx, 5));
		$managedClass = $loanManager->getManagedClassForUser($ctx['uid']);
		if (!$isPrivileged && !$managedClass) {
			api_error_response(403, 'FORBIDDEN', 'Permessi insufficienti per elencare le classi.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$classes = [];
		if ($isPrivileged) {
			$res = $db->executeQuery("SELECT cid, year, section FROM rb_classes WHERE active = 1 ORDER BY year, section");
			if ($res) {
				while ($c = $res->fetch_assoc()) {
					$classes[] = [
						'cid' => (int) $c['cid'],
						'year' => (int) $c['year'],
						'section' => (string) $c['section'],
						'code' => trim((string) $c['year'] . (string) $c['section']),
					];
				}
			}
		} elseif ($managedClass) {
			$classes[] = [
				'cid' => (int) $managedClass['cid'],
				'year' => (int) ($managedClass['year'] ?? 0),
				'section' => (string) ($managedClass['section'] ?? ''),
				'code' => trim((string) ($managedClass['year'] ?? '') . (string) ($managedClass['section'] ?? '')),
			];
		}
		api_json_response(200, ['ok' => true, 'data' => $classes], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/classes/(\d+)/report$#', $route, $m)) {
		$checkMethod(['GET']);
		$ctx = $requireUser();
		$cid = (int) $m[1];
		$isPrivileged = ($isRole($ctx, 1) || $isRole($ctx, 2) || $isRole($ctx, 5));
		$managedClass = $loanManager->getManagedClassForUser($ctx['uid']);
		$isOwnClassLib = ($managedClass && (int) $managedClass['cid'] === $cid);
		if (!$isPrivileged && !$isOwnClassLib) {
			api_error_response(403, 'FORBIDDEN', 'Non autorizzato a consultare il report di questa classe.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$report = $loanManager->getClassLoansReport($cid);
		// Strip classmate emails for non-privileged class librarian
		if (!$isPrivileged) {
			foreach ($report['students'] as &$st) {
				unset($st['username']);
			}
			unset($st);
		}
		api_json_response(200, ['ok' => true, 'data' => $report], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	if (preg_match('#^/v1/classes/(\d+)/reservations$#', $route, $m)) {
		$checkMethod(['POST']);
		$ctx = $requireUser();
		$cid = (int) $m[1];
		$isPrivileged = ($isRole($ctx, 1) || $isRole($ctx, 2));
		$managedClass = $loanManager->getManagedClassForUser($ctx['uid']);
		$isOwnClassLib = ($managedClass && (int) $managedClass['cid'] === $cid);
		if (!$isPrivileged && !$isOwnClassLib) {
			api_error_response(403, 'FORBIDDEN', 'Non autorizzato a prenotare per questa classe.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$body = api_read_json_body();
		$bid = (int) ($body['bid'] ?? $body['book_id'] ?? 0);
		$studentUid = (int) ($body['student_uid'] ?? 0);
		$notes = (string) ($body['notes'] ?? '');
		if ($bid <= 0 || $studentUid <= 0) {
			api_error_response(400, 'INVALID_RESERVATION_DATA', 'I campi bid e student_uid sono obbligatori.', $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		$res = $loanManager->createReservation($bid, $studentUid, $ctx['uid'], $cid, $notes, !$isPrivileged);
		if (empty($res['ok'])) {
			api_error_response(409, 'RESERVATION_FAILED', (string) ($res['message'] ?? 'Prenotazione non riuscita.'), $apiManager, null, $method, $route, $queryString, $ip, $apiStartTime);
		}
		api_json_response(201, ['ok' => true, 'data' => $res], $apiManager, null, $method, $route, $queryString, null, $ip, $apiStartTime);
	}

	return false;
}
