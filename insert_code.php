<?php

require_once "lib/start.php";
require_once "lib/load_env.php";
require_once "lib/Mobile_Detect.php";
require_once "lib/RBUtilities.php";

if (isset($_SESSION['__user__'])) {
	header("Location: welcome.php");
	exit;
}

if (defined('APP_DEBUG') && APP_DEBUG) {
	ini_set('display_errors', '1');
}

$drawer_label = "Conferma la richiesta";
$detect = new Mobile_Detect;

$sid = isset($_REQUEST['sid']) ? (int) $_REQUEST['sid'] : 0;
$student = null;
if ($sid > 0) {
	$rb = RBUtilities::getInstance($db);
	$student = $rb->loadUserFromUid($sid);
}

include "insert_code.html.php";