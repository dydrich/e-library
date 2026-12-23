<?php
/**
 * Created by VSCode.
 * User: riccardo
 * Date: 08/08/23
 * Time: 11.58
 */
require_once "../lib/start.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$cid = isset($_GET['cid']) ? (int) $_GET['cid'] : 0;
$res = null;
$drawer_label = "Nuova categoria";

if ($cid > 0) {
	$stmt = $db->prepare("SELECT cid, category, code FROM rb_categories WHERE cid = ? LIMIT 1");
	$stmt->bind_param("i", $cid);
	$stmt->execute();
	$r = $stmt->get_result();
	$res = $r ? $r->fetch_assoc() : null;
	$stmt->close();

	if ($res) {
		$drawer_label = "Modifica categoria";
	} else {
		$cid = 0;
	}
}

include "category.html.php";