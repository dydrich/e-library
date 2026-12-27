<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 13/10/17
 * Time: 21.39
 */

define("IT_DATE_STYLE", 1);
define("SQL_DATE_STYLE", 2);
define("US_DATE_STYLE", 3);

define("ACTION_INSERT", 1);
define("ACTION_DELETE", 2);
define("ACTION_UPDATE", 3);
define("ACTION_RESTORE", 4);
define("ACTION_DEACTIVATE", 5);
define("ACTION_SET_DEFAULT", 6);
define("ACTION_DESTROY", 7); // permanently delete from db
define("ACTION_UNLOAD_FILE", 8);
define("ACTION_GET_BOOK_CODE", 9);

/*
 * tipologie di finestra per check_session
 *
 */
define("MAIN_WINDOW", 1);
define("POPUP_WINDOW", 2);
define("FAKE_WINDOW", 3);
define("AJAX_CALL", 4);

/*
 * ordini di scuola
 */
define("MIDDLE_SCHOOL", 1);
define("PRIMARY_SCHOOL", 2);
define("FIRST_SCHOOL", 3);

/*
 * paginazione
 */
define("PREVIOUS", -1);
define("NEXT", 1);
define("INDEX_OUT_OF_BOUND", 0);

require_once __DIR__ . '/env_loader.php';

define("ROOT_SITE", rtrim(env_value("ROOT_SITE", "https://e-library.rbachis.net"), "/"));
define("APP_DEBUG", filter_var(env_value("APP_DEBUG", "false"), FILTER_VALIDATE_BOOLEAN));

define("API_ENABLED", filter_var(env_value("API_ENABLED", "true"), FILTER_VALIDATE_BOOLEAN));
define("API_PUBLIC_CATALOG", filter_var(env_value("API_PUBLIC_CATALOG", "false"), FILTER_VALIDATE_BOOLEAN));
define("API_DEFAULT_RATE_LIMIT", max(1, (int) env_value("API_DEFAULT_RATE_LIMIT", 60)));
define("API_LOG_RETENTION_DAYS", max(1, (int) env_value("API_LOG_RETENTION_DAYS", 90)));

define("MAIL_ENABLED", filter_var(env_value("MAIL_ENABLED", "false"), FILTER_VALIDATE_BOOLEAN));
define("MAIL_FROM", trim((string) env_value("MAIL_FROM", "noreply@e-library.rbachis.net")));
define("MAIL_FROM_NAME", trim((string) env_value("MAIL_FROM_NAME", "e-Library Biblioteca Scolastica")));
define("MAIL_DUE_SOON_DAYS", max(1, (int) env_value("MAIL_DUE_SOON_DAYS", 3)));

/*
 * Lingua predefinita del sito (issue #6 "default language").
 * Codici supportati da lib/I18n.php: 'it' (default) e 'en'.
 * Un codice sconosciuto ricade su 'it'.
 */
define("SITE_LANGUAGE", strtolower(trim((string) env_value("SITE_LANGUAGE", "it"))));

/**
 * Archive

define("INSERT_ROOM", 1);
define("DELETE_ROOM", 2);
define("INSERT_BOOKCASE", 3);
define("DELETE_BOOKCASE", 4);
 */