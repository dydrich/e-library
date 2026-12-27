<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Armadi — Librerie</title>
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
                                <?php if ($filterRid > 0 && $activeRoomName !== ''): ?>
                                    <a href="bookcases.php">Armadi</a>
                                    <i class="material-icons" aria-hidden="true">chevron_right</i>
                                    <span><?php echo htmlspecialchars($activeRoomName, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php else: ?>
                                    <span>Armadi</span>
                                <?php endif; ?>
                            </div>
                            <h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p>
                                <?php echo $shownBookcases === 1 ? '1 armadio visualizzato' : $shownBookcases . ' armadi visualizzati'; ?>
                                · Raggruppati per sede scolastica.
                            </p>
                        </div>
                        <div class="admin_header_actions">
                            <a href="libraries.php" class="admin_btn_ghost">
                                <i class="material-icons" aria-hidden="true">arrow_back</i>
                                <span>Librerie</span>
                            </a>
                            <a href="bookcase.php?bid=0<?php echo $filterRid > 0 ? '&amp;rid=' . $filterRid : ''; ?>&amp;back=bookcases.php" class="admin_btn_primary" id="newcls">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuovo armadio</span>
                            </a>
                        </div>
                    </div>

                    <div class="admin_filter_bar">
                        <div class="admin_filter_pills" role="tablist" aria-label="Filtra armadi per locale">
                            <a href="bookcases.php" class="admin_filter_pill<?php echo $filterRid === 0 ? ' is_active' : ''; ?>">
                                <span>Tutti</span>
                                <span class="admin_pill_count"><?php echo $totalBookcasesAll; ?></span>
                            </a>
                            <?php foreach ($roomsList as $rm): ?>
                                <a href="bookcases.php?rid=<?php echo (int) $rm['rid']; ?>" class="admin_filter_pill<?php echo $filterRid === (int) $rm['rid'] ? ' is_active' : ''; ?>">
                                    <span><?php echo htmlspecialchars($rm['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="admin_pill_count"><?php echo (int) $rm['bk_count']; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="admin_search_box">
                            <i class="material-icons" aria-hidden="true">search</i>
                            <input type="search" id="bookcase_search" placeholder="Cerca per armadio, locale o codice..." aria-label="Cerca armadi">
                        </div>
                    </div>

                    <?php if ($shownBookcases === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">dashboard</i>
                            <h3>Nessun armadio in questa vista</h3>
                            <p>Crea un nuovo armadio per collocare i volumi del catalogo.</p>
                            <a href="bookcase.php?bid=0<?php echo $filterRid > 0 ? '&amp;rid=' . $filterRid : ''; ?>&amp;back=bookcases.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuovo armadio</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div id="bookcases_groups">
                            <?php foreach ($venues as $idv => $venue):
                                if (count($venue['bookcases']) === 0) continue;
                                $vCount = count($venue['bookcases']);
                            ?>
                            <div class="admin_group_section js-venue-group">
                                <div class="admin_group_header">
                                    <h2 class="admin_group_title">
                                        <i class="material-icons" aria-hidden="true">home</i>
                                        <span><?php echo htmlspecialchars($venue['venue'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    </h2>
                                    <span class="admin_badge_muted">
                                        <?php echo $vCount === 1 ? '1 armadio' : $vCount . ' armadi'; ?>
                                    </span>
                                </div>

                                <div class="admin_users_grid">
                                    <?php foreach ($venue['bookcases'] as $k => $bookcase):
                                        $bid = (int) $k;
                                        $desc = (string) ($bookcase['description'] ?? '');
                                        $code = (string) ($bookcase['code'] ?? '');
                                        $shelves = (int) ($bookcase['shelves'] ?? 0);
                                        $booksCount = (int) ($bookcase['count_books'] ?? 0);
                                        $roomDesc = (string) ($bookcase['room_desc'] ?? '');
                                        $searchBlob = strtolower($desc . ' ' . $code . ' ' . $roomDesc . ' ' . $venue['venue']);
                                    ?>
                                    <div
                                        class="admin_user_card"
                                        id="item<?php echo $bid; ?>"
                                        data-id="<?php echo $bid; ?>"
                                        data-books="<?php echo $booksCount; ?>"
                                        data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                                        style="--role-color: #c62828; --role-bg: #ffebee;"
                                    >
                                        <div class="admin_user_card_top">
                                            <span class="admin_user_avatar" aria-hidden="true">
                                                <i class="material-icons">dashboard</i>
                                            </span>
                                            <div class="admin_user_meta">
                                                <div class="admin_user_name"><?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div class="admin_class_meta_row">
                                                    <span class="admin_class_meta_item">
                                                        <i class="material-icons" aria-hidden="true">room</i>
                                                        <?php echo htmlspecialchars($roomDesc, ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                    <span class="admin_class_meta_item">
                                                        <i class="material-icons" aria-hidden="true">view_headline</i>
                                                        <?php echo $shelves === 1 ? '1 scaffale' : $shelves . ' scaffali'; ?>
                                                    </span>
                                                    <span class="admin_class_meta_item">
                                                        <i class="material-icons" aria-hidden="true">menu_book</i>
                                                        <?php echo $booksCount === 1 ? '1 libro' : $booksCount . ' libri'; ?>
                                                    </span>
                                                </div>
                                                <?php if ($code !== ''): ?>
                                                    <div class="admin_user_badges">
                                                        <span class="admin_code_pill"><?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="admin_user_card_actions">
                                            <a href="bookcase.php?bid=<?php echo $bid; ?>&amp;back=bookcases.php" class="admin_btn_ghost">
                                                <i class="material-icons" aria-hidden="true">edit</i>
                                                <span>Modifica</span>
                                            </a>
                                            <button
                                                type="button"
                                                class="admin_btn_danger_ghost js-delete-bookcase"
                                                data-id="<?php echo $bid; ?>"
                                                data-books="<?php echo $booksCount; ?>"
                                                data-name="<?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?>"
                                                title="Elimina armadio"
                                            >
                                                <i class="material-icons" aria-hidden="true">delete_outline</i>
                                            </button>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="bookcases_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessun armadio trovato</h3>
                            <p>Nessun armadio corrisponde alla ricerca inserita.</p>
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

                    var deleteBookcase = function (bid) {
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'bookcase_manager.php');
                        formData.append('bid', bid);
                        formData.append('action', <?php echo (int) ACTION_DELETE; ?>);
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            j_alert("error", "Errore di rete durante l'eliminazione.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Armadio eliminato");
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

                        var searchInput = document.getElementById('bookcase_search');
                        var groupsContainer = document.getElementById('bookcases_groups');
                        var emptySearch = document.getElementById('bookcases_search_empty');
                        if (searchInput && groupsContainer) {
                            searchInput.addEventListener('input', function () {
                                var q = this.value.trim().toLowerCase();
                                var groups = groupsContainer.querySelectorAll('.js-venue-group');
                                var totalVisible = 0;

                                for (var g = 0; g < groups.length; g++) {
                                    var cards = groups[g].querySelectorAll('.admin_user_card');
                                    var groupVisible = 0;
                                    for (var i = 0; i < cards.length; i++) {
                                        var hay = cards[i].getAttribute('data-search') || '';
                                        var match = (q === '' || hay.indexOf(q) !== -1);
                                        cards[i].style.display = match ? '' : 'none';
                                        if (match) {
                                            groupVisible++;
                                            totalVisible++;
                                        }
                                    }
                                    groups[g].style.display = (groupVisible > 0) ? '' : 'none';
                                }

                                if (emptySearch) {
                                    emptySearch.style.display = (totalVisible === 0) ? '' : 'none';
                                }
                            });
                        }

                        if (groupsContainer) {
                            groupsContainer.addEventListener('click', function (ev) {
                                var delBtn = ev.target.closest('.js-delete-bookcase');
                                if (!delBtn) return;
                                ev.preventDefault();
                                var bid = delBtn.getAttribute('data-id');
                                var books = parseInt(delBtn.getAttribute('data-books') || '0', 10);
                                var name = delBtn.getAttribute('data-name') || 'questo armadio';

                                if (books > 0) {
                                    j_alert("error", "Impossibile eliminare \"" + name + "\": contiene ancora " + books + " " + (books === 1 ? "libro" : "libri") + ". Spostali prima in un altro armadio.");
                                    return;
                                }

                                pendingAction = function () { deleteBookcase(bid); };
                                j_alert("confirm", "Questa operazione è definitiva.<br/>Vuoi davvero eliminare \"" + name + "\"?");
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>