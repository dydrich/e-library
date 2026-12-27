-- e-Library — Reading Badges & Special "Recensore esperto" Badge
-- Also widens rb_reviews.comment from VARCHAR(600) to TEXT for expert long reviews
-- and adds expert_reviews_auto_approve setting (default 0).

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

-- Allow long reviews for expert reviewers (safe/idempotent on MySQL/MariaDB)
ALTER TABLE `rb_reviews` MODIFY `comment` TEXT NOT NULL;

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'expert_reviews_auto_approve', '0', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'expert_reviews_auto_approve');
