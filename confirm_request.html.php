<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo te('register.confirm_page_title'); ?></title>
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
                <?php if ($_user): ?>
                    <div class="auth_header">
                        <span class="auth_step_pill"><?php echo te('register.step', ['current' => 2, 'total' => 3, 'label' => te('register.step_identity_label')]); ?></span>
                        <div>
                            <div class="auth_icon_badge" aria-hidden="true">
                                <i class="material-icons">verified_user</i>
                            </div>
                        </div>
                        <h1 class="auth_title"><?php echo te('register.confirm_title'); ?></h1>
                        <p class="auth_subtitle">Verifica che i dati selezionati siano corretti prima di procedere</p>
                    </div>

                    <div id="confirm_feedback" class="auth_alert auth_alert--error" role="alert" hidden>
                        <i class="material-icons" aria-hidden="true">error_outline</i>
                        <span id="confirm_feedback_text"></span>
                    </div>

                    <div class="auth_summary_box">
                        <div class="auth_summary_row">
                            <span class="auth_summary_label">Studente</span>
                            <span class="auth_summary_value"><?php echo htmlspecialchars(trim($_user['firstname'] . ' ' . $_user['lastname']), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <?php if ($_class): ?>
                            <div class="auth_summary_row">
                                <span class="auth_summary_label">Classe</span>
                                <span class="auth_summary_value"><?php echo htmlspecialchars(trim(($_class['year'] ?? '') . ($_class['section'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="auth_alert auth_alert--info">
                        <i class="material-icons" aria-hidden="true">mail_outline</i>
                        <span><?php echo te('register.confirm_note'); ?></span>
                    </div>

                    <div class="auth_actions_stack">
                        <button type="button" id="confirmreq_button">
                            <i class="material-icons" aria-hidden="true">send</i>
                            <span><?php echo te('register.confirm_send_code'); ?></span>
                        </button>
                        <a href="request_login.php" class="auth_secondary_btn">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Non sono io, scegli un altro nome</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="auth_header">
                        <div class="auth_icon_badge auth_icon_badge--warn" aria-hidden="true">
                            <i class="material-icons">warning</i>
                        </div>
                        <h1 class="auth_title">Studente non trovato</h1>
                        <p class="auth_subtitle">La selezione non &egrave; valida oppure l'account non &egrave; disponibile</p>
                    </div>

                    <a href="request_login.php" class="auth_submit_btn">
                        <i class="material-icons" aria-hidden="true">arrow_back</i>
                        <span>Torna all'elenco studenti</span>
                    </a>
                <?php endif; ?>

                <div class="auth_links auth_links--center">
                    <a href="index.php" class="auth_link auth_link--muted">
                        <i class="material-icons" aria-hidden="true">login</i>
                        <span>Torna al login</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.js"></script>
<?php if ($_user): ?>
<script>
    window.__I18N__ = window.__I18N__ || {};
    window.__I18N__.register_confirm_send_code = <?php echo json_encode(te('register.confirm_send_code'), JSON_UNESCAPED_UNICODE); ?>;
    window.__I18N__.register_sending_code = <?php echo json_encode(te('register.sending_code'), JSON_UNESCAPED_UNICODE); ?>;
    window.__I18N__.register_send_error = <?php echo json_encode(te('register.send_error'), JSON_UNESCAPED_UNICODE); ?>;
    window.__I18N__.register_network_error = <?php echo json_encode(te('register.network_error'), JSON_UNESCAPED_UNICODE); ?>;
    document.addEventListener("DOMContentLoaded", function () {
        var btn = document.getElementById("confirmreq_button");
        if (btn) {
            btn.addEventListener("click", function (ev) {
                add_student(ev);
            });
        }
    });

    var show_confirm_error = function (message) {
        var box = document.getElementById("confirm_feedback");
        var text = document.getElementById("confirm_feedback_text");
        if (box && text) {
            text.textContent = message;
            box.hidden = false;
        } else if (typeof j_alert === "function") {
            j_alert("error", message);
        }
    };

    var add_student = function (ev) {
        ev.preventDefault();
        var btn = document.getElementById("confirmreq_button");
        var btnSpan = btn ? btn.querySelector("span") : null;
        var feedbackBox = document.getElementById("confirm_feedback");
        if (feedbackBox) feedbackBox.hidden = true;

        var resetBtn = function () {
            if (btn) btn.disabled = false;
            if (btnSpan) btnSpan.textContent = window.__I18N__.register_confirm_send_code;
        };

        if (btn) btn.disabled = true;
        if (btnSpan) btnSpan.textContent = window.__I18N__.register_sending_code;

        var xhr = new XMLHttpRequest();
        var formData = new FormData();

        xhr.open("post", "admin/student_manager.php");
        formData.append("student", <?php echo (int) $student; ?>);
        formData.append("cid", 0);
        formData.append("action", "add_student");
        xhr.responseType = "json";
        xhr.onerror = function () {
            resetBtn();
            show_confirm_error(window.__I18N__.register_network_error);
        };
        xhr.onreadystatechange = function () {
            var DONE = 4;
            var OK = 200;
            if (xhr.readyState === DONE) {
                if (xhr.status === OK && xhr.response && xhr.response.status === "ok") {
                    document.location.href = "insert_code.php?sid=<?php echo (int) $student; ?>";
                } else {
                    resetBtn();
                    var errMsg = (xhr.response && xhr.response.message)
                        ? xhr.response.message
                        : (window.__I18N__.register_send_error.replace('{status}', xhr.status));
                    show_confirm_error(errMsg);
                }
            }
        };
        xhr.send(formData);
    };
</script>
<?php endif; ?>
</body>
</html>