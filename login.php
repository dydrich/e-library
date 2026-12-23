<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 08/10/17
 * Time: 16.48
 */

require_once "lib/start.php";

if (isset($_SESSION['__user__']) && isset($user) && $user instanceof User) {
	$area = $_REQUEST['area'] ?? '';
	if ($area === 'admin') {
		if (in_array(User::$ADMIN, (array) $user->getRoles())) {
			header("Location: admin/index.php");
			exit;
		}
		header("Location: " . ROOT_SITE . "/share/no_perms.php");
		exit;
	}
	else if ($area === 'librarian' || $area === 'private') {
		if (in_array(User::$LIBRARIAN, (array) $user->getRoles())) {
			header("Location: librarian/index.php");
			exit;
		}
		header("Location: " . ROOT_SITE . "/share/no_perms.php");
		exit;
	}
}

include "login.html.php";