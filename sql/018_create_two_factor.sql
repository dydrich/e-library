-- 018_create_two_factor.sql
-- Two-Factor Authentication (TOTP RFC 6238 + recovery codes + email OTP fallback) (v0.9.10.1).
-- Safe to run multiple times (idempotent).

CREATE TABLE IF NOT EXISTS `rb_user_2fa` (
  `uid` INT UNSIGNED NOT NULL,
  `secret_enc` TEXT NOT NULL,
  `enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `confirmed_at` DATETIME NULL DEFAULT NULL,
  `last_used_timestep` BIGINT NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`uid`),
  KEY `idx_user_2fa_enabled` (`enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_user_2fa_recovery_codes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uid` INT UNSIGNED NOT NULL,
  `code_hash` VARCHAR(255) NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_2fa_rec_uid` (`uid`, `used_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_user_2fa_email_otp` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uid` INT UNSIGNED NOT NULL,
  `code_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_2fa_email_uid` (`uid`, `used_at`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'two_factor_mode', 'optional', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'two_factor_mode');
