-- 017_teacher_reviews.sql
-- Adds is_teacher flag to rb_reviews and seeds teacher_reviews_auto_approve = 1 (v0.9.9.4).

ALTER TABLE `rb_reviews`
  ADD COLUMN `is_teacher` TINYINT(1) NOT NULL DEFAULT 0 AFTER `student_uid`;

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'teacher_reviews_auto_approve', '1', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'teacher_reviews_auto_approve');
