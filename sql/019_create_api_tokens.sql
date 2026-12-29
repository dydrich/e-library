-- Migration 019: Stateless user authentication tokens & 2FA challenges for mobile/Android API clients
-- Compatible with MySQL 5.7+/8.0+ / MariaDB 10.3+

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
