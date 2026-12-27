-- E-Library 0.9.0: tabella prenotazioni e prestiti + impostazioni configurabili
-- Nota: lib/LoanManager.php esegue automaticamente la creazione della tabella e
-- l'inserimento delle variabili di default se l'utente DB dispone dei permessi DDL.
-- Questo script può essere eseguito manualmente da phpMyAdmin o MySQL CLI in caso contrario.

CREATE TABLE IF NOT EXISTS `rb_loans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bid` INT UNSIGNED NOT NULL,
    `student_uid` INT UNSIGNED NOT NULL,
    `requested_by_uid` INT UNSIGNED NOT NULL,
    `handled_by_uid` INT UNSIGNED NULL DEFAULT NULL,
    `cid` INT UNSIGNED NULL DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'reserved',
    `reserved_at` DATETIME NULL DEFAULT NULL,
    `expires_at` DATETIME NULL DEFAULT NULL,
    `loan_date` DATETIME NULL DEFAULT NULL,
    `due_date` DATETIME NULL DEFAULT NULL,
    `return_date` DATETIME NULL DEFAULT NULL,
    `renewals_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `notes` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_loans_bid_status` (`bid`, `status`),
    KEY `idx_loans_student_status` (`student_uid`, `status`),
    KEY `idx_loans_cid_status` (`cid`, `status`),
    KEY `idx_loans_status_expires` (`status`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'max_loans_per_student', '1', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'max_loans_per_student');

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'reservation_days', '5', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'reservation_days');

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'loan_days', '30', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'loan_days');

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'max_renewals_per_loan', '1', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'max_renewals_per_loan');

INSERT INTO `rb_settings` (`var`, `value`, `readonly`)
SELECT 'renewal_days', '15', 0
WHERE NOT EXISTS (SELECT 1 FROM `rb_settings` WHERE `var` = 'renewal_days');

-- Migrazione per installazioni esistenti (v0.9.8.4.1):
-- ALTER TABLE `rb_loans` ADD COLUMN `renewals_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `return_date`;
