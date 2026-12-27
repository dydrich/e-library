-- e-Library — Allow off-catalog (external) books inside reading lists (v0.9.8.16)
-- Makes rb_reading_list_items.bid nullable and adds ext_title/ext_author/ext_isbn/ext_notes.

ALTER TABLE `rb_reading_list_items`
  MODIFY `bid` INT UNSIGNED NULL DEFAULT NULL,
  ADD COLUMN `ext_title` VARCHAR(255) NULL DEFAULT NULL AFTER `bid`,
  ADD COLUMN `ext_author` VARCHAR(255) NULL DEFAULT NULL AFTER `ext_title`,
  ADD COLUMN `ext_isbn` VARCHAR(32) NULL DEFAULT NULL AFTER `ext_author`,
  ADD COLUMN `ext_notes` VARCHAR(255) NULL DEFAULT NULL AFTER `ext_isbn`;
