<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 09/10/17
 * Time: 21.37
 */
require_once "../lib/start.php";
require_once "../lib/LoanManager.php";

if (defined('APP_DEBUG') && APP_DEBUG) {
	ini_set("display_errors", "1");
}

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';
$drawer_label = "Dashboard";

$loanManager = new \elibrary\LoanManager($db);
$loanManager->ensureSchema();
$loanManager->expireStaleReservations();

$stats = [
	'books' => 0,
	'categories' => 0,
	'classes' => 0,
	'students' => 0,
	'venues' => 0,
	'rooms' => 0,
	'bookcases' => 0,
	'reserved_loans' => 0,
	'active_loans' => 0,
	'overdue_loans' => 0,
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

$stats['books'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_books", 0);
$stats['categories'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_categories", 0);
$stats['classes'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_classes WHERE active = 1", 0);
$stats['students'] = (int) $safeScalar("
	SELECT COUNT(DISTINCT u.uid)
	FROM rb_users u
	INNER JOIN rb_user_roles ur ON u.uid = ur.uid
	WHERE ur.rid = 3 AND u.active = 1
", 0);
$stats['venues'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_venues", 0);
$stats['rooms'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_rooms", 0);
$stats['bookcases'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_bookcases", 0);
$stats['reserved_loans'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_loans WHERE status = 'reserved'", 0);
$stats['active_loans'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_loans WHERE status = 'active'", 0);
$stats['overdue_loans'] = (int) $safeScalar("SELECT COUNT(*) FROM rb_loans WHERE status = 'active' AND due_date IS NOT NULL AND due_date < NOW()", 0);
$stats['current_year'] = (string) $safeScalar("SELECT year FROM rb_years WHERE current_year = 1 LIMIT 1", 'Non impostato');

$recentBooks = [];
try {
	$resRecent = $db->executeQuery("
		SELECT bid, title, author, publisher, inventory, COALESCE(cover, 'blankbook_th.jpg') AS cover
		FROM rb_books
		ORDER BY bid DESC
		LIMIT 5
	");
	if ($resRecent) {
		while ($row = $resRecent->fetch_assoc()) {
			$recentBooks[] = $row;
		}
	}
} catch (Throwable $ex) {

}

$covers_home = "../images/covers/";

include "index.html.php";