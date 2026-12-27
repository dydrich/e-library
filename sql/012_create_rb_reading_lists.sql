-- e-Library — Student Personal Favorites & Reading Lists (v0.9.8.15)
-- Safe to run multiple times (idempotent).

CREATE TABLE IF NOT EXISTS `rb_reading_lists` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_uid` INT UNSIGNED NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_owner_list_name` (`owner_uid`, `name`),
  KEY `idx_reading_lists_owner` (`owner_uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_reading_list_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `list_id` INT UNSIGNED NOT NULL,
  `bid` INT UNSIGNED NOT NULL,
  `added_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_list_book` (`list_id`, `bid`),
  KEY `idx_rli_bid` (`bid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
