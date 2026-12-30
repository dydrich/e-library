# e-Library — Specifica Tecnica Backend e API (`API_SPEC.md`)

> Documento di riferimento unico per lo sviluppo del **client nativo Android** di **e-Library** (stato codice: `v1.1.3` / `CHANGELOG.md` commit `6759676`).
> Tutti gli endpoint, i campi JSON, i codici HTTP, i ruoli, gli enum e i bug/limiti riportati di seguito sono **verificati direttamente sul codice sorgente PHP** del repository.

---

## 1. Base URL e convenzioni generali

- **Protocollo e host di default:** `ROOT_SITE` in `lib/define.php` (default `https://e-library.rbachis.net`, configurabile via `.env`). In locale/sviluppo dipende dal virtual host.
- **Path base API REST stateless:** `{ROOT_SITE}/api/v1/...`
  - Apache rewrite in `api/.htaccess`: `RewriteRule ^(.*)$ index.php?route=/$1 [QSA,L]`.
  - Fallback senza `mod_rewrite`: `{ROOT_SITE}/api/index.php?route=/v1/...`.
  - In `api/.htaccess` viene propagato `Authorization` con `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1`.
- **Content-Type:**
  - Richieste API REST: `application/json` (gestito da `api_read_json_body()` in `api/_bootstrap.php`, con fallback su `$_POST` form-urlencoded se il body JSON è vuoto/non valido).
  - Risposte API REST: `application/json; charset=utf-8` con header fissi `X-Content-Type-Options: nosniff` e `Cache-Control: no-store`.
  - Endpoint web legacy/interni (`do_login.php`, `admin/*.php`, `librarian/*.php`, ecc.): usano `application/x-www-form-urlencoded` o `multipart/form-data` (upload copertine/CSV) e richiedono sessione PHP + CSRF.
- **Codifica caratteri:** `UTF-8` (`ini_set('default_charset', 'utf-8')`, `JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES`, tabelle DB `utf8mb4`).
- **Fuso orario e formato date/orari:**
  - PHP: `date_default_timezone_set('Europe/Rome')` (`api/_bootstrap.php`).
  - Timestamp API generati da PHP (`timestamp`, `access_expires_at`, `refresh_expires_at`): ISO-8601 (`date('c')`, es. `2026-12-29T18:15:00+01:00`).
  - Date/orari restituiti direttamente da MySQL (`due_date`, `expires_at`, `loan_date`, `reserved_at`, `created_at`): formato SQL `YYYY-MM-DD HH:MM:SS` (senza offset timezone; interpretati in `Europe/Rome`).
- **Envelope standard delle risposte REST (`/api/v1/*`):**
  - Successo: `{ "ok": true, "data": <object|array>, "meta"?: <PaginationMeta>, "message"?: <string> }`
  - Errore: `{ "ok": false, "error": { "code": "<ERROR_CODE>", "message": "<messaggio in italiano>" } }`
- **Header di rate limiting (emessi sulle route autenticate e auth):**
  - `X-RateLimit-Limit: <int>`
  - `X-RateLimit-Remaining: <int>`
  - `Retry-After: <secondi>` (solo su HTTP `429`)
- **Variabili `.env` che governano le API (`lib/define.php`):**
  - `API_ENABLED` (default `true`): se `false`, ogni route tranne `OPTIONS` risponde `503 API_DISABLED`.
  - `API_PUBLIC_CATALOG` (default `false`): se `true`, consente accesso anonimo al Gruppo A (`catalog:read`), `/v1/tags` e `GET /v1/books/{bid}/reviews`.
  - `API_DEFAULT_RATE_LIMIT` (default `60` req/min).
  - `API_LOG_RETENTION_DAYS` (default `90`).
  - `MAIL_ENABLED` (default `false`): abilita `email_otp_available` nel login 2FA.
  - `APP_DEBUG` (default `false`): se `true`, include il messaggio di eccezione reale su `500 INTERNAL_ERROR`.

---

## 2. Autenticazione, token e sessioni

Il backend espone **tre meccanismi distinti** (non mescolarli nello stesso flusso Android):

### 2.1 Autenticazione stateless per client Android/mobile *(CONSIGLIATA)*
Implementata in `lib/MobileAuthManager.php` + `api/index.php` (`v1.1.1`). **Nessun cookie `PHPSESSID`, nessun CSRF.**

- **Token opachi hashati SHA-256** salvati in `rb_api_tokens`:
  - Access token: prefisso `elat_` (64 byte hex = 32 byte random), TTL `3600s` (**1 ora**).
  - Refresh token: prefisso `elrt_` (64 byte hex = 32 byte random), TTL `2592000s` (**30 giorni**), **ruotato ad ogni refresh** (il vecchio record viene marcato `revoked = 1`).
  - Header richiesto su tutti gli endpoint utente/classe/staff/admin:
    ```http
    Authorization: Bearer elat_<hex>
    ```
- **Sfida 2FA stateless** salvata in `rb_api_2fa_challenges`:
  - Challenge token: prefisso `el2fa_`, TTL `300s` (**5 minuti**), max `5` tentativi errati (`MAX_2FA_ATTEMPTS = 5`), cooldown invio email OTP `30s` (`EMAIL_OTP_COOLDOWN_SECONDS = 30`).
- **Rate limiting login:** `LoginSecurityManager::checkRateLimit($username, $ip)` (max 5 fallimenti/username, 10/IP) con audit in `rb_login_attempts`.
- **Verifica password:** `password_verify()` con upgrade trasparente da MD5 legacy a `password_hash(..., PASSWORD_DEFAULT)`.

### 2.2 Chiavi API server-to-server (`X-API-Key` / `Bearer elib_*`)
Implementate in `lib/ApiManager.php` (tabella `rb_api_clients`, gestite in `admin/api_clients.php`).
- Header: `X-API-Key: elib_<hex>` oppure `Authorization: Bearer elib_<hex>`.
- Scope disponibili: `catalog:read`, `loans:read`, `reservations:write`, `requests:read`, `requests:write` (o `*`).
- **Non incorporare una chiave `elib_*` nell'APK Android**: non identifica il singolo utente e consente di leggere/prenotare per qualunque `student_uid`/`cid`.

### 2.3 Sessione web browser (legacy/HTML)
- Endpoint `do_login.php` → `do_login_2fa.php` → `do_logout.php`.
- Basata su cookie PHP `PHPSESSID` + token CSRF in sessione (`X-CSRF-Token`, `lib/csrf.php`).
- **Non usabile** in modo pulito da un client nativo stateless.

---

## 3. Matrice dei ruoli e permessi

Ruoli definiti in `rb_roles` / `lib/User.php` / `lib/MobileAuthManager.php`:

| `rid` | Chiave API (`role_keys`) | Etichetta UI | Costante PHP |
| :---: | :--- | :--- | :--- |
| `1` | `admin` | Amministratore | `User::$ADMIN` |
| `2` | `librarian` | Bibliotecario | `User::$LIBRARIAN` |
| `3` | `student` | Studente | `User::$STUDENT` |
| `4` | `class_librarian` | Bibliotecario di classe* | *(determinato anche dinamicamente da `rb_classes.charged = uid`)* |
| `5` | `teacher` | Docente | `User::$TEACHER` |

\* `MobileAuthManager::buildUserProfile()` imposta `is_class_librarian = true` e aggiunge `'class_librarian'` a `role_keys` quando `LoanManager::getManagedClassForUser($uid)` trova una classe attiva con `charged = uid`.

### Matrice permessi endpoint REST (`/api/v1/*`)

Legenda: `✅` consentito · `🔒` consentito con vincolo di proprietà/classe/setting · `❌` vietato (`403`) · `🌐` pubblico (o `API_PUBLIC_CATALOG`)

| Endpoint | Studente (`3`) | Bibl. classe (`4`/charged) | Docente (`5`) | Bibliotecario (`2`) | Admin (`1`) | Controllo nel codice |
| :--- | :---: | :---: | :---: | :---: | :---: | :--- |
| `GET /v1/health` | 🌐 | 🌐 | 🌐 | 🌐 | 🌐 | Nessun auth (`api/index.php`) |
| `POST /v1/auth/login`, `/2fa/verify`, `/2fa/email-otp`, `/refresh` | 🌐 | 🌐 | 🌐 | 🌐 | 🌐 | Rate limit IP + `LoginSecurityManager` |
| `POST /v1/auth/logout`, `GET /v1/me` | ✅ | ✅ | ✅ | ✅ | ✅ | Bearer `elat_*` valido |
| `GET /v1/books`, `/books/{bid}`, `/books/by-inventory/{code}`, `/categories`, `/venues`, `/stats/summary` | 🌐/API Key | 🌐/API Key | 🌐/API Key | 🌐/API Key | 🌐/API Key | `API_PUBLIC_CATALOG` oppure `X-API-Key` `catalog:read` |
| `GET /v1/tags`, `GET /v1/books/{bid}/reviews` | 🌐/✅ | 🌐/✅ | 🌐/✅ | 🌐/✅ | 🌐/✅ | `API_PUBLIC_CATALOG` o Bearer `elat_*` o `X-API-Key` |
| `POST /v1/books/{bid}/reviews` | 🔒 (dopo prestito) | 🔒 (dopo prestito) | ✅ (senza prestito) | 🔒 | 🔒 | `isRole($ctx, 5)` → `submitTeacherReview()` else `submitReview()` |
| `GET /v1/me/loans`, `/badges`, `/reviews`, `/lists*`, `/favorites/toggle`, `/shared-lists*` | ✅ | ✅ | ✅ | ✅ | ✅ | Bearer `elat_*`, scoped a `$ctx['uid']` |
| `POST /v1/me/reservations`, `POST /v1/me/holds` | 🔒 (`student_can_reserve=1`) | 🔒 (`student_can_reserve=1`) | 🔒 (`student_can_reserve=1`) | ✅ | ✅ | `rb_settings.student_can_reserve` o ruolo `1`/`2` |
| `DELETE /v1/me/reservations/{id}`, `DELETE /v1/me/holds/{id}` | 🔒 (proprie) | 🔒 (proprie) | 🔒 (proprie) | ✅ | ✅ | `$actorUid = $ctx['uid']` (`isLibrarian` per `1`/`2`) |
| `GET /v1/classes` | ❌ | 🔒 (solo propria) | ✅ (tutte) | ✅ (tutte) | ✅ (tutte) | `api/_mobile_routes.php` |
| `GET /v1/classes/{cid}/report` | ❌ | 🔒 (no email compagni) | ✅ (con email) | ✅ (con email) | ✅ (con email) | `$isPrivileged = 1,2,5` o `$managedCid === $cid` |
| `POST /v1/classes/{cid}/reservations` | ❌ | 🔒 (solo propria classe) | ❌ | ✅ | ✅ | `$isPrivileged = 1,2` o `$managedCid === $cid` |
| `POST /v1/staff/loans`, `/{id}/confirm`, `/{id}/return`, `/{id}/renew`, `GET /v1/staff/holds` | ❌ | ❌ | ❌ | ✅ | ✅ | `$isAdmin \|\| $isLibrarian` (`api/_staff_routes.php`) |
| `GET/PATCH/DELETE /v1/staff/reviews*` | ❌ | ❌ | ❌ | ✅ | ✅ | `$isAdmin \|\| $isLibrarian` |
| `GET/PATCH /v1/staff/book-requests*` | ❌ | ❌ | ❌ | ✅ | ✅ | `$isAdmin \|\| $isLibrarian` |
| `GET /v1/staff/students/expert`, `POST/DELETE /v1/staff/users/{uid}/badges*` | ❌ | ❌ | ❌ | ✅ | ✅ | `$isAdmin \|\| $isLibrarian` |
| `GET /v1/staff/stats` | ❌ | ❌ | ❌ | ✅ | ✅ | `$isAdmin \|\| $isLibrarian` |
| `GET /v1/admin/settings`, `PATCH/PUT /v1/admin/settings` | ❌ | ❌ | ❌ | ❌ | ✅ | `$isAdmin` (`role 1`) |
| `GET /v1/loans/{id}`, `/students/{uid}/loans`, `/classes/{cid}/loans` | 🔑 | 🔑 | 🔑 | 🔑 | 🔑 | Solo `X-API-Key` scope `loans:read` |
| `POST /v1/reservations`, `DELETE /v1/reservations/{id}` | 🔑 | 🔑 | 🔑 | 🔑 | 🔑 | Solo `X-API-Key` scope `reservations:write` |
| `GET /v1/book-requests`, `POST /v1/book-requests` | 🔑 | 🔑 | 🔑 | 🔑 | 🔑 | Solo `X-API-Key` scope `requests:read` / `requests:write` |

---

## 4. Catalogo completo degli endpoint REST JSON (`/api/v1/*`)

### 4.1 Health

#### `GET /v1/health`
- **Auth:** nessuna.
- **Risposta `200`:**
  ```json
  {
    "ok": true,
    "data": {
      "service": "e-library-api",
      "version": "v1",
      "status": "ok",
      "public_catalog": false,
      "timestamp": "2026-12-29T18:15:00+01:00"
    }
  }
  ```
- **Errori:** `405 METHOD_NOT_ALLOWED`, `503 DB_UNAVAILABLE` o `503 API_DISABLED`.

---

### 4.2 Autenticazione mobile e profilo (`api/index.php`)

#### `POST /v1/auth/login`
- **Auth:** nessuna (rate-limit IP + `LoginSecurityManager`).
- **Body JSON:**
  - `username` (o alias `email`): `string`, obbligatorio
  - `password`: `string`, obbligatorio
  - `device_name`: `string`, opzionale (max 120 char, es. `"Pixel 8"`)
- **Risposta `200` (senza 2FA):**
  ```json
  {
    "ok": true,
    "data": {
      "status": "authenticated",
      "token_type": "Bearer",
      "access_token": "elat_<64 hex>",
      "expires_in": 3600,
      "access_expires_at": "2026-12-29T19:15:00+01:00",
      "refresh_token": "elrt_<64 hex>",
      "refresh_expires_in": 2592000,
      "refresh_expires_at": "2027-01-28T18:15:00+01:00",
      "user": {
        "uid": 12,
        "username": "mario.rossi@scuola.edu.it",
        "firstname": "Mario",
        "lastname": "Rossi",
        "fullname": "Mario Rossi",
        "active": true,
        "roles": [3],
        "role_keys": ["student"],
        "class": { "cid": 7, "year": 3, "section": "D", "code": "3D" },
        "is_class_librarian": false,
        "managed_class": null,
        "two_factor_enabled": false,
        "settings": {
          "student_can_reserve": false,
          "max_loans_per_student": 1,
          "reservation_days": 5,
          "loan_days": 30,
          "max_renewals_per_loan": 1,
          "renewal_days": 15
        }
      }
    }
  }
  ```
- **Risposta `200` (con 2FA attiva):**
  ```json
  {
    "ok": true,
    "data": {
      "status": "2fa_required",
      "challenge_token": "el2fa_<48 hex>",
      "expires_in": 300,
      "email_otp_available": true,
      "message": "Inserisci il codice di verifica a due fattori."
    }
  }
  ```
- **Errori:** `401 INVALID_CREDENTIALS`, `403 USER_NOT_ACTIVE`, `405 METHOD_NOT_ALLOWED`, `429 LOGIN_RATE_LIMITED`, `429 RATE_LIMIT_EXCEEDED`, `500 INTERNAL_ERROR`.

#### `POST /v1/auth/2fa/email-otp`
- **Body JSON:** `{ "challenge_token": "el2fa_..." }` (obbligatorio)
- **Risposta `200`:** `{ "ok": true, "data": { "message": "Codice inviato via email." } }`
- **Errori:** `400 OTP_SEND_FAILED`, `401 CHALLENGE_EXPIRED`, `429 OTP_COOLDOWN` (30s).

#### `POST /v1/auth/2fa/verify`
- **Body JSON:**
  - `challenge_token`: `string`, obbligatorio
  - `code`: `string`, obbligatorio
  - `mode`: `"totp" | "email" | "recovery"` (opzionale, default `"totp"`; in modalità `"totp"` controlla prima TOTP e poi Email OTP)
- **Risposta `200`:** stessa struttura di `/v1/auth/login` autenticato, con campo aggiuntivo `"method": "TOTP" | "Email OTP" | "Recovery code"`.
- **Errori:** `400 CODE_REQUIRED`, `400 INVALID_2FA_CODE`, `401 CHALLENGE_EXPIRED`, `429 TOO_MANY_2FA_ATTEMPTS` (dopo 5 errori la challenge viene consumata), `429 LOGIN_RATE_LIMITED`.

#### `GET /v1/auth/activate/students` *(v1.1.5)*
- **Auth:** nessuna (rate-limit IP).
- **Query param opzionale:** `q` (filtro su nome, cognome, email o classe).
- **Risposta `200`:** elenco studenti inattivi (`rid = 3 AND active = 0`):
  `{ "ok": true, "data": [{ "uid": 12, "firstname": "Pinco", "lastname": "Pallo", "fullname": "Pinco Pallo", "username": "pinco@scuola.edu.it", "class_code": "3D" }] }`.

#### `POST /v1/auth/activate/request` *(v1.1.5)*
- **Auth:** nessuna (rate-limit IP).
- **Body JSON:** `{ "uid": 12 }` (accetta anche alias `student_uid`).
- **Risposta `200`:** `{ "ok": true, "data": { "message": "Codice di attivazione inviato all'indirizzo email istituzionale (valido 15 minuti)." } }`.
- **Errori:** `400 INVALID_STUDENT`, `404 USER_NOT_FOUND`, `409 ALREADY_ACTIVE`.

#### `POST /v1/auth/activate/confirm` *(v1.1.5)*
- **Auth:** nessuna (rate-limit IP).
- **Body JSON:** `{ "uid": 12, "code": "123456", "new_pwd": "********", "confirm_pwd": "********" }` (min. 8 caratteri; `uid` accetta alias `student_uid`, `new_pwd` accetta alias `password`).
- **Risposta `200`:** `{ "ok": true, "data": { "status": "activated", "message": "Account attivato e password impostata." } }`.
- **Errori:** `400 INVALID_REQUEST`, `400 WEAK_PASSWORD`, `400 PASSWORD_MISMATCH`, `400 CODE_EXPIRED`, `400 INVALID_CODE`, `404 USER_NOT_FOUND`.

#### `POST /v1/auth/refresh`
- **Body JSON:** `{ "refresh_token": "elrt_..." }` (obbligatorio)
- **Risposta `200`:** nuova coppia `access_token` + `refresh_token` + `user` (vecchio token revocato).
- **Errori:** `401 INVALID_REFRESH_TOKEN`, `401 REFRESH_TOKEN_EXPIRED`.

#### `POST /v1/auth/logout`
- **Auth:** Bearer `elat_*`.
- **Body JSON (opzionale):** `{ "all_devices": false }`
- **Risposta `200`:** `{ "ok": true, "data": { "message": "Logout effettuato." } }` (con `all_devices: true` aggiunge `revoked_count`).
- **Errori:** `401 UNAUTHORIZED`.

#### `GET /v1/me`
- **Auth:** Bearer `elat_*`.
- **Risposta `200`:** `{ "ok": true, "data": <UserProfile> }`.
- **Errori:** `401 UNAUTHORIZED`, `404 USER_NOT_FOUND`.

---

### 4.3 Catalogo (`api/index.php` + `api/_mobile_routes.php`)

#### `GET /v1/books`
- **Auth:** pubblico se `API_PUBLIC_CATALOG=true`, altrimenti `X-API-Key` (`catalog:read`). *(Attenzione: vedi bug in Sezione 7 sul campo `availability` e auth Bearer).*
- **Query params:** `q`, `category_id` (int), `venue` (int), `room` (int), `tag_id` (int), `available` (`""|"1"|"0"|"true"|"false"`), `sort` (`title_asc|title_desc|author_asc|newest`), `page` (default `1`), `per_page` (default `20`, max `100`).
- **Risposta `200`:**
  ```json
  {
    "ok": true,
    "data": [
      {
        "id": 42,
        "work_id": null,
        "inventory": "LIB-00042",
        "isbn": "9788845292613",
        "title": "Detour",
        "author": "Guido Sgardoli",
        "publisher": "Giunti",
        "pages": 256,
        "publication_year": 2020,
        "language": "it",
        "synopsis": "...",
        "condition": "good",
        "cover_url": "https://e-library.rbachis.net/images/covers/blankbook_th.jpg",
        "category": { "id": 3, "name": "Narrativa" },
        "tags": [{ "id": 1, "name": "Giallo", "slug": "giallo", "color": "#1565c0" }],
        "location": {
          "venue": { "id": 1, "code": "S1", "name": "Sede Centrale" },
          "room": { "id": 2, "code": "B1", "name": "Biblioteca" },
          "bookcase": { "id": 4, "code": "A", "description": "Armadio A" },
          "shelf": 2
        },
        "availability": { "available": true, "status": "available", "until": null }
      }
    ],
    "meta": { "page": 1, "per_page": 20, "total": 120, "total_pages": 6 }
  }
  ```

#### `GET /v1/books/{bid}` & `GET /v1/books/by-inventory/{code}`
- **Auth:** come `/v1/books`.
- **Risposta `200`:** `{ "ok": true, "data": <Book> }` (qui `availability` **è** popolata correttamente; `work_id` invece è sempre `null` perché non incluso nella `SELECT` di `fetchSingleBook()`).
- **Errori:** `404 BOOK_NOT_FOUND`.

#### `GET /v1/categories`
- **Risposta `200`:** `{ "ok": true, "data": [{ "id": 1, "name": "...", "total_books": 50, "available_books": 42 }] }`

#### `GET /v1/venues`
- **Risposta `200`:** albero annidato `[{ "id", "code", "name", "rooms": [{ "id", "code", "name", "bookcases": [...] }] }]`.

#### `GET /v1/stats/summary`
- **Risposta `200`:** conteggi sintetici catalogo (privacy-safe) da `CatalogService::getSummaryStats()`.

#### `GET /v1/tags`
- **Auth:** pubblico se `API_PUBLIC_CATALOG=true`, altrimenti Bearer `elat_*` o `X-API-Key` (`catalog:read`).
- **Risposta `200`:** `{ "ok": true, "data": <tags with counts> }`.

#### `GET /v1/books/{bid}/reviews`
- **Auth:** come `/v1/tags`. Query param `limit` (1–100, default `20`).
- **Risposta `200`:** `{ "ok": true, "data": { "summary": { "avg_rating": 4.5, "reviews_count": 2 }, "items": [...] } }`.

#### `POST /v1/books/{bid}/reviews`
- **Auth:** Bearer `elat_*`. Body: `{ "rating": 1..5, "comment": "..." }`.
- **Regole:** per docenti (`role 5`) usa `submitTeacherReview()` (max 3000 char, senza prestito); per altri usa `submitReview()` (richiede prestito pregresso, max 600 char o 3000 se *Recensore esperto*).
- **Risposta `201`:** `{ "ok": true, "data": <ReviewResult> }`. Errori: `400 REVIEW_REJECTED`.

---

### 4.4 Self-service utente (`api/_mobile_routes.php`, Bearer `elat_*`)

- **`GET /v1/me/loans`** (query opzionale `?status=reserved|active|returned|cancelled|expired`): restituisce prestiti dell'utente.
- **`POST /v1/me/reservations`** (body: `{ "bid": int, "notes"?: string }`): richiede `student_can_reserve = 1` per non-staff; `201` o `403 SELF_RESERVE_DISABLED` / `409 RESERVATION_FAILED`.
- **`DELETE /v1/me/reservations/{id}`**: annulla prenotazione propria; `200` o `409 CANCEL_FAILED`.
- **`POST /v1/me/holds`** (body: `{ "bid": int, "notes"?: string }`): ingresso in coda attesa; `201` o `403 SELF_RESERVE_DISABLED` / `409 HOLD_FAILED`.
- **`DELETE /v1/me/holds/{id}`**: uscita dalla coda attesa; `200` o `409 HOLD_CANCEL_FAILED`.
- **`GET /v1/me/badges`**: `{ "ok": true, "data": { "is_expert_reviewer": bool, "badges": [...] } }`.
- **`GET /v1/me/reviews`**: array delle recensioni inviate dall'utente.
- **`POST /v1/me/favorites/toggle`** (body: `{ "bid": int }`): `{ "ok": true, "data": ... }`.
- **`GET /v1/me/lists`**: `{ "ok": true, "data": { "lists": [...], "favorite_book_ids": [1,2] } }`.
- **`POST /v1/me/lists`**: body `{ "name": "..." }` (per docente anche `description`, `is_shared`, `target_class_id`, `target_class_ids[]`, `target_years[]`).
- **`PATCH | PUT /v1/me/lists/{list_id}`**: rinomina lista o aggiorna condivisione/target docente.
- **`DELETE /v1/me/lists/{list_id}`**: elimina lista.
- **`GET /v1/me/lists/{list_id}/items`**: `{ "ok": true, "data": { "items": [...], "isbn_matches": [...] } }`.
- **`POST /v1/me/lists/{list_id}/items`**: aggiunge libro a catalogo (`bid`/`book_id`) oppure libro esterno (`ext_title`/`title`, `ext_author`/`author`, `ext_isbn`/`isbn`, `ext_notes`/`notes`).
- **`DELETE /v1/me/lists/{list_id}/items/{item_id}`**: rimuove voce dalla lista.
- **`GET /v1/me/shared-lists`** e **`GET /v1/me/shared-lists/{list_id}/items`**: percorsi consigliati dai docenti visibili allo studente in base a `class_id` e `year`.

---

### 4.5 Classi, Bibliotecario di classe e Docente (`api/_mobile_routes.php`, Bearer `elat_*`)

- **`GET /v1/classes`**: array `[{ "cid": int, "year": int, "section": string, "code": string }]` (tutte le classi attive per `1, 2, 5`; solo la propria classe incaricata per bibliotecario di classe; `403` per studente semplice).
- **`GET /v1/classes/{cid}/report`**: restituisce l'output di `LoanManager::getClassLoansReport($cid)`:
  ```json
  {
    "ok": true,
    "data": {
      "students": [
        {
          "uid": 12,
          "firstname": "Pinco",
          "lastname": "Pallo",
          "username": "rb@scuola.edu.it",
          "active": 1,
          "reserved_count": 0,
          "active_count": 1,
          "overdue_count": 0,
          "total_open": 1,
          "open_books": [
            {
              "id": 9,
              "bid": 42,
              "student_uid": 12,
              "status": "active",
              "reserved_at": "2026-12-20 10:00:00",
              "expires_at": null,
              "loan_date": "2026-12-21 09:30:00",
              "due_date": "2027-02-10 09:30:00",
              "title": "Detour",
              "author": "Guido Sgardoli",
              "inventory_code": "LIB-00042",
              "is_overdue": false,
              "days_overdue": 0
            }
          ]
        }
      ],
      "summary": {
        "total_students": 18,
        "students_with_loans": 1,
        "active_loans": 1,
        "reserved_loans": 0,
        "overdue_loans": 0
      }
    }
  }
  ```
  *(Per il bibliotecario di classe non privilegiato il campo `username` viene rimosso per privacy).*
- **`POST /v1/classes/{cid}/reservations`** (body: `{ "bid": int, "student_uid": int, "notes"?: string }`): consente al bibliotecario di classe (solo sulla propria classe), bibliotecario o admin di prenotare per uno studente.

---

### 4.6 Operatività Staff e Admin (`api/_staff_routes.php`, Bearer `elat_*`)

**Ruoli `1` (Admin) e `2` (Bibliotecario):**
- **`POST /v1/staff/loans`** (body: `{ "bid", "student_uid", "notes"? }`): registra prestito diretto al banco (`201` / `409 LOAN_CREATE_FAILED`).
- **`POST /v1/staff/loans/{id}/confirm`**: conferma ritiro prenotazione (`200` / `409 LOAN_OP_FAILED`).
- **`POST /v1/staff/loans/{id}/return`**: restituisce prestito con promozione FIFO eventuale hold (`200` / `409 LOAN_OP_FAILED`).
- **`POST /v1/staff/loans/{id}/renew`**: rinnova prestito attivo (`200` / `409 LOAN_OP_FAILED`).
- **`GET /v1/staff/holds`** (query: `cid`, `limit` max `200`): elenco coda attesa.
- **`GET /v1/staff/reviews`** (query: `status=pending|approved|rejected|all`, `limit` max `200`): `{ "counts": {...}, "items": [...] }`.
- **`PATCH | PUT /v1/staff/reviews/{id}`** (body: `{ "status": "approved"|"rejected" }`) e **`DELETE /v1/staff/reviews/{id}`**.
- **`GET /v1/staff/book-requests`** (query: `status`, `limit` max `300`) e **`PATCH | PUT /v1/staff/book-requests/{id}`** (body: `{ "status", "book_id"? }`).
- **`GET /v1/staff/students/expert`** (query: `q`, `filter`, `limit` max `300`).
- **`POST /v1/staff/users/{uid}/badges`** (body: `{ "badge_code" | "code", "notes"? }`) e **`DELETE /v1/staff/users/{uid}/badges/{code}`**.
- **`GET /v1/staff/stats`** (query: `months` 1–36, default `12`): `{ "summary", "monthly_trend", "top_books", "top_categories", "top_tags", "top_classes", "never_loaned" }`.

**Solo ruolo `1` (Admin):**
- **`GET /v1/admin/settings`**: elenco `[{ "var", "value", "readonly" }]`.
- **`PATCH | PUT /v1/admin/settings`** (body: `{ "var": string, "value": string }`): aggiorna impostazione non `readonly` (`403 SETTING_READONLY`, `404 SETTING_NOT_FOUND`).

---

### 4.7 Route legacy server-to-server (`X-API-Key` / `elib_*`, `api/index.php`)
- `GET /v1/loans/{id}` (`loans:read`)
- `GET /v1/students/{student_uid}/loans?status=...` (`loans:read`)
- `GET /v1/classes/{cid}/loans` (`loans:read`) — usa `getClassStudentsWithLoanStatus()` (senza `overdue_count`/`days_overdue`).
- `POST /v1/reservations` (`reservations:write`)
- `DELETE /v1/reservations/{id}` (`reservations:write`)
- `GET /v1/book-requests?status=...&page=...&per_page=...` (`requests:read`)
- `POST /v1/book-requests` (`requests:write`)

---

## 5. Funzionalità che esistono SOLO come pagine HTML / AJAX di sessione (NON ancora esposte in `/api/v1`)

Se l'app Android dovrà coprire anche queste operazioni, serviranno nuovi endpoint stateless:

- **Account e sicurezza utente:** recupero password (`pwd_request.php`, `insert_code.php`, `confirm_request.php`, `password_manager.php`), attivazione account (`activate.php`, `request_login.php`), cambio password (`change_password.php`), gestione 2FA da app (`account_2fa.php`, `account_2fa_manager.php`).
- **Richieste acquisto utente (Studente/Docente/Bibl. classe):** `student/book_request_manager.php`, `teacher/book_request_manager.php`, `class_librarian/book_request_manager.php` (oggi `/v1/book-requests` accetta solo `X-API-Key`, non Bearer `elat_*`).
- **Librarian CRUD & Utility:** creazione/modifica/eliminazione libri + upload copertine (`librarian/book_manager.php`, `admin/upload_manager.php`), duplicazione copie, lookup ISBN (`librarian/isbn_lookup.php`), CRUD categorie/tag (`librarian/category_manager.php`, `librarian/tag_manager.php`), import/export CSV (`librarian/import_export.php`), stampa etichette QR (`librarian/labels.php`), gestione notifiche email (`librarian/notification_manager.php`).
- **Admin CRUD & Utility:** utenti e import CSV (`admin/user_manager.php`, `admin/import_students.php`), classi e spostamento alunni (`admin/class_manager.php`, `admin/student_manager.php`), anni scolastici e passaggio anno (`admin/year_manager.php`, `admin/year_rollover_manager.php`), sedi/locali/armadi (`admin/venue_manager.php`, `admin/room_manager.php`, `admin/bookcase_manager.php`), backup DB (`admin/backup.php`), log accessi/API (`admin/login_logs.php`, `admin/api_logs.php`, `admin/api_client_manager.php`).

---

## 6. Modelli dati principali (nomi campi e vincoli verificati)

### `rb_users` (Utente)
- `uid` (`INT UNSIGNED PK`), `username` (`VARCHAR(160)`, email login), `password` (`VARCHAR(255)`, bcrypt/argon via `password_hash`), `firstname` (`VARCHAR(100)`), `lastname` (`VARCHAR(100)`), `class` (`INT UNSIGNED NULL` → `rb_classes.cid`), `active` (`TINYINT(1)`), `accesses_count`, `previous_access`, `last_access`.
- Relazioni: `rb_user_roles(uid, rid)` (`1=admin, 2=librarian, 3=student, 4=class_librarian, 5=teacher`).

### `rb_books` (Libro / Copia fisica)
- `bid` (`INT UNSIGNED PK`), `work_id` (`INT UNSIGNED NULL`, raggruppa copie della stessa opera), `inventory` (`VARCHAR(32)`, es. `LIB-00042`), `isbn` (`VARCHAR(32) NULL`), `title` (`VARCHAR(255)`), `author` (`VARCHAR(255)`), `publisher` (`VARCHAR(160)`), `pages` (`SMALLINT UNSIGNED NULL`), `publication_year` (`SMALLINT UNSIGNED NULL`), `language` (`VARCHAR(16) NULL`), `synopsis` (`TEXT NULL`), `book_condition` (`VARCHAR(20)` — valori ammessi: **`good`**, **`worn`**, **`damaged`**, **`lost`**), `school_complex`, `room`, `bookcase`, `shelf`, `cover` (`VARCHAR(255)`, default `blankbook_th.jpg`).

### `rb_loans` (Prestito / Prenotazione — schema reale `LoanManager::ensureSchema()`)
- `id` (`INT UNSIGNED PK`), `bid` (`INT UNSIGNED`), `student_uid` (`INT UNSIGNED`), `requested_by_uid` (`INT UNSIGNED`), `handled_by_uid` (`INT UNSIGNED NULL`), `cid` (`INT UNSIGNED NULL`), `status` (`VARCHAR(20)` — valori: **`reserved`**, **`active`**, **`returned`**, **`cancelled`**, **`expired`**), `reserved_at`, `expires_at`, `loan_date`, `due_date`, `return_date` (`DATETIME NULL`), `renewals_count` (`INT UNSIGNED`, default `0`), `notes` (`VARCHAR(255) NULL`).
- *(Nota: `sql/000_base_schema.sql` contiene ancora nomi difformi `class_id`, `requested_at`, `loaned_at`, `returned_at` — fa fede `LoanManager::ensureSchema()`).*

### `rb_holds` (Lista d'attesa)
- `id`, `bid`, `student_uid`, `requested_by_uid`, `cid`, `status` (`waiting` | `promoted` | `cancelled` | `expired`), `notes`, `created_at`, `promoted_at`, `promoted_loan_id`.

### `rb_book_requests` (Richieste di acquisto)
- `id`, `client_id`, `requester_uid`, `book_id`, `title`, `author`, `isbn`, `notes`, `requester_name`, `requester_email`, `status` (**`pending`**, **`approved`**, **`rejected`**, **`acquired`**).

### `rb_reviews` (Recensioni)
- `student_uid` (usato anche per i docenti, distinti da `is_teacher = 1`), `bid`, `rating` (1–5), `comment` (max `600` standard, `3000` Recensore esperto/Docente), `status` (`pending` | `approved` | `rejected`).

### `rb_user_badges` (Badge)
- Codici definiti in `BadgeManager::getBadgeDefinitions()`: **`first_loan`**, **`reader_3`**, **`reader_5`**, **`reader_10`**, **`explorer_3`**, **`reviewer_1`**, **`reviewer_3`**, **`expert_reviewer`**.

### `rb_api_tokens` & `rb_api_2fa_challenges`
- `rb_api_tokens`: `uid`, `access_token_hash` (SHA-256 unique), `refresh_token_hash` (SHA-256 unique), `device_name`, `ip_address`, `user_agent`, `access_expires_at`, `refresh_expires_at`, `revoked`, `last_used_at`.
- `rb_api_2fa_challenges`: `challenge_hash` (SHA-256 unique), `uid`, `attempts`, `last_email_sent_at`, `expires_at`, `consumed`.

---

## 7. Stato criticità risolte (`v1.1.4`) e adeguamenti futuri per Android

### Risolte in `v1.1.4`
1. **✅ `CatalogService::searchBooks()` (`lib/CatalogService.php`)**: ora popola correttamente `$availability` via `LoanManager::getBookAvailabilityByIds($bids, false)`.
2. **✅ `CatalogService::fetchSingleBook()` (`lib/CatalogService.php`)**: ora include `b.work_id` in `SELECT` e `GROUP BY`.
3. **✅ Bearer `elat_*` sul Gruppo A (`api/index.php`)**: `/v1/books`, `/categories`, `/venues`, `/stats/summary` ora accettano anche il token utente `elat_*` quando `API_PUBLIC_CATALOG=false`.
4. **✅ Nuovi endpoint utente**: aggiunti `GET /v1/me/holds` e `GET/POST /v1/me/book-requests` in `api/_mobile_routes.php` (autenticazione Bearer `elat_*`).
5. **✅ `ApiManager::applyCorsHeaders()` (`lib/ApiManager.php`)**: inclusi `PUT, PATCH` in `Access-Control-Allow-Methods`.
6. **✅ Schema SQL `rb_loans` (`sql/000_base_schema.sql`)**: allineati i nomi colonna (`cid`, `reserved_at`, `loan_date`, `return_date`) a `LoanManager::ensureSchema()`.
7. **✅ `do_logout.php`**: sostituito redirect hardcoded con `ROOT_SITE`.

### Ancora aperte / future (opzionali)
- **Disallineamento `openapi.yaml` vs JSON reale:** `openapi.yaml` descrive ancora `Book` con campi piatti (`bid`, `available`, `availability_status`), mentre `CatalogService::formatBookRow()` restituisce `id`, `cover_url` e oggetti annidati (`category`, `tags`, `location`, `availability: { available, status, until }`). Su Android modellare i DTO sul **JSON reale** riportato in questa specifica.
- **Gestione account/2FA/password via REST:** cambio password, attivazione/verifica/disattivazione 2FA, recupero password.
- **CRUD backoffice via REST:** libri, upload copertine (`multipart/form-data`), utenti, classi e backup DB se l'app dovrà sostituire interamente l'interfaccia web.
- **Notifiche push:** registrazione token **FCM** per ritiri pronti, scadenze, ritardi e hold promosse.
