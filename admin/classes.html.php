<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Gestione classi — Area Amministrazione</title>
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
                            <h1>Classi</h1>
                            <p>
                                <?php echo $countAll; ?> <?php echo $countAll === 1 ? 'classe totale' : 'classi totali'; ?>
                                · <strong><?php echo $countActive; ?></strong> <?php echo $countActive === 1 ? 'attiva' : 'attive'; ?>
                                · <?php echo $countInactive; ?> <?php echo $countInactive === 1 ? 'non attiva' : 'non attive'; ?>
                            </p>
                        </div>
                        <a href="class.php?cid=0&amp;back=classes.php" class="admin_btn_primary" id="newcls">
                            <i class="material-icons" aria-hidden="true">add</i>
                            <span>Nuova classe</span>
                        </a>
                    </div>

                    <div class="admin_filter_bar">
                        <div class="admin_filter_pills" role="tablist" aria-label="Filtra classi per stato">
                            <a href="classes.php" class="admin_filter_pill<?php echo $activeFilter === 'all' ? ' is_active' : ''; ?>">
                                <span>Tutte</span>
                                <span class="admin_pill_count"><?php echo $countAll; ?></span>
                            </a>
                            <a href="classes.php?active=1" class="admin_filter_pill<?php echo $activeFilter === 'active' ? ' is_active' : ''; ?>">
                                <span>Attive</span>
                                <span class="admin_pill_count"><?php echo $countActive; ?></span>
                            </a>
                            <a href="classes.php?active=0" class="admin_filter_pill<?php echo $activeFilter === 'inactive' ? ' is_active' : ''; ?>">
                                <span>Non attive</span>
                                <span class="admin_pill_count"><?php echo $countInactive; ?></span>
                            </a>
                        </div>

                        <div class="admin_search_box">
                            <i class="material-icons" aria-hidden="true">search</i>
                            <input type="search" id="class_search" placeholder="Cerca per classe o anno..." aria-label="Cerca classi">
                        </div>
                    </div>

                    <?php $showSpecialCard = ($activeFilter !== 'inactive'); ?>
                    <?php if (count($classes) === 0 && !$showSpecialCard): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">group_off</i>
                            <h3>Nessuna classe in questa vista</h3>
                            <p>Non sono presenti classi corrispondenti al filtro selezionato.</p>
                            <a href="class.php?cid=0&amp;back=classes.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Aggiungi classe</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_users_grid" id="classes_grid">
                            <?php foreach ($classes as $row):
                                $cid = (int) $row['cid'];
                                $isActive = ((int) ($row['active'] ?? 0) === 1);
                                $code = trim((string) ($row['year'] ?? '') . (string) ($row['section'] ?? ''));
                                $studentCount = (int) ($row['student_count'] ?? 0);
                                $startYearLabel = trim((string) ($row['start_year_label'] ?? ''));
                                $searchBlob = strtolower('classe ' . $code . ' ' . $startYearLabel);
                            ?>
                            <div
                                class="admin_user_card<?php echo $isActive ? '' : ' is_inactive'; ?>"
                                id="item<?php echo $cid; ?>"
                                data-id="<?php echo $cid; ?>"
                                data-active="<?php echo $isActive ? '1' : '0'; ?>"
                                data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                                style="--cls-bg: #e1f5fe; --cls-color: #01579b;"
                            >
                                <div class="admin_user_card_top">
                                    <span class="admin_class_emblem" aria-hidden="true">
                                        <?php echo htmlspecialchars($code !== '' ? $code : '?', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <div class="admin_user_meta">
                                        <div class="admin_user_name">Classe <?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="admin_class_meta_row">
                                            <span class="admin_class_meta_item">
                                                <i class="material-icons" aria-hidden="true">people</i>
                                                <?php echo $studentCount === 1 ? '1 alunno' : $studentCount . ' alunni'; ?>
                                            </span>
                                            <?php if ($startYearLabel !== ''): ?>
                                                <span class="admin_class_meta_item">
                                                    <i class="material-icons" aria-hidden="true">calendar_today</i>
                                                    Avvio <?php echo htmlspecialchars($startYearLabel, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="admin_user_badges">
                                            <?php if ($isActive): ?>
                                                <span class="admin_badge_active">
                                                    <i class="material-icons" aria-hidden="true">check_circle</i>
                                                    Attiva
                                                </span>
                                            <?php else: ?>
                                                <span class="admin_badge_muted">Non attiva</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <a href="class_students.php?cid=<?php echo $cid; ?>&amp;back=classes.php" class="admin_btn_soft">
                                        <i class="material-icons" aria-hidden="true">people</i>
                                        <span>Alunni</span>
                                    </a>
                                    <a href="class.php?cid=<?php echo $cid; ?>&amp;back=classes.php" class="admin_btn_ghost">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Modifica</span>
                                    </a>
                                    <?php if ($isActive): ?>
                                        <button
                                            type="button"
                                            class="admin_btn_warn_ghost js-deactivate-class"
                                            data-id="<?php echo $cid; ?>"
                                            data-name="Classe <?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>"
                                        >
                                            <i class="material-icons" aria-hidden="true">sync_disabled</i>
                                            <span>Disattiva</span>
                                        </button>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="admin_btn_soft js-activate-class"
                                            data-id="<?php echo $cid; ?>"
                                        >
                                            <i class="material-icons" aria-hidden="true">sync</i>
                                            <span>Attiva</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="admin_btn_danger_ghost js-delete-class"
                                            data-id="<?php echo $cid; ?>"
                                            data-name="Classe <?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>"
                                            title="Elimina definitivamente"
                                        >
                                            <i class="material-icons" aria-hidden="true">delete_outline</i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>

                            <?php if ($showSpecialCard): ?>
                            <div
                                class="admin_user_card admin_class_card_special"
                                id="item0"
                                data-id="0"
                                data-active="1"
                                data-search="sc senza classe alunni non assegnati"
                                style="--cls-bg: #ffedd5; --cls-color: #c2410c;"
                            >
                                <div class="admin_user_card_top">
                                    <span class="admin_class_emblem" aria-hidden="true">SC</span>
                                    <div class="admin_user_meta">
                                        <div class="admin_user_name">Studenti senza classe</div>
                                        <div class="admin_class_meta_row">
                                            <span class="admin_class_meta_item">
                                                <i class="material-icons" aria-hidden="true">people</i>
                                                <?php echo $noclassStudents === 1 ? '1 alunno attivo' : $noclassStudents . ' alunni attivi'; ?>
                                            </span>
                                        </div>
                                        <div class="admin_user_badges">
                                            <span class="admin_role_badge" style="--role-bg: #ffedd5; --role-color: #c2410c;">Da assegnare</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <a href="class_students.php?cid=0&amp;back=classes.php" class="admin_btn_soft">
                                        <i class="material-icons" aria-hidden="true">people</i>
                                        <span>Gestisci alunni</span>
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div id="classes_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessuna classe trovata</h3>
                            <p>Nessuna classe corrisponde alla ricerca inserita.</p>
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

                    var openConfirm = function (message, onConfirm) {
                        pendingAction = onConfirm;
                        j_alert("confirm", message);
                    };

                    var sendClassAction = function (cid, action, onSuccess) {
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'class_manager.php');
                        formData.append('cid', cid);
                        formData.append('action', action);
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            j_alert("error", "Errore di rete durante l'operazione.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Operazione completata");
                                    if (typeof onSuccess === 'function') {
                                        onSuccess(xhr.response);
                                    }
                                } else {
                                    var msg = (xhr.response && xhr.response.message)
                                        ? xhr.response.message
                                        : ("Errore durante l'operazione (" + xhr.status + ")");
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
                                if (typeof fn === 'function') {
                                    fn();
                                }
                            });
                        }

                        var noBtn = document.getElementById('nobutton');
                        if (noBtn) {
                            noBtn.addEventListener('click', function (ev) {
                                ev.preventDefault();
                                closeConfirm();
                            });
                        }

                        var searchInput = document.getElementById('class_search');
                        var cards = document.querySelectorAll('#classes_grid .admin_user_card');
                        var emptySearch = document.getElementById('classes_search_empty');
                        if (searchInput && cards.length > 0) {
                            searchInput.addEventListener('input', function () {
                                var q = this.value.trim().toLowerCase();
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

                        var grid = document.getElementById('classes_grid');
                        if (grid) {
                            grid.addEventListener('click', function (ev) {
                                var deactivateBtn = ev.target.closest('.js-deactivate-class');
                                if (deactivateBtn) {
                                    ev.preventDefault();
                                    var cid = deactivateBtn.getAttribute('data-id');
                                    var name = deactivateBtn.getAttribute('data-name') || 'questa classe';
                                    openConfirm('Disattivare ' + name + '?', function () {
                                        sendClassAction(cid, <?php echo (int) ACTION_DEACTIVATE; ?>, function () {
                                            window.setTimeout(function () {
                                                window.location.reload();
                                            }, 1000);
                                        });
                                    });
                                    return;
                                }

                                var activateBtn = ev.target.closest('.js-activate-class');
                                if (activateBtn) {
                                    ev.preventDefault();
                                    var acid = activateBtn.getAttribute('data-id');
                                    sendClassAction(acid, <?php echo (int) ACTION_RESTORE; ?>, function () {
                                        window.setTimeout(function () {
                                            window.location.reload();
                                        }, 1000);
                                    });
                                    return;
                                }

                                var deleteBtn = ev.target.closest('.js-delete-class');
                                if (deleteBtn) {
                                    ev.preventDefault();
                                    var dcid = deleteBtn.getAttribute('data-id');
                                    var dname = deleteBtn.getAttribute('data-name') || 'questa classe';
                                    openConfirm('Eliminare definitivamente ' + dname + '?', function () {
                                        sendClassAction(dcid, <?php echo (int) ACTION_DELETE; ?>, function () {
                                            window.setTimeout(function () {
                                                window.location.reload();
                                            }, 1000);
                                        });
                                    });
                                }
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>