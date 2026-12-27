<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 21/11/18
 * Time: 18.19
 */
require_once "lib/start.php";
require_once "lib/LoanManager.php";
check_session();

$drawer_label = "Welcome";

$user->setRoles();
$roles = $user->getRoles();
if (!is_array($roles)) {
	$roles = $roles ? [$roles] : [];
}
$roles = array_map('intval', $roles);

$loanManager = new \elibrary\LoanManager($db);
$managedClass = $loanManager->getManagedClassForUser((int) $user->getUid());

$areaCards = [];

if (in_array(User::$ADMIN, $roles, true)) {
	$areaCards[] = [
		'link' => 'admin/index.php',
		'color' => '7b1fa2',
		'bg' => 'f3e5f5',
		'label' => t('welcome.area.admin'),
		'desc' => t('welcome.area.admin_desc'),
		'icon' => 'admin_panel_settings',
	];
}

if (in_array(User::$LIBRARIAN, $roles, true)) {
	$areaCards[] = [
		'link' => 'librarian/index.php',
		'color' => '1565c0',
		'bg' => 'e3f2fd',
		'label' => t('welcome.area.librarian'),
		'desc' => t('welcome.area.librarian_desc'),
		'icon' => 'local_library',
	];
}

if ($managedClass) {
	$managedCode = trim((string) ($managedClass['year'] ?? '') . (string) ($managedClass['section'] ?? ''));
	$areaCards[] = [
		'link' => 'class_librarian/index.php',
		'color' => '00796b',
		'bg' => 'e0f2f1',
		'label' => t('welcome.area.class_librarian') . ($managedCode !== '' ? (' (' . $managedCode . ')') : ''),
		'desc' => t('welcome.area.class_librarian_desc'),
		'icon' => 'groups',
	];
}

if (in_array(User::$STUDENT, $roles, true) || count($areaCards) === 0) {
	$areaCards[] = [
		'link' => 'student/index.php',
		'color' => '00796b',
		'bg' => 'e0f2f1',
		'label' => t('welcome.area.student'),
		'desc' => t('welcome.area.student_desc'),
		'icon' => 'menu_book',
	];
}

include "welcome.html.php";