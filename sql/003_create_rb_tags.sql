-- E-Library: tabelle per la gestione dei tag dei libri (relazione molti-a-molti)
-- Nota: lib/TagManager.php esegue automaticamente la creazione delle tabelle
-- se l'utente DB dispone dei permessi DDL.
-- Questo script può essere eseguito manualmente da phpMyAdmin o MySQL CLI in caso contrario.

CREATE TABLE IF NOT EXISTS `rb_tags` (
    `tid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(60) NOT NULL,
    `slug` VARCHAR(60) NOT NULL,
    `color` VARCHAR(7) NOT NULL DEFAULT '#5e35b1',
    PRIMARY KEY (`tid`),
    UNIQUE KEY `uq_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `rb_books_tags` (
    `bid` INT UNSIGNED NOT NULL,
    `tid` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`bid`, `tid`),
    KEY `idx_books_tags_tid` (`tid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Se la tabella `rb_tags` esisteva già senza le colonne `name`, `slug` o `color`,
-- eseguire manualmente queste istruzioni (eseguite anche automaticamente da lib/TagManager.php):
-- ALTER TABLE `rb_tags` ADD COLUMN `name` VARCHAR(60) NOT NULL DEFAULT '';
-- ALTER TABLE `rb_tags` ADD COLUMN `slug` VARCHAR(60) NOT NULL DEFAULT '';
-- ALTER TABLE `rb_tags` ADD COLUMN `color` VARCHAR(7) NOT NULL DEFAULT '#5e35b1';
-- UPDATE `rb_tags` SET `slug` = LOWER(REPLACE(TRIM(`name`), ' ', '-')) WHERE `slug` = '';
-- ALTER TABLE `rb_tags` ADD UNIQUE KEY `uq_tags_slug` (`slug`);
