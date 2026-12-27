<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Gestione anni scolastici</title>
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
                            <h1>Anni scolastici</h1>
                            <p>
                                <?php echo count($years); ?> <?php echo count($years) === 1 ? 'anno configurato' : 'anni configurati'; ?>
                                · Anno in corso: <strong><?php echo htmlspecialchars($currentYearLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                            </p>
                        </div>
                        <a href="year.php?_id=0&amp;back=years.php" class="admin_btn_primary" id="newyear">
                            <i class="material-icons" aria-hidden="true">add</i>
                            <span>Nuovo anno</span>
                        </a>
                    </div>

                    <?php if (count($years) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">event_busy</i>
                            <h3>Nessun anno scolastico configurato</h3>
                            <p>Aggiungi il primo anno scolastico per iniziare a gestire classi e archivio.</p>
                            <a href="year.php?_id=0&amp;back=years.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Crea anno scolastico</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_years_grid">
                            <?php foreach ($years as $row):
                                $yid = (int) $row['_id'];
                                $label = (string) ($row['year'] ?? $row['description'] ?? '');
                                $isCurrent = ((int) ($row['current_year'] ?? 0) === 1);
                            ?>
                            <div class="admin_year_card<?php echo $isCurrent ? ' is_current' : ''; ?>" id="item<?php echo $yid; ?>" data-id="<?php echo $yid; ?>">
                                <div class="admin_year_card_top">
                                    <div class="admin_year_card_info">
                                        <span class="admin_year_icon" aria-hidden="true">
                                            <i class="material-icons"><?php echo $isCurrent ? 'event_available' : 'calendar_today'; ?></i>
                                        </span>
                                        <div>
                                            <div class="admin_year_title"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></div>
                                            <div class="admin_year_sub">
                                                <?php if ($isCurrent): ?>
                                                    <span class="admin_badge_active">
                                                        <i class="material-icons" aria-hidden="true">check_circle</i>
                                                        Anno in corso
                                                    </span>
                                                <?php else: ?>
                                                    <span class="admin_badge_muted">Archiviato</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin_year_card_actions">
                                    <?php if (!$isCurrent): ?>
                                        <button type="button" class="admin_btn_soft js-set-default" data-id="<?php echo $yid; ?>" data-label="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
                                            <i class="material-icons" aria-hidden="true">done_all</i>
                                            <span>Imposta corrente</span>
                                        </button>
                                    <?php endif; ?>
                                    <a href="year.php?_id=<?php echo $yid; ?>&amp;back=years.php" class="admin_btn_ghost" title="Modifica anno">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Modifica</span>
                                    </a>
                                    <?php if (!$isCurrent): ?>
                                        <button type="button" class="admin_btn_danger_ghost js-delete-year" data-id="<?php echo $yid; ?>" data-label="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>" title="Elimina anno">
                                            <i class="material-icons" aria-hidden="true">delete_outline</i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div id="right_col">
                    <?php include_once "menu.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
            <script>
                (function () {
                    var pendingDeleteId = 0;

                    document.addEventListener("DOMContentLoaded", function () {
                        if (typeof load_jalert === 'function') {
                            load_jalert();
                        }

                        var okBtn = document.getElementById('okbutton');
                        if (okBtn) {
                            okBtn.addEventListener('click', function (ev) {
                                ev.preventDefault();
                                if (pendingDeleteId > 0) {
                                    remove_item(pendingDeleteId);
                                }
                            });
                        }

                        var defaultBtns = document.querySelectorAll('.js-set-default');
                        for (var i = 0; i < defaultBtns.length; i++) {
                            defaultBtns[i].addEventListener('click', function (ev) {
                                ev.preventDefault();
                                var id = parseInt(ev.currentTarget.getAttribute('data-id'), 10);
                                if (id > 0) {
                                    set_default(id);
                                }
                            });
                        }

                        var delBtns = document.querySelectorAll('.js-delete-year');
                        for (var j = 0; j < delBtns.length; j++) {
                            delBtns[j].addEventListener('click', function (ev) {
                                ev.preventDefault();
                                pendingDeleteId = parseInt(ev.currentTarget.getAttribute('data-id'), 10);
                                var label = ev.currentTarget.getAttribute('data-label') || '';
                                j_alert("confirm", "Eliminare l'anno scolastico <strong>" + label + "</strong>?");
                            });
                        }
                    });

                    function remove_item(yearId) {
                        fade('confirm', 'out', 100, 0);
                        fade('overlay', 'out', 100, 0);
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'year_manager.php');
                        formData.append('_id', yearId);
                        formData.append('action', <?php echo ACTION_DELETE; ?>);
                        xhr.responseType = 'json';
                        xhr.send(formData);
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message);
                                    var card = document.getElementById('item' + yearId);
                                    if (card) {
                                        card.remove();
                                    }
                                    pendingDeleteId = 0;
                                } else {
                                    var msg = (xhr.response && xhr.response.message) ? xhr.response.message : "Impossibile eliminare l'anno scolastico";
                                    j_alert("error", msg);
                                }
                            }
                        };
                    }

                    function set_default(yearId) {
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'year_manager.php');
                        formData.append('_id', yearId);
                        formData.append('action', 'SET_AS_DEFAULT');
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
                                    var msg = (xhr.response && xhr.response.message) ? xhr.response.message : "Operazione non completata";
                                    j_alert("error", msg);
                                }
                            }
                        };
                    }
                })();
            </script>
        </div>
    </body>
</html>