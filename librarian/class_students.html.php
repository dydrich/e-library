<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?> — Area Biblioteca</title>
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
                                <a href="classes.php">Classi</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h1><?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p>
                                <?php
                                $totalStudents = count($students);
                                echo $totalStudents === 1 ? '1 alunno in elenco' : $totalStudents . ' alunni in elenco';
                                ?>
                                · Scegli lo studente responsabile di biblioteca per questa classe.
                            </p>
                        </div>
                        <a href="classes.php" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna alle classi</span>
                        </a>
                    </div>

                    <?php if ($cid === 0 || count($students) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">school</i>
                            <h3><?php echo $cid === 0 ? 'Classe non trovata' : 'Nessun alunno in questa classe'; ?></h3>
                            <p>
                                <?php echo $cid === 0
                                    ? "La classe richiesta non esiste o non è disponibile."
                                    : "Non risultano studenti associati a questa classe al momento."; ?>
                            </p>
                            <a href="classes.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">arrow_back</i>
                                <span>Torna alle classi</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_filter_bar">
                            <div class="admin_search_box">
                                <i class="material-icons" aria-hidden="true">search</i>
                                <input type="search" id="student_search" placeholder="Cerca per nome o email..." aria-label="Cerca alunni">
                            </div>
                        </div>

                        <div class="admin_users_grid" id="students_grid">
                            <?php foreach ($students as $row):
                                $uid = (int) $row['uid'];
                                $fullName = trim((string) ($row['lastname'] ?? '') . ' ' . (string) ($row['firstname'] ?? ''));
                                $username = (string) ($row['username'] ?? '');
                                $isActive = ((int) ($row['active'] ?? 0) === 1);
                                $isCharged = ($chargedUid > 0 && $uid === $chargedUid);
                                $rid = (int) ($row['rid'] ?? User::$STUDENT);

                                if ($isCharged) {
                                    $roleColor = '#1b5e20';
                                    $roleBg = '#e8f5e9';
                                    $roleIcon = 'how_to_reg';
                                } else if ($rid === User::$LIBRARIAN) {
                                    $roleColor = '#1565c0';
                                    $roleBg = '#e3f2fd';
                                    $roleIcon = 'local_library';
                                } else {
                                    $roleColor = '#ef6c00';
                                    $roleBg = '#fff3e0';
                                    $roleIcon = 'school';
                                }

                                $roleLabel = ($rid === User::$LIBRARIAN) ? 'Bibliotecario' : 'Studente';
                                $searchBlob = strtolower($fullName . ' ' . $username . ' ' . $roleLabel . ($isCharged ? ' responsabile' : ''));
                            ?>
                            <div
                                class="admin_user_card<?php echo $isActive ? '' : ' is_inactive'; ?><?php echo $isCharged ? ' is_current' : ''; ?>"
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
                                            <?php if ($isCharged): ?>
                                                <span class="admin_badge_active">
                                                    <i class="material-icons" aria-hidden="true">how_to_reg</i>
                                                    Responsabile di classe
                                                </span>
                                            <?php else: ?>
                                                <span class="admin_role_badge"><?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endif; ?>
                                            <?php if (!$isActive): ?>
                                                <span class="admin_badge_muted">Non attivo</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <?php if ($isCharged): ?>
                                        <span class="admin_badge_active">
                                            <i class="material-icons" aria-hidden="true">check_circle</i>
                                            Incarico attivo
                                        </span>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="admin_btn_soft js-charge-student"
                                            data-id="<?php echo $uid; ?>"
                                            data-name="<?php echo htmlspecialchars($fullName !== '' ? $fullName : $username, ENT_QUOTES, 'UTF-8'); ?>"
                                        >
                                            <i class="material-icons" aria-hidden="true">how_to_reg</i>
                                            <span>Imposta responsabile</span>
                                        </button>
                                    <?php endif; ?>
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
                </div>
                <div id="right_col">
                    <?php include_once "menu.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
            <script>
                (function () {
                    var cid = <?php echo (int) $cid; ?>;

                    var chargeStudent = function (uid, btnEl) {
                        if (btnEl) btnEl.disabled = true;

                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', '../admin/student_manager.php');
                        formData.append('cid', cid);
                        formData.append('student', uid);
                        formData.append('action', 'charge_student');
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            if (btnEl) btnEl.disabled = false;
                            j_alert("error", "Errore di rete durante l'operazione.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Responsabile aggiornato");
                                    window.setTimeout(function () {
                                        window.location.reload();
                                    }, 1000);
                                } else {
                                    if (btnEl) btnEl.disabled = false;
                                    var msg = (xhr.response && xhr.response.message)
                                        ? xhr.response.message
                                        : ("Operazione non completata (" + xhr.status + ")");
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
                                    emptySearch.style.display = (visible === 0) ? '' : 'none';
                                }
                            });
                        }

                        if (grid) {
                            grid.addEventListener('click', function (ev) {
                                var btn = ev.target.closest('.js-charge-student');
                                if (!btn) return;
                                ev.preventDefault();
                                var uid = btn.getAttribute('data-id');
                                chargeStudent(uid, btn);
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>