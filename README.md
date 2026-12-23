# e-Library

Piattaforma web in PHP/MySQL per la gestione di biblioteche scolastiche (plessi, locali, armadi, catalogo libri, categorie, classi, studenti e utenti con ruoli `Admin`, `Librarian`, `Student`).

## Requisiti

* **PHP 8.0+** (testato su PHP 8.3) con estensione `mysqli`
* **MySQL / MariaDB**
* Web server con supporto PHP (Apache/Nginx) servito preferibilmente via HTTPS

## Configurazione iniziale

1. Copia il file di esempio `.env.example` in `.env` nella root del progetto e imposta i parametri reali:

   ```bash
   cp .env.example .env
   ```

   Variabili supportate:
   * `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` — parametri di connessione al database
   * `ROOT_SITE` — URL pubblico base dell'applicazione (senza slash finale)
   * `APP_DEBUG` — `false` in produzione (`true` solo in sviluppo per includere dettagli tecnici nei messaggi d'errore)

2. **Aggiornamento schema database per `password_hash()`:**
   Le nuove password e gli account esistenti al primo login vengono memorizzati con `password_hash(..., PASSWORD_DEFAULT)`. Assicurati che la colonna `rb_users.password` supporti almeno 255 caratteri:

   ```sql
   ALTER TABLE rb_users MODIFY password VARCHAR(255) NOT NULL;
   ```

   Gli utenti esistenti con vecchi hash MD5 vengono migrati automaticamente al nuovo formato al primo accesso riuscito.

## Sicurezza

* Credenziali database e parametri d'ambiente caricati da `.env` tramite `lib/env_loader.php` (escluso da git).
* Password cifrate lato server con `password_hash()` / `password_verify()` e upgrade trasparente da MD5.
* Protezione CSRF di sessione (`lib/csrf.php`) con iniezione automatica dell'header `X-CSRF-Token` sulle chiamate AJAX e campo nascosto `_csrf_token` sui form `POST`.
* Query critiche parametrizzate con prepared statements e controlli di ruolo (`check_role`) su pagine ed endpoint `admin/` e `librarian/`.
