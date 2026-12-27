-- E-Library: registro notifiche email (v0.9.8.7.3)
-- Nota: lib/NotificationManager.php crea automaticamente questa tabella
-- se l'utente DB dispone dei permessi DDL. In caso contrario, eseguire
-- questo script manualmente su MySQL/MariaDB.

CREATE TABLE IF NOT EXISTS `rb_notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` VARCHAR(40) NOT NULL,
    `loan_id` INT UNSIGNED NULL DEFAULT NULL,
    `recipient_uid` INT UNSIGNED NOT NULL,
    `recipient_email` VARCHAR(160) NOT NULL,
    `subject` VARCHAR(200) NOT NULL,
    `body` TEXT NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'skipped',
    `error_message` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `sent_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_notif_type_loan_user` (`type`, `loan_id`, `recipient_uid`),
    KEY `idx_notif_status_date` (`status`, `created_at`),
    KEY `idx_notif_recipient` (`recipient_uid`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
