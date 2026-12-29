-- e-Library — Complete Base Schema (fresh installation)
-- Includes all core tables plus incremental migrations 001..008.
-- Safe to run on an empty database (idempotent CREATE TABLE IF NOT EXISTS).

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ---------------------------------------------------------------------------
-- 1. System configuration, roles, themes and school years
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rb_years` (
  `_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `year` VARCHAR(32) NOT NULL,
  `current_year` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_roles` (
  `rid` INT UNSIGNED NOT NULL,
  `role` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`rid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_themes` (
  `id_tema` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(64) NOT NULL,
  `directory` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`id_tema`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `var` VARCHAR(64) NOT NULL,
  `value` VARCHAR(255) NOT NULL,
  `readonly` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_var` (`var`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- 2. Locations (venues, rooms, bookcases)
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rb_venues` (
  `vid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(16) NULL DEFAULT NULL,
  `address` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`vid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_rooms` (
  `rid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vid` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `code` VARCHAR(16) NULL DEFAULT NULL,
  PRIMARY KEY (`rid`),
  KEY `idx_rooms_vid` (`vid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_bookcases` (
  `bid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room` INT UNSIGNED NOT NULL,
  `code` VARCHAR(16) NULL DEFAULT NULL,
  `description` VARCHAR(120) NULL DEFAULT NULL,
  `shelves` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`bid`),
  KEY `idx_bookcases_room` (`room`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- 3. School classes and users
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rb_classes` (
  `cid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `year` TINYINT UNSIGNED NOT NULL,
  `section` VARCHAR(8) NOT NULL,
  `start` INT UNSIGNED NULL DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `charged` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`cid`),
  KEY `idx_classes_active_year_section` (`active`, `year`, `section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_users` (
  `uid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(160) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `firstname` VARCHAR(100) NOT NULL DEFAULT '',
  `lastname` VARCHAR(100) NOT NULL DEFAULT '',
  `email` VARCHAR(160) NULL DEFAULT NULL,
  `class` INT UNSIGNED NULL DEFAULT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 0,
  `registration_date` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  `last_access` DATETIME NULL DEFAULT NULL,
  `activation_code` VARCHAR(64) NULL DEFAULT NULL,
  `activation_expires` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`uid`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_class` (`class`),
  KEY `idx_users_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_user_roles` (
  `uid` INT UNSIGNED NOT NULL,
  `rid` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`uid`, `rid`),
  KEY `idx_user_roles_rid` (`rid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_password_recovery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uid` INT UNSIGNED NOT NULL,
  `token` VARCHAR(128) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pwd_rec_token` (`token`),
  KEY `idx_pwd_rec_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- 4. Catalog: categories, books (with metadata + work_id), tags
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rb_categories` (
  `cid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(120) NOT NULL,
  `code` VARCHAR(16) NULL DEFAULT NULL,
  PRIMARY KEY (`cid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_books` (
  `bid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `work_id` INT UNSIGNED NULL DEFAULT NULL,
  `author` VARCHAR(255) NOT NULL DEFAULT '',
  `title` VARCHAR(255) NOT NULL,
  `publisher` VARCHAR(160) NOT NULL DEFAULT '',
  `pages` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `publication_year` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `language` VARCHAR(16) NULL DEFAULT NULL,
  `synopsis` TEXT NULL DEFAULT NULL,
  `book_condition` VARCHAR(20) NOT NULL DEFAULT 'good',
  `school_complex` INT UNSIGNED NOT NULL DEFAULT 0,
  `room` INT UNSIGNED NOT NULL DEFAULT 0,
  `bookcase` INT UNSIGNED NOT NULL DEFAULT 0,
  `shelf` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `inventory` VARCHAR(32) NOT NULL DEFAULT '',
  `isbn` VARCHAR(32) NULL DEFAULT NULL,
  `cover` VARCHAR(255) NOT NULL DEFAULT 'blankbook_th.jpg',
  PRIMARY KEY (`bid`),
  KEY `idx_books_inventory` (`inventory`),
  KEY `idx_books_isbn` (`isbn`),
  KEY `idx_books_work_id` (`work_id`),
  KEY `idx_books_title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_categories_book` (
  `cid` INT UNSIGNED NOT NULL,
  `bid` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`cid`, `bid`),
  KEY `idx_catbook_bid` (`bid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_tags` (
  `tid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `slug` VARCHAR(60) NOT NULL,
  `color` VARCHAR(7) NOT NULL DEFAULT '#5e35b1',
  PRIMARY KEY (`tid`),
  UNIQUE KEY `uq_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_books_tags` (
  `bid` INT UNSIGNED NOT NULL,
  `tid` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`bid`, `tid`),
  KEY `idx_book_tags_tid` (`tid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- 5. Loans, hold queue and notifications
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rb_loans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bid` INT UNSIGNED NOT NULL,
  `student_uid` INT UNSIGNED NOT NULL,
  `requested_by_uid` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NULL DEFAULT NULL,
  `status` ENUM('reserved', 'active', 'returned', 'cancelled', 'expired') NOT NULL DEFAULT 'reserved',
  `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NULL DEFAULT NULL,
  `loaned_at` DATETIME NULL DEFAULT NULL,
  `due_date` DATETIME NULL DEFAULT NULL,
  `returned_at` DATETIME NULL DEFAULT NULL,
  `renewals_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `handled_by_uid` INT UNSIGNED NULL DEFAULT NULL,
  `notes` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_loans_bid_status` (`bid`, `status`),
  KEY `idx_loans_student_status` (`student_uid`, `status`),
  KEY `idx_loans_class_status` (`class_id`, `status`),
  KEY `idx_loans_status_due` (`status`, `due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_holds` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bid` INT UNSIGNED NOT NULL,
  `student_uid` INT UNSIGNED NOT NULL,
  `requested_by_uid` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NULL DEFAULT NULL,
  `status` ENUM('waiting', 'promoted', 'cancelled', 'expired') NOT NULL DEFAULT 'waiting',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `promoted_at` DATETIME NULL DEFAULT NULL,
  `promoted_loan_id` INT UNSIGNED NULL DEFAULT NULL,
  `notes` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_holds_bid_status_created` (`bid`, `status`, `created_at`),
  KEY `idx_holds_student_status` (`student_uid`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(40) NOT NULL,
  `loan_id` INT UNSIGNED NULL DEFAULT NULL,
  `recipient_uid` INT UNSIGNED NOT NULL,
  `recipient_email` VARCHAR(160) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'skipped',
  `error_message` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sent_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_notif_type_loan_user` (`type`, `loan_id`, `recipient_uid`),
  KEY `idx_notif_status_date` (`status`, `created_at`),
  KEY `idx_notif_recipient` (`recipient_uid`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bid` INT UNSIGNED NOT NULL,
  `student_uid` INT UNSIGNED NOT NULL,
  `is_teacher` TINYINT(1) NOT NULL DEFAULT 0,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `moderated_by_uid` INT UNSIGNED NULL DEFAULT NULL,
  `moderated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reviews_book_student` (`bid`, `student_uid`),
  KEY `idx_reviews_status_created` (`status`, `created_at`),
  KEY `idx_reviews_bid_status` (`bid`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_user_badges` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uid` INT UNSIGNED NOT NULL,
  `badge_code` VARCHAR(48) NOT NULL,
  `awarded_by_uid` INT UNSIGNED NULL DEFAULT NULL,
  `awarded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_badge` (`uid`, `badge_code`),
  KEY `idx_user_badges_code` (`badge_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(160) NOT NULL DEFAULT '',
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('failed', 'blocked', 'success') NOT NULL DEFAULT 'failed',
  `reason` VARCHAR(120) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_att_ip` (`ip_address`, `status`, `created_at`),
  KEY `idx_login_att_user` (`username`, `status`, `created_at`),
  KEY `idx_login_att_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_reading_lists` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_uid` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NULL DEFAULT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `is_shared` TINYINT(1) NOT NULL DEFAULT 0,
  `target_class_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_owner_list_name` (`owner_uid`, `name`),
  KEY `idx_reading_lists_owner` (`owner_uid`),
  KEY `idx_reading_lists_shared` (`is_shared`, `target_class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_reading_list_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `list_id` INT UNSIGNED NOT NULL,
  `bid` INT UNSIGNED NULL DEFAULT NULL,
  `ext_title` VARCHAR(255) NULL DEFAULT NULL,
  `ext_author` VARCHAR(255) NULL DEFAULT NULL,
  `ext_isbn` VARCHAR(32) NULL DEFAULT NULL,
  `ext_notes` VARCHAR(255) NULL DEFAULT NULL,
  `added_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_list_book` (`list_id`, `bid`),
  KEY `idx_rli_bid` (`bid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_reading_list_targets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `list_id` INT UNSIGNED NOT NULL,
  `target_type` ENUM('year', 'class') NOT NULL,
  `target_value` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rlt_target` (`list_id`, `target_type`, `target_value`),
  KEY `idx_rlt_lookup` (`target_type`, `target_value`),
  KEY `idx_rlt_list` (`list_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- 6. External REST API v1 and book purchase requests
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rb_api_clients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) NULL DEFAULT NULL,
  `key_prefix` VARCHAR(16) NOT NULL,
  `api_key_hash` CHAR(64) NOT NULL,
  `scopes` VARCHAR(255) NOT NULL DEFAULT 'catalog:read',
  `allowed_origins` TEXT NULL DEFAULT NULL,
  `allowed_ips` TEXT NULL DEFAULT NULL,
  `rate_limit_per_min` INT UNSIGNED NOT NULL DEFAULT 60,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by_uid` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_used_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_api_clients_hash` (`api_key_hash`),
  KEY `idx_api_clients_active` (`is_active`),
  KEY `idx_api_clients_prefix` (`key_prefix`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_api_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NULL DEFAULT NULL,
  `method` VARCHAR(10) NOT NULL,
  `endpoint` VARCHAR(190) NOT NULL,
  `query_string` VARCHAR(255) NULL DEFAULT NULL,
  `status_code` SMALLINT UNSIGNED NOT NULL,
  `error_code` VARCHAR(64) NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `duration_ms` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_api_logs_created` (`created_at`),
  KEY `idx_api_logs_client` (`client_id`, `created_at`),
  KEY `idx_api_logs_status` (`status_code`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_api_rate_limits` (
  `bucket_key` VARCHAR(120) NOT NULL,
  `window_start` INT UNSIGNED NOT NULL,
  `request_count` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`bucket_key`, `window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_book_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `author` VARCHAR(255) NULL DEFAULT NULL,
  `isbn` VARCHAR(32) NULL DEFAULT NULL,
  `notes` TEXT NULL DEFAULT NULL,
  `requester_name` VARCHAR(120) NULL DEFAULT NULL,
  `requester_email` VARCHAR(160) NULL DEFAULT NULL,
  `requester_uid` INT UNSIGNED NULL DEFAULT NULL,
  `source_client_id` INT UNSIGNED NULL DEFAULT NULL,
  `book_id` INT UNSIGNED NULL DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'acquired') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `handled_by_uid` INT UNSIGNED NULL DEFAULT NULL,
  `handled_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_book_requests_status` (`status`, `created_at`),
  KEY `idx_book_requests_client` (`source_client_id`),
  KEY `idx_book_requests_requester_uid` (`requester_uid`),
  KEY `idx_book_requests_book_id` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- 7. Audit / event logs
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rb_tipievento_log` (
  `id_tipo` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `descrizione` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`id_tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_log` (
  `id_log` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `data` DATE NOT NULL,
  `ora` TIME NOT NULL,
  `tipo_evento` INT UNSIGNED NOT NULL,
  `descrizione` TEXT NULL DEFAULT NULL,
  `utente` INT UNSIGNED NULL DEFAULT NULL,
  `ip` VARCHAR(45) NULL DEFAULT NULL,
  PRIMARY KEY (`id_log`),
  KEY `idx_log_data` (`data`),
  KEY `idx_log_utente` (`utente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_visits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uid` INT UNSIGNED NULL DEFAULT NULL,
  `visit_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_visits_uid` (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_api_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uid` INT UNSIGNED NOT NULL,
  `access_token_hash` CHAR(64) NOT NULL,
  `refresh_token_hash` CHAR(64) NOT NULL,
  `device_name` VARCHAR(120) NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `access_expires_at` DATETIME NOT NULL,
  `refresh_expires_at` DATETIME NOT NULL,
  `revoked` TINYINT(1) NOT NULL DEFAULT 0,
  `last_used_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_api_tokens_access` (`access_token_hash`),
  UNIQUE KEY `uq_api_tokens_refresh` (`refresh_token_hash`),
  KEY `idx_api_tokens_uid_revoked` (`uid`, `revoked`),
  KEY `idx_api_tokens_refresh_exp` (`refresh_expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_api_2fa_challenges` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `challenge_hash` CHAR(64) NOT NULL,
  `uid` INT UNSIGNED NOT NULL,
  `device_name` VARCHAR(120) NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `last_email_sent_at` DATETIME NULL DEFAULT NULL,
  `expires_at` DATETIME NOT NULL,
  `consumed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_api_2fa_challenge` (`challenge_hash`),
  KEY `idx_api_2fa_uid` (`uid`),
  KEY `idx_api_2fa_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- 8. Seed data (idempotent)
-- ---------------------------------------------------------------------------

INSERT IGNORE INTO `rb_roles` (`rid`, `role`) VALUES
  (1, 'Amministratore'),
  (2, 'Bibliotecario'),
  (3, 'Studente'),
  (4, 'Bibliotecario di classe'),
  (5, 'teacher');

INSERT IGNORE INTO `rb_settings` (`var`, `value`, `readonly`) VALUES
  ('max_loans_per_student', '1', 0),
  ('reservation_days', '5', 0),
  ('loan_days', '30', 0),
  ('max_renewals_per_loan', '1', 0),
  ('renewal_days', '15', 0),
  ('student_can_reserve', '0', 0),
  ('expert_reviews_auto_approve', '0', 0),
  ('teacher_reviews_auto_approve', '1', 0),
  ('two_factor_mode', 'optional', 0);
