-- e-Library — Web login rate-limiting & failed attempt audit log (v0.9.8.13)
-- Safe to run multiple times (idempotent).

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
