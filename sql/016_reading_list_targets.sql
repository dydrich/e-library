-- 016_reading_list_targets.sql
-- Adds multi-target support (grades/years and multiple classes) for teacher reading lists (v0.9.9.3-2).
-- Safe to run multiple times (idempotent).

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
