<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 18/10/17
 * Time: 17.48
 */
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";
require_once "../lib/ReviewManager.php";
require_once "../lib/TwoFactorManager.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
(new \elibrary\ReviewManager($db))->ensureSchema();
(new \elibrary\TwoFactorManager($db))->ensureSchema();

$settings = [];
try {
	$res_env = $db->executeQuery("SELECT id, var, value, readonly FROM rb_settings ORDER BY var ASC");
	if ($res_env) {
		while ($row = $res_env->fetch_assoc()) {
			$settings[] = $row;
		}
	}
} catch (MySQLException $ex) {

}

$drawer_label = "Variabili d'ambiente";

include_once "settings.html.php";