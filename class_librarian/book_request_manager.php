<?php
define('CL_AJAX_ENDPOINT', true);
require_once "_bootstrap.php";
require_once "../lib/ApiManager.php";

verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$actorUid = (int) $user->getUid();
$action = strtolower(trim((string) ($_POST['action'] ?? 'create')));

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

if ($action === 'cancel') {
	$id = (int) ($_POST['id'] ?? 0);
	$result = $apiManager->cancelOwnBookRequest($id, $actorUid, $managedCid);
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

// Consente di inviare la richiesta per conto di un compagno della propria classe (default: sé stesso)
$targetUid = (int) ($_POST['student_uid'] ?? $actorUid);
if ($targetUid <= 0) {
	$targetUid = $actorUid;
}

$targetName = '';
$targetUsername = '';
try {
	$sStmt = $db->prepare("SELECT uid, firstname, lastname, username FROM rb_users WHERE uid = ? AND class = ? LIMIT 1");
	$sStmt->bind_param("ii", $targetUid, $managedCid);
	$sStmt->execute();
	$sRes = $sStmt->get_result();
	$studRow = $sRes ? $sRes->fetch_assoc() : null;
	$sStmt->close();

	if (!$studRow) {
		echo json_encode(['status' => 'ko', 'message' => 'Puoi inviare richieste solo per studenti della tua classe.']);
		exit;
	}
	$targetName = trim((string) ($studRow['firstname'] ?? '') . ' ' . (string) ($studRow['lastname'] ?? ''));
	$targetUsername = trim((string) ($studRow['username'] ?? ''));
} catch (\Throwable $e) {
	echo json_encode(['status' => 'ko', 'message' => 'Errore durante la verifica dello studente.']);
	exit;
}

$requesterName = $managedClassCode !== '' ? ($targetName . ' (' . $managedClassCode . ')') : $targetName;
$requesterEmail = trim((string) ($_POST['requester_email'] ?? ''));
if ($requesterEmail === '' && filter_var($targetUsername, FILTER_VALIDATE_EMAIL)) {
	$requesterEmail = $targetUsername;
}

$notes = trim((string) ($_POST['notes'] ?? ''));
if ($targetUid !== $actorUid) {
	$clName = trim((string) $user->getFullName());
	$prefix = '[Inviata dal bibl. di classe ' . $clName . ']';
	$notes = $notes !== '' ? ($prefix . ' ' . $notes) : $prefix;
}

$result = $apiManager->createBookRequest([
	'title' => $_POST['title'] ?? '',
	'author' => $_POST['author'] ?? '',
	'isbn' => $_POST['isbn'] ?? '',
	'requester_uid' => $targetUid,
	'requester_name' => $requesterName,
	'requester_email' => $requesterEmail,
	'notes' => $notes,
], null);

if (!empty($result['ok'])) {
	echo json_encode([
		'status' => 'ok',
		'message' => 'Richiesta di acquisto registrata per ' . $targetName . '!',
		'data' => $result['data'] ?? null,
	]);
} else {
	echo json_encode([
		'status' => 'ko',
		'message' => $result['message'] ?? 'Errore durante l\'invio della richiesta.',
	]);
}
exit;
