<?php
require_once "../lib/start.php";
require_once "../lib/User.php";

check_session(MAIN_WINDOW);

$user->setRoles();
$user->setCurrentRole(User::$TEACHER);
check_role($user, [User::$TEACHER, User::$ADMIN], MAIN_WINDOW);

$teacherUid = (int) $user->getUid();
$_SESSION['area'] = 'teacher';
