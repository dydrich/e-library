<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Anni scolastici</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
                                <a href="years.php">Anni scolastici</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p>Inserisci l'etichetta dell'anno scolastico nel formato standard (es. 2025-2026).</p>
                        </div>
                        <a href="years.php" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna all'elenco</span>
                        </a>
                    </div>

                    <div class="admin_form_card">
                        <form method="post" id="yearform" class="admin_form">
                            <div class="admin_field">
                                <label for="year">Anno scolastico</label>
                                <input
                                    type="text"
                                    required
                                    id="year"
                                    name="year"
                                    placeholder="es. 2025-2026"
                                    autocomplete="off"
                                    value="<?php echo htmlspecialchars((string) ($year['year'] ?? $year['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                >
                                <span class="admin_field_hint">Verrà mostrato negli elenchi classi e nella dashboard.</span>
                            </div>
                            <div class="admin_form_actions">
                                <button type="submit" id="submit_btn" class="admin_btn_primary">
                                    <i class="material-icons" aria-hidden="true">save</i>
                                    <span>Salva anno</span>
                                </button>
                                <a href="years.php" class="admin_btn_ghost">Annulla</a>
                            </div>
                        </form>
                    </div>
                </div>
                <div id="right_col">
                    <?php include_once "menu.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
            <script>
                (function () {
                    var _id = <?php echo (int) $yearId; ?>;
                    var action = <?php echo ($yearId !== 0) ? ACTION_UPDATE : ACTION_INSERT; ?>;

                    document.addEventListener("DOMContentLoaded", function () {
                        if (typeof load_jalert === 'function') {
                            load_jalert();
                        }
                        var form = document.getElementById('yearform');
                        var input = document.getElementById('year');
                        if (input) {
                            input.focus();
                        }
                        if (form) {
                            form.addEventListener('submit', function (ev) {
                                ev.preventDefault();
                                var val = (input ? input.value : '').trim();
                                if (val === '') {
                                    j_alert("error", "Inserisci un anno scolastico valido");
                                    return;
                                }

                                var xhr = new XMLHttpRequest();
                                var formData = new FormData(form);
                                formData.set('year', val);
                                formData.append('_id', _id);
                                formData.append('action', action);

                                xhr.open('post', 'year_manager.php');
                                xhr.responseType = 'json';
                                xhr.send(formData);
                                xhr.onreadystatechange = function () {
                                    if (xhr.readyState === 4) {
                                        if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                            j_alert("alert", xhr.response.message);
                                            window.setTimeout(function () {
                                                window.location = 'years.php';
                                            }, 1200);
                                        } else {
                                            var msg = (xhr.response && xhr.response.message) ? xhr.response.message : "Errore durante il salvataggio";
                                            j_alert("error", msg);
                                        }
                                    }
                                };
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>