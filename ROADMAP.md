# Analisi funzionale e roadmap — e-Library (v1.1.2)

Documento di analisi dello stato attuale della piattaforma **e-Library**, nuove funzionalità proposte, miglioramenti tecnici/UX e piano di rilascio consigliato.

---

## 1. Analisi delle funzionalità attuali

L'architettura copre bene l'intero ciclo di vita di una biblioteca scolastica, con una forte maturazione recente (v0.8 → v1.1.2):

| Area | Funzionalità principali | Punti di forza | Stato lacune / cosa resta da fare |
| :--- | :--- | :--- | :--- |
| **Accesso e Sicurezza** | Login con **rate-limiting e log tentativi**, **autenticazione a due fattori (2FA)** TOTP con codici di recupero e fallback Email OTP (`account_2fa.php`, `do_login_2fa.php`, `two_factor_mode`), recupero password, attivazione account studente guidata in 3 passi con OTP, cambio profilo | `password_hash()` con upgrade trasparente da MD5, CSRF di sessione, `check_role()`, `.env`, blocco automatico 429 (`rb_login_attempts`), segreti 2FA cifrati AES-256-GCM | **Tutte le lacune originarie risolte**: rate-limiting (`v0.9.8.13`), 2FA completa opzionale/configurabile con reset admin e CLI (`v0.9.10.1`–`v0.9.10.3`). *Opzionale futuro*: dispositivo fidato ("Ricorda per 30 giorni") |
| **Admin** (`admin/`) | Gestione anni scolastici, **passaggio anno scolastico**, utenti, classi e spostamento alunni, sedi/locali/armadi, import CSV studenti rinnovato, **backup completo DB (`admin/backup.php`)**, impostazioni (`student_can_reserve`, `expert_reviews_auto_approve`, `teacher_reviews_auto_approve`, `two_factor_mode`), client/log API, **log accessi** | Dashboard KPI chiara, filtri a pillole, gestione API con scope/CORS/IP allowlist e hash SHA-256, rollover classi transazionale, dump SQL/.sql.gz puro PHP | **Tutte le lacune originarie risolte**: passaggio anno (`v0.9.8.7.4`), import CSV libri (`v0.9.8.7.5`, in Area Biblioteca), backup/export DB da web (`v0.9.8.14`) |
| **Bibliotecario** (`librarian/`) | Dashboard KPI, catalogo libri con metadati estesi + lookup ISBN, copie multiple (`work_id`), etichette QR/barcode + scan fotocamera, tag, segnatura, `LIB-NNNNN`, prestiti/prenotazioni/rinnovi/lista d'attesa FIFO, notifiche email, statistiche, import/export CSV, richieste acquisto, moderazione recensioni, gestione badge | Flusso prestiti transazionale con `FOR UPDATE`, scadenza prenotazioni con throttle, paginazione server-side, modali uniformi | **Tutte le lacune originarie risolte** (`v0.9.8.1`–`v0.9.8.10`). *Opzionale*: soft-delete/archiviazione libri (`archived = 1`) |
| **Bibliotecario di classe** (`class_librarian/`) | Dashboard KPI, catalogo privacy-safe paginato, prenotazione e **lista d'attesa** per compagni, annullamento prenotazioni, **suggerimenti acquisto**, elenco compagni, **report sintetico stampabile/CSV** (`class_librarian/report.php`) | Ottimo modello organizzativo scolastico con isolamento di classe (`enforceClassScope`) | **Risolte**: suggerimenti d'acquisto (`v0.9.8.2`), report sintetico stampabile/esportabile (`v0.9.12`). *Opzionale*: rinnovi prestiti lato classe |
| **Studente** (`student/`) | Dashboard personale, catalogo paginato con stelle medie approvate, **preferiti e liste personali**, **percorsi consigliati dai docenti** (`v0.9.9.3`), **prenotazione self-service opzionale**, **suggerimento titoli**, storico prestiti, **recensioni 1–5 stelle**, **badge e Recensore esperto** | UI coerente (tema `teal`), rispetto della privacy altrui, modali uniformi | **Tutte le lacune originarie risolte** (`v0.9.8.2`–`v0.9.9.3`) |
| **Area Docente** (`teacher/`) | Dashboard KPI, catalogo privacy-safe in sola lettura, **richieste di acquisto**, **liste di lettura condivise multi-destinatario** (`rb_reading_list_targets`), **recensioni docente** senza vincolo di prestito, **vista prestiti e ritardi classe** (`teacher/class_loans.php`) | UI coerente (tema `cyan`), isolamento di sola lettura su prestiti e ritardi, stampa ottimizzata | **Tutte le funzionalità completate** (`v0.9.9`–`v0.9.11`) |
| **API REST v1** (`api/`) | **Auth stateless mobile/Android** (`/v1/auth/*`, `/v1/me`), **endpoint self-service e RBAC** (`/v1/tags`, `/v1/books/{bid}/reviews`, `/v1/me/*`, `/v1/classes/{cid}/report`, `/v1/classes/{cid}/reservations`), Gruppi A–D `X-API-Key`, `/health`, **`openapi.yaml`** | Stateless, token hashati SHA-256, RBAC per utente e classe, audit log e rate limiting | **Step 1–2 completati** (`v1.1.1`–`v1.1.2`). **Step 3**: operatività Bibliotecario/Admin (prestiti di banco, moderazione, richieste acquisto, impostazioni) e webhook |

---

## 2. Nuove funzionalità suggerite

### Alta priorità (alto impatto, si appoggiano a ciò che esiste già)

1. **Gestione web delle Richieste di acquisto (`rb_book_requests`)**
   - La tabella e le API `GET/POST /api/v1/book-requests` esistono già in `lib/ApiManager.php`, ma non c'è nessuna pagina per gestirle.
   - Aggiungere in `librarian/` (e opzionalmente form in `student/` e `class_librarian/`) la coda richieste con stati *in attesa / approvata / ordinata / rifiutata* e azione **"Converti in libro a catalogo"** precompilando il form di `librarian/book.php`.

2. **Rinnovo prestiti**
   - Aggiungere in `lib/LoanManager.php` un metodo `renewLoan()` con configurazione in `rb_settings` (`max_renewals_per_loan`, `renewal_days`).
   - Consentire il rinnovo solo se il libro non è già prenotato/in coda da altri e non è scaduto oltre una soglia configurabile.

3. **Arricchimento metadati libro + Lookup ISBN automatico**
   - Estendere la tabella `rb_books` e `lib/Book.php` con `isbn`, `publication_year`, `pages` (già proprietà PHP ma non persistita), `language`, `synopsis`, `condition` (buono/usurato/danneggiato/smarrito).
   - Inserire nella scheda libro la ricerca automatica via ISBN (es. API Open Library / Google Books) per precompilare titolo, autore, editore, anno, pagine e copertina.

4. **Etichette QR/Barcode stampabili e modalità "Banco rapido"**
   - L'API espone già `/api/v1/books/by-inventory/{code}` e i codici sono già immutabili (`LIB-NNNNN`).
   - Aggiungere la generazione in blocco di **fogli PDF/stampa** con codice inventario + segnatura (`Archive::formatShelfmark()`) + QR/barcode, e un campo/scanner rapido in `librarian/loans.php` per consegnare o restituire un libro leggendo l'etichetta.

### Media priorità (valore didattico e operativo)

5. **Prenotazione self-service studente (opzionale)** con toggle in `rb_settings` (`student_can_reserve = 0/1`), così le scuole che preferiscono il solo bibliotecario di classe mantengono il flusso attuale.
6. **Lista d'attesa (Hold Queue)** per libri attualmente in prestito, con passaggio automatico al primo in coda alla restituzione.
7. **Supporto copie multiple per titolo** separando *Opera/Titolo* (metadati condivisi) da *Copie fisiche* (inventario `LIB-NNNNN`, collocazione, stato, condizioni), evitando di duplicare schede e copertine per lo stesso libro.
8. **Notifiche e promemoria email** (in attesa di ritiro, scadenza imminente, prestito in ritardo, libro tornato disponibile), tramite coda/cron o script CLI.
9. **Import/Export massivo libri (CSV/Excel)** e **export report** (catalogo, prestiti attivi, ritardi per classe, inventario annuale).
10. **Statistiche di lettura** in `librarian/` e `admin/`: libri più prestati, categorie/tag più richiesti, andamento mensile dei prestiti, classi più attive, libri mai prestati.
11. **Procedura di passaggio anno scolastico** in `admin/`: avanzamento automatico classi (`1A → 2A`), chiusura classi finali e verifica libri ancora in prestito agli studenti in uscita.

### Funzionalità "Community & Didattica"

12. **Liste di lettura / Percorsi tematici** curati dai docenti (es. *"Consigliati per la 3ª media"*, *"Educazione civica"*) collegati a classi o anni scolastici.
13. **Recensioni brevi e valutazioni moderate** dagli studenti (esiste già una proprietà stub `$reviews` in `lib/Book.php`), con approvazione opzionale del bibliotecario.
14. **Badge / traguardi di lettura** opzionali nell'Area Studente per incentivare la lettura.
15. **Libri non presenti in catalogo nelle liste di lettura** (personali e future liste docente): consentire di aggiungere titoli esterni con titolo/autore/ISBN/note (senza sporcare `rb_books`) e pulsante opzionale *"Richiedi acquisto"* collegato a `rb_book_requests`.

---

## 3. Miglioramenti tecnici, architetturali e UX

### A. Bug potenziali, incoerenze e debito tecnico

- **Doppia convenzione DB wrapper incompatibile**: risolto in `Archive` (v0.9.8.11) e esteso alle entità legacy `Room::loadFields()`, `Venue::loadFields()` (via `Archive::normalizeSingleRow()`) e `SchoolClass::__construct()` (v0.9.9.4-1); aggiunto alias `Venue::getRoomsNumber()`.
- **Proprietà morte / incomplete in `lib/Book.php`**: `$pages` è persistita dalla v0.9.8.4; corretto il refuso `$avalaible` → `$available` (`isAvailable()` / `setAvailable()` con alias deprecati per retrocompatibilità) nella v0.9.8.11.
- **Eliminazione libro vs storico prestiti**: risolta nella v0.9.8.3 (`Book::delete()` blocca la cancellazione se esistono prestiti `reserved`/`active`). *Opzionale futuro*: soft-delete (`archived = 1`).

### B. Performance e Privacy

- **Over-fetching e join inutile in `lib/CatalogService.php`**: risolto nella v0.9.8.3 con `LoanManager::getBookAvailabilityByIds($bids, false)`.
- **Assenza di paginazione nei cataloghi web**: risolta nella v0.9.8.6 con paginazione server-side su tutti i cataloghi e gli elenchi prestiti/prenotazioni.
- **Scadenza prenotazioni e `ensureSchema()` su ogni richiesta**: risolto nella v0.9.8.12 con throttle per sessione su `expireStaleReservations()` (`LOAN_EXPIRE_THROTTLE_SECONDS=300`), flag `AUTO_MIGRATE_SCHEMA` (default `true`) e script CLI `bin/migrate.php`.

### C. Qualità, Deploy e Sicurezza

- **Schema base completo in `sql/`**: aggiunto `sql/000_base_schema.sql` (v0.9.8.7.6).
- **CI e test automatici**: aggiunto `.github/workflows/php-lint.yml` + `tests/run_tests.php` (v0.9.8.3, v0.9.8.7.6).
- **Dipendenza CDN fissata**: `material-components-web@14.0.0` (v0.9.8.3).
- **Specifiche API OpenAPI (`openapi.yaml`)**: aggiunta (v0.9.8.7.6).
- **Verifica file legacy/duplicati** (audit v0.9.8.11, pulizia v0.9.9.4-1):
  - `lib/env_loader.php` (legge `.env`) e `lib/load_env.php` (carica `rb_settings` in sessione) **non sono duplicati**.
  - `activate.php` (controller validazione token da email) e `activation_page.php` (vista esito/ri-richiesta) **non sono duplicati**.
  - Rimossi `login.php` e `login.html.php` non referenziati (il login attivo usa `index.php` → `do_login.php`).

---

## 4. Roadmap consigliata

### Fase 1 — Quick Wins (subito)
- [x] UI in `librarian/` per gestire `rb_book_requests` + conversione rapida in libro a catalogo (v0.9.8.1; form studente e bibliotecario di classe in v0.9.8.2)
- [x] Fix `Book::delete()` (blocco se prestito attivo o prenotato) (v0.9.8.3)
- [x] Ottimizzare `CatalogService` con `getBookAvailabilityByIds(..., false)` senza `JOIN rb_users` (v0.9.8.3)
- [x] Fissare la versione di `material-components-web` (`14.0.0`) e aggiungere una GitHub Action con `php -l` (v0.9.8.3)

### Fase 2 — Esperienza d'uso
- [x] Metadati libro (`isbn`, `pages`, `publication_year`, `language`, `synopsis`, `book_condition`) + lookup ISBN via Open Library (v0.9.8.4)
- [x] Rinnovo prestiti (`renewLoan()` + impostazioni `rb_settings`) (v0.9.8.4.1)
- [x] Stampa etichette QR/barcode (`LIB-NNNNN` + segnatura) e scansione rapida al banco (v0.9.8.5)
- [x] Paginazione server-side su cataloghi e storico prestiti (v0.9.8.6)

### Fase 3 — Evoluzione
- [x] Copie multiple per opera (`work_id` + duplicazione rapida copie) (v0.9.8.7.1)
- [x] Lista d'attesa (Hold Queue) (`rb_holds`, promozione FIFO automatica) (v0.9.8.7.2)
- [x] Notifiche email (scadenze, ritiri, ritardi, disponibilità) (v0.9.8.7.3)
- [x] Statistiche avanzate e procedura di passaggio anno scolastico (v0.9.8.7.4)
- [x] Import/export massivo libri (CSV/Excel) e reportistica (v0.9.8.7.5)
- [x] `sql/000_base_schema.sql`, `openapi.yaml` e suite di test automatici (v0.9.8.7.6)

### Fase 4 — Community & Didattica
- [x] Prenotazione self-service studente (`student_can_reserve`, default `0`) (v0.9.8.8)
- [x] Recensioni brevi e valutazioni moderate (1–5 stelle, solo dopo prestito) (v0.9.8.9)
- [x] Badge / traguardi di lettura + badge speciale *Recensore esperto* (recensioni fino a 3000 caratteri e auto-approvazione opzionale `expert_reviews_auto_approve`) (v0.9.8.10)
- [x] **Area Docente (`teacher/`, nuovo ruolo `DOCENTE` `rid = 5`, tema `cyan`)** *(`v0.9.9`)*:
  - [x] Ruolo `Docente` (`rid = 5`), tema `cyan`, card in `welcome.php`, gestione ruolo in `admin/`, shell `teacher/` (`v0.9.9.1`)
  - [x] Catalogo in sola lettura + invio richieste di acquisto (`rb_book_requests`) (`v0.9.9.2`)
  - [x] Liste di lettura / percorsi tematici (tutta la scuola, gradi/anni o più classi con `rb_reading_list_targets`), consultabili dagli studenti in `student/lists.php` (`v0.9.9.3`, UX `v0.9.9.3-1`, multi-destinatario `v0.9.9.3-2`)
  - [x] Recensioni del docente senza vincolo di prestito preventivo (fino a 3000 caratteri, badge *"Docente"*, `teacher_reviews_auto_approve` default `1`) (`v0.9.9.4`)
  - [x] Vista sintetica sola lettura di prestiti e ritardi della propria classe (`teacher/class_loans.php`, `LoanManager::getClassLoansReport()`) (`v0.9.11`)
- [x] **Libri non presenti in catalogo nelle liste di lettura** (v0.9.8.16, potenziati in v0.9.8.17): estensione di `rb_reading_list_items` (`bid NULL` + campi `ext_title`, `ext_author`, `ext_isbn`, `ext_notes`), invio diretto **"Richiedi acquisto"** verso `rb_book_requests` e rilevamento automatico via ISBN con pulsante **"Collega al catalogo"**
