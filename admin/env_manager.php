<?php

require_once "../lib/start.php";

check_session(AJAX_CALL);
check_role($user, User::$ADMIN, AJAX_CALL);
verify_csrf_token(AJAX_CALL);

$field = trim((string) ($_REQUEST['id'] ?? ''));
$value = (string) ($_REQUEST['value'] ?? '');

$stmt = $db->prepare("UPDATE rb_settings SET value = ? WHERE var = ?");
$stmt->bind_param("ss", $value, $field);
$stmt->execute();
$stmt->close();

$_SESSION['__config__'][$field] = $value;

require_once "../lib/load_env.php";

header("Content-type: text/plain; charset=utf-8");
print $value;
exit;
