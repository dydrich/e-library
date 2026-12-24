<?php
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";

check_session(MAIN_WINDOW);

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$studentUid = (int) $user->getUid();
$studentClassCode = '';
$loanConfig = $loanManager->getConfig();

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
		$studentClassCode = trim((string) ($clsRow['year'] ?? '') . (string) ($clsRow['section'] ?? ''));
	}
	$clsStmt->close();
} catch (Throwable $ex) {

}

$_SESSION['area'] = 'student';
$user->setCurrentRole(User::$STUDENT);
