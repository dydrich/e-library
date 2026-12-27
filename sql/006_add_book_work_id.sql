-- E-Library: supporto copie multiple tramite raggruppamento work_id (v0.9.8.7.1)
-- Nota: lib/Book.php esegue automaticamente l'aggiunta della colonna e dell'indice
-- tramite Book::ensureSchema() se l'utente DB dispone dei permessi DDL.
-- In caso contrario, eseguire manualmente questo comando su MySQL/MariaDB.

ALTER TABLE `rb_books`
    ADD COLUMN `work_id` INT UNSIGNED NULL DEFAULT NULL AFTER `bid`,
    ADD KEY `idx_books_work` (`work_id`);
