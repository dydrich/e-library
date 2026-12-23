<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 19/10/17
 * Time: 6.48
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

$drawer_label = "Home";
$detect = new Mobile_Detect;

include "index-html.php";