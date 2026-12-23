<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 30/12/13
 * Time: 18.52
 */

require_once './lib/start.php';
require_once './lib/RBUtilities.php';
require_once './lib/AccountManager.php';

if(!isset($_SESSION['__config__'])){
	include_once "lib/load_env.php";
}

$raw_token = isset($_GET['token']) ? trim((string) $_GET['token']) : '';
$today = date("Y-m-d H:i:s");
$due = false;
$token = null;
$uid = 0;

if ($raw_token !== '') {
	$stmt = $db->prepare("SELECT token_due_date, user FROM rb_password_recovery WHERE token = ? LIMIT 1");
	$stmt->bind_param("s", $raw_token);
	$stmt->execute();
	$res_token = $stmt->get_result();
	$row = $res_token ? $res_token->fetch_assoc() : null;
	$stmt->close();

	if (!$row || $row['token_due_date'] < $today) {
		$due = true;
		$token = null;
		$area = 0;
		$uid = 0;
	}
	else {
		$token = $row;
		$uid = (int) $row['user'];
	}
}
else {
	$due = true;
}

include "change_password.html.php";

