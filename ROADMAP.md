# Analisi funzionale e roadmap — e-Library (v0.9.8)

Documento di analisi dello stato attuale della piattaforma **e-Library**, nuove funzionalità proposte, miglioramenti tecnici/UX e piano di rilascio consigliato.

---

## 1. Analisi delle funzionalità attuali

L'architettura copre bene l'intero ciclo di vita di una biblioteca scolastica, con una forte maturazione recente (v0.8 → v0.9.8):

| Area | Funzionalità principali | Punti di forza | Lacune evidenti |
| :--- | :--- | :--- | :--- |
| **Accesso e Sicurezza** | Login, recupero password, attivazione account studente guidata in 3 passi con OTP, cambio profilo | `password_hash()` con upgrade trasparente da MD5, CSRF di sessione, `check_role()`, `.env` | Manca rate-limiting sul login web; nessuna 2FA per admin/bibliotecari; nessun log visibile dei tentativi falliti |
| **Admin** (`admin/`) | Gestione anni scolastici, utenti, classi e spostamento alunni, sedi/locali/armadi, import CSV studenti, impostazioni, client e log API | Dashboard KPI chiara, filtri a pillole, gestione API con scope/CORS/IP allowlist e hash SHA-256 | Nessuna procedura di **passaggio anno scolastico** (promozione/archiviazione classi); manca import CSV dei libri; manca backup/export DB |
| **Bibliotecario** (`librarian/`) | Dashboard KPI, catalogo libri con copertine, categorie, tag colorati multipli, segnatura dinamica (`Archive::formatShelfmark()`), codice immutabile `LIB-NNNNN`, gestione prestiti/prenotazioni/ritardi/prestiti diretti | Flusso prestiti transazionale con `FOR UPDATE`, scadenza automatica prenotazioni, gestione tag molto curata | Nessun **rinnovo prestiti**; nessuna **lista d'attesa**; nessuna gestione **copie multiple**; nessuna UI per le richieste d'acquisto già presenti nel DB (`rb_book_requests`) |
| **Bibliotecario di classe** (`class_librarian/`) | Dashboard KPI, catalogo con disponibilità privacy-safe tra classi, prenotazione per compagni della propria classe, annullamento prenotazioni, elenco compagni | Ottimo modello organizzativo scolastico con isolamento di classe (`enforceClassScope`) | Non può registrare suggerimenti d'acquisto né rinnovi; nessun report sintetico della classe stampabile/esportabile |
| **Studente** (`student/`) | Dashboard personale, catalogo in sola consultazione con tag e ricerca live, storico prestiti/prenotazioni | UI coerente (tema `teal`), rispetto della privacy altrui | Solo consultazione: non può prenotare in autonomia (neanche come opzione attivabile da admin), creare liste/preferiti o suggerire titoli |
| **API REST v1** (`api/`) | Gruppo A (catalogo privacy-safe), B (prestiti), C (prenotazioni), D (richieste acquisto), `/health` | Stateless, ben strutturate, audit log e rate limiting su MySQL | Le richieste d'acquisto del Gruppo D sono **orfane** lato web; mancano endpoint per **rinnovo**, **webhook** e documentazione OpenAPI |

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

---

## 3. Miglioramenti tecnici, architetturali e UX

### A. Bug potenziali, incoerenze e debito tecnico

- **Doppia convenzione DB wrapper incompatibile**: `Archive` ora normalizza automaticamente sia `array` (`MySQLDataLoader`) sia `mysqli_result` (`MySQLConnection`) tramite `Archive::normalizeRows()` / `Archive::normalizeSingleRow()` (v0.9.8.11). Le vecchie entità (`SchoolClass`, `Room`, `Bookcase`, `Venue`) restano su `MySQLDataLoader`.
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
- **Verifica file legacy/duplicati** (audit v0.9.8.11):
  - `lib/env_loader.php` (legge `.env`) e `lib/load_env.php` (carica `rb_settings` in sessione) **non sono duplicati**.
  - `activate.php` (controller validazione token da email) e `activation_page.php` (vista esito/ri-richiesta) **non sono duplicati**.
  - `login.php` (+ `login.html.php`) risulta l'unico file legacy non referenziato (il login attivo usa `index.php` → `do_login.php`).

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
- [ ] **Area Docente (`teacher/`, nuovo ruolo `DOCENTE` `rid = 5`)** *(pianificata per v0.9.9)*:
  - Liste di lettura / percorsi tematici (per singole classi o tutta la scuola), consultabili dagli studenti in `student/reading_lists.php`
  - Recensioni del docente senza vincolo di prestito preventivo (fino a 3000 caratteri, contrassegnate con badge *"Docente"*, con pubblicazione diretta o moderazione opzionale)
  - Catalogo in sola lettura + invio richieste di acquisto (`rb_book_requests`)
  - *(Opzionale)* Vista sintetica sola lettura di prestiti e ritardi della propria classe
