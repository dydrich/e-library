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

## API esterne (`/api/v1`)

La piattaforma espone endpoint REST JSON **stateless** (senza sessione né CSRF):

**Gruppo A — Catalogo in sola lettura (`catalog:read`, senza dati personali):**
* `GET /api/v1/health` — stato del servizio (sempre pubblico)
* `GET /api/v1/books` — ricerca paginata (`q`, `category_id`, `venue`, `room`, `tag_id`, `available`, `sort`, `page`, `per_page`)
* `GET /api/v1/books/{bid}` — dettaglio libro per ID
* `GET /api/v1/books/by-inventory/{code}` — dettaglio libro per codice inventario / QR
* `GET /api/v1/categories` — categorie con conteggio libri totali e disponibili
* `GET /api/v1/venues` — plessi, locali e armadi
* `GET /api/v1/stats/summary` — statistiche aggregate del catalogo

**Gruppo B — Consultazione prestiti (`loans:read`, richiede sempre API Key):**
* `GET /api/v1/loans/{id}` — stato e date di una singola prenotazione/prestito
* `GET /api/v1/students/{student_uid}/loans` — prestiti e prenotazioni di uno studente (filtro opzionale `status`)
* `GET /api/v1/classes/{cid}/loans` — situazione prestiti/prenotazioni di una classe

**Gruppo C — Prenotazioni (`reservations:write`, richiede sempre API Key):**
* `POST /api/v1/reservations` — crea prenotazione (`bid` / `book_id`, `student_uid`, `cid` opzionale, `notes`)
* `DELETE /api/v1/reservations/{id}` — annulla una prenotazione in attesa

**Gruppo D — Richieste di acquisto / suggerimenti titolo (`requests:read`, `requests:write`, richiede sempre API Key):**
* `POST /api/v1/book-requests` — invia una richiesta (`title` obbligatorio, `author`, `isbn`, `requester_name`, `requester_email`, `notes`)
* `GET /api/v1/book-requests` — elenca le richieste (filtro opzionale `status`, paginazione)

Gestione chiavi, permessi, domini CORS, IP consentiti, rate limit e log dal pannello **Admin → API esterne** (`admin/api_clients.php` e `admin/api_logs.php`). Lo schema è in `sql/004_create_api_tables.sql` (creato automaticamente da `lib/ApiManager.php` se l'utente DB ha permessi DDL).

Variabili `.env`:
* `API_ENABLED=true` — abilita/disabilita globalmente le API
* `API_PUBLIC_CATALOG=false` — di default richiede API Key anche per il catalogo (`true` per accesso libero al solo Gruppo A con rate limit per IP)
* `API_DEFAULT_RATE_LIMIT=60` — limite predefinito di richieste al minuto
* `API_LOG_RETENTION_DAYS=90` — giorni di conservazione consigliati per i log

Esempio con `curl`:

```bash
curl -H "Authorization: Bearer elib_TUA_CHIAVE" \
  "https://e-library.tuascuola.edu.it/api/v1/books?q=calvino&available=true"
```

Esempio rewrite Nginx (per Apache è già incluso `api/.htaccess`):

```nginx
location /api/ {
    try_files $uri $uri/ /api/index.php?route=$uri&$args;
}
```

