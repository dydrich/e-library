-- E-Library: migrazione opzionale codici inventario al formato LIB-NNNNN
-- Eseguire manualmente solo se si desidera convertire i codici esistenti (es. NAR-000001 -> LIB-00001).
-- Se i volumi hanno già etichette fisiche stampate con il vecchio codice, non è obbligatorio eseguirlo:
-- il nuovo codice verrà assegnato automaticamente solo ai libri inseriti d'ora in poi.

UPDATE `rb_books`
SET `inventory` = CONCAT('LIB-', LPAD(`bid`, 5, '0'));
