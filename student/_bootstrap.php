<?php
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";

check_session(MAIN_WINDOW);

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$studentUid = (int) $user->getUid();
$studentCid = 0;
$studentYear = 0;
$studentClassCode = '';
$loanConfig = $loanManager->getConfig();
$canSelfReserve = !empty($loanConfig['student_can_reserve']);

try {
	$clsStmt = $db->prepare("
		SELECT u.class AS cid, c.year, c.section
		FROM rb_users u
		LEFT JOIN rb_classes c ON c.cid = u.class
		WHERE u.uid = ?
		LIMIT 1
	");
	$clsStmt->bind_param("i", $studentUid);
	$clsStmt->execute();
	$clsRes = $clsStmt->get_result();
	if ($clsRes && ($clsRow = $clsRes->fetch_assoc())) {
		$studentCid = (int) ($clsRow['cid'] ?? 0);
		$studentYear = (int) ($clsRow['year'] ?? 0);
		$studentClassCode = trim((string) ($clsRow['year'] ?? '') . (string) ($clsRow['section'] ?? ''));
	}
	$clsStmt->close();
} catch (Throwable $ex) {

}

$_SESSION['area'] = 'student';
$user->setCurrentRole(User::$STUDENT);
