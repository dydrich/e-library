<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 27/05/18
 * Time: 17.58
 */

require_once './lib/start.php';
require_once './lib/RBUtilities.php';
require_once './lib/AccountManager.php';
require_once './lib/User.php';

if (isset($_REQUEST['action']) && $_REQUEST['action'] === 'reactivate') {
	$_SESSION['activation_message'] = 'activation_code_sent';
	$uid = (int) ($_SESSION['user_act'] ?? 0);
	$stmt = $db->prepare("SELECT username FROM rb_users WHERE uid = ? LIMIT 1");
	$stmt->bind_param("i", $uid);
	$stmt->execute();
	$resUser = $stmt->get_result();
	$rowUser = $resUser ? $resUser->fetch_assoc() : null;
	$stmt->close();

	if ($rowUser) {
		$user = new User($uid, '', '', $rowUser['username'], '', [User::$STUDENT], new MySQLDataLoader($db));
		$user->sendActivationEmail();
	}
	header("Location: " . ROOT_SITE . "/activation_page.php");
	exit;
}

$token = isset($_REQUEST['token']) ? trim((string) $_REQUEST['token']) : '';
$uid = isset($_REQUEST['chk']) ? (int) $_REQUEST['chk'] : 0;

$stmt = $db->prepare("SELECT active, code_expire_time FROM rb_users WHERE activation_code = ? AND uid = ? LIMIT 1");
$stmt->bind_param("si", $token, $uid);
$stmt->execute();
$res = $stmt->get_result();
$expire_date = $res ? $res->fetch_assoc() : null;
$stmt->close();

if ($expire_date) {
	if ($expire_date['active'] == 1) {
		$_SESSION['activation_message'] = 'account_already_activated';
		$_SESSION['user_act'] = $uid;
	}
	else if ($expire_date['code_expire_time'] < date("Y-m-d H:i:s")) {
		$_SESSION['user_act'] = $uid;
		$_SESSION['activation_message'] = 'code_expired';
	}
	else {
		$upd = $db->prepare("UPDATE rb_users SET active = 1 WHERE uid = ?");
		$upd->bind_param("i", $uid);
		$upd->execute();
		$upd->close();
		$_SESSION['user_act'] = $uid;
		$_SESSION['activation_message'] = 'account_activated';
	}
}
else {
	$_SESSION['user_act'] = $uid;
	$_SESSION['activation_message'] = 'code_expired';
}

header("Location: " . ROOT_SITE . "/activation_page.php");
exit;