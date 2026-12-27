<?php
require_once "../lib/start.php";
require_once "../lib/User.php";
require_once "../lib/ApiManager.php";

check_session(AJAX_CALL);
$user->setRoles();
$user->setCurrentRole(User::$TEACHER);
check_role($user, [User::$TEACHER, User::$ADMIN], AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");

$teacherUid = (int) $user->getUid();
$action = strtolower(trim((string) ($_POST['action'] ?? 'create')));

$apiManager = new \elibrary\ApiManager($db);
$apiManager->ensureSchema();

if ($action === 'cancel') {
	$id = (int) ($_POST['id'] ?? 0);
	$result = $apiManager->cancelOwnBookRequest($id, $teacherUid, 0);
	echo json_encode([
		'status' => $result['status'] ?? (!empty($result['ok']) ? 'ok' : 'ko'),
		'message' => $result['message'] ?? '',
	]);
	exit;
}

if ($action !== 'create') {
	echo json_encode(['status' => 'ko', 'message' => 'Azione non valida.']);
	exit;
}

$fullName = trim((string) $user->getFullName());
$requesterName = $fullName !== '' ? ($fullName . ' (Docente)') : 'Docente';
$username = trim((string) $user->getUsername());
$requesterEmail = trim((string) ($_POST['requester_email'] ?? ''));
if ($requesterEmail === '' && filter_var($username, FILTER_VALIDATE_EMAIL)) {
	$requesterEmail = $username;
}

$result = $apiManager->createBookRequest([
	'title' => $_POST['title'] ?? '',
	'author' => $_POST['author'] ?? '',
	'isbn' => $_POST['isbn'] ?? '',
	'requester_uid' => $teacherUid,
	'requester_name' => $requesterName,
	'requester_email' => $requesterEmail,
	'notes' => $_POST['notes'] ?? '',
], null);

if (!empty($result['ok'])) {
	echo json_encode([
		'status' => 'ok',
		'message' => 'Richiesta di acquisto inviata al bibliotecario.',
		'data' => $result['data'] ?? null,
	]);
} else {
	echo json_encode([
		'status' => 'ko',
		'message' => $result['message'] ?? "Errore durante l'invio della richiesta.",
	]);
}
exit;
