# Changelog

Tutte le modifiche rilevanti a **e-Library** sono documentate in questo file.

Il formato si basa su [Keep a Changelog](https://keepachangelog.com/it/1.1.0/).

## [1.1.5]

### Aggiunto
- Esposta la procedura di attivazione studente nelle API REST stateless per Android (`api/index.php`, `openapi.yaml`, `API_SPEC.md`): `GET /v1/auth/activate/students`, `POST /v1/auth/activate/request` e `POST /v1/auth/activate/confirm` (con impostazione obbligatoria della password min. 8 caratteri)

### Corretto
- Risolta la falla nel flusso di attivazione studente: ora nel Passo 3 (`insert_code.html.php`) lo studente sceglie e conferma la propria password (min. 8 caratteri); `admin/student_manager.php` valida lunghezza e corrispondenza e `AccountManager::checkActivationCode($code, $newPassword)` salva la password (`password_hash`) solo dopo aver verificato la validità dell'OTP, prima di attivare l'account (`active = 1`)

## [1.1.4-1]

### Corretto
- Sostituita chiamata al metodo inesistente `MySQLConnection::getInsertId()` con `$stmt->insert_id` in `MobileAuthManager::createTokenPair()` (`lib/MobileAuthManager.php`), che impediva il completamento di `POST /v1/auth/login` dal client Android

## [1.1.4]

### Aggiunto
- Aggiunti `GET /v1/me/holds` e `GET/POST /v1/me/book-requests` in `api/_mobile_routes.php` (autenticazione Bearer `elat_*`) e abilitato l'accesso al catalogo Gruppo A (`/v1/books`, `/categories`, `/venues`, `/stats/summary`) anche tramite Bearer utente `elat_*` quando `API_PUBLIC_CATALOG=false`
- Aggiunto `API_SPEC.md` nella root del repository come riferimento unico verificato sul codice per lo sviluppo del client nativo Android

### Corretto
- Popolata correttamente la mappa `$availability` tramite `LoanManager::getBookAvailabilityByIds()` in `CatalogService::searchBooks()` (prima `GET /v1/books` restituiva sempre `available: true`)
- Aggiunto `b.work_id` alla `SELECT` e `GROUP BY` di `CatalogService::fetchSingleBook()` (prima `GET /v1/books/{bid}` e `/by-inventory/{code}` restituivano sempre `work_id: null`)
- Aggiunti `PUT, PATCH` agli header `Access-Control-Allow-Methods` in `ApiManager::applyCorsHeaders()`
- Allineati i nomi colonna di `rb_loans` in `sql/000_base_schema.sql` (`cid`, `reserved_at`, `loan_date`, `return_date`) allo schema reale di `LoanManager::ensureSchema()`
- Sostituito redirect hardcoded in `do_logout.php` con `ROOT_SITE`

## [1.1.3] — tag `v1.1`

### Aggiunto
- Aggiunto handler modulare api/_staff_routes.php (collegato in api/index.php) con gli endpoint REST stateless protetti da RBAC per Bibliotecario e Admin (Bearer elat_*): operazioni di banco sui prestiti (/v1/staff/loans, confirm, return, renew, holds), moderazione recensioni (/v1/staff/reviews), gestione richieste acquisto (/v1/staff/book-requests), badge e Recensore esperto (/v1/staff/students/expert, /v1/staff/users/{uid}/badges), statistiche avanzate (/v1/staff/stats) e impostazioni admin (/v1/admin/settings); aggiornati openapi.yaml, ROADMAP.md e tests/run_tests.php

## [1.1.2]

### Aggiunto
- Aggiunto handler modulare api/_mobile_routes.php (collegato in api/index.php) con gli endpoint REST stateless per Studente, Bibliotecario di classe e Docente protetti da RBAC sul token Bearer utente (elat_*): /v1/tags, /v1/books/{bid}/reviews (GET/POST), /v1/me/loans, /v1/me/reservations, /v1/me/holds, /v1/me/badges, /v1/me/reviews, /v1/me/favorites/toggle, /v1/me/lists (CRUD + items + libri esterni + target docente), /v1/me/shared-lists, /v1/classes, /v1/classes/{cid}/report (riusa LoanManager::getClassLoansReport(), senza email altrui per bibliotecario di classe) e /v1/classes/{cid}/reservations; aggiornati openapi.yaml, ROADMAP.md e tests/run_tests.php

## [1.1.1]

### Sicurezza
- Avviato supporto API REST stateless per client Android/mobile (Step 1): aggiunte tabelle rb_api_tokens e rb_api_2fa_challenges (sql/019_create_api_tokens.sql, sql/000_base_schema.sql, bin/migrate.php) e classe pura PHP lib/MobileAuthManager.php (token opachi hashati SHA-256 elat_*/elrt_* con rotazione refresh token, challenge 2FA el2fa_* con scadenza 5 minuti e max 5 tentativi)
- Aggiunti endpoint /v1/auth/login, /v1/auth/2fa/verify, /v1/auth/2fa/email-otp, /v1/auth/refresh, /v1/auth/logout e /v1/me in api/index.php (rate limiting via LoginSecurityManager e ApiManager, CORS esteso con PUT/PATCH); aggiornati openapi.yaml, ROADMAP.md e tests/run_tests.php

## [1.0] — tag `v1.0`

### Aggiunto
- Rilascio stabile v1.0: include tutte le funzionalità delle Fasi 1–4 della roadmap, Area Docente completa (v0.9.9–v0.9.11), vista compatta (v0.9.9.5), autenticazione a due fattori 2FA con TOTP, codici di recupero e fallback Email OTP (v0.9.10), e report sintetico stampabile/CSV per il bibliotecario di classe (v0.9.12)

## [0.9.12]

### Aggiunto
- Aggiunto report sintetico stampabile ed esportabile in CSV nell'area Bibliotecario di classe (class_librarian/report.php, class_librarian/report.html.php): riusa LoanManager::getClassLoansReport() con isolamento di classe ($managedCid), KPI riepilogativi, filtri Tutti/Con prestiti/In ritardo, ricerca rapida, stampa ottimizzata (@media print con intestazione dedicata) ed export CSV UTF-8 BOM compatibile Excel senza esporre email altrui; aggiornati class_librarian/menu.php, ROADMAP.md e tests/run_tests.php

## [0.9.11-2]

### Corretto
- Corretti i nomi delle colonne SQL di rb_loans in LoanManager::getClassLoansReport(): sostituiti l.requested_at e l.loaned_at con l.reserved_at e l.loan_date per corrispondere allo schema reale creato da LoanManager::ensureSchema()

## [0.9.11-1]

### Corretto
- Corretto nome colonna SQL in LoanManager::getClassLoansReport(): usato b.inventory AS inventory_code al posto di b.inventory_code (che causava il fallimento silenzioso della query dei prestiti nella vista docente teacher/class_loans.php)

## [0.9.11]

### Aggiunto
- Aggiunta vista sintetica in sola lettura di prestiti, prenotazioni e ritardi per classe nell'Area Docente: nuovo metodo LoanManager::getClassLoansReport($cid) con conteggio giorni di ritardo, nuove pagine teacher/class_loans.php e teacher/class_loans.html.php (selettore classe, KPI riepilogativi, filtri Tutti/Con prestiti/In ritardo, ricerca rapida e pulsante Stampa con @media print)

### Modificato
- Aggiornati teacher/menu.php, teacher/index.html.php, ROADMAP.md (sistemata anche la nota obsoleta sulla riga Studente) e tests/run_tests.php

## [0.9.10.3] — tag `v0.9.10`

### Sicurezza
- Completata autenticazione a due fattori (2FA): pagina personale di gestione account_2fa.php / account_2fa.html.php e endpoint AJAX account_2fa_manager.php (attivazione con QR code tramite qrcode-generator@1.4.4 e segreto testuale, verifica codice iniziale, 8 codici di recupero monouso con copia/stampa, rigenerazione e disattivazione con conferma), link "Sicurezza (2FA)" nel menu profilo (share/footer.php)
- Esposta policy two_factor_mode in admin/settings.php / settings.html.php con descrizione in italiano, aggiunti badge "2FA" e azione "Reset 2FA" (con j_alert confirm) in admin/users.php, admin/users.html.php e admin/user_manager.php; aggiornati ROADMAP.md e tests/run_tests.php

## [0.9.10.2]

### Modificato
- Aggiornati index-html.php e front.js?v=3 con modulo di verifica a 6 cifre, banner informativo, pulsante "Invia codice via email" (se MAIL_ENABLED), switch per codici di recupero e pulsante "Torna al login"

### Sicurezza
- Implementato flusso di login in 2 step per gli utenti con 2FA attiva: do_login.php crea la sessione pendente __pending_2fa__ (scadenza 5 minuti, senza promuovere __user__), nuovo endpoint do_login_2fa.php (verifica TOTP, codici di recupero monouso, invio e verifica email OTP con cooldown 30s, rate-limiting e audit su rb_login_attempts)

## [0.9.10.1]

### Sicurezza
- Base infrastrutturale per autenticazione a due fattori (2FA opzionale per tutti, fallback email OTP, senza dispositivo fidato): tabelle rb_user_2fa, rb_user_2fa_recovery_codes e rb_user_2fa_email_otp (sql/018_create_two_factor.sql, sql/000_base_schema.sql, bin/migrate.php) e seed two_factor_mode='optional' in rb_settings
- Implementata classe pura PHP lib/TwoFactorManager.php (TOTP RFC 6238 SHA-1 con anti-replay last_used_timestep, cifratura segreto AES-256-GCM via APP_2FA_KEY, 8 codici di recupero monouso hashati e fallback email OTP 6 cifre valido 10 minuti), documentata APP_2FA_KEY in .env.example e creato script CLI di emergenza bin/reset_2fa.php; aggiunti vettori di test RFC 6238 in tests/run_tests.php

## [0.9.9.5]

### Aggiunto
- Aggiunta vista "compatta" (una riga per elemento, senza copertina per i libri e senza avatar grande per utenti/alunni) mantenendo la vista a schede come default: stili centralizzati in css/base/reg.css, helper window.initViewModeToggle() in js/page.js e partial riutilizzabile share/view_mode_toggle.php con preferenze separate in localStorage e anti-flash al caricamento

### Modificato
- Toggle Griglia/Compatta attivato su tutti i cataloghi libri (librarian/library.html.php, student/books.html.php, class_librarian/catalog.html.php, teacher/books.html.php), sulla lista utenti (admin/users.html.php) e sugli elenchi alunni di classe (admin/class_students.html.php); aggiornati cache-busting (reg.css?v=15, page.js?v=2), ROADMAP.md e tests/run_tests.php

## [0.9.9.4-1]

### Rimosso
- Pulizia debito tecnico minore (sezioni 3.A e 3.C della ROADMAP): rimossi file legacy non referenziati login.php e login.html.php (il login attivo usa index.php -> do_login.php)
- Rese compatibili le entità legacy con entrambi i wrapper DB (MySQLDataLoader e MySQLConnection): Archive::normalizeSingleRow() in Room::loadFields() e Venue::loadFields(), rimosso typehint rigido MySQLDataLoader in SchoolClass::__construct(), e aggiunto alias Venue::getRoomsNumber() (mantenendo getRooomsNumber() deprecato)

## [0.9.9.4] — tag `v0.9.9`

### Aggiunto
- Implementate le recensioni del docente senza vincolo di prestito preventivo (fino a 3000 caratteri, contrassegnate con is_teacher = 1 e badge "Docente"): migrazione sql/017_teacher_reviews.sql, aggiornamento sql/000_base_schema.sql, ReviewManager::ensureSchema(), isTeacherAutoApproveEnabled() e submitTeacherReview()
- Aggiunta impostazione teacher_reviews_auto_approve in rb_settings con valore predefinito 1 (pubblicazione immediata senza moderazione), esposta in admin/settings.html.php con descrizione in italiano

### Corretto
- Aggiunti endpoint teacher/review_manager.php, pulsante "Recensisci" + modale 1–5 stelle/3000 caratteri in teacher/books.php / books.html.php, badge cyan "Docente" in librarian/reviews.html.php e corretto nome colonna student_uid nel contatore recensioni di teacher/index.php

## [0.9.9.3-2]

### Aggiunto
- Aggiunti destinatari multipli (gradi/anni e più classi contemporaneamente, oltre a "Tutta la scuola") per le liste di lettura del docente: nuova tabella rb_reading_list_targets (sql/016_reading_list_targets.sql, sql/000_base_schema.sql e auto-migrazione in ReadingListManager::ensureSchema()) con retrocompatibilità verso target_class_id
- Aggiunti ReadingListManager::formatYearLabel() e getTargetsForLists(), estesi createTeacherList(), updateListSharing(), getSharedListsForStudent($cid, $year), getSharedListBooks($listId, $cid, $year) e deleteList()
- Aggiunto selettore a chip multi-select (Generale / Gradi / Classi) in teacher/lists.html.php (sia in Nuova lista sia in Impostazioni e condivisione) con aggiornamento di teacher/list_manager.php, teacher/lists.php, student/_bootstrap.php ($studentYear), student/lists.php e student/lists.html.php

## [0.9.9.3-1]

### Aggiunto
- Miglioramento UX/raggruppamento visivo delle liste di lettura (Opzione A): in teacher/lists.html.php reso richiudibile il form "Nuova lista o percorso tematico" e racchiusi intestazione lista, toolbar impostazioni/libro esterno ed elenco volumi in un'unica card con accento cyan; in student/lists.html.php racchiusi i "Percorsi consigliati dai docenti" in un riquadro dedicato cyan e il contenuto della lista attiva in un'unica card

## [0.9.9.3]

### Aggiunto
- Estesa tabella rb_reading_lists con description, is_shared e target_class_id (sql/015_reading_lists_sharing.sql, sql/000_base_schema.sql e migrazione automatica in ReadingListManager::ensureSchema())
- Aggiunti in ReadingListManager: createTeacherList(), updateListSharing(), getSharedListsForStudent() e getSharedListBooks() (riutilizzando il merge PHP collation-safe)
- Aggiunto modulo Liste di lettura in Area Docente (teacher/lists.php, teacher/lists.html.php, teacher/list_manager.php) con condivisione per classe o tutta la scuola, libri fuori catalogo (ext_*), rilevamento automatico ISBN con "Collega al catalogo" e pulsante "Richiedi acquisto"; aggiunto selettore "+ Aggiungi a lista..." su teacher/books.html.php, link in teacher/menu.php e teacher/index.html.php
- Aggiunta sezione "Percorsi consigliati dai docenti" in sola lettura in student/lists.php / lists.html.php filtrata automaticamente per classe dello studente e liste d'istituto

## [0.9.9.2]

### Aggiunto
- Aggiunti Catalogo in sola lettura (teacher/books.php, teacher/books.html.php) con filtri per categoria/disponibilità, paginazione server-side, ricerca rapida, tag, segnatura, valutazioni medie e privacy garantita (getBookAvailabilityByIds senza dati nominativi)
- Aggiunto modulo Richieste di acquisto docente (teacher/book_requests.php, teacher/book_requests.html.php, teacher/book_request_manager.php) su rb_book_requests con annullamento delle richieste in attesa tramite j_alert('confirm') e aggiornamento di teacher/menu.php e teacher/index.html.php (KPI cliccabili e ricerca rapida)

## [0.9.9.1-2]

### Aggiunto
- Aggiunta voce "Area Docente" nel menu di cambio profilo (share/footer.php) ed etichetta "Area Docente" nell'header (share/header.php) quando $_SESSION['area'] === 'teacher'

### Corretto
- Corretto comportamento chiusura del menu #profile_menu in share/footer.php: toggle cliccando sul profilo, chiusura cliccando in qualsiasi punto della pagina (senza bloccare i link con preventDefault()) e chiusura con tasto Escape

## [0.9.9.1-1]

### Modificato
- Uniformato il nome del ruolo in rb_roles (rid = 5) da 'Docente' a 'teacher' in sql/014_add_teacher_role.sql (con ON DUPLICATE KEY UPDATE per aggiornare anche i DB già migrati), sql/000_base_schema.sql, bin/migrate.php e tests/run_tests.php; lasciata invariata l'etichetta italiana 'Docente' nell'interfaccia (User::getHumanReadableRole(), welcome.php, teacher/)

## [0.9.9.1]

### Aggiunto
- Avviata l'Area Docente (teacher/, tema cyan) con nuovo ruolo Docente (User::$TEACHER = 5, sql/014_add_teacher_role.sql, sql/000_base_schema.sql, bin/migrate.php) e label leggibile in User::getHumanReadableRole() (aggiunta anche label per Bibliotecario di classe = 4)
- Aggiunti mapping tema 'teacher' => 'cyan' e rilevamento /teacher/ in getTheme() (lib/functions.lib.php), card "Docente" in welcome.php, supporto al ruolo Docente in admin/users.php, admin/users.html.php e admin/user.html.php, e shell iniziale teacher/_bootstrap.php, teacher/menu.php, teacher/index.php / index.html.php; aggiornati ROADMAP.md e tests/run_tests.php

## [0.9.8.17]

### Aggiunto
- Aggiunti in ReadingListManager: normalizeIsbn(), findCatalogMatchesByIsbn() (rileva automaticamente se un libro esterno inserito in lista è entrato nel frattempo in rb_books confrontando l'ISBN) e linkExternalItemToBook() (collega la voce al libro a catalogo e gestisce automaticamente eventuali duplicati nella stessa lista)
- Aggiunta azione link_external_book in student/list_manager.php e aggiornata student/lists.php / lists.html.php: pulsante diretto "Richiedi acquisto" (invia titolo/autore/ISBN/note a student/book_request_manager.php -> rb_book_requests previa conferma j_alert('confirm')) e badge + pulsante "Collega al catalogo" quando viene trovata una corrispondenza ISBN; aggiornata ROADMAP.md

## [0.9.8.16-1]

### Corretto
- Correzione bug liste di lettura mostrate vuote nonostante il contatore > 0 in ReadingListManager::getListBooks(): eliminati COALESCE/NULLIF cross-tabella tra rb_books e rb_reading_list_items (che causavano errore MySQL "Illegal mix of collations"), spostando il merge dei campi in PHP con fallback automatico se le colonne ext_* non sono ancora presenti

## [0.9.8.16]

### Aggiunto
- Aggiunto supporto per libri non presenti in catalogo nelle liste di lettura (Opzione A): rb_reading_list_items.bid ora nullable + colonne ext_title, ext_author, ext_isbn, ext_notes (sql/013_reading_list_external_books.sql, sql/000_base_schema.sql e migrazione automatica in ReadingListManager::ensureSchema())
- Aggiunti addExternalBookToList(), removeItemFromList() e LEFT JOIN rb_books in ReadingListManager::getListBooks(); aggiunte azioni add_external_book / remove_item in student/list_manager.php e form compatto "Aggiungi un libro non presente in catalogo" con badge "Non in catalogo" e link "Richiedi acquisto" in student/lists.html.php; aggiornata ROADMAP.md

## [0.9.8.15]

### Aggiunto
- Implementati preferiti e liste di lettura personali lato studente con tabelle rb_reading_lists e rb_reading_list_items (sql/012_create_rb_reading_lists.sql, sql/000_base_schema.sql, bin/migrate.php) e classe lib/ReadingListManager.php (lista predefinita "Preferiti" non eliminabile, liste personalizzate, owner_uid già pronto per future liste docente v0.9.9)
- Aggiunti endpoint AJAX student/list_manager.php, pagina student/lists.php / lists.html.php ("Preferiti e liste" in student/menu.php, eliminazione liste con modale j_alert('confirm')) e pulsante cuoricino + selettore "+ Lista..." sulle card di student/books.php / books.html.php; aggiornata ROADMAP.md

## [0.9.8.14]

### Sicurezza
- Implementato backup/export completo del database da interfaccia web in Area Amministrazione (admin/backup.php, admin/backup.html.php, card in admin/utilities.html.php e match in admin/menu.php): dump SQL puro PHP via mysqli (senza dipendere da mysqldump), streaming a blocchi, selezione tabelle, opzione DROP TABLE IF EXISTS, opzione solo struttura e compressione .sql.gz (Gzip) protetto da check_role(ADMIN) e CSRF; aggiornata ROADMAP.md

## [0.9.8.13]

### Aggiunto
- Implementati rate-limiting sul login web e log dei tentativi di accesso (falliti, bloccati, riusciti; nessuna password memorizzata) con tabella rb_login_attempts (sql/011_create_rb_login_attempts.sql, sql/000_base_schema.sql, bin/migrate.php) e classe lib/LoginSecurityManager.php (max 5 falliti per account o 10 per IP in 15 minuti, pensato per reti scolastiche condivise)
- Integrato controllo in do_login.php con risposta HTTP 429 + header Retry-After e aggiunta pagina Area Amministrazione admin/login_logs.php / login_logs.html.php (filtri a pillole, pulizia voci > 30 gg con modale j_alert('confirm') e voce "Log accessi" in admin/menu.php); aggiornata ROADMAP.md

## [0.9.8.12]

### Aggiunto
- Ottimizzazione performance punto 3.B della ROADMAP: aggiunto throttle per sessione e per richiesta su LoanManager::expireStaleReservations() (LOAN_EXPIRE_THROTTLE_SECONDS=300, forzato con $force=true in bin/send_notifications.php)
- Aggiunto flag AUTO_MIGRATE_SCHEMA (default true per retrocompatibilità) in .env.example e lib/define.php, parametro $force = false su ensureSchema() in Book, LoanManager, TagManager, ApiManager, NotificationManager, ReviewManager e BadgeManager, e nuovo script CLI esplicito bin/migrate.php per disattivare le query DDL a runtime in produzione

## [0.9.8.11]

### Aggiunto
- Aggiunti helper Archive::normalizeRows() e Archive::normalizeSingleRow() in lib/Archive.php per rendere getBookFromId() e updateRooms() compatibili sia con MySQLDataLoader (array) sia con MySQLConnection (mysqli_result)
- Aggiornati tests/run_tests.php e ROADMAP.md (aggiunta Fase 4 Community & Didattica con futura Area Docente v0.9.9 ed esito audit file legacy del punto 3.C)

### Corretto
- Corretto refuso $avalaible -> $available (isAvailable() / setAvailable()) in lib/Book.php mantenendo alias deprecati isAvalaible() / setAvalaible() per retrocompatibilità

## [0.9.8.10-1]

### Modificato
- Sostituiti tutti i window.confirm nativi con il modale di conferma integrato j_alert('confirm', ...) (#confirm / #okbutton / #nobutton) in librarian/badges.html.php, librarian/reviews.html.php, student/books.html.php (con escape HTML sul titolo), student/loans.html.php e admin/year_rollover.html.php

## [0.9.8.10]

### Aggiunto
- Implementati badge / traguardi di lettura automatici e badge speciale "Recensore esperto" (assegnabile solo da bibliotecario/admin) con tabella rb_user_badges (sql/010_create_rb_user_badges.sql e aggiornamento sql/000_base_schema.sql) e classe lib/BadgeManager.php
- Estesa colonna rb_reviews.comment da VARCHAR(600) a TEXT (con migrazione automatica in ReviewManager::ensureSchema()): i Recensori esperti possono inviare recensioni fino a 3000 caratteri (contatore live in student/loans.html.php)
- Aggiunta impostazione configurabile expert_reviews_auto_approve in rb_settings (default 0, esposta subito in admin/settings.php con descrizione in italiano): se impostata a 1, le recensioni dei Recensori esperti vengono pubblicate immediatamente senza moderazione
- Aggiunte pagine student/badges.php / badges.html.php ("I miei badge" in student/menu.php) e librarian/badges.php / badges.html.php / badge_manager.php ("Badge" in librarian/menu.php)

## [0.9.8.9]

### Aggiunto
- Implementate recensioni brevi e valutazioni moderate (1–5 stelle) riservate agli studenti che hanno preso in prestito il libro (rb_loans status active/returned): nuova tabella rb_reviews (sql/009_create_rb_reviews.sql, aggiunta anche in sql/000_base_schema.sql) e classe lib/ReviewManager.php con ensureSchema(), submitReview() (con ri-moderazione automatica in modifica), moderate(), deleteReview() e medie approvate
- Aggiunto endpoint student/review_manager.php e modale stelline + commento (max 600 caratteri) in student/loans.php / loans.html.php; mostrata valutazione media approvata sulle card del catalogo studente (student/books.php / books.html.php)
- Aggiunta pagina di moderazione in Area Biblioteca (librarian/reviews.php, reviews.html.php, review_manager.php e voce "Recensioni" in librarian/menu.php)

## [0.9.8.8-2]

### Modificato
- Allineata definizione e seed di rb_settings in sql/000_base_schema.sql allo schema reale dell'app (colonna readonly invece di description; chiavi max_loans_per_student, reservation_days, loan_days, max_renewals_per_loan, renewal_days, student_can_reserve)

## [0.9.8.8-1]

### Aggiunto
- Richiamato LoanManager::ensureSchema() in admin/settings.php così le variabili prestiti/prenotazioni (inclusa student_can_reserve) compaiono subito in Amministrazione -> Impostazioni; aggiunte descrizioni sintetiche in italiano sotto le chiavi note in admin/settings.html.php

## [0.9.8.8]

### Aggiunto
- Implementata prenotazione self-service studente (opzionale) controllata dall'impostazione rb_settings student_can_reserve (default 0 = disabilitato; aggiunta in LoanManager::ensureSchema(), LoanManager::getConfig() e seed sql/000_base_schema.sql)
- Aggiunto endpoint AJAX student/reservation_manager.php (create_reservation / cancel_reservation, strict ownership e blocco 403 se disattivato), esposti $studentCid e $canSelfReserve in student/_bootstrap.php, pulsante "Prenota" sulle card disponibili in student/books.html.php e pulsante "Annulla" sulle prenotazioni attive in student/loans.html.php

## [0.9.8.7.6] — tag `v0.9.8.7`

### Aggiunto
- Aggiunto sql/000_base_schema.sql (schema completo e idempotente comprensivo delle migrazioni 001–008 e seed ruoli/impostazioni per nuove installazioni da zero)
- Aggiunta suite di test automatici senza dipendenze esterne (tests/run_tests.php) integrata nella GitHub Action .github/workflows/php-lint.yml

### Sicurezza
- Aggiunto openapi.yaml (specifica OpenAPI 3.0.3 completa di tutti gli endpoint REST /api/v1, schemi di autenticazione, paginazione, rate limit ed errori)

## [0.9.8.7.5-1]

### Rimosso
- Rinnovato import massivo studenti da CSV in Area Amministrazione (admin/insert_users.php, admin/insert_users.html.php): email e classe obbligatorie (verifica esistenza classe e validità email), nome e cognome facoltativi, rimosso vecchio uploader iframe (che aveva discordanza tra separatore ';' documentato e ',' nel codice), aggiunti modello CSV scaricabile (?export=template), auto-rilevamento separatore/BOM UTF-8, alias intestazioni italiano/inglese, scelta stato iniziale account, salto email duplicate e modalità simulazione (dry-run) con anteprima e log credenziali

## [0.9.8.7.5]

### Aggiunto
- Aggiunta pagina Import / Export e Reportistica in Area Biblioteca (librarian/import_export.php, import_export.html.php e voce "Import / Export" in librarian/menu.php)

### Modificato
- Export CSV compatibili Excel (UTF-8 con BOM, separatore ';', protezione da formula injection): catalogo completo, prestiti attivi/prenotazioni, ritardi per classe, inventario annuale e modello CSV pronto per l'importazione
- Importazione massiva libri da CSV con auto-rilevamento separatore (';' o ','), alias intestazioni italiano/inglese, associazione automatica categorie/tag esistenti, collocazione predefinita, salto duplicati per ISBN e modalità simulazione (anteprima senza scrivere sul DB)

## [0.9.8.7.4]

### Aggiunto
- Implementate statistiche avanzate biblioteca (lib/StatsService.php, librarian/stats.php, librarian/stats.html.php e voce "Statistiche" in librarian/menu.php): filtri periodo (1/3/6/12 mesi o tutto), KPI riepilogativi, grafico andamento mensile prestiti/restituzioni in CSS puro (zero CDN esterni), classifiche libri più prestati, classi più attive, categorie, tag e volumi mai prestati, con supporto stampa report

### Sicurezza
- Implementata procedura guidata di passaggio anno scolastico in Area Amministrazione (admin/year_rollover.php, year_rollover.html.php, year_rollover_manager.php e voce "Passaggio anno" in admin/menu.php): creazione/attivazione nuovo anno, promozione automatica o archiviazione personalizzabile per singola classe (con preset grado finale 3ª/5ª/max), elenco e blocco di sicurezza su prestiti/prenotazioni ancora aperti ed esecuzione atomica in transazione MySQL

## [0.9.8.7.3-2]

### Rimosso
- Rimossa chiamata duplicata xhr.setRequestHeader('X-CSRF-Token', ...) in librarian/notifications.html.php che concatenava due volte il token ("token, token") insieme all'hook globale di lib/csrf.php (csrf_script())

## [0.9.8.7.3-1]

### Corretto
- Correzione errore token CSRF non valido/scaduto sui pulsanti "Simulazione (dry-run)" e "Esegui controllo promemoria" in librarian/notifications.html.php (utilizzati csrf_token() e il campo _csrf_token attesi da lib/csrf.php)

## [0.9.8.7.3]

### Aggiunto
- Implementato sistema di notifiche email automatiche (scadenza imminente, prestiti in ritardo settimanali, promemoria ritiro prenotazione e disponibilità da lista d'attesa) con tabella di audit/deduplica rb_notifications (sql/008_create_rb_notifications.sql e creazione automatica in lib/NotificationManager.php::ensureSchema())
- Aggiunta configurazione ambiente MAIL_ENABLED (default false), MAIL_FROM, MAIL_FROM_NAME e MAIL_DUE_SOON_DAYS in .env.example e lib/define.php; introdotto script cron CLI bin/send_notifications.php (con opzione --dry-run)
- Aggiunta pagina Area Biblioteca librarian/notifications.php / notifications.html.php, endpoint AJAX librarian/notification_manager.php (simulazione dry-run e invio manuale) e voce "Notifiche email" in librarian/menu.php; integrato hook automatico in LoanManager::returnLoan() alla promozione dalla lista d'attesa

## [0.9.8.7.2-1]

### Aggiunto
- Aggiunto pulsante "Lista d'attesa" direttamente sulle card dei libri occupati nel catalogo del bibliotecario di classe (class_librarian/catalog.html.php), riutilizzando il modale esistente in modalità create_hold (con titolo, pulsante e testo informativo adattati e opzioni studente abilitate per chi è già al limite prestiti)

## [0.9.8.7.2]

### Aggiunto
- Implementata lista d'attesa (Hold Queue) FIFO con tabella rb_holds (sql/007_create_rb_holds.sql e creazione automatica in lib/LoanManager.php::ensureSchema()): nuovi metodi createHold(), cancelHold(), getWaitingHoldsCount() e getHoldsList()
- Aggiunte azioni create_hold / cancel_hold in librarian/loan_manager.php e class_librarian/reservation_manager.php (con enforceClassScope) e nuova scheda "Lista d'attesa" con posizione in coda (#1, #2, ...) e rimozione in librarian/loans.php (con form rapido per libri occupati) e class_librarian/reservations.php

### Modificato
- Promozione automatica alla restituzione (LoanManager::returnLoan()): quando un libro con studenti in coda viene restituito, il primo in attesa (FIFO) riceve automaticamente una prenotazione attiva in rb_loans (stato hold -> promoted); bloccato anche il rinnovo prestito (LoanManager::renewLoan()) se esiste almeno una voce in lista d'attesa per lo stesso libro

## [0.9.8.7.1]

### Aggiunto
- Implementato supporto copie multiple per opera tramite raggruppamento work_id non distruttivo su rb_books (sql/006_add_book_work_id.sql e migrazione automatica Book::ensureSchema() in lib/Book.php): ogni copia fisica mantiene il proprio bid, codice inventario immutabile LIB-NNNNN, collocazione, stato di conservazione e stato prestito senza modifiche breaking a rb_loans, etichette QR/barcode o API esterne
- Aggiunti Book::getCopiesByBookId() e Book::duplicateAsCopy() (copia metadati, copertina, categoria e tag su 1..20 nuove copie in transazione), action duplicate_copy in librarian/book_manager.php e nuova card "Copie di questo titolo" con modale "Aggiungi copia" in librarian/book.php / book.html.php

### Modificato
- Aggiornati lib/Archive.php e lib/CatalogService.php per esporre work_id nei metadati libro e nelle API catalogo

## [0.9.8.6]

### Modificato
- Introdotta paginazione server-side riutilizzabile (share/pagination.php, styled con variabili CSS del tema corrente) su tutti i cataloghi e gli elenchi prestiti/prenotazioni
- Paginati a 24 volumi/pagina i cataloghi bibliotecario (librarian/library.php, library.html.php), studente (student/books.php, books.html.php) e bibliotecario di classe (class_librarian/catalog.php, catalog.html.php) con filtro disponibilità spostato in SQL e caricamento disponibilità scoped tramite LoanManager::getBookAvailabilityByIds() senza dati personali
- Paginati a 30 righe/pagina prestiti bibliotecario (librarian/loans.php, loans.html.php) e prenotazioni/prestiti di classe (class_librarian/reservations.php, reservations.html.php) rimuovendo i vecchi limiti fissi LIMIT 300 e LIMIT 200

## [0.9.8.5.1]

### Aggiunto
- Aggiunta scansione QR/barcode da fotocamera in librarian/loans.html.php (pulsante "Fotocamera" e modale dedicato con html5-qrcode@2.3.8 client-side, zero upload immagini): legge QR code, Code 39 (LIB-NNNNN), EAN-13/EAN-8 (ISBN) e Code 128, chiude automaticamente la fotocamera a lettura riuscita e avvia immediatamente runDeskLookup() mostrando le azioni rapide sul volume; gestiti anche controllo HTTPS, errori permesso/dispositivo e chiusura con Escape o clic esterno

## [0.9.8.5]

### Aggiunto
- Nuova pagina stampa etichette QR/Barcode A4 in Area Biblioteca (librarian/labels.php, labels.html.php, voce "Etichette QR/Barcode" in librarian/menu.php e pulsante "Stampa etichette" in librarian/library.html.php): filtri per ricerca, categoria e locale, selezione singola o massiva, scelta formato (QR + Barcode, solo QR, solo Barcode, solo segnatura) e colonne A4 (2/3/4), generazione QR client-side (qrcode-generator@1.4.4, nessun invio dati all'esterno), barcode Code 39 SVG nativo in PHP per codici LIB-NNNNN e foglio CSS @media print dedicato
- Aggiunta modalità "Scansione rapida" al banco prestiti (action lookup_scan in librarian/loan_manager.php e barra scanner in librarian/loans.html.php): accetta codice inventario LIB-NNNNN, ISBN o ID libro da lettore USB o digitazione manuale e mostra scheda istantanea con azioni rapide (Conferma consegna, Registra restituzione, Rinnova o Avvia prestito diretto precompilato)

## [0.9.8.4.2]

### Corretto
- Correzione errore HTTP 500 in librarian/loan_manager.php su action=renew_loan: ripristinato il metodo renewLoan() mancante in lib/LoanManager.php (andato perso durante l'edit precedente)

## [0.9.8.4.1]

### Aggiunto
- Implementato il rinnovo prestiti in lib/LoanManager.php (renewLoan() con lock FOR UPDATE, controllo limite rinnovi, blocco se esiste una prenotazione in attesa ed estensione dalla scadenza se futura o da oggi se scaduto), con colonna renewals_count su rb_loans (sql/001_create_rb_loans.sql e migrazione automatica ALTER TABLE in ensureSchema()) e variabili configurabili in rb_settings: max_renewals_per_loan (default 1, 0 = disabilitato) e renewal_days (default 15)
- Aggiunto action renew_loan in librarian/loan_manager.php e aggiornata la UI librarian/loans.html.php con riepilogo policy rinnovi in testata, badge "Rinnovato X/Y", pulsante "Rinnova" con conferma e inclusione di renewals_count in getLoanById() / getStudentLoans()

## [0.9.8.4]

### Aggiunto
- Estesi metadati del catalogo libri (sql/005_add_book_metadata.sql e migrazione automatica Book::ensureSchema() in lib/Book.php): aggiunte e persistite le colonne isbn (con indice idx_books_isbn), pages, publication_year, language, synopsis e book_condition (good/worn/damaged/lost); aggiornati lib/Archive.php, librarian/book.php e librarian/book_manager.php
- Nuovo endpoint server-side di lookup ISBN (librarian/isbn_lookup.php) basato su Open Library Books API e nuova barra ISBN con pulsante "Cerca da ISBN" in librarian/book.html.php (precompilazione automatica di titolo, autore, editore, anno, pagine, lingua e sinossi; precompilazione ISBN anche dalla conversione di una richiesta di acquisto)

### Modificato
- Aggiornato lib/CatalogService.php per includere isbn nella ricerca API ed esporre isbn, pages, publication_year, language, synopsis e condition nei risultati catalogo

## [0.9.8.3-2]

### Aggiunto
- Aggiunto fallback dirname(__DIR__) per document_root, creazione automatica di images/covers, gestione errori upload/move_uploaded_file in lib/UploadManager.php e admin/upload_manager.php, e cache-busting ../js/page.js?v=2 in librarian/book.html.php

### Modificato
- Resa case-insensitive la verifica delle estensioni immagine in lib/UploadManager.php (strtolower(pathinfo(...))) per accettare anche file .JPG/.JPEG/.PNG/.GIF

### Corretto
- Correzione upload copertina in modifica/inserimento libro (js/page.js, admin/upload_manager.php): aggiornati background_process(), loaded() e loaded_with_error() ai selettori .modern_modal_title / .modern_modal_badge i con fallback legacy e controlli null-safe (evita il TypeError che bloccava document.forms[0].submit()), passati messaggio/timeout validi a parent.loading() e chiusa correttamente la finestra di attesa a fine upload

## [0.9.8.3-1]

### Aggiunto
- Aggiunta colonna nullable book_id con indice idx_book_requests_book su rb_book_requests (sql/004_create_api_tables.sql e migrazione automatica ALTER TABLE in lib/ApiManager.php::ensureSchema()) per collegare la richiesta di acquisto al libro creato a catalogo
- Abilitata la conversione diretta in libro anche per le richieste già segnate come "acquired" purché non ancora collegate a un libro (librarian/book.php, librarian/book_requests.html.php); al salvataggio (librarian/book_manager.php) viene salvato book_id tramite updateBookRequestStatus() e la UI sostituisce il pulsante "Converti in libro" con "Vedi libro (LIB-NNNNN)" evitando duplicati accidentali

## [0.9.8.3]

### Aggiunto
- Ottimizzata la verifica disponibilità catalogo in lib/LoanManager.php (nuovo metodo getBookAvailabilityByIds($bids, $includeStudent = false)) e lib/CatalogService.php (searchBooks() e fetchSingleBook()): interroga solo gli ID necessari senza caricare tutti i prestiti del DB e senza JOIN su rb_users nelle letture API privacy-safe
- Fissata la versione CDN di material-components-web a 14.0.0 in 54 template PHP al posto di @latest e aggiunta workflow GitHub Actions (.github/workflows/php-lint.yml) per controllo sintassi php -l automatico su push e pull request

### Corretto
- Bloccata l'eliminazione dei libri con prestiti o prenotazioni aperte (reserved/active) in lib/Book.php::delete() con gestione esplicita dell'errore in librarian/book_manager.php (messaggio JSON chiaro al bibliotecario ed evita prestiti orfani)

## [0.9.8.2]

### Aggiunto
- Nuovo form e riepilogo richieste di acquisto per l'Area Studente (student/book_requests.php, book_requests.html.php, book_request_manager.php, voce "Suggerisci un libro" in student/menu.php): invio titolo/autore/ISBN/email/note con compilazione automatica di nome e classe, stato in tempo reale delle proprie richieste e annullamento delle richieste in attesa
- Nuovo form e riepilogo richieste di acquisto per l'Area Bibliotecario di classe (class_librarian/book_requests.php, book_requests.html.php, book_request_manager.php, voce "Richieste acquisto" in class_librarian/menu.php): invio per sé o per un compagno della propria classe (con controllo class scope lato server), elenco di tutte le richieste della classe e annullamento di quelle in attesa
- Aggiunta colonna nullable requester_uid con indice su rb_book_requests (sql/004_create_api_tables.sql e migrazione automatica ALTER TABLE in lib/ApiManager.php::ensureSchema()); esteso createBookRequest() e aggiunti i metodi listBookRequestsByUser(), listBookRequestsByClass() e cancelOwnBookRequest()

## [0.9.8.1]

### Aggiunto
- Nuova UI di gestione richieste di acquisto/suggerimenti titolo in Area Biblioteca (librarian/book_requests.php, book_requests.html.php, book_request_manager.php) con filtri a pillole con conteggi (In attesa, Approvate, Acquisite, Rifiutate, Tutte), ricerca live, visualizzazione ISBN/richiedente/client API/note/gestore, cambio stato (Approva, Segna acquisita, Rifiuta, Ripristina) ed eliminazione con conferma
- Integrata la conversione diretta da richiesta di acquisto a nuovo libro a catalogo (librarian/book.php?book_id=0&request_id={id}, book.html.php, book_manager.php): banner informativo, precompilazione automatica di titolo e autore e aggiornamento automatico dello stato della richiesta ad "acquired" al salvataggio del volume
- Esteso lib/ApiManager.php con costanti di stato REQUEST_STATUS_* e metodi interni getBookRequestStatuses(), getBookRequestCounts(), getBookRequestById(), listBookRequestsForAdmin(), updateBookRequestStatus() e deleteBookRequest(), mantenendo privacy-safe le risposte pubbliche delle API esterne; aggiunta voce "Richieste acquisto" in librarian/menu.php

## [0.9.8]

### Aggiunto
- Nuove API esterne REST JSON stateless sotto /api/v1/ (api/_bootstrap.php, api/index.php, api/.htaccess, sql/004_create_api_tables.sql) con documentazione e snippet rewrite Nginx in README.md: Gruppo A catalogo privacy-safe (health, books, books/{bid}, books/by-inventory/{code}, categories, venues, stats/summary), Gruppo B consultazione prestiti (loans/{id}, students/{student_uid}/loans, classes/{cid}/loans), Gruppo C prenotazioni (POST /reservations, DELETE /reservations/{id}) e Gruppo D richieste di acquisto/suggerimenti titolo (GET/POST /book-requests)
- Nuovo pannello di amministrazione API esterne (admin/api_clients.php, admin/api_client_manager.php, admin/api_logs.php, voce in admin/menu.php) con generazione/rigenerazione chiavi mostrate una sola volta, sospensione client, filtri log e pulizia storico; nuove variabili opzionali in lib/define.php e .env.example (API_ENABLED, API_PUBLIC_CATALOG=false, API_DEFAULT_RATE_LIMIT, API_LOG_RETENTION_DAYS)
- Esteso lib/LoanManager.php con parametro opzionale enforceClassScope=true su createReservation() e helper getLoanById() / getStudentLoans() per supportare gli endpoint API senza alterare i flussi web esistenti

### Modificato
- Gestore chiamate esterne in lib/ApiManager.php e servizio catalogo condiviso in lib/CatalogService.php con chiavi API salvate solo come prefisso + hash SHA-256, scope granulari (catalog:read, loans:read, reservations:write, requests:read, requests:write), domini CORS, IP allowlist, rate limiting al minuto su MySQL, audit logging e creazione automatica tabelle (rb_api_clients, rb_api_logs, rb_api_rate_limits, rb_book_requests)

## [0.9.7]

### Modificato
- Migrazione automatica di tabelle rb_tags preesistenti in lib/TagManager.php (ensureSchema()): aggiunge automaticamente le colonne mancanti name, slug e color (copiando eventuali valori legacy da tag/tag_name/label/title/description e popolando gli slug univoci) ed esegue ensureSchema() prima di BEGIN in librarian/tag_manager.php
- Aggiornato sql/003_create_rb_tags.sql con i comandi ALTER TABLE manuali per name, slug e color

## [0.9.6]

### Aggiunto
- Implementata la gestione completa dei tag per i libri (lib/TagManager.php, sql/003_create_rb_tags.sql) con creazione automatica delle tabelle rb_tags e rb_books_tags se l'utente DB ha permessi DDL, slug univoco normalizzato, palette colori accessibile e caricamento batch getTagsMapForBooks()
- Nuove pagine e API per il docente bibliotecario (librarian/tags.php, tag.php, tag_manager.php): ricerca live, badge colorati, conteggio libri associati, creazione/modifica/eliminazione con conferma e pulizia automatica delle associazioni alla cancellazione del libro (lib/Book.php)
- Esposti i badge tag e la ricerca live per tag nei cataloghi bibliotecario (librarian/library.php), studente (student/books.php) e bibliotecario di classe (class_librarian/catalog.php), con filtro combinabile ?tid= lato bibliotecario; nuovi stili in css/base/reg.css?v=14

### Modificato
- Integrata l'assegnazione multipla dei tag nella scheda libro (librarian/book.php, book.html.php, book_manager.php) con selettore a pillole e creazione rapida inline via AJAX

## [0.9.5]

### Aggiunto
- Aggiunto il calcolo dinamico della collocazione (segnatura) tramite Archive::formatShelfmark() in lib/Archive.php a partire dai codici esistenti di sede, locale, armadio e scaffale (es. NIV-R01-A03-S2), esposta e ricercabile nei cataloghi bibliotecario (librarian/library.php), studente (student/books.php) e bibliotecario di classe (class_librarian/catalog.php) oltre che nella scheda libro (librarian/book.php)

### Corretto
- Nuovo sistema di codifica inventario immutabile LIB-NNNNN (5 cifre) indipendente dalla categoria, con generazione atomica dopo INSERT in lib/Book.php tramite insert_id (risolto il rischio collisione su MAX(bid)+1), immutabilità del campo inventory in update() e aggiornamento corretto della colonna bookcase

### Rimosso
- Rimosso il trigger JS sul cambio categoria e la validazione client-side del codice in librarian/book.html.php, aggiornati i testi informativi in librarian/category.html.php e aggiunto lo script SQL opzionale sql/002_migrate_inventory_codes.sql per la conversione dei vecchi codici

## [0.9.4]

### Aggiunto
- Nuova area Studente (student/index.php, books.php, loans.php, menu.php, _bootstrap.php) con tema fisso teal (getTheme('student')) e layout moderno coerente con class_librarian/ e librarian/: dashboard personale con KPI (prestiti in corso, prenotazioni attive, libri disponibili, restituiti) e ricerca rapida, catalogo libri in sola consultazione con copertine, filtri a pillole, ricerca live e stato disponibilità rispettoso della privacy, e riepilogo personale di prestiti/prenotazioni/storico

### Modificato
- Collegata l'Area Studente in welcome.php (card di accesso), share/header.php (etichetta "Area Studente") e share/footer.php (voce nel menu cambio profilo)

## [0.9.3]

### Modificato
- Attivati i temi fissi per ruolo tramite getTheme() in lib/functions.lib.php (base: light_blue, admin: bluegray, student: teal, class_librarian: indigo, librarian: purple) con auto-rilevamento da SCRIPT_NAME e fallback a light_blue

### Corretto
- Applicati fix di contrasto WCAG AA (>= 4.5:1) su --mdc-theme-secondary e --accent-color dei 5 temi attivi: light_blue (#c62828, 5.62:1), bluegray (#b85600, 4.81:1), teal (#00796B, 5.32:1), indigo (#c2185b, 5.87:1), purple (#8c6d00, 4.88:1)

### Rimosso
- Semplificata l'architettura CSS estraendo css/base/index.css e css/base/reg.css condivisi e riducendo ciascun tema in css/site_themes/*/theme.css (25 variabili :root); rimossi i 18 file duplicati index.css/reg.css e aggiornati tutti i 44 template PHP (base/index.css?v=8, base/reg.css?v=13, theme.css?v=1)

## [0.9.2]

### Modificato
- Centralizzati i colori del tema light_blue (index.css e reg.css) in 25 variabili CSS :root (--main-50..--main-900, superfici, link scuri, ombre e focus ring), lasciando invariati colori neutri e semantici
- Allineati tutti gli altri 8 temi in css/site_themes (bluegray, blue_orange, blue_red, cyan, indigo, pink, purple, teal) alla struttura aggiornata di light_blue con parità strutturale completa (solo blocco :root personalizzato per tema)

## [0.9.1]

### Modificato
- Aggiornamento immediato nell'header delle modifiche alle impostazioni software (software_version, software_name, school_name) effettuate dall'admin: ricaricamento automatico di lib/load_env.php in lib/start.php per tutte le sessioni attive e sostituzione di require_once con require in admin/env_manager.php e admin/setting_manager.php
- Aggiornamento DOM in tempo reale senza reload in admin/settings.html.php al salvataggio AJAX, con id="header_software_info" e attributi data-* in share/header.php e header.php, escaping htmlspecialchars e aggiornamento sicuro via textContent

## [0.9.0]

### Aggiunto
- Nuova area Bibliotecario di classe (class_librarian/index.php, catalog.php, reservations.php, students.php, reservation_manager.php) riservata allo studente responsabile di classe (rb_classes.charged): dashboard KPI, ricerca rapida catalogo con stato disponibilità in tempo reale e privacy tra classi, prenotazione per conto di un compagno della propria classe, elenco compagni e annullamento prenotazioni in attesa
- Nuova gestione Prestiti e prenotazioni per il docente bibliotecario (librarian/loans.php, librarian/loan_manager.php) con filtri (Prenotazioni in attesa, Prestiti in corso, In ritardo, Storico), conferma consegna (prenotato -> in prestito), registrazione restituzione, annullamento e creazione prestiti diretti; aggiornati menu e dashboard Area Biblioteca

### Modificato
- Motore prestiti/prenotazioni in lib/LoanManager.php con transazioni e lock FOR UPDATE, scadenza automatica prenotazioni, creazione automatica tabella rb_loans (e script manuale sql/001_create_rb_loans.sql) e variabili configurabili da Impostazioni admin in rb_settings: max_loans_per_student (default 1, 0 = illimitato), reservation_days (default 5 giorni), loan_days (default 30 giorni)
- 0.8.16

### Corretto
- Correzione routing ruoli in welcome.php / welcome.html.php e aggiornamento share/header.php e share/footer.php per mostrare dinamicamente la card e il cambio profilo "Bibliotecario di classe" agli studenti incaricati; nuovi stili in reg.css?v=12
- Correzione errore di sintassi SQL in lib/Room.php (Room::update()) rimuovendo la parentesi `)` superflua che impediva il salvataggio delle modifiche a un locale da admin/room.php
- Correzione doppio decremento del contatore armadi in lib/Room.php (Room::updateBookcaseData()) durante l'eliminazione di un armadio
- Correzione potenziale TypeError su PHP 8 in lib/Archive.php (Archive::updateRooms()) quando una sede resta senza locali (executeQuery restituisce false)

## [0.8.15]

### Corretto
- Correzione errore di sintassi SQL in lib/Venue.php (Venue::update()) rimuovendo i caratteri superflui `}` e `)` che impedivano il salvataggio delle modifiche a una sede da admin/school_complex.php

## [0.8.14]

### Modificato
- Aggiornamento cache-busting CSS (reg.css?v=11, index.css?v=7) e ritocco placeholder campo ricerca in class_students.html.php

### Corretto
- Restyling globale delle finestre di messaggio (Successo, Errore, Conferma, Informazioni, Attendi) e del menu cambio profilo in share/footer.php e footer.php con card moderne centrate in viewport (position: fixed), badge icona colorati, overlay sfocato e pulsanti allineati

## [0.8.13]

### Corretto
- Correzione query in librarian/classes.php e librarian/class_students.php per non dipendere dalla presenza della colonna rb_classes.charged (evita elenco classi vuoto quando la colonna non esiste nello schema DB)

## [0.8.12]

### Modificato
- Restyling completo di Categorie, Tag e Classi in Area Biblioteca (librarian/categories.php, category.php, tags.php, classes.php, class_students.php) con ricerca live, badge codici, conteggi volumi/alunni, responsabile di classe e azioni visibili

### Corretto
- Correzione bug critici: fatal error PHP 8 su tags.php ($res non definito), scrittura DB accidentale e errore SQL su charged=NULL al caricamento di librarian/class_students.php, alert("click") di debug in categories.html.php e link rotti 404 in librarian/classes.html.php
- Correzione SQL injection in librarian/category.php, librarian/classes.php e librarian/class_students.php tramite prepared statements e filtri rigorosi

## [0.8.11]

### Aggiunto
- Anteprima copertina nella scheda libro, titolo dinamico ("Modifica libro" invece di "Nuovo libro"), rimozione fieldset legacy e validazione pulita in librarian/book.html.php

### Modificato
- Restyling completo del Catalogo libri e della scheda libro (librarian/library.php, librarian/book.php) con griglia card a copertine, filtri a pillole per categoria, ricerca live, collocazione visibile e azioni Modifica/Elimina

### Corretto
- Correzione SQL injection in share/get_bookcases.php tramite prepared statement e hardening di getBookFromId/getBookCode in lib/Archive.php

## [0.8.10]

### Modificato
- Restyling dashboard Area Biblioteca (librarian/index.php) con banner di benvenuto, anno scolastico, 4 card KPI live dal database, accesso rapido e lista degli ultimi 5 volumi inseriti
- Unificato e ammodernato il menu laterale biblioteca (librarian/menu.php e menu_books.php) con evidenziazione della pagina attiva e rimozione dei link rotti 404 (users.php e utilities.php inesistenti)

### Corretto
- Correzione classe CSS .admin_action_body nelle card di admin/utilities.html.php

## [0.8.9]

### Aggiunto
- Sostituito jQuery/jeditable con modifica inline nativa e salvataggio su pulsante o tasto Invio, aggiunta ricerca live e conferma prima dell'eliminazione delle variabili in admin/settings.html.php

### Modificato
- Restyling completo delle sezioni Utility (admin/utilities.php, admin/insert_users.php) e Impostazioni (admin/settings.php, admin/setting.php) coerente con la dashboard admin
- Migliorata la pagina di importazione CSV (istruzioni strutturate, esempio formato, controlli su file caricato ed errori) e allineato il menu laterale per insert_users.php

## [0.8.8]

### Modificato
- Restyling completo sezione librerie in area admin (libraries.php, school_complexes.php, school_complex.php, rooms.php, room.php, bookcases.php, bookcase.php) con hub a 3 card KPI, panoramica sedi, filtri a pillole, ricerca live, raggruppamenti puliti e azioni visibili

### Corretto
- Correzione bug critici: salvataggio armadio in modifica azzerava room=0 (campo disabled omesso da FormData), blocco eliminazione armadi con libri non funzionante (data-books su elemento errato), parametri GET errati (?sid= e ?uid=), codice generato su change invece che click
- Correzione SQL injection in school_complex.php, rooms.php, room.php, bookcases.php e bookcase.php tramite prepared statements

## [0.8.7]

### Modificato
- Restyling completo gestione classi in area admin (admin/classes.php, admin/class.php, admin/class_students.php) coerente con la dashboard, filtri a pillole con conteggi, ricerca live, conteggio alunni e anno di avvio per classe, card dedicata "Studenti senza classe" (SC) e azioni visibili
- Spostamento alunni tra classi direttamente tramite selettore inline in admin/class_students.html.php senza menu contestuale nascosto

### Rimosso
- Correzione SQL injection in admin/classes.php, admin/class.php e admin/class_students.php tramite prepared statements e filtri rigorosi; rimossi listener JS duplicati e tag HTML corrotti in admin/class.html.php

## [0.8.6]

### Aggiunto
- Aggiunto exit dopo redirect e rispetto di APP_DEBUG in request_login.php, confirm_request.php e insert_code.php

### Modificato
- Restyling completo del flusso di attivazione studenti (request_login.php, confirm_request.php, insert_code.php) con card guidata in 3 passi, ricerca live per nome/classe, griglia responsive con avatar a iniziali e input codice OTP

### Corretto
- Correzione SQL injection su parametro sid in confirm_request.php tramite prepared statements e gestione sicura di utente/classe mancanti in confirm_request.php e insert_code.php

## [0.8.5]

### Aggiunto
- Aggiunto exit dopo redirect e rispetto di APP_DEBUG in index.php

### Modificato
- Restyling pagina di login (index-html.php) e flusso recupero password (pwd_request.html.php, change_password.html.php) con card moderna coerente con welcome.php
- Miglioramento contrasto nome istituto in testata (#sr_label), campi con icone e toggle mostra/nascondi password, invio form con tasto Invio e feedback inline degli errori in front.js

## [0.8.4]

### Modificato
- Restyling gestione utenti (admin/users.php e admin/user.php) con filtri a pillole con conteggi, ricerca live, card con azioni visibili e form moderno
- Prepared statements per caricamento ruoli e dettaglio utente in admin/users.php e admin/user.php

### Corretto
- Correzione bug JS in admin/users.html.php (listener duplicati, uid non definito in restore_user) e gestione errori in admin/user.html.php

## [0.8.3]

### Modificato
- Restyling pagine gestione anni scolastici (admin/years.php e admin/year.php) con card moderne, pulsanti azione visibili e rimozione FAB sovrapposto al menu

### Corretto
- Correzione nome colonna rb_years.year in admin/index.php, admin/year_manager.php e admin/year.html.php
- Correzione SQL injection in admin/year.php e rimozione listener duplicati in admin/years.html.php

## [0.8.2]

### Modificato
- Rimozione sfondo bianco ereditato su #left_col e #right_col nella dashboard admin per staccare correttamente le card dal fondo pagina

## [0.8.1]

### Modificato
- Restyling dashboard area amministrazione (admin/index.php) con card KPI live dal database e griglia gestione rapida
- Rinnovamento menu laterale admin (admin/menu.php) con card dedicata ed evidenziazione voce attiva

### Corretto
- Correzione listener profile_menu in share/footer.php per non bloccare i link in #left_col
- Correzione margine superiore della card in welcome.php

## [0.8]

### Aggiunto
- Controlli di ruolo (check_role) estesi a tutte le pagine ed endpoint admin/ e librarian/, aggiunta share/no_perms.php

### Modificato
- Esternalizzazione configurazione e credenziali DB tramite .env (lib/env_loader.php, .env.example, .gitignore)
- Validazione lato server e generazione CSPRNG (128 bit) dei token di recupero password e attivazione
- Prepared statements contro SQL injection e blocco path traversal su gestione/importazione file
- Compatibilità PHP 8+ (Encoding.php, CustomException.php, database.lib.php, confirm_student.php) e rimozione refusi namespace \edocs\
- Risoluzione loop di redirect in share/db_errors.php
- Restyling grafico pagina di benvenuto (welcome.php) e sistemazione contrasto e link in header.php
- Pulizia file di prova/obsoleti/duplicati (lib/js/, js/md5-min.js, .idea/) e aggiornamento README.md

### Sicurezza
- Migrazione hashing password a password_hash()/password_verify() con upgrade trasparente da MD5
- Protezione CSRF di sessione su form e chiamate AJAX (lib/csrf.php, iniezione inline e FormData)

## [0.7.1]

### Modificato
- Gestione cambio password
- Attivazione account utente

### Corretto
- Bug fixes

## [0.7]

### Modificato
- Gestione libro

### Corretto
- Bug fixes

## [0.6-171]

### Corretto
- Bug fixes

## [0.6-170]

### Corretto
- Bug fixes

## [0.6-169]

### Modificato
- Modifiche grafiche per wide.css

### Corretto
- Bug fixes

## [0.6-168]

### Corretto
- Bug fixes

## [0.6-167]

### Corretto
- Bug fixes

## [0.6-166]

### Modificato
- Upload book_manager
- Controlli in gestione categorie
- Inserimento libro: codice server

## [0.6-165]

### Modificato
- Gestione categorie

## [0.6-164]

### Modificato
- Cambio profilo

## [0.6-163]

### Modificato
- Breadcrumbs in librarian

## [0.6-162]

### Modificato
- Eliminata possibilità di modificare il locale nella modifica armadio

## [0.6-161]

### Modificato
- Controlli js in bookcase.php e bookcases.php

## [0.6-160]

### Modificato
- Breadcrumbs in room.php
- Controllo js in rooms.php e room.php

### Corretto
- Bug fixes

## [0.6-159]

### Modificato
- Breadcrumbs in school_complex.php

## [0.6-158]

### Modificato
- Iniziato trasferimento operazioni tra elementi in classe Archive
- Completata la gestione di Venue con controlli js in validazione form e prevenzione cancellazione
- Migliorie per j_alert(information)

### Corretto
- Bug fixes

## [0.6-157]

### Modificato
- Completata gestione codice in room

## [0.6-156]

### Modificato
- Utilizzo codice per locali (room)

## [0.6-155]

### Modificato
- Issue #90 - #91
- Venue

## [0.6]

### Modificato
- Funzione caricamento alunni batch
- Attivazione completa area amministrazione
- Grafica e attivazione area librai attualmente presente
- Grafica resa più coerente

## [0.5.3]

### Aggiunto
- Aggiunta di get_bookcases.php

### Modificato
- Sistemazione codice html footer e relative pagine in admin e librarian
- Modifica codice campi mandactory per formattazione

## [0.5.2-152]

### Corretto
- Bug fixes (#82)

## [0.5.2-151]

### Corretto
- Bug fixes

## [0.5.2]

### Modificato
- Grafica area librai

## [0.5.1]

### Modificato
- Funzione importazione studenti
- Gestione librerie

## [0.5]

### Aggiunto
- Nuova grafica area pubblica
- Nuova grafica area admin

### Modificato
- Attivazione completa area admin
- Utilizzo di CSS Grid

### Corretto
- Bug fixes

## [0.2-139]

### Modificato
- Context menu in users.php (#37)

## [0.2-138]

### Modificato
- Lista studenti della classe (#34)

## [0.2-137]

### Modificato
- Funzione toString in SchoolClass

## [0.2-136]

### Modificato
- Admin: gestione errori in importazione utenti da file (#32)

## [0.2-135]

### Modificato
- Modifica grafica in index.css per welcome.php

## [0.2-134]

### Modificato
- Modifica grafica in share/nav.php

## [0.2]

### Aggiunto
- Define: nuove funzioni

### Modificato
- Modifica gestione dati in sessione
- Gestione logout
- Menu interattivi per elementi in admin
- User: gestione ruoli
- RBUtilties: gestione ruoli
- AccountManager: generateLogin
- Functions.php: modifica check_role
- Upload file per inserimento utenti
- Admin: gestione classi
- Admin: gestione anni
- Admin: utilities
- Admin: inserimento utenti da file
- Admin: gestione utenti
- Admin: modifica impostazioni sito
- Gestione dinamica della posizione del fab button
- Modifiche alla grafica
- Pulizia codice
- Pulizia namespace

## [0.1.2]

### Modificato
- Gestione accesso con ruoli diversi

## [0.1.1]

### Modificato
- Gestione anni scolastici
- Inserimento utenti

---

## Release taggate su GitHub
- [v1.1](https://github.com/dydrich/e-library/releases/tag/v1.1)
- [v1.0](https://github.com/dydrich/e-library/releases/tag/v1.0)
- [v0.9.10](https://github.com/dydrich/e-library/releases/tag/v0.9.10)
- [v0.9.9](https://github.com/dydrich/e-library/releases/tag/v0.9.9)
- [v0.9.8.7](https://github.com/dydrich/e-library/releases/tag/v0.9.8.7)
