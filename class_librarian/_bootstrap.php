<?php
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";

$isAjaxCall = defined('CL_AJAX_ENDPOINT') && CL_AJAX_ENDPOINT === true;
check_session($isAjaxCall ? AJAX_CALL : MAIN_WINDOW);

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$managedClass = $loanManager->getManagedClassForUser((int) $user->getUid());
if (!$managedClass) {
	if ($isAjaxCall) {
		header("Content-type: application/json");
		http_response_code(403);
		echo json_encode(['status' => 'ko', 'message' => 'Accesso riservato al bibliotecario di classe incaricato.']);
		exit;
	}
	header("Location: " . ROOT_SITE . "/share/no_perms.php");
	exit;
}

$managedCid = (int) $managedClass['cid'];
$managedClassCode = trim((string) ($managedClass['year'] ?? '') . (string) ($managedClass['section'] ?? ''));
$loanConfig = $loanManager->getConfig();

$_SESSION['area'] = 'class_librarian';
$user->setCurrentRole(User::$STUDENT);
