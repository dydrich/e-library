<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo te('login.page_title'); ?></title>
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
                    <h1 class="auth_title"><?php echo te('login.title'); ?></h1>
                    <p class="auth_subtitle"><?php echo te('login.subtitle'); ?></p>
                </div>

                <div id="login_error" class="auth_alert auth_alert--error" role="alert" hidden>
                    <i class="material-icons" aria-hidden="true">error_outline</i>
                    <span id="login_error_text"></span>
                </div>

                <form id="signinform" class="auth_form" action="do_login.php" method="post">
                    <div class="auth_field">
                        <label class="auth_label" for="my-username"><?php echo te('login.username'); ?></label>
                        <div class="auth_input_wrap">
                            <i class="material-icons auth_input_icon" aria-hidden="true">person_outline</i>
                            <input required autofocus autocomplete="username" type="text" id="my-username" name="my-username" class="auth_input" placeholder="nome.cognome@scuola.edu.it">
                        </div>
                    </div>

                    <div class="auth_field">
                        <label class="auth_label" for="pw"><?php echo te('login.password'); ?></label>
                        <div class="auth_input_wrap">
                            <i class="material-icons auth_input_icon" aria-hidden="true">lock_outline</i>
                            <input required type="password" id="pw" name="pw" autocomplete="current-password" class="auth_input auth_input--has_toggle" placeholder="<?php echo te('login.password_placeholder'); ?>">
                            <button type="button" class="auth_pwd_toggle" data-toggle-pwd="pw" aria-label="<?php echo te('login.show_password'); ?>" title="<?php echo te('login.show_password'); ?>">
                                <i class="material-icons" aria-hidden="true">visibility</i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="auth_submit_btn" id="login_button">
                        <i class="material-icons" aria-hidden="true">login</i>
                        <span><?php echo te('login.submit'); ?></span>
                    </button>
                </form>

                <div class="auth_links" id="pwd_req">
                    <a href="pwd_request.php" class="auth_link">
                        <i class="material-icons" aria-hidden="true">vpn_key</i>
                        <span><?php echo te('login.forgot_password'); ?></span>
                    </a>
                    <a href="request_login.php" id="request" class="auth_link auth_link--muted">
                        <i class="material-icons" aria-hidden="true">person_add</i>
                        <span><?php echo te('login.register'); ?></span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.js"></script>
<script src="front.js?v=2" type="application/javascript"></script>
<script type="application/javascript">
    var is_mobile = <?php echo $detect->isMobile() ? 1 : 0; ?>;
</script>
</body>
</html>