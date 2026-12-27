<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Categorie libri — Area Biblioteca</title>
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
                            <h1>Categorie libri</h1>
                            <p>
                                <?php
                                $totalCats = count($categories);
                                echo $totalCats === 1 ? '1 categoria' : $totalCats . ' categorie';
                                ?>
                                · <strong><?php echo $totalBooksTagged; ?></strong> <?php echo $totalBooksTagged === 1 ? 'volume classificato' : 'volumi classificati'; ?>
                            </p>
                        </div>
                        <a href="category.php?cid=0" class="admin_btn_primary" id="newcls">
                            <i class="material-icons" aria-hidden="true">add</i>
                            <span>Nuova categoria</span>
                        </a>
                    </div>

                    <?php if (count($categories) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">category</i>
                            <h3>Nessuna categoria presente</h3>
                            <p>Crea la prima categoria per classificare i volumi e generare i codici di inventario.</p>
                            <a href="category.php?cid=0" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuova categoria</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_filter_bar">
                            <div class="admin_search_box">
                                <i class="material-icons" aria-hidden="true">search</i>
                                <input type="search" id="cat_search" placeholder="Cerca per nome o codice categoria..." aria-label="Cerca categorie">
                            </div>
                        </div>

                        <div class="admin_users_grid" id="categories_grid">
                            <?php foreach ($categories as $row):
                                $cid = (int) $row['cid'];
                                $catName = (string) ($row['category'] ?? '');
                                $catCode = (string) ($row['code'] ?? '');
                                $booksCount = (int) $row['books'];
                                $hasBooks = $booksCount > 0;
                                $searchBlob = strtolower($catName . ' ' . $catCode);
                            ?>
                            <div
                                class="admin_user_card"
                                id="item<?php echo $cid; ?>"
                                data-id="<?php echo $cid; ?>"
                                data-books="<?php echo $booksCount; ?>"
                                data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                                style="--role-color: <?php echo $hasBooks ? '#00796b' : '#64748b'; ?>; --role-bg: <?php echo $hasBooks ? '#e0f2f1' : '#f1f5f9'; ?>;"
                            >
                                <div class="admin_user_card_top">
                                    <span class="admin_user_avatar" aria-hidden="true">
                                        <i class="material-icons">category</i>
                                    </span>
                                    <div class="admin_user_meta">
                                        <div class="admin_user_name"><?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="admin_class_meta_row">
                                            <span class="admin_class_meta_item">
                                                <i class="material-icons" aria-hidden="true">menu_book</i>
                                                <?php echo $booksCount === 1 ? '1 libro' : $booksCount . ' libri'; ?>
                                            </span>
                                        </div>
                                        <?php if ($catCode !== ''): ?>
                                            <div class="admin_user_badges">
                                                <span class="admin_code_pill"><?php echo htmlspecialchars($catCode, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <?php if ($hasBooks): ?>
                                        <a href="library.php?cid=<?php echo $cid; ?>" class="admin_btn_soft">
                                            <i class="material-icons" aria-hidden="true">menu_book</i>
                                            <span>Libri</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="category.php?cid=<?php echo $cid; ?>" class="admin_btn_ghost">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Modifica</span>
                                    </a>
                                    <button
                                        type="button"
                                        class="admin_btn_danger_ghost js-delete-cat"
                                        data-id="<?php echo $cid; ?>"
                                        data-books="<?php echo $booksCount; ?>"
                                        data-name="<?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?>"
                                        title="Elimina categoria"
                                    >
                                        <i class="material-icons" aria-hidden="true">delete_outline</i>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="cats_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessuna categoria trovata</h3>
                            <p>Nessuna categoria corrisponde alla ricerca inserita.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div id="right_col">
                    <?php include_once "menu_books.php" ?>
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

                    var deleteCategory = function (cid) {
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'category_manager.php');
                        formData.append('cid', cid);
                        formData.append('action', <?php echo (int) ACTION_DELETE; ?>);
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            j_alert("error", "Errore di rete durante l'eliminazione.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Categoria eliminata");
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

                        var searchInput = document.getElementById('cat_search');
                        var grid = document.getElementById('categories_grid');
                        var emptySearch = document.getElementById('cats_search_empty');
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
                                var delBtn = ev.target.closest('.js-delete-cat');
                                if (!delBtn) return;
                                ev.preventDefault();
                                var cid = delBtn.getAttribute('data-id');
                                var books = parseInt(delBtn.getAttribute('data-books') || '0', 10);
                                var name = delBtn.getAttribute('data-name') || 'questa categoria';

                                if (books > 0) {
                                    j_alert("error", "Impossibile eliminare \"" + name + "\": ci sono ancora " + books + " " + (books === 1 ? "libro associato" : "libri associati") + ".");
                                    return;
                                }

                                pendingAction = function () { deleteCategory(cid); };
                                j_alert("confirm", "Questa operazione è definitiva.<br/>Vuoi davvero eliminare la categoria \"" + name + "\"?");
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>