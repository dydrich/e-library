# Valutazione opzioni di autenticazione (Email OTP vs Google Workspace Sign-In)

> Analisi redatta in relazione all'architettura attuale di **e-Library** (`v1.1.5`): PHP 8.x puro senza Composer, MySQL, SMTP/mail già previsto per gli OTP, API REST stateless `/api/v1/*` con token opachi `elat_*`/`elrt_*` e client nativo Android.

---

## Opzione 1 — Login passwordless via Email OTP (per gli studenti)

Lo studente inserisce solo la propria email istituzionale, riceve un codice monouso a 6 cifre (valido es. 10 min) e accede — senza alcuna password.

### Pro
- **Zero password da ricordare** o resettare per gli studenti.
- **Impatto minimo sul codice**: il meccanismo OTP esiste già in `lib/TwoFactorManager.php` (`sendEmailOtp` / `verifyEmailOtp`) e il rate-limiting esiste già in `lib/LoginSecurityManager.php`.
- **Nessuna dipendenza esterna** (zero librerie Composer, zero configurazione Google Cloud).
- **Attivazione naturale**: il primo accesso con OTP può attivare automaticamente l'account (`active = 0 → 1`), rendendo superflui i 3 passi attuali.

### Contro
- **Dipendenza dall'affidabilità della posta**: la funzione `mail()` di PHP su hosting condiviso può finire in **spam** o subire ritardi (problema serio durante un cambio d'ora o in laboratorio con una classe intera che accede insieme).
- **Frizione ad ogni login**: aprire la webmail, copiare il codice e tornare su e-Library è più lento di un click (su web; su Android è mitigato dalla durata del refresh token di 30 giorni).
- **Rischio spam/abuso sull'invio email**: serve un cooldown rigoroso (es. 30–60s per email + rate limit per IP) per non bruciare la quota SMTP.
- **Deliverability**: se la scuola usa `mail()` locale senza SMTP autenticato (o SPF/DKIM non configurati), le email agli studenti Google Workspace possono essere rallentate o bloccate.

### Costo, tempo e modifiche richieste
- **Risorse / costi monetari:** €0 (solo eventuale SMTP affidabile / Google SMTP Relay se `mail()` non basta).
- **Tempo stimato:** **2–4 ore** di sviluppo + test.
- **Modifiche al sistema:**
  - **DB:** riutilizzare `rb_user_2fa_email_otp` (o creare una tabella gemella `rb_login_otp`) con scadenza e cooldown.
  - **Web:** tab/flusso alternativo su `index-html.php` + endpoint AJAX (`do_login_otp.php`) con CSRF e `LoginSecurityManager`.
  - **API REST (`/api/v1`):** due nuovi endpoint stateless:
    - `POST /v1/auth/otp/request` (`{ username, device_name? }`)
    - `POST /v1/auth/otp/verify` (`{ username, code, device_name? }`) → restituisce direttamente `access_token` + `refresh_token` + `user`.
  - **Admin:** eventuale flag `student_passwordless_otp` in `rb_settings`.

---

## Opzione 2 — Accesso con Google (Google Workspace for Education)

Lo studente (e opzionalmente anche docenti/staff) clicca **"Accedi con Google"**. Avendo già la sessione Google aperta su Chromebook/browser/Android, l'accesso è istantaneo.

### Pro
- **Migliore esperienza utente**: 1 click, zero codici, zero password, nessuna email in spam o in ritardo.
- **Sicurezza delegata a Google**: eredita le policy della scuola (password policy, 2FA Workspace, sospensione immediata dell'account studente in caso di trasferimento/fine ciclo).
- **Nessuna dipendenza da SMTP** per gli accessi.
- **Copertura naturale per tutti i ruoli**: utile non solo per gli studenti, ma anche per docenti e bibliotecari.
- **Gestione automatica del dominio**: limitabile al solo dominio scolastico (`hd`).

### Contro
- **Configurazione iniziale su Google Cloud Console**: progetto GCP, *OAuth Consent Screen* (impostato come *Internal* al dominio Workspace per evitare la verifica pubblica Google), *OAuth Client ID* **Web** (browser) e **Android** (con SHA-1 dell'app firmata).
- **Complessità leggermente superiore per l'app Android**: su Android si usa **Credential Manager / Google Sign-In** per ottenere un **`id_token` JWT** da inviare al server PHP, che deve verificarne firma, `aud`, `iss`, `exp` e `hd` tramite i JWKS pubblici di Google (realizzabile in PHP puro con `openssl_verify()` + cache locale, senza Composer).
- **Dipendenza da Google per il login** (rischio minimo; va comunque mantenuto il login locale con password come fallback per admin/emergenze).
- **Coordinamento con l'admin IT Workspace**: serve l'autorizzazione del client OAuth nella console Google Workspace (rapida se *Internal*).

### Costo, tempo e modifiche richieste
- **Risorse / costi monetari:** €0 (OAuth2 / OIDC di Google Workspace for Education è gratuito).
- **Tempo stimato:** **~1 giornata** lato server/web + **mezza giornata** lato Android + configurazione GCP.
- **Modifiche al sistema:**
  - **DB:** nuova tabella `rb_user_oauth` (`uid`, `provider`, `provider_sub`, `email`, `created_at`) oppure colonna `google_sub` su `rb_users`.
  - **Web:** pulsante **"Accedi con Google"** in `index-html.php` + endpoint callback (`auth_google.php`) che verifica il token, abbina `email` → `rb_users.username`, attiva automaticamente l'account studente se `active = 0` e crea la sessione PHP.
  - **API REST (`/api/v1`):**
    - `POST /v1/auth/google` (`{ id_token, device_name? }`) → verifica firma JWT Google + `hd` dominio + `email_verified`, abbina/attiva l'utente in `rb_users`, ed emette la stessa coppia di token opachi `elat_*` + `elrt_*` già usata da `/v1/auth/login`.
  - **Configurazione `.env`:** `GOOGLE_CLIENT_ID_WEB`, `GOOGLE_CLIENT_ID_ANDROID`, `GOOGLE_ALLOWED_DOMAIN`.

---

## Confronto rapido

| Criterio | Email OTP (passwordless) | Google Workspace Sign-In |
| :--- | :---: | :---: |
| Esperienza studente | Buona (serve aprire la mail) | **Ottima (1 click)** |
| Rischio spam / ritardi | Medio-alto (dipende da `mail()`) | **Nullo** |
| Sicurezza | Buona (con cooldown + rate limit) | **Eccellente** |
| Costo / licenze | €0 | €0 |
| Configurazione esterna | Minima (solo SMTP affidabile) | Media (Google Cloud + Console Workspace) |
| Tempo implementazione | **2–4 ore** | **~1–1,5 giorni (server + Android)** |
| Impatto sulle API REST | 2 nuovi endpoint (`/v1/auth/otp/*`) | 1 nuovo endpoint (`/v1/auth/google`) |

---

## Raccomandazione pratica
Poiché la scuola utilizza già **Google Workspace for Education**, **Google Sign-In è la scelta consigliata** come metodo primario (mantenendo il login locale con password come fallback per admin/emergenze). L'opzione **Email OTP** può restare come alternativa futura qualora servisse l'accesso ad account non Google o l'abilitazione OAuth richiedesse tempo.
