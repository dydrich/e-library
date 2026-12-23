<?php

require_once __DIR__ . '/env_loader.php';

$db_host = env_value('DB_HOST', 'localhost');
$db_user = env_value('DB_USER', '');
$db_pass = env_value('DB_PASS', '');
$db_name = env_value('DB_NAME', '');
$db_port = (int) env_value('DB_PORT', 3306);

$db = new MySQLConnection($db_host, $db_user, $db_pass, $db_name, $db_port);
$db->set_charset("utf8mb4");