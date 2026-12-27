<!DOCTYPE html>
<html lang="it" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?> — Classi</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
        <link rel="stylesheet" href="../css/base/reg.css?v=15" type="text/css" media="screen,projection" />
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
        <script type="application/javascript" src="../js/page.js?v=2"></script>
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
                                <a href="classes.php">Classi</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h1><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p id="class_student_subtitle">
                                <?php
                                $totalStudents = count($students);
                                echo $totalStudents === 1 ? '1 alunno in elenco' : $totalStudents . ' alunni in elenco';
                                ?>
                                · Puoi spostare ciascuno studente in un'altra classe direttamente dalla scheda.
                            </p>
                        </div>
                        <div class="admin_header_actions">
                            <?php if ($cid > 0): ?>
                                <a href="class.php?cid=<?php echo (int) $cid; ?>&amp;back=classes.php" class="admin_btn_soft">
                                    <i class="material-icons" aria-hidden="true">edit</i>
                                    <span>Modifica classe</span>
                                </a>
                            <?php endif; ?>
                            <a href="classes.php" class="admin_btn_ghost">
                                <i class="material-icons" aria-hidden="true">arrow_back</i>
                                <span>Torna alle classi</span>
                            </a>
                        </div>
                    </div>

                    <?php if (count($students) > 0): ?>
                        <div class="admin_filter_bar">
                            <div class="admin_search_box">
                                <i class="material-icons" aria-hidden="true">search</i>
                                <input type="search" id="student_search" placeholder="Cerca per nome o email..." aria-label="Cerca alunni">
                            </div>
                            <?php $viewToggleKey = 'elibrary_view_admin_class_students'; $viewToggleTarget = 'students_grid'; include "../share/view_mode_toggle.php"; ?>
                        </div>

                        <div class="admin_users_grid" id="students_grid">
                            <script>try{if(localStorage.getItem('elibrary_view_admin_class_students')==='compact'){document.getElementById('students_grid').classList.add('is_compact');}}catch(e){}</script>
                            <?php
                            $backUrl = urlencode('class_students.php?cid=' . $cid);
                            foreach ($students as $row):
                                $uid = (int) $row['uid'];
                                $fullName = trim((string) ($row['lastname'] ?? '') . ' ' . (string) ($row['firstname'] ?? ''));
                                $username = (string) ($row['username'] ?? '');
                                $isActive = ((int) ($row['active'] ?? 0) === 1);
                                $rid = (int) ($row['rid'] ?? User::$STUDENT);

                                if ($rid === User::$LIBRARIAN) {
                                    $roleColor = '#1565c0';
                                    $roleBg = '#e3f2fd';
                                    $roleIcon = 'local_library';
                                    $roleLabel = 'Bibliotecario';
                                } else if ($rid === User::$ADMIN) {
                                    $roleColor = '#7b1fa2';
                                    $roleBg = '#f3e5f5';
                                    $roleIcon = 'admin_panel_settings';
                                    $roleLabel = 'Amministratore';
                                } else {
                                    $roleColor = '#ef6c00';
                                    $roleBg = '#fff3e0';
                                    $roleIcon = 'school';
                                    $roleLabel = 'Studente';
                                }

                                $searchBlob = strtolower($fullName . ' ' . $username . ' ' . $roleLabel);
                            ?>
                            <div
                                class="admin_user_card<?php echo $isActive ? '' : ' is_inactive'; ?>"
                                id="item<?php echo $uid; ?>"
                                data-id="<?php echo $uid; ?>"
                                data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                                style="--role-color: <?php echo $roleColor; ?>; --role-bg: <?php echo $roleBg; ?>;"
                            >
                                <div class="admin_user_card_top">
                                    <span class="admin_user_avatar" aria-hidden="true">
                                        <i class="material-icons"><?php echo $roleIcon; ?></i>
                                    </span>
                                    <div class="admin_user_meta">
                                        <div class="admin_user_name"><?php echo htmlspecialchars($fullName !== '' ? $fullName : $username, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if ($username !== ''): ?>
                                            <div class="admin_user_email" title="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="admin_user_badges">
                                            <span class="admin_role_badge"><?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php if (!$isActive): ?>
                                                <span class="admin_badge_muted">Non attivo</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <a href="user.php?uid=<?php echo $uid; ?>&amp;back=<?php echo $backUrl; ?>" class="admin_btn_ghost">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Scheda</span>
                                    </a>

                                    <div class="admin_move_row">
                                        <select class="admin_move_select js-move-select" data-uid="<?php echo $uid; ?>" aria-label="Assegna classe a <?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>">
                                            <option value="">Sposta in...</option>
                                            <?php foreach ($activeClasses as $clsRow):
                                                $targetCid = (int) $clsRow['cid'];
                                                if ($targetCid === $cid) continue;
                                                $targetLabel = trim((string) ($clsRow['year'] ?? '') . (string) ($clsRow['section'] ?? ''));
                                            ?>
                                                <option value="<?php echo $targetCid; ?>">Classe <?php echo htmlspecialchars($targetLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                            <?php if ($cid !== 0): ?>
                                                <option value="0">Senza classe (SC)</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="students_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessun alunno trovato</h3>
                            <p>Nessuno studente corrisponde alla ricerca inserita.</p>
                        </div>
                    <?php endif; ?>

                    <div id="students_all_empty" class="admin_empty_state" style="<?php echo count($students) === 0 ? '' : 'display: none;'; ?>">
                        <i class="material-icons" aria-hidden="true">school</i>
                        <h3>Nessun alunno in questa classe</h3>
                        <p>
                            <?php echo $cid === 0
                                ? 'Tutti gli studenti attivi risultano già assegnati a una classe.'
                                : 'Non risultano studenti associati a questa classe al momento.'; ?>
                        </p>
                        <a href="classes.php" class="admin_btn_primary">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna alle classi</span>
                        </a>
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
                    var updateCountLabel = function () {
                        var grid = document.getElementById('students_grid');
                        var remaining = grid ? grid.querySelectorAll('.admin_user_card').length : 0;
                        var subtitle = document.getElementById('class_student_subtitle');
                        if (subtitle) {
                            subtitle.textContent = (remaining === 1 ? '1 alunno in elenco' : (remaining + ' alunni in elenco')) + " · Puoi spostare ciascuno studente in un'altra classe direttamente dalla scheda.";
                        }
                        var allEmpty = document.getElementById('students_all_empty');
                        if (allEmpty && remaining === 0) {
                            allEmpty.style.display = '';
                        }
                    };

                    var moveStudent = function (uid, targetCid, selectEl) {
                        selectEl.disabled = true;

                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'student_manager.php');
                        formData.append('cid', targetCid);
                        formData.append('student', uid);
                        formData.append('action', 'move_student');
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            selectEl.disabled = false;
                            selectEl.value = '';
                            j_alert("error", "Errore di rete durante lo spostamento.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Studente spostato");
                                    var card = document.getElementById('item' + uid);
                                    if (card && card.parentNode) {
                                        card.parentNode.removeChild(card);
                                    }
                                    updateCountLabel();
                                } else {
                                    selectEl.disabled = false;
                                    selectEl.value = '';
                                    var msg = (xhr.response && xhr.response.message)
                                        ? xhr.response.message
                                        : ("Errore durante lo spostamento (" + xhr.status + ")");
                                    j_alert("error", msg);
                                }
                            }
                        };
                        xhr.send(formData);
                    };

                    document.addEventListener("DOMContentLoaded", function () {
                        var searchInput = document.getElementById('student_search');
                        var grid = document.getElementById('students_grid');
                        var emptySearch = document.getElementById('students_search_empty');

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
                                    emptySearch.style.display = (cards.length > 0 && visible === 0) ? '' : 'none';
                                }
                            });
                        }

                        if (grid) {
                            grid.addEventListener('change', function (ev) {
                                var sel = ev.target.closest('.js-move-select');
                                if (!sel || sel.value === '') return;
                                var uid = sel.getAttribute('data-uid');
                                var targetCid = sel.value;
                                moveStudent(uid, targetCid, sel);
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>