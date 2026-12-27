<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Categorie</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
        <link rel="stylesheet" href="../css/base/reg.css?v=13" type="text/css" media="screen,projection" />
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
        <script type="application/javascript" src="../js/page.js"></script>
    </head>
    <body class="admin_dash_body">
        <div id="page" class="page admin_dash_page">
            <?php include_once "../share/header.php" ?>
            <div id="main" class="admin_dash_main">
                <div id="left_space"></div>
                <div id="left_col">
                    <div class="admin_page_header">
                        <div class="admin_page_header_text">
                            <div class="admin_breadcrumb">
                                <a href="categories.php">Categorie libri</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p>
                                <?php echo $res ? "Aggiorna la denominazione della categoria." : "Inserisci il nome e un codice breve (max 3 caratteri) per identificare la categoria."; ?>
                            </p>
                        </div>
                        <a href="categories.php" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna alle categorie</span>
                        </a>
                    </div>

                    <div class="admin_form_card">
                        <form method="post" id="userform" class="admin_form">
                            <div class="admin_form_row_2col">
                                <div class="admin_field">
                                    <label for="category">Nome categoria *</label>
                                    <input
                                        type="text"
                                        required
                                        autofocus
                                        id="category"
                                        name="category"
                                        placeholder="es. Narrativa"
                                        value="<?php echo $res ? htmlspecialchars((string) $res['category'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    >
                                </div>
                                <div class="admin_field">
                                    <label for="code">Codice categoria (max 3 caratteri) *</label>
                                    <input
                                        type="text"
                                        required
                                        id="code"
                                        name="code"
                                        maxlength="3"
                                        placeholder="es. NAR"
                                        <?php if ($res) echo 'readonly'; ?>
                                        value="<?php echo $res ? htmlspecialchars((string) $res['code'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    >
                                    <?php if ($res): ?>
                                        <span class="admin_field_hint">Il codice identifica la categoria e non è modificabile dopo la creazione.</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="admin_form_actions">
                                <button type="submit" id="submit_btn" class="admin_btn_primary">
                                    <i class="material-icons" aria-hidden="true">save</i>
                                    <span><?php echo $res ? 'Salva modifiche' : 'Crea categoria'; ?></span>
                                </button>
                                <a href="categories.php" class="admin_btn_ghost">Annulla</a>
                            </div>
                        </form>
                    </div>
                </div>
                <div id="right_col">
                    <?php include_once "menu_books.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
            <script>
                (function () {
                    var cid = <?php echo (int) $cid; ?>;
                    var action = <?php echo ($cid > 0) ? (int) ACTION_UPDATE : (int) ACTION_INSERT; ?>;

                    document.addEventListener("DOMContentLoaded", function () {
                        var form = document.getElementById('userform');
                        if (!form) return;

                        form.addEventListener('submit', function (event) {
                            event.preventDefault();
                            var catVal = document.getElementById('category').value.trim();
                            var codeVal = document.getElementById('code').value.trim();
                            if (catVal === '') {
                                j_alert("error", "Inserisci il nome della categoria.");
                                return;
                            }
                            if (codeVal === '') {
                                j_alert("error", "Inserisci il codice della categoria.");
                                return;
                            }

                            var btn = document.getElementById('submit_btn');
                            var btnSpan = btn ? btn.querySelector('span') : null;
                            var originalLabel = btnSpan ? btnSpan.textContent : 'Salva';
                            var resetBtn = function () {
                                if (btn) btn.disabled = false;
                                if (btnSpan) btnSpan.textContent = originalLabel;
                            };

                            if (btn) btn.disabled = true;
                            if (btnSpan) btnSpan.textContent = 'Salvataggio...';

                            var xhr = new XMLHttpRequest();
                            var formData = new FormData(form);
                            xhr.open('post', 'category_manager.php');
                            formData.append('cid', cid);
                            formData.append('action', action);
                            xhr.responseType = 'json';
                            xhr.onerror = function () {
                                resetBtn();
                                j_alert("error", "Errore di rete durante il salvataggio.");
                            };
                            xhr.onreadystatechange = function () {
                                if (xhr.readyState === 4) {
                                    if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                        j_alert("alert", xhr.response.message || "Categoria salvata");
                                        window.setTimeout(function () {
                                            window.location = 'categories.php';
                                        }, 1400);
                                    } else {
                                        resetBtn();
                                        var msg = (xhr.response && xhr.response.message)
                                            ? xhr.response.message
                                            : ("Operazione non completata (" + xhr.status + ")");
                                        j_alert("error", msg);
                                    }
                                }
                            };
                            xhr.send(formData);
                        });
                    });
                })();
            </script>
        </div>
    </body>
</html>