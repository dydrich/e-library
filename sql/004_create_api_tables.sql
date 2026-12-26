-- E-Library: tabelle per gestione API esterne, rate limiting e audit log
-- Nota: lib/ApiManager.php esegue automaticamente la creazione delle tabelle
-- se l'utente DB dispone dei permessi DDL. In caso contrario, eseguire questo
-- script manualmente da phpMyAdmin o MySQL CLI.

CREATE TABLE IF NOT EXISTS `rb_api_clients` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `key_prefix` VARCHAR(24) NOT NULL,
    `key_hash` CHAR(64) NOT NULL,
    `scopes` VARCHAR(255) NOT NULL DEFAULT 'catalog:read',
    `allowed_origins` TEXT NULL DEFAULT NULL,
    `allowed_ips` TEXT NULL DEFAULT NULL,
    `rate_limit_per_min` INT UNSIGNED NOT NULL DEFAULT 60,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `expires_at` DATETIME NULL DEFAULT NULL,
    `last_used_at` DATETIME NULL DEFAULT NULL,
    `created_by_uid` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_api_clients_key_hash` (`key_hash`),
    KEY `idx_api_clients_prefix` (`key_prefix`),
    KEY `idx_api_clients_active` (`active`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_api_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id` INT UNSIGNED NULL DEFAULT NULL,
    `method` VARCHAR(10) NOT NULL,
    `endpoint` VARCHAR(190) NOT NULL,
    `query_string` VARCHAR(255) NULL DEFAULT NULL,
    `status_code` SMALLINT UNSIGNED NOT NULL,
    `error_code` VARCHAR(60) NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `duration_ms` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_api_logs_client_date` (`client_id`, `created_at`),
    KEY `idx_api_logs_status_date` (`status_code`, `created_at`),
    KEY `idx_api_logs_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_api_rate_limits` (
    `bucket_key` VARCHAR(80) NOT NULL,
    `window_start` DATETIME NOT NULL,
    `request_count` INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`bucket_key`, `window_start`),
    KEY `idx_api_rate_limits_window` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_book_requests` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_id` INT UNSIGNED NULL DEFAULT NULL,
    `requester_uid` INT UNSIGNED NULL DEFAULT NULL,
    `book_id` INT UNSIGNED NULL DEFAULT NULL,
    `title` VARCHAR(200) NOT NULL,
    `author` VARCHAR(160) NULL DEFAULT NULL,
    `isbn` VARCHAR(32) NULL DEFAULT NULL,
    `requester_name` VARCHAR(120) NULL DEFAULT NULL,
    `requester_email` VARCHAR(160) NULL DEFAULT NULL,
    `notes` VARCHAR(500) NULL DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
    `handled_by_uid` INT UNSIGNED NULL DEFAULT NULL,
    `handled_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_book_requests_status_date` (`status`, `created_at`),
    KEY `idx_book_requests_client` (`client_id`),
    KEY `idx_book_requests_requester` (`requester_uid`),
    KEY `idx_book_requests_book` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Migrazione per installazioni esistenti (v0.9.8.2):
-- ALTER TABLE `rb_book_requests` ADD COLUMN `requester_uid` INT UNSIGNED NULL DEFAULT NULL AFTER `client_id`;
-- ALTER TABLE `rb_book_requests` ADD KEY `idx_book_requests_requester` (`requester_uid`);
-- Migrazione per installazioni esistenti (v0.9.8.3-1):
-- ALTER TABLE `rb_book_requests` ADD COLUMN `book_id` INT UNSIGNED NULL DEFAULT NULL AFTER `requester_uid`;
-- ALTER TABLE `rb_book_requests` ADD KEY `idx_book_requests_book` (`book_id`);
