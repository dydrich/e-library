<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?php echo te('register.code_page_title'); ?></title>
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
                <?php if ($student): ?>
                    <div class="auth_header">
                        <span class="auth_step_pill"><?php echo te('register.step', ['current' => 3, 'total' => 3, 'label' => te('register.step_code_label')]); ?></span>
                        <div>
                            <div class="auth_icon_badge" aria-hidden="true">
                                <i class="material-icons">mark_email_read</i>
                            </div>
                        </div>
                        <h1 class="auth_title">Attiva il tuo account</h1>
                        <p class="auth_subtitle">Gentile <strong><?php echo htmlspecialchars($student->getFullName(), ENT_QUOTES, 'UTF-8'); ?></strong>, controlla la tua casella email</p>
                    </div>

                    <div class="auth_alert auth_alert--info">
                        <i class="material-icons" aria-hidden="true">mail_outline</i>
                        <span><?php echo te('register.code_note', ['email' => htmlspecialchars($student->getUsername(), ENT_QUOTES, 'UTF-8')]); ?></span>
                    </div>

                    <div id="code_feedback" class="auth_alert" role="alert" hidden>
                        <i class="material-icons" id="code_feedback_icon" aria-hidden="true">info_outline</i>
                        <span id="code_feedback_text"></span>
                    </div>

                    <form id="activate_form" class="auth_form" method="post" action="#">
                        <div class="auth_field">
                            <label class="auth_label" for="code"><?php echo te('register.code_label'); ?></label>
                            <input type="text"
                                   name="code"
                                   id="code"
                                   class="auth_code_input"
                                   maxlength="6"
                                   autocomplete="one-time-code"
                                   placeholder="------"
                                   autofocus
                                   required />
                        </div>

                        <div class="auth_actions_stack">
                            <button type="submit" id="confirmreq_button">
                                <i class="material-icons" aria-hidden="true">check_circle</i>
                                <span>Attiva account</span>
                            </button>
                            <button type="button" id="error_button">
                                <i class="material-icons" aria-hidden="true">arrow_back</i>
                                <span>Non sono io</span>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="auth_header">
                        <div class="auth_icon_badge auth_icon_badge--warn" aria-hidden="true">
                            <i class="material-icons">warning</i>
                        </div>
                        <h1 class="auth_title">Studente non trovato</h1>
                        <p class="auth_subtitle"><?php echo te('register.back_to_list'); ?></p>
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
<?php if ($student): ?>
<script>
    window.__I18N__ = window.__I18N__ || {};
    window.__I18N__.register_code_required = <?php echo json_encode(te('register.code_required'), JSON_UNESCAPED_UNICODE); ?>;
    window.__I18N__.register_network_error = <?php echo json_encode(te('register.network_error'), JSON_UNESCAPED_UNICODE); ?>;
    window.__I18N__.register_code_expired = <?php echo json_encode(te('register.code_expired'), JSON_UNESCAPED_UNICODE); ?>;
    window.__I18N__.register_code_invalid = <?php echo json_encode(te('register.code_invalid'), JSON_UNESCAPED_UNICODE); ?>;
    document.addEventListener("DOMContentLoaded", function () {
        var form = document.getElementById("activate_form");
        if (form) {
            form.addEventListener("submit", function (ev) {
                ev.preventDefault();
                activate();
            });
        }

        var notMeBtn = document.getElementById("error_button");
        if (notMeBtn) {
            notMeBtn.addEventListener("click", function () {
                document.location.href = "request_login.php";
            });
        }
    });

    var show_code_feedback = function (type, message) {
        var box = document.getElementById("code_feedback");
        var icon = document.getElementById("code_feedback_icon");
        var text = document.getElementById("code_feedback_text");
        if (!box || !text) {
            if (typeof j_alert === "function") {
                j_alert(type === "success" ? "alert" : "error", message);
            }
            return;
        }
        box.className = "auth_alert " + (type === "success" ? "auth_alert--success" : "auth_alert--error");
        if (icon) {
            icon.textContent = type === "success" ? "check_circle_outline" : "error_outline";
        }
        text.textContent = message;
        box.hidden = false;
    };

    var activate = function () {
        var codeInput = document.getElementById("code");
        var codeVal = codeInput ? codeInput.value.trim() : "";
        if (codeVal === "") {
            show_code_feedback("error", window.__I18N__.register_code_required);
            return;
        }

        var btn = document.getElementById("confirmreq_button");
        var btnSpan = btn ? btn.querySelector("span") : null;
        var resetBtn = function () {
            if (btn) btn.disabled = false;
            if (btnSpan) btnSpan.textContent = "Attiva account";
        };

        if (btn) btn.disabled = true;
        if (btnSpan) btnSpan.textContent = "Verifica in corso...";

        var xhr = new XMLHttpRequest();
        var formData = new FormData();

        xhr.open("post", "admin/student_manager.php");
        formData.append("student", <?php echo (int) $student->getUid(); ?>);
        formData.append("cid", 0);
        formData.append("action", "activate_student");
        formData.append("code", codeVal);
        xhr.responseType = "json";
        xhr.onerror = function () {
            resetBtn();
            show_code_feedback("error", window.__I18N__.register_network_error);
        };
        xhr.onreadystatechange = function () {
            var DONE = 4;
            var OK = 200;
            if (xhr.readyState === DONE) {
                if (xhr.status === OK && xhr.response) {
                    if (xhr.response.out == 4) {
                        show_code_feedback("success", "Il tuo account è stato attivato! Reindirizzamento al login...");
                        setTimeout(function () {
                            document.location.href = "index.php";
                        }, 2500);
                    } else if (xhr.response.out == 2) {
                        show_code_feedback("error", window.__I18N__.register_code_expired);
                        setTimeout(function () {
                            document.location.href = "confirm_request.php?sid=<?php echo (int) $student->getUid(); ?>";
                        }, 2000);
                    } else if (xhr.response.out == 1) {
                        resetBtn();
                        show_code_feedback("error", window.__I18N__.register_code_invalid);
                    } else {
                        resetBtn();
                        show_code_feedback("error", xhr.response.message || "Operazione non completata.");
                    }
                } else {
                    resetBtn();
                    var errMsg = (xhr.response && xhr.response.message)
                        ? xhr.response.message
                        : ("Errore di comunicazione (" + xhr.status + ")");
                    show_code_feedback("error", errMsg);
                }
            }
        };
        xhr.send(formData);
    };
</script>
<?php endif; ?>
</body>
</html>