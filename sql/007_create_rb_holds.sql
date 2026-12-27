-- E-Library: tabella lista d'attesa (Hold Queue) (v0.9.8.7.2)
-- Nota: lib/LoanManager.php esegue automaticamente la creazione della tabella
-- tramite ensureSchema() se l'utente DB dispone dei permessi DDL.
-- In caso contrario, eseguire manualmente questo script su MySQL/MariaDB.

CREATE TABLE IF NOT EXISTS `rb_holds` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `bid` INT UNSIGNED NOT NULL,
    `student_uid` INT UNSIGNED NOT NULL,
    `requested_by_uid` INT UNSIGNED NOT NULL,
    `cid` INT UNSIGNED NULL DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'waiting',
    `notes` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `promoted_at` DATETIME NULL DEFAULT NULL,
    `promoted_loan_id` INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_holds_bid_status_created` (`bid`, `status`, `created_at`),
    KEY `idx_holds_student_status` (`student_uid`, `status`),
    KEY `idx_holds_cid_status` (`cid`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
