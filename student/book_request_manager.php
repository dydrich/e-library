<?php
require_once "../lib/start.php";
require_once "../lib/ApiManager.php";

check_session(AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$studentUid = (int) $user->getUid();
$action = strtolower(trim((string) ($_POST['action'] ?? 'create')));

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

if ($action === 'cancel') {
	$id = (int) ($_POST['id'] ?? 0);
	$result = $apiManager->cancelOwnBookRequest($id, $studentUid, 0);
	echo json_encode([
		'status' => $result['status'] ?? ($result['ok'] ? 'ok' : 'ko'),
		'message' => $result['message'] ?? '',
	]);
	exit;
}

if ($action !== 'create') {
	echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
	exit;
}

// Ricava nome e classe dello studente dal DB/utente in sessione
$classCode = '';
try {
	$clsStmt = $db->prepare("
		SELECT c.year, c.section
		FROM rb_users u
		LEFT JOIN rb_classes c ON c.cid = u.class
		WHERE u.uid = ?
		LIMIT 1
	");
	$clsStmt->bind_param("i", $studentUid);
	$clsStmt->execute();
	$clsRes = $clsStmt->get_result();
	if ($clsRes && ($clsRow = $clsRes->fetch_assoc())) {
		$classCode = trim((string) ($clsRow['year'] ?? '') . (string) ($clsRow['section'] ?? ''));
	}
	$clsStmt->close();
} catch (\Throwable $e) {
}

$fullName = trim((string) $user->getFullName());
$requesterName = $classCode !== '' ? ($fullName . ' (' . $classCode . ')') : $fullName;
$username = trim((string) $user->getUsername());
$requesterEmail = trim((string) ($_POST['requester_email'] ?? ''));
if ($requesterEmail === '' && filter_var($username, FILTER_VALIDATE_EMAIL)) {
	$requesterEmail = $username;
}

$result = $apiManager->createBookRequest([
	'title' => $_POST['title'] ?? '',
	'author' => $_POST['author'] ?? '',
	'isbn' => $_POST['isbn'] ?? '',
	'requester_uid' => $studentUid,
	'requester_name' => $requesterName,
	'requester_email' => $requesterEmail,
	'notes' => $_POST['notes'] ?? '',
], null);

if (!empty($result['ok'])) {
	echo json_encode([
		'status' => 'ok',
		'message' => 'Suggerimento inviato! Il docente bibliotecario valuterà la tua richiesta.',
		'data' => $result['data'] ?? null,
	]);
} else {
	echo json_encode([
		'status' => 'ko',
		'message' => $result['message'] ?? 'Errore durante l\'invio della richiesta.',
	]);
}
exit;
