<?php

require_once "../lib/start.php";

check_session(AJAX_CALL);
check_role($user, User::$ADMIN, AJAX_CALL);
verify_csrf_token(AJAX_CALL);

$response = array("status" => "ok");
header("Content-type: application/json");

if (($_POST['action'] ?? null) == ACTION_DELETE) {
	// quick delete confined to ../upload
	$f = basename((string) ($_POST['file'] ?? ''));
	$baseDir = realpath(dirname(__DIR__) . "/upload");
	$targetPath = ($baseDir !== false && $f !== '' && $f !== '.' && $f !== '..') ? realpath($baseDir . DIRECTORY_SEPARATOR . $f) : false;
	if ($targetPath !== false && $baseDir !== false && strpos($targetPath, $baseDir . DIRECTORY_SEPARATOR) === 0 && is_file($targetPath)) {
		unlink($targetPath);
		$response['message'] = "Il file è stato cancellato";
	} else {
		$response['status'] = "ko";
		$response['message'] = "File non trovato";
	}
	echo json_encode($response);
	exit;
}

echo json_encode($response);
exit;
