<!DOCTYPE html>
<html lang="it" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Gestione utenti — Area Amministrazione</title>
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
                            <h1>Utenti</h1>
                            <p>
                                <?php echo $countAll; ?> <?php echo $countAll === 1 ? 'utente totale' : 'utenti totali'; ?>
                                · <strong><?php echo $countActive; ?></strong> <?php echo $countActive === 1 ? 'attivo' : 'attivi'; ?>
                                · <?php echo $countInactive; ?> <?php echo $countInactive === 1 ? 'non attivo' : 'non attivi'; ?>
                            </p>
                        </div>
                        <a href="user.php?uid=0&amp;back=users.php" class="admin_btn_primary" id="newuser">
                            <i class="material-icons" aria-hidden="true">person_add</i>
                            <span>Nuovo utente</span>
                        </a>
                    </div>

                    <div class="admin_filter_bar">
                        <div class="admin_filter_pills" role="tablist" aria-label="Filtra utenti per stato">
                            <a href="users.php" class="admin_filter_pill<?php echo $activeFilter === 'all' ? ' is_active' : ''; ?>">
                                <span>Tutti</span>
                                <span class="admin_pill_count"><?php echo $countAll; ?></span>
                            </a>
                            <a href="users.php?active=1" class="admin_filter_pill<?php echo $activeFilter === 'active' ? ' is_active' : ''; ?>">
                                <span>Attivi</span>
                                <span class="admin_pill_count"><?php echo $countActive; ?></span>
                            </a>
                            <a href="users.php?active=0" class="admin_filter_pill<?php echo $activeFilter === 'inactive' ? ' is_active' : ''; ?>">
                                <span>Non attivi</span>
                                <span class="admin_pill_count"><?php echo $countInactive; ?></span>
                            </a>
                        </div>

                        <div class="admin_search_box">
                            <i class="material-icons" aria-hidden="true">search</i>
                            <input type="search" id="user_search" placeholder="Cerca per nome, email o ruolo..." aria-label="Cerca utenti">
                        </div>
                        <?php $viewToggleKey = 'elibrary_view_admin_users'; $viewToggleTarget = 'users_grid'; include "../share/view_mode_toggle.php"; ?>
                    </div>

                    <?php if (count($users) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">person_off</i>
                            <h3>Nessun utente in questa vista</h3>
                            <p>Non sono presenti account corrispondenti al filtro selezionato.</p>
                            <a href="user.php?uid=0&amp;back=users.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">person_add</i>
                                <span>Aggiungi utente</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_users_grid" id="users_grid">
                            <script>try{if(localStorage.getItem('elibrary_view_admin_users')==='compact'){document.getElementById('users_grid').classList.add('is_compact');}}catch(e){}</script>
                            <?php foreach ($users as $_user):
                                $uid = (int) $_user['uid'];
                                $isActive = ((int) ($_user['active'] ?? 0) === 1);
                                $fullName = trim((string) ($_user['lastname'] ?? '') . ' ' . (string) ($_user['firstname'] ?? ''));
                                $username = (string) ($_user['username'] ?? '');
                                $roleId = (int) ($_user['role'] ?? User::$STUDENT);
                                $roleLabel = User::getHumanReadableRole($roleId);

                                if ($roleId === User::$ADMIN) {
                                    $roleColor = '#7b1fa2';
                                    $roleBg = '#f3e5f5';
                                    $roleIcon = 'admin_panel_settings';
                                }
                                else if ($roleId === User::$LIBRARIAN) {
                                    $roleColor = '#1565c0';
                                    $roleBg = '#e3f2fd';
                                    $roleIcon = 'local_library';
                                }
                                else if ($roleId === User::$TEACHER) {
                                    $roleColor = '#00838f';
                                    $roleBg = '#e0f7fa';
                                    $roleIcon = 'auto_stories';
                                }
                                else {
                                    $roleColor = '#ef6c00';
                                    $roleBg = '#fff3e0';
                                    $roleIcon = 'school';
                                }

                                $has2fa = !empty($tfaEnabledMap[$uid]);
                                $searchBlob = strtolower($fullName . ' ' . $username . ' ' . $roleLabel . ($has2fa ? ' 2fa' : ''));
                            ?>
                            <div
                                class="admin_user_card<?php echo $isActive ? '' : ' is_inactive'; ?>"
                                id="user<?php echo $uid; ?>"
                                data-id="<?php echo $uid; ?>"
                                data-active="<?php echo $isActive ? '1' : '0'; ?>"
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
                                            <?php if ($isActive): ?>
                                                <span class="admin_badge_active">
                                                    <i class="material-icons" aria-hidden="true">check_circle</i>
                                                    Attivo
                                                </span>
                                            <?php else: ?>
                                                <span class="admin_badge_muted">Non attivo</span>
                                            <?php endif; ?>
                                            <?php if ($has2fa): ?>
                                                <span class="admin_badge_active" title="Autenticazione a due fattori attiva" style="background: #e0f7fa; color: #006064;">
                                                    <i class="material-icons" aria-hidden="true">verified_user</i>
                                                    2FA
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <a href="user.php?uid=<?php echo $uid; ?>&amp;back=users.php" class="admin_btn_ghost">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Modifica</span>
                                    </a>
                                    <?php if ($has2fa): ?>
                                        <button
                                            type="button"
                                            class="admin_btn_warn_ghost js-reset-2fa"
                                            data-id="<?php echo $uid; ?>"
                                            data-name="<?php echo htmlspecialchars($fullName !== '' ? $fullName : $username, ENT_QUOTES, 'UTF-8'); ?>"
                                            title="Reimposta 2FA dell'utente"
                                        >
                                            <i class="material-icons" aria-hidden="true">phonelink_erase</i>
                                            <span>Reset 2FA</span>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($isActive): ?>
                                        <button
                                            type="button"
                                            class="admin_btn_warn_ghost js-deactivate-user"
                                            data-id="<?php echo $uid; ?>"
                                            data-name="<?php echo htmlspecialchars($fullName !== '' ? $fullName : $username, ENT_QUOTES, 'UTF-8'); ?>"
                                        >
                                            <i class="material-icons" aria-hidden="true">person_off</i>
                                            <span>Disattiva</span>
                                        </button>
                                    <?php else: ?>
                                        <button
                                            type="button"
                                            class="admin_btn_soft js-restore-user"
                                            data-id="<?php echo $uid; ?>"
                                        >
                                            <i class="material-icons" aria-hidden="true">check_circle_outline</i>
                                            <span>Attiva</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="admin_btn_danger_ghost js-destroy-user"
                                            data-id="<?php echo $uid; ?>"
                                            data-name="<?php echo htmlspecialchars($fullName !== '' ? $fullName : $username, ENT_QUOTES, 'UTF-8'); ?>"
                                            title="Elimina definitivamente"
                                        >
                                            <i class="material-icons" aria-hidden="true">delete_outline</i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="admin_empty_state" id="search_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessun risultato</h3>
                            <p>Nessun utente corrisponde alla ricerca inserita.</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div id="right_col">
                    <?php include_once "menu.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>

            <script type="application/javascript">
                (function () {
                    var pendingAction = null;
                    var pendingUid = 0;

                    document.addEventListener("DOMContentLoaded", function () {
                        if (typeof load_jalert === 'function') {
                            load_jalert();
                        }

                        var okBtn = document.getElementById('okbutton');
                        if (okBtn) {
                            okBtn.addEventListener('click', function (ev) {
                                ev.preventDefault();
                                if (pendingUid > 0 && pendingAction) {
                                    executeUserAction(pendingUid, pendingAction);
                                }
                            });
                        }

                        var deactivateBtns = document.querySelectorAll('.js-deactivate-user');
                        for (var i = 0; i < deactivateBtns.length; i++) {
                            deactivateBtns[i].addEventListener('click', function (ev) {
                                ev.preventDefault();
                                pendingUid = parseInt(ev.currentTarget.getAttribute('data-id'), 10);
                                pendingAction = <?php echo ACTION_DELETE; ?>;
                                var name = ev.currentTarget.getAttribute('data-name') || '';
                                j_alert("confirm", "Disattivare l'utente <strong>" + name + "</strong>?");
                            });
                        }

                        var destroyBtns = document.querySelectorAll('.js-destroy-user');
                        for (var j = 0; j < destroyBtns.length; j++) {
                            destroyBtns[j].addEventListener('click', function (ev) {
                                ev.preventDefault();
                                pendingUid = parseInt(ev.currentTarget.getAttribute('data-id'), 10);
                                pendingAction = <?php echo ACTION_DESTROY; ?>;
                                var name = ev.currentTarget.getAttribute('data-name') || '';
                                j_alert("confirm", "Eliminare definitivamente l'utente <strong>" + name + "</strong>?");
                            });
                        }

                        var reset2faBtns = document.querySelectorAll('.js-reset-2fa');
                        for (var r = 0; r < reset2faBtns.length; r++) {
                            reset2faBtns[r].addEventListener('click', function (ev) {
                                ev.preventDefault();
                                pendingUid = parseInt(ev.currentTarget.getAttribute('data-id'), 10);
                                pendingAction = 'reset_2fa';
                                var name = ev.currentTarget.getAttribute('data-name') || '';
                                j_alert("confirm", "Reimpostare l'autenticazione a due fattori (2FA) per <strong>" + name + "</strong>? L'utente potrà accedere solo con password finché non la riattiva.");
                            });
                        }

                        var restoreBtns = document.querySelectorAll('.js-restore-user');
                        for (var k = 0; k < restoreBtns.length; k++) {
                            restoreBtns[k].addEventListener('click', function (ev) {
                                ev.preventDefault();
                                var uid = parseInt(ev.currentTarget.getAttribute('data-id'), 10);
                                if (uid > 0) {
                                    executeUserAction(uid, <?php echo ACTION_RESTORE; ?>);
                                }
                            });
                        }

                        var searchInput = document.getElementById('user_search');
                        if (searchInput) {
                            searchInput.addEventListener('input', function () {
                                var term = searchInput.value.trim().toLowerCase();
                                var cards = document.querySelectorAll('.admin_user_card');
                                var visible = 0;
                                for (var n = 0; n < cards.length; n++) {
                                    var hay = cards[n].getAttribute('data-search') || '';
                                    if (term === '' || hay.indexOf(term) !== -1) {
                                        cards[n].style.display = '';
                                        visible++;
                                    } else {
                                        cards[n].style.display = 'none';
                                    }
                                }
                                var emptyBox = document.getElementById('search_empty_state');
                                if (emptyBox) {
                                    emptyBox.style.display = (visible === 0 && cards.length > 0) ? 'block' : 'none';
                                }
                            });
                        }
                    });

                    function executeUserAction(uid, actionCode) {
                        fade('confirm', 'out', 100, 0);
                        fade('overlay', 'out', 100, 0);

                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'user_manager.php');
                        formData.append('uid', uid);
                        formData.append('action', actionCode);
                        xhr.responseType = 'json';
                        xhr.send(formData);

                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                pendingUid = 0;
                                pendingAction = null;
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert('alert', xhr.response.message);
                                    window.setTimeout(function () {
                                        window.location.reload();
                                    }, 1100);
                                } else {
                                    var msg = (xhr.response && xhr.response.message) ? xhr.response.message : "Operazione non completata";
                                    j_alert('error', msg);
                                }
                            }
                        };
                    }
                })();
            </script>
        </div>
    </body>
</html>