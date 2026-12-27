<!DOCTYPE html>
<html lang="it" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Utenti</title>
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
                                <a href="users.php?active=1">Utenti</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p>
                                <?php echo $_user ? "Aggiorna i dati anagrafici, l'email o il ruolo dell'account." : "Compila i campi seguenti per creare un nuovo account utente."; ?>
                            </p>
                        </div>
                        <a href="users.php?active=1" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna agli utenti</span>
                        </a>
                    </div>

                    <div class="admin_form_card">
                        <form method="post" id="userform" class="admin_form">
                            <div class="admin_field">
                                <label for="username">Username (email)</label>
                                <div class="admin_input_group">
                                    <input
                                        type="email"
                                        required
                                        <?php if ($_user) echo 'disabled'; ?>
                                        id="username"
                                        name="username"
                                        placeholder="nome.cognome@istituto.edu.it"
                                        autocomplete="off"
                                        value="<?php echo $_user ? htmlspecialchars((string) $_user->getUsername(), ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    >
                                    <?php if ($_user): ?>
                                        <button type="button" id="unlock" class="admin_btn_ghost admin_unlock_btn" title="Sblocca modifica email">
                                            <i class="material-icons" aria-hidden="true">edit</i>
                                            <span>Modifica</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <?php if ($_user): ?>
                                    <span class="admin_field_hint">L'indirizzo email è bloccato per sicurezza; clicca su "Modifica" per cambiarlo.</span>
                                <?php endif; ?>
                            </div>

                            <div class="admin_form_row_2col">
                                <div class="admin_field">
                                    <label for="firstname">Nome</label>
                                    <input
                                        type="text"
                                        required
                                        id="firstname"
                                        name="firstname"
                                        placeholder="Nome"
                                        value="<?php echo $_user ? htmlspecialchars((string) $_user->getFirstName(), ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    >
                                </div>
                                <div class="admin_field">
                                    <label for="lastname">Cognome</label>
                                    <input
                                        type="text"
                                        required
                                        id="lastname"
                                        name="lastname"
                                        placeholder="Cognome"
                                        value="<?php echo $_user ? htmlspecialchars((string) $_user->getLastName(), ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    >
                                </div>
                            </div>

                            <div class="admin_field">
                                <label for="role">Ruolo</label>
                                <select id="role" name="role">
                                    <?php
                                    $selectedRole = User::$STUDENT;
                                    if ($_user) {
                                        $uRoles = (array) $_user->getRoles();
                                        if (in_array(User::$ADMIN, $uRoles, true)) {
                                            $selectedRole = User::$ADMIN;
                                        }
                                        else if (in_array(User::$LIBRARIAN, $uRoles, true)) {
                                            $selectedRole = User::$LIBRARIAN;
                                        }
                                        else if (in_array(User::$TEACHER, $uRoles, true)) {
                                            $selectedRole = User::$TEACHER;
                                        }
                                        else if (!empty($uRoles)) {
                                            $selectedRole = (int) $uRoles[0];
                                        }
                                    }
                                    foreach ($allRoles as $row):
                                        $rid = (int) $row['rid'];
                                    ?>
                                        <option value="<?php echo $rid; ?>" <?php echo ($rid === $selectedRole) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars((string) $row['role'], ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="admin_form_actions">
                                <button type="submit" id="submit_btn" class="admin_btn_primary">
                                    <i class="material-icons" aria-hidden="true">save</i>
                                    <span><?php echo $_user ? 'Salva modifiche' : 'Registra utente'; ?></span>
                                </button>
                                <a href="users.php?active=1" class="admin_btn_ghost">Annulla</a>
                            </div>
                        </form>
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
                    var uid = <?php echo (int) $reqUid; ?>;
                    var action = <?php echo ($reqUid !== 0) ? ACTION_UPDATE : ACTION_INSERT; ?>;

                    document.addEventListener("DOMContentLoaded", function () {
                        if (typeof load_jalert === 'function') {
                            load_jalert();
                        }

                        var unlockBtn = document.getElementById('unlock');
                        var unameInput = document.getElementById('username');
                        if (uid !== 0 && unlockBtn && unameInput) {
                            unlockBtn.addEventListener('click', function (ev) {
                                ev.preventDefault();
                                if (unameInput.disabled) {
                                    unameInput.disabled = false;
                                    unameInput.focus();
                                    unlockBtn.innerHTML = '<i class="material-icons" aria-hidden="true">lock</i><span>Blocca</span>';
                                } else {
                                    unameInput.disabled = true;
                                    unlockBtn.innerHTML = '<i class="material-icons" aria-hidden="true">edit</i><span>Modifica</span>';
                                }
                            });
                        }

                        var form = document.getElementById('userform');
                        if (form) {
                            form.addEventListener('submit', function (ev) {
                                ev.preventDefault();
                                var uVal = (unameInput ? unameInput.value : '').trim();
                                var fVal = (document.getElementById('firstname').value || '').trim();
                                var lVal = (document.getElementById('lastname').value || '').trim();

                                var errors = [];
                                if (uVal === '') errors.push('Username (email) non valida');
                                if (fVal === '') errors.push('Nome non valido');
                                if (lVal === '') errors.push('Cognome non valido');
                                if (errors.length > 0) {
                                    j_alert('error', errors.join('<br>'));
                                    return;
                                }

                                var xhr = new XMLHttpRequest();
                                var formData = new FormData(form);
                                formData.append('uid', uid);
                                formData.append('action', action);

                                xhr.open('post', 'user_manager.php');
                                xhr.responseType = 'json';
                                xhr.send(formData);
                                xhr.onreadystatechange = function () {
                                    if (xhr.readyState === 4) {
                                        if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                            if (action === <?php echo ACTION_INSERT; ?>) {
                                                j_alert("information", xhr.response);
                                                var closeBtn = document.getElementById('close_button');
                                                if (closeBtn) {
                                                    closeBtn.addEventListener('click', function () {
                                                        window.location.href = 'users.php?active=1';
                                                    }, { once: true });
                                                }
                                            } else {
                                                j_alert('alert', xhr.response.message || 'Dati aggiornati');
                                                window.setTimeout(function () {
                                                    window.location.href = 'users.php?active=1';
                                                }, 1200);
                                            }
                                        } else {
                                            var errMsg = (xhr.response && xhr.response.message) ? xhr.response.message : "Errore durante il salvataggio";
                                            j_alert('error', errMsg);
                                        }
                                    }
                                };
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>