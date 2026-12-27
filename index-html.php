<!DOCTYPE html>
<html class="mdc-typography" lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>E-Library — Accedi</title>
    <link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
    <link rel="stylesheet" href="css/general.css">
    <link rel="stylesheet" href="css/site_themes/<?php echo getTheme('base') ?>/theme.css?v=1">
    <link rel="stylesheet" href="css/base/index.css?v=8">
    <link rel="stylesheet" media="screen and (min-width: 2200px)" href="css/layouts/index/larger.css">
    <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="css/layouts/index/wide.css">
    <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="css/layouts/index/normal.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script type="application/javascript" src="js/page.js"></script>
</head>
<body class="welcome_body">
<div id="page" class="hp">
    <?php include "header.php" ?>
    <section id="main" class="welcome_main">
        <div id="content" class="welcome_content">
            <div id="login" class="auth_card">
                <div class="auth_header">
                    <div class="auth_icon_badge" aria-hidden="true">
                        <i class="material-icons">lock_open</i>
                    </div>
                    <h1 class="auth_title">Accedi al sito</h1>
                    <p class="auth_subtitle">Inserisci le tue credenziali per entrare in biblioteca</p>
                </div>

                <div id="login_error" class="auth_alert auth_alert--error" role="alert" hidden>
                    <i class="material-icons" aria-hidden="true">error_outline</i>
                    <span id="login_error_text"></span>
                </div>

                <div id="login_info" class="auth_alert" style="background: #e0f2f1; color: #00695c; border: 1px solid #80cbc4;" role="status" hidden>
                    <i class="material-icons" aria-hidden="true">info_outline</i>
                    <span id="login_info_text"></span>
                </div>

                <form id="signinform" class="auth_form" action="do_login.php" method="post">
                    <div class="auth_field">
                        <label class="auth_label" for="my-username">Username o email</label>
                        <div class="auth_input_wrap">
                            <i class="material-icons auth_input_icon" aria-hidden="true">person_outline</i>
                            <input required autofocus autocomplete="username" type="text" id="my-username" name="my-username" class="auth_input" placeholder="nome.cognome@scuola.edu.it">
                        </div>
                    </div>

                    <div class="auth_field">
                        <label class="auth_label" for="pw">Password</label>
                        <div class="auth_input_wrap">
                            <i class="material-icons auth_input_icon" aria-hidden="true">lock_outline</i>
                            <input required type="password" id="pw" name="pw" autocomplete="current-password" class="auth_input auth_input--has_toggle" placeholder="Inserisci la password">
                            <button type="button" class="auth_pwd_toggle" data-toggle-pwd="pw" aria-label="Mostra password" title="Mostra o nascondi password">
                                <i class="material-icons" aria-hidden="true">visibility</i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="auth_submit_btn" id="login_button">
                        <i class="material-icons" aria-hidden="true">login</i>
                        <span>Accedi</span>
                    </button>
                </form>

                <form id="twofactorform" class="auth_form" action="do_login_2fa.php" method="post" hidden>
                    <div class="auth_field">
                        <label class="auth_label" id="tfa_label" for="tfa_code">Codice a 6 cifre (app Authenticator o email)</label>
                        <div class="auth_input_wrap">
                            <i class="material-icons auth_input_icon" aria-hidden="true">verified_user</i>
                            <input autocomplete="one-time-code" type="text" id="tfa_code" name="code" class="auth_input" placeholder="123456" maxlength="20" style="letter-spacing: 0.14em; font-weight: 600;">
                        </div>
                    </div>

                    <button type="submit" class="auth_submit_btn" id="tfa_verify_btn">
                        <i class="material-icons" aria-hidden="true">check_circle</i>
                        <span>Verifica e accedi</span>
                    </button>

                    <div class="auth_links" style="flex-direction: column; align-items: stretch; gap: 8px; margin-top: 12px;">
                        <button type="button" id="tfa_send_email_btn" class="auth_link" style="background: none; border: none; cursor: pointer; justify-content: center; padding: 4px;" hidden>
                            <i class="material-icons" aria-hidden="true">mail_outline</i>
                            <span>Invia codice via email</span>
                        </button>
                        <button type="button" id="tfa_mode_toggle_btn" class="auth_link auth_link--muted" style="background: none; border: none; cursor: pointer; justify-content: center; padding: 4px;">
                            <i class="material-icons" aria-hidden="true">vpn_key</i>
                            <span>Usa un codice di recupero</span>
                        </button>
                        <button type="button" id="tfa_cancel_btn" class="auth_link auth_link--muted" style="background: none; border: none; cursor: pointer; justify-content: center; padding: 4px;">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna al login</span>
                        </button>
                    </div>
                </form>

                <div class="auth_links" id="pwd_req">
                    <a href="pwd_request.php" class="auth_link">
                        <i class="material-icons" aria-hidden="true">vpn_key</i>
                        <span>Password dimenticata?</span>
                    </a>
                    <a href="request_login.php" id="request" class="auth_link auth_link--muted">
                        <i class="material-icons" aria-hidden="true">person_add</i>
                        <span>Vuoi registrarti?</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.js"></script>
<script src="front.js?v=3" type="application/javascript"></script>
<script type="application/javascript">
    var is_mobile = <?php echo $detect->isMobile() ? 1 : 0; ?>;
</script>
</body>
</html>