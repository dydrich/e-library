<?php
/**
 * Created by VSCode.
 * User: riccardo
 * Date: 08/10/23
 * Time: 11:20
 */

require_once "lib/start.php";
require_once "lib/load_env.php";
require_once "lib/Mobile_Detect.php";

if (isset($_SESSION['__user__'])) {
	header("Location: welcome.php");
	exit;
}

if (defined('APP_DEBUG') && APP_DEBUG) {
	ini_set('display_errors', '1');
}

$drawer_label = "Conferma la richiesta";
$detect = new Mobile_Detect;

$student = isset($_GET['sid']) ? (int) $_GET['sid'] : 0;
$_user = null;
$_class = null;

if ($student > 0) {
	$stmt = $db->prepare("SELECT uid, firstname, lastname, username, class, active FROM rb_users WHERE uid = ? LIMIT 1");
	$stmt->bind_param("i", $student);
	$stmt->execute();
	$res = $stmt->get_result();
	$_user = $res ? $res->fetch_assoc() : null;
	$stmt->close();

	if ($_user && !empty($_user['class'])) {
		$cid = (int) $_user['class'];
		$cstmt = $db->prepare("SELECT cid, year, section FROM rb_classes WHERE cid = ? LIMIT 1");
		$cstmt->bind_param("i", $cid);
		$cstmt->execute();
		$cres = $cstmt->get_result();
		$_class = $cres ? $cres->fetch_assoc() : null;
		$cstmt->close();
	}
}

include "confirm_request.html.php";