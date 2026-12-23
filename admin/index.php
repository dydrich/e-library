<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 09/10/17
 * Time: 21.37
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$ADMIN);
check_role($user, User::$ADMIN);

$_SESSION['area'] = 'admin';
$drawer_label = "Dashboard";

$stats = [
	'active_users' => 0,
	'inactive_users' => 0,
	'classes' => 0,
	'venues' => 0,
	'rooms' => 0,
	'bookcases' => 0,
	'books' => 0,
	'categories' => 0,
	'current_year' => 'Non impostato',
];

$safeScalar = function ($sql, $default = 0) use ($db) {
	try {
		$val = $db->executeCount($sql);
		return ($val !== null && $val !== '') ? $val : $default;
	} catch (Throwable $ex) {
		return $default;
	}
};

$stats['active_users'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_users WHERE active = 1 AND uid != 1", 0);
$stats['inactive_users'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_users WHERE active = 0 AND uid != 1", 0);
$stats['classes'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_classes", 0);
$stats['venues'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_venues", 0);
$stats['rooms'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_rooms", 0);
$stats['bookcases'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_bookcases", 0);
$stats['books'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_books", 0);
$stats['categories'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_categories", 0);
$stats['current_year'] = (string) $safeScalar("SELECT description FROM rb_years WHERE current_year = 1 LIMIT 1", 'Non impostato');

include "index.html.php";