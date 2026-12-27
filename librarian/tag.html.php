<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Tag</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
        <link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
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
                                <a href="tags.php">Tag libri</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p>
                                <?php echo $tag ? "Aggiorna il nome o il colore dell'etichetta." : "Inserisci il nome del tag e scegli un colore per distinguerlo nel catalogo."; ?>
                            </p>
                        </div>
                        <a href="tags.php" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna ai tag</span>
                        </a>
                    </div>

                    <div class="admin_form_card">
                        <form method="post" id="tagform" class="admin_form">
                            <div class="admin_form_row_2col">
                                <div class="admin_field">
                                    <label for="tag_name">Nome tag *</label>
                                    <input
                                        type="text"
                                        required
                                        autofocus
                                        maxlength="60"
                                        id="tag_name"
                                        name="name"
                                        placeholder="es. Avventura, Classici, Scienza..."
                                        value="<?php echo $tag ? htmlspecialchars($tag['name'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    >
                                    <span class="admin_field_hint">Massimo 60 caratteri. Non sono ammessi duplicati (anche con maiuscole diverse).</span>
                                </div>

                                <div class="admin_field">
                                    <label>Anteprima etichetta</label>
                                    <div class="lib_tag_preview_box">
                                        <span id="tag_preview_chip" class="lib_tag_chip" style="--tag-color: <?php echo htmlspecialchars($selectedColor, ENT_QUOTES, 'UTF-8'); ?>;">
                                            <?php echo $tag ? htmlspecialchars($tag['name'], ENT_QUOTES, 'UTF-8') : 'Nuovo tag'; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="admin_field">
                                <label>Colore</label>
                                <div class="lib_tag_palette" role="radiogroup" aria-label="Colore del tag">
                                    <?php foreach ($palette as $hex => $label):
                                        $isChecked = (strtolower($selectedColor) === strtolower($hex));
                                    ?>
                                        <label class="lib_tag_color_option" title="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
                                            <input
                                                type="radio"
                                                name="color"
                                                value="<?php echo htmlspecialchars($hex, ENT_QUOTES, 'UTF-8'); ?>"
                                                <?php echo $isChecked ? 'checked' : ''; ?>
                                            >
                                            <span class="lib_tag_color_swatch" style="background-color: <?php echo htmlspecialchars($hex, ENT_QUOTES, 'UTF-8'); ?>;"></span>
                                            <span class="lib_tag_color_label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="admin_form_actions">
                                <button type="submit" id="submit_btn" class="admin_btn_primary">
                                    <i class="material-icons" aria-hidden="true">save</i>
                                    <span><?php echo $tag ? 'Salva modifiche' : 'Crea tag'; ?></span>
                                </button>
                                <a href="tags.php" class="admin_btn_ghost">Annulla</a>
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
                    var tid = <?php echo (int) $tid; ?>;
                    var action = <?php echo ($tid > 0) ? (int) ACTION_UPDATE : (int) ACTION_INSERT; ?>;

                    document.addEventListener("DOMContentLoaded", function () {
                        var form = document.getElementById('tagform');
                        var nameInput = document.getElementById('tag_name');
                        var previewChip = document.getElementById('tag_preview_chip');
                        if (!form) return;

                        var updatePreview = function () {
                            if (!previewChip) return;
                            var val = nameInput ? nameInput.value.trim() : '';
                            previewChip.textContent = val !== '' ? val : 'Nuovo tag';
                            var checked = form.querySelector('input[name="color"]:checked');
                            if (checked) {
                                previewChip.style.setProperty('--tag-color', checked.value);
                            }
                        };

                        if (nameInput) {
                            nameInput.addEventListener('input', updatePreview);
                        }
                        var colorInputs = form.querySelectorAll('input[name="color"]');
                        for (var i = 0; i < colorInputs.length; i++) {
                            colorInputs[i].addEventListener('change', updatePreview);
                        }

                        form.addEventListener('submit', function (event) {
                            event.preventDefault();
                            var nameVal = nameInput ? nameInput.value.trim() : '';
                            if (nameVal === '') {
                                j_alert("error", "Inserisci il nome del tag.");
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
                            xhr.open('post', 'tag_manager.php');
                            formData.append('tid', tid);
                            formData.append('action', action);
                            xhr.responseType = 'json';
                            xhr.onerror = function () {
                                resetBtn();
                                j_alert("error", "Errore di rete durante il salvataggio.");
                            };
                            xhr.onreadystatechange = function () {
                                if (xhr.readyState === 4) {
                                    if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                        j_alert("alert", xhr.response.message || "Tag salvato");
                                        window.setTimeout(function () {
                                            window.location = 'tags.php';
                                        }, 1000);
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
