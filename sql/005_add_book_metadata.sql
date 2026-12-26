-- E-Library: metadati estesi per i libri (v0.9.8.4)
-- Nota: lib/Book.php esegue automaticamente l'aggiunta delle colonne mancanti
-- tramite Book::ensureSchema() se l'utente DB dispone dei permessi DDL.
-- In caso contrario, eseguire manualmente questi comandi su MySQL/MariaDB.

ALTER TABLE `rb_books`
    ADD COLUMN `isbn` VARCHAR(32) NULL DEFAULT NULL AFTER `inventory`,
    ADD COLUMN `pages` INT UNSIGNED NULL DEFAULT NULL AFTER `publisher`,
    ADD COLUMN `publication_year` SMALLINT UNSIGNED NULL DEFAULT NULL AFTER `pages`,
    ADD COLUMN `language` VARCHAR(32) NULL DEFAULT NULL AFTER `publication_year`,
    ADD COLUMN `synopsis` TEXT NULL DEFAULT NULL AFTER `language`,
    ADD COLUMN `book_condition` VARCHAR(20) NOT NULL DEFAULT 'good' AFTER `synopsis`,
    ADD KEY `idx_books_isbn` (`isbn`);
