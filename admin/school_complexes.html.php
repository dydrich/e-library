<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Sedi scolastiche — Librerie</title>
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
                                <a href="libraries.php">Librerie</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span>Sedi scolastiche</span>
                            </div>
                            <h1>Sedi scolastiche</h1>
                            <p>
                                <?php
                                $totalVenues = count($venues);
                                echo $totalVenues === 1 ? '1 sede registrata' : $totalVenues . ' sedi registrate';
                                ?>
                                · Ogni sede può contenere uno o più locali libreria.
                            </p>
                        </div>
                        <div class="admin_header_actions">
                            <a href="libraries.php" class="admin_btn_ghost">
                                <i class="material-icons" aria-hidden="true">arrow_back</i>
                                <span>Librerie</span>
                            </a>
                            <a href="school_complex.php?vid=0&amp;back=school_complexes.php" class="admin_btn_primary" id="newcls">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuova sede</span>
                            </a>
                        </div>
                    </div>

                    <?php if (count($venues) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">home</i>
                            <h3>Nessuna sede configurata</h3>
                            <p>Crea la prima sede scolastica per iniziare a organizzare locali e armadi.</p>
                            <a href="school_complex.php?vid=0&amp;back=school_complexes.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuova sede</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_filter_bar">
                            <div class="admin_search_box">
                                <i class="material-icons" aria-hidden="true">search</i>
                                <input type="search" id="venue_search" placeholder="Cerca per nome o codice sede..." aria-label="Cerca sedi">
                            </div>
                        </div>

                        <div class="admin_users_grid" id="venues_grid">
                            <?php foreach ($venues as $venue):
                                $vid = (int) $venue['vid'];
                                $searchBlob = strtolower($venue['venue'] . ' ' . $venue['code']);
                            ?>
                            <div
                                class="admin_user_card"
                                id="item<?php echo $vid; ?>"
                                data-id="<?php echo $vid; ?>"
                                data-rooms="<?php echo (int) $venue['rooms']; ?>"
                                data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                                style="--role-color: <?php echo htmlspecialchars($venue['color'], ENT_QUOTES, 'UTF-8'); ?>; --role-bg: #e1f5fe;"
                            >
                                <div class="admin_user_card_top">
                                    <span class="admin_user_avatar" aria-hidden="true">
                                        <i class="material-icons">home</i>
                                    </span>
                                    <div class="admin_user_meta">
                                        <div class="admin_user_name"><?php echo htmlspecialchars($venue['venue'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="admin_class_meta_row">
                                            <span class="admin_class_meta_item">
                                                <i class="material-icons" aria-hidden="true">room</i>
                                                <?php echo $venue['rooms'] === 1 ? '1 locale' : $venue['rooms'] . ' locali'; ?>
                                            </span>
                                            <span class="admin_class_meta_item">
                                                <i class="material-icons" aria-hidden="true">dashboard</i>
                                                <?php echo $venue['bookcases'] === 1 ? '1 armadio' : $venue['bookcases'] . ' armadi'; ?>
                                            </span>
                                        </div>
                                        <?php if ($venue['code'] !== ''): ?>
                                            <div class="admin_user_badges">
                                                <span class="admin_code_pill"><?php echo htmlspecialchars($venue['code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <a href="rooms.php?vid=<?php echo $vid; ?>" class="admin_btn_soft">
                                        <i class="material-icons" aria-hidden="true">room</i>
                                        <span>Locali</span>
                                    </a>
                                    <a href="school_complex.php?vid=<?php echo $vid; ?>&amp;back=school_complexes.php" class="admin_btn_ghost">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Modifica</span>
                                    </a>
                                    <button
                                        type="button"
                                        class="admin_btn_danger_ghost js-delete-venue"
                                        data-id="<?php echo $vid; ?>"
                                        data-rooms="<?php echo (int) $venue['rooms']; ?>"
                                        data-name="<?php echo htmlspecialchars($venue['venue'], ENT_QUOTES, 'UTF-8'); ?>"
                                        title="Elimina sede"
                                    >
                                        <i class="material-icons" aria-hidden="true">delete_outline</i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="venues_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessuna sede trovata</h3>
                            <p>Nessuna sede corrisponde alla ricerca inserita.</p>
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
                    var pendingAction = null;

                    var closeConfirm = function () {
                        fade('overlay', 'out', 0.1, 0);
                        fade('confirm', 'out', 0.25, 0);
                        pendingAction = null;
                    };

                    var deleteVenue = function (vid) {
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'venue_manager.php');
                        formData.append('vid', vid);
                        formData.append('action', <?php echo (int) ACTION_DELETE; ?>);
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            j_alert("error", "Errore di rete durante l'eliminazione.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Sede eliminata");
                                    window.setTimeout(function () {
                                        window.location.reload();
                                    }, 1000);
                                } else {
                                    var msg = (xhr.response && xhr.response.message)
                                        ? xhr.response.message
                                        : ("Errore durante l'eliminazione (" + xhr.status + ")");
                                    j_alert("error", msg);
                                }
                            }
                        };
                        xhr.send(formData);
                    };

                    document.addEventListener("DOMContentLoaded", function () {
                        var okBtn = document.getElementById('okbutton');
                        if (okBtn) {
                            okBtn.addEventListener('click', function (ev) {
                                ev.preventDefault();
                                var fn = pendingAction;
                                closeConfirm();
                                if (typeof fn === 'function') fn();
                            });
                        }

                        var noBtn = document.getElementById('nobutton');
                        if (noBtn) {
                            noBtn.addEventListener('click', function (ev) {
                                ev.preventDefault();
                                closeConfirm();
                            });
                        }

                        var searchInput = document.getElementById('venue_search');
                        var grid = document.getElementById('venues_grid');
                        var emptySearch = document.getElementById('venues_search_empty');
                        if (searchInput && grid) {
                            searchInput.addEventListener('input', function () {
                                var q = this.value.trim().toLowerCase();
                                var cards = grid.querySelectorAll('.admin_user_card');
                                var visible = 0;
                                for (var i = 0; i < cards.length; i++) {
                                    var hay = cards[i].getAttribute('data-search') || '';
                                    var match = (q === '' || hay.indexOf(q) !== -1);
                                    cards[i].style.display = match ? '' : 'none';
                                    if (match) visible++;
                                }
                                if (emptySearch) {
                                    emptySearch.style.display = (visible === 0) ? '' : 'none';
                                }
                            });
                        }

                        if (grid) {
                            grid.addEventListener('click', function (ev) {
                                var delBtn = ev.target.closest('.js-delete-venue');
                                if (!delBtn) return;
                                ev.preventDefault();
                                var vid = delBtn.getAttribute('data-id');
                                var rooms = parseInt(delBtn.getAttribute('data-rooms') || '0', 10);
                                var name = delBtn.getAttribute('data-name') || 'questa sede';

                                if (rooms > 0) {
                                    j_alert("error", "Impossibile eliminare " + name + ": elimina prima i " + rooms + " locali associati.");
                                    return;
                                }

                                pendingAction = function () { deleteVenue(vid); };
                                j_alert("confirm", "Questa operazione è definitiva.<br/>Vuoi davvero eliminare la sede \"" + name + "\"?");
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>