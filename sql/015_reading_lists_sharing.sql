-- 015_reading_lists_sharing.sql
-- Extends rb_reading_lists to support teacher-curated shared reading lists (v0.9.9.3).
-- Safe to run on MySQL 8.x (check columns if re-running manually).

ALTER TABLE `rb_reading_lists`
  ADD COLUMN `description` VARCHAR(255) NULL DEFAULT NULL AFTER `name`,
  ADD COLUMN `is_shared` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_default`,
  ADD COLUMN `target_class_id` INT UNSIGNED NULL DEFAULT NULL AFTER `is_shared`,
  ADD KEY `idx_reading_lists_shared` (`is_shared`, `target_class_id`);
