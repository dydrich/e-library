<?php

require_once "../lib/start.php";
require_once "../lib/AccountManager.php";

check_session(AJAX_CALL);
check_role($user, User::$ADMIN, AJAX_CALL);
verify_csrf_token(AJAX_CALL);

header("Content-type: application/json");
$response = array("status" => "ok", "message" => "Operazione completata");

$f = basename((string) ($_POST['file'] ?? ''));
$baseDir = realpath(dirname(__DIR__) . "/upload");
$targetPath = ($baseDir !== false && $f !== '' && $f !== '.' && $f !== '..') ? realpath($baseDir . DIRECTORY_SEPARATOR . $f) : false;
if ($targetPath === false || $baseDir === false || strpos($targetPath, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($targetPath)) {
	http_response_code(400);
	$response['status'] = "ko";
	$response['message'] = "File di importazione non valido";
	echo json_encode($response);
	exit;
}
$rows = file($targetPath);
$ok = $ko = $tot = 0;
$tot = count($rows);
$errs = "";
/* log */
$log_path = "accounts".date("YmdHis").".txt";
$log = fopen($baseDir . DIRECTORY_SEPARATOR . $log_path, "w");
$selClassStmt = $db->prepare("SELECT cid FROM rb_classes WHERE year = ? AND section = ? LIMIT 1");
$insUserStmt = $db->prepare("INSERT INTO rb_users (username, password, lastname, firstname, registration_date, class, active, email) VALUES (?, ?, ?, ?, NOW(), ?, 0, ?)");
$insRoleStmt = $db->prepare("INSERT INTO rb_user_roles (uid, rid) VALUES (?, 3)");

foreach ($rows as $row) {
	$row = trim($row);
	if ($row === '') {
		continue;
	}
	$parts = explode(",", $row);
	if (count($parts) < 4) {
		$ko++;
		continue;
	}
	$cognome = trim($parts[0]);
	$nome = trim($parts[1]);
	$cod_classe = trim($parts[2]);
	$email = trim($parts[3]);

	$yearNum = (int) substr($cod_classe, 0, 1);
	$sectionChar = substr($cod_classe, 1, 1);
	$selClassStmt->bind_param("is", $yearNum, $sectionChar);
	$selClassStmt->execute();
	$resClass = $selClassStmt->get_result();
	$classRow = $resClass ? $resClass->fetch_assoc() : null;
	$id_classe = $classRow ? (int) $classRow['cid'] : 0;

	$pwd = AccountManager::generatePassword();
	$pwdHash = $pwd['e'];

	try {
		$insUserStmt->bind_param("ssssis", $email, $pwdHash, $cognome, $nome, $id_classe, $email);
		$insUserStmt->execute();
		$uid = (int) $insUserStmt->insert_id;

		$insRoleStmt->bind_param("i", $uid);
		$insRoleStmt->execute();

		fwrite($log, "{$cognome} {$nome} (".substr($cod_classe, 0, 2)."): {$email}:{$pwd['c']}\n");
		$ok++;
	} catch (MySQLException $ex) {
		$ko++;
		fwrite($log, "Failure ({$email}): ".$ex->getMessage()."\n");
		$response['status'] = "kosql";
		$response['message'] = "Operazione non completata a causa di un errore";
		if (APP_DEBUG) {
			$response['dbg_message'] = $ex->getMessage();
		}
	}
}
$selClassStmt->close();
$insUserStmt->close();
$insRoleStmt->close();
fclose($log);
unlink($targetPath);

$response['ok'] = $ok;
$response['tot'] = $tot;
$response['ko'] = $ko;
$response['log_path'] = $log_path;

echo json_encode($response);
exit;
