<?php

require_once "User.php";
require_once "functions.lib.php";
require_once "database.lib.php";
require_once "define.php";
require_once "MySQLException.php";
require_once "data_source.php";
require_once "RBUtilities.php";
require_once "I18n.php";

session_start();

require_once "csrf.php";
csrf_token();

require_once 'conn.php';
require_once __DIR__ . '/load_env.php';

/*
 * Internationalizzazione (issue #5, #6, #7).
 * La lingua attiva è risolta in ordine: ?lang= (parametro esplicito),
 * SITE_LANGUAGE (.env), fallback 'it'. Persistita in sessione per le
 * pagine successive.
 */
$i18nLang = I18n::normalizeLanguage($_GET['lang'] ?? SITE_LANGUAGE);
if (isset($_SESSION['__lang__']) && $_SESSION['__lang__'] !== $i18nLang && !isset($_GET['lang'])) {
	$i18nLang = I18n::normalizeLanguage($_SESSION['__lang__']);
}
$_SESSION['__lang__'] = $i18nLang;
I18n::setInstance(new I18n($i18nLang));

$page = $_SERVER['SCRIPT_FILENAME'];
$ip = $_SERVER['REMOTE_ADDR'];
$uid = 0;
$role = 0;
$uri = $_SERVER['SCRIPT_NAME'];
if(isset($_SESSION['__user__'])){
	$rb = RBUtilities::getInstance(new MySQLDataLoader($db));
	$user = $rb->loadUserFromUid($_SESSION['__user__']);
}

//$ins = "INSERT INTO rb_visits (access_ts, ip_address, page, uid, uri) VALUES (NOW(), '{$ip}', '{$page}', {$uid}, '{$uri}')";
//$r_ins = $db->executeUpdate($ins);

ini_set("default_charset", "utf-8");

/*
 * default theme
 */
//$id_theme = $db->executeCount("SELECT value FROM rb_settings WHERE var = 'theme'");
//$_SESSION['default_theme'] = $db->executeCount("SELECT directory FROM rb_themes WHERE id_tema = {$id_theme}");

date_default_timezone_set("Europe/Rome");
