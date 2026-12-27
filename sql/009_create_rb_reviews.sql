-- e-Library — Student Book Reviews & Ratings (moderated, 1..5 stars)
-- Safe to run multiple times (idempotent).

CREATE TABLE IF NOT EXISTS `rb_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bid` INT UNSIGNED NOT NULL,
  `student_uid` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` VARCHAR(600) NOT NULL DEFAULT '',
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
