<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Locali libreria — Librerie</title>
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
                                <?php if ($filterVid > 0 && isset($venues[$filterVid])): ?>
                                    <a href="rooms.php">Locali</a>
                                    <i class="material-icons" aria-hidden="true">chevron_right</i>
                                    <span><?php echo htmlspecialchars($venues[$filterVid]['venue'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php else: ?>
                                    <span>Locali</span>
                                <?php endif; ?>
                            </div>
                            <h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p>
                                <?php
                                $shown = count($rooms);
                                echo $shown === 1 ? '1 locale visualizzato' : $shown . ' locali visualizzati';
                                ?>
                                · Ogni locale contiene uno o più armadi.
                            </p>
                        </div>
                        <div class="admin_header_actions">
                            <a href="libraries.php" class="admin_btn_ghost">
                                <i class="material-icons" aria-hidden="true">arrow_back</i>
                                <span>Librerie</span>
                            </a>
                            <a href="room.php?rid=0<?php echo $filterVid > 0 ? '&amp;vid=' . $filterVid : ''; ?>&amp;back=rooms.php" class="admin_btn_primary" id="newcls">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuovo locale</span>
                            </a>
                        </div>
                    </div>

                    <div class="admin_filter_bar">
                        <div class="admin_filter_pills" role="tablist" aria-label="Filtra locali per sede">
                            <a href="rooms.php" class="admin_filter_pill<?php echo $filterVid === 0 ? ' is_active' : ''; ?>">
                                <span>Tutti</span>
                                <span class="admin_pill_count"><?php echo $totalRoomsAll; ?></span>
                            </a>
                            <?php foreach ($venues as $v): ?>
                                <a href="rooms.php?vid=<?php echo (int) $v['vid']; ?>" class="admin_filter_pill<?php echo $filterVid === (int) $v['vid'] ? ' is_active' : ''; ?>">
                                    <span><?php echo htmlspecialchars($v['venue'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="admin_pill_count"><?php echo (int) $v['rooms_count']; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="admin_search_box">
                            <i class="material-icons" aria-hidden="true">search</i>
                            <input type="search" id="room_search" placeholder="Cerca per locale, sede o codice..." aria-label="Cerca locali">
                        </div>
                    </div>

                    <?php if (count($rooms) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">room</i>
                            <h3>Nessun locale in questa vista</h3>
                            <p>Aggiungi un nuovo locale per organizzare gli armadi di questa sede.</p>
                            <a href="room.php?rid=0<?php echo $filterVid > 0 ? '&amp;vid=' . $filterVid : ''; ?>&amp;back=rooms.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuovo locale</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_users_grid" id="rooms_grid">
                            <?php foreach ($rooms as $idv => $room):
                                $searchBlob = strtolower($room['room'] . ' ' . $room['venue'] . ' ' . $room['code']);
                            ?>
                            <div
                                class="admin_user_card"
                                id="item<?php echo (int) $idv; ?>"
                                data-id="<?php echo (int) $idv; ?>"
                                data-vid="<?php echo (int) $room['vid']; ?>"
                                data-bk="<?php echo (int) $room['bookcases']; ?>"
                                data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                                style="--role-color: #00796b; --role-bg: #e0f2f1;"
                            >
                                <div class="admin_user_card_top">
                                    <span class="admin_user_avatar" aria-hidden="true">
                                        <i class="material-icons">location_on</i>
                                    </span>
                                    <div class="admin_user_meta">
                                        <div class="admin_user_name"><?php echo htmlspecialchars($room['room'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="admin_class_meta_row">
                                            <?php if ($room['venue'] !== ''): ?>
                                                <span class="admin_class_meta_item">
                                                    <i class="material-icons" aria-hidden="true">home</i>
                                                    <?php echo htmlspecialchars($room['venue'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="admin_class_meta_item">
                                                <i class="material-icons" aria-hidden="true">dashboard</i>
                                                <?php echo $room['bookcases'] === 1 ? '1 armadio' : $room['bookcases'] . ' armadi'; ?>
                                            </span>
                                        </div>
                                        <?php if ($room['code'] !== ''): ?>
                                            <div class="admin_user_badges">
                                                <span class="admin_code_pill"><?php echo htmlspecialchars($room['code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <a href="bookcases.php?rid=<?php echo (int) $idv; ?>" class="admin_btn_soft">
                                        <i class="material-icons" aria-hidden="true">dashboard</i>
                                        <span>Armadi</span>
                                    </a>
                                    <a href="room.php?rid=<?php echo (int) $idv; ?>&amp;back=rooms.php" class="admin_btn_ghost">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Modifica</span>
                                    </a>
                                    <button
                                        type="button"
                                        class="admin_btn_danger_ghost js-delete-room"
                                        data-id="<?php echo (int) $idv; ?>"
                                        data-vid="<?php echo (int) $room['vid']; ?>"
                                        data-bk="<?php echo (int) $room['bookcases']; ?>"
                                        data-name="<?php echo htmlspecialchars($room['room'], ENT_QUOTES, 'UTF-8'); ?>"
                                        title="Elimina locale"
                                    >
                                        <i class="material-icons" aria-hidden="true">delete_outline</i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="rooms_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessun locale trovato</h3>
                            <p>Nessun locale corrisponde alla ricerca inserita.</p>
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

                    var deleteRoom = function (rid, vid) {
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'room_manager.php');
                        formData.append('rid', rid);
                        formData.append('venue', vid);
                        formData.append('action', <?php echo (int) ACTION_DELETE; ?>);
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            j_alert("error", "Errore di rete durante l'eliminazione.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Locale eliminato");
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

                        var searchInput = document.getElementById('room_search');
                        var grid = document.getElementById('rooms_grid');
                        var emptySearch = document.getElementById('rooms_search_empty');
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
                                var delBtn = ev.target.closest('.js-delete-room');
                                if (!delBtn) return;
                                ev.preventDefault();
                                var rid = delBtn.getAttribute('data-id');
                                var vid = delBtn.getAttribute('data-vid');
                                var bk = parseInt(delBtn.getAttribute('data-bk') || '0', 10);
                                var name = delBtn.getAttribute('data-name') || 'questo locale';

                                if (bk > 0) {
                                    j_alert("error", "Impossibile eliminare \"" + name + "\": elimina prima i " + bk + " armadi associati.");
                                    return;
                                }

                                pendingAction = function () { deleteRoom(rid, vid); };
                                j_alert("confirm", "Questa operazione è definitiva.<br/>Vuoi davvero eliminare il locale \"" + name + "\"?");
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>