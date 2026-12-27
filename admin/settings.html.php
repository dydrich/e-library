<!DOCTYPE html>
<html lang="it" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Impostazioni — Area Amministrazione</title>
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
                            <h1>Impostazioni</h1>
                            <p>
                                <?php
                                $totalSettings = count($settings);
                                echo $totalSettings === 1 ? '1 variabile di configurazione' : $totalSettings . ' variabili di configurazione';
                                ?>
                                · Modifica un valore e premi <strong>Salva</strong> (o Invio).
                            </p>
                        </div>
                        <a href="setting.php?sid=0&amp;back=settings.php" class="admin_btn_primary" id="newvalue">
                            <i class="material-icons" aria-hidden="true">add</i>
                            <span>Nuova variabile</span>
                        </a>
                    </div>

                    <?php if (count($settings) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">settings</i>
                            <h3>Nessuna variabile configurata</h3>
                            <p>Aggiungi una variabile di configurazione per iniziare.</p>
                            <a href="setting.php?sid=0&amp;back=settings.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuova variabile</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="admin_filter_bar">
                            <div class="admin_search_box">
                                <i class="material-icons" aria-hidden="true">search</i>
                                <input type="search" id="setting_search" placeholder="Cerca per variabile o valore..." aria-label="Cerca impostazioni">
                            </div>
                        </div>

                        <div class="admin_table_card" id="settings_table_card">
                            <div class="admin_table_wrap">
                                <table class="admin_table_modern">
                                    <thead>
                                        <tr>
                                            <th style="width: 30%;">Variabile</th>
                                            <th style="width: 58%;">Valore</th>
                                            <th style="width: 12%; text-align: right;">Azioni</th>
                                        </tr>
                                    </thead>
                                    <tbody id="settings_tbody">
                                        <?php
                                        $settingHints = [
                                            'student_can_reserve' => 'Prenotazione autonoma studente (0 = disabilitato, 1 = abilitato)',
                                            'expert_reviews_auto_approve' => 'Recensioni degli esperti pubblicate senza moderazione (0 = no, 1 = sì)',
                                            'teacher_reviews_auto_approve' => 'Recensioni dei docenti pubblicate senza moderazione (0 = no, 1 = sì)',
                                            'two_factor_mode' => 'Autenticazione a due fattori (off = disattiva, optional = opzionale per tutti, admin_librarian = obbligatoria per admin/bibliotecari, all = tutti)',
                                            'max_loans_per_student' => 'Prestiti/prenotazioni attivi massimi per studente',
                                            'reservation_days' => 'Giorni validità prenotazione prima della scadenza',
                                            'loan_days' => 'Durata standard del prestito (giorni)',
                                            'max_renewals_per_loan' => 'Numero massimo rinnovi per prestito (0 = disabilitato)',
                                            'renewal_days' => 'Giorni di estensione concessi per ogni rinnovo',
                                        ];
                                        foreach ($settings as $row):
                                            $sid = (int) $row['id'];
                                            $varName = (string) ($row['var'] ?? '');
                                            $varValue = stripslashes((string) ($row['value'] ?? ''));
                                            $varHint = $settingHints[$varName] ?? '';
                                            $searchBlob = strtolower($varName . ' ' . $varValue . ' ' . $varHint);
                                        ?>
                                        <tr id="row<?php echo $sid; ?>" data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">
                                            <td>
                                                <span class="admin_code_pill"><?php echo htmlspecialchars($varName, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php if ($varHint !== ''): ?>
                                                    <div style="font-size: 11px; color: #607d8b; margin-top: 4px;"><?php echo htmlspecialchars($varHint, ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="admin_inline_edit_group">
                                                    <input
                                                        type="text"
                                                        class="admin_inline_input js-setting-input"
                                                        id="val_<?php echo $sid; ?>"
                                                        data-id="<?php echo $sid; ?>"
                                                        data-var="<?php echo htmlspecialchars($varName, ENT_QUOTES, 'UTF-8'); ?>"
                                                        data-original="<?php echo htmlspecialchars($varValue, ENT_QUOTES, 'UTF-8'); ?>"
                                                        value="<?php echo htmlspecialchars($varValue, ENT_QUOTES, 'UTF-8'); ?>"
                                                        aria-label="Valore per <?php echo htmlspecialchars($varName, ENT_QUOTES, 'UTF-8'); ?>"
                                                    >
                                                    <button
                                                        type="button"
                                                        class="admin_btn_soft admin_btn_save_inline js-save-setting"
                                                        data-id="<?php echo $sid; ?>"
                                                        data-var="<?php echo htmlspecialchars($varName, ENT_QUOTES, 'UTF-8'); ?>"
                                                        title="Salva valore"
                                                    >
                                                        <i class="material-icons" aria-hidden="true">save</i>
                                                        <span>Salva</span>
                                                    </button>
                                                </div>
                                            </td>
                                            <td style="text-align: right;">
                                                <button
                                                    type="button"
                                                    class="admin_btn_danger_ghost js-delete-setting"
                                                    data-id="<?php echo $sid; ?>"
                                                    data-var="<?php echo htmlspecialchars($varName, ENT_QUOTES, 'UTF-8'); ?>"
                                                    title="Elimina variabile"
                                                >
                                                    <i class="material-icons" aria-hidden="true">delete_outline</i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div id="settings_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessuna variabile trovata</h3>
                            <p>Nessuna impostazione corrisponde alla ricerca inserita.</p>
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

                    var closeConfirm = function () {
                        fade('overlay', 'out', 0.1, 0);
                        fade('confirm', 'out', 0.25, 0);
                        pendingAction = null;
                    };

                    var updateHeaderSoftwareInfo = function (varName, newValue) {
                        var headerEl = document.getElementById('header_software_info');
                        if (!headerEl) return;
                        if (varName === 'software_name') {
                            headerEl.setAttribute('data-software-name', newValue);
                        } else if (varName === 'software_version') {
                            headerEl.setAttribute('data-software-version', newValue);
                        } else if (varName === 'school_name') {
                            headerEl.setAttribute('data-school-name', newValue);
                        } else {
                            return;
                        }
                        var name = headerEl.getAttribute('data-software-name') || '';
                        var version = headerEl.getAttribute('data-software-version') || '';
                        var school = headerEl.getAttribute('data-school-name');
                        var text = name + ' ' + version;
                        if (school !== null) {
                            text += ' - ' + school;
                        }
                        headerEl.textContent = text;
                    };

                    var saveSetting = function (sid, varName, inputEl, btnEl) {
                        var newValue = inputEl.value;
                        if (btnEl) btnEl.disabled = true;

                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'env_manager.php');
                        formData.append('id', varName);
                        formData.append('value', newValue);
                        xhr.onerror = function () {
                            if (btnEl) btnEl.disabled = false;
                            j_alert("error", "Errore di rete durante il salvataggio.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (btnEl) btnEl.disabled = false;
                                if (xhr.status === 200) {
                                    inputEl.setAttribute('data-original', newValue);
                                    inputEl.classList.remove('is_dirty');
                                    var tr = document.getElementById('row' + sid);
                                    if (tr) {
                                        tr.setAttribute('data-search', (varName + ' ' + newValue).toLowerCase());
                                    }
                                    updateHeaderSoftwareInfo(varName, newValue);
                                    j_alert("alert", "Variabile \"" + varName + "\" aggiornata");
                                } else {
                                    j_alert("error", "Errore durante il salvataggio (" + xhr.status + ")");
                                }
                            }
                        };
                        xhr.send(formData);
                    };

                    var deleteSetting = function (sid) {
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'setting_manager.php');
                        formData.append('sid', sid);
                        formData.append('action', <?php echo (int) ACTION_DELETE; ?>);
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            j_alert("error", "Errore di rete durante l'eliminazione.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                    j_alert("alert", xhr.response.message || "Variabile eliminata");
                                    var row = document.getElementById('row' + sid);
                                    if (row && row.parentNode) {
                                        row.parentNode.removeChild(row);
                                    }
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

                        var searchInput = document.getElementById('setting_search');
                        var tbody = document.getElementById('settings_tbody');
                        var tableCard = document.getElementById('settings_table_card');
                        var emptySearch = document.getElementById('settings_search_empty');

                        if (searchInput && tbody) {
                            searchInput.addEventListener('input', function () {
                                var q = this.value.trim().toLowerCase();
                                var rows = tbody.querySelectorAll('tr');
                                var visible = 0;
                                for (var i = 0; i < rows.length; i++) {
                                    var hay = rows[i].getAttribute('data-search') || '';
                                    var match = (q === '' || hay.indexOf(q) !== -1);
                                    rows[i].style.display = match ? '' : 'none';
                                    if (match) visible++;
                                }
                                if (tableCard) tableCard.style.display = (visible === 0) ? 'none' : '';
                                if (emptySearch) emptySearch.style.display = (visible === 0) ? '' : 'none';
                            });
                        }

                        if (tbody) {
                            tbody.addEventListener('input', function (ev) {
                                var inp = ev.target.closest('.js-setting-input');
                                if (!inp) return;
                                var orig = inp.getAttribute('data-original') || '';
                                if (inp.value !== orig) {
                                    inp.classList.add('is_dirty');
                                } else {
                                    inp.classList.remove('is_dirty');
                                }
                            });

                            tbody.addEventListener('keydown', function (ev) {
                                if (ev.key !== 'Enter') return;
                                var inp = ev.target.closest('.js-setting-input');
                                if (!inp) return;
                                ev.preventDefault();
                                var sid = inp.getAttribute('data-id');
                                var varName = inp.getAttribute('data-var');
                                var saveBtn = inp.parentNode ? inp.parentNode.querySelector('.js-save-setting') : null;
                                saveSetting(sid, varName, inp, saveBtn);
                            });

                            tbody.addEventListener('click', function (ev) {
                                var saveBtn = ev.target.closest('.js-save-setting');
                                if (saveBtn) {
                                    ev.preventDefault();
                                    var sid = saveBtn.getAttribute('data-id');
                                    var varName = saveBtn.getAttribute('data-var');
                                    var inp = document.getElementById('val_' + sid);
                                    if (inp) {
                                        saveSetting(sid, varName, inp, saveBtn);
                                    }
                                    return;
                                }

                                var delBtn = ev.target.closest('.js-delete-setting');
                                if (delBtn) {
                                    ev.preventDefault();
                                    var dsid = delBtn.getAttribute('data-id');
                                    var dvar = delBtn.getAttribute('data-var') || 'questa variabile';
                                    pendingAction = function () { deleteSetting(dsid); };
                                    j_alert("confirm", "Eliminare la variabile di configurazione \"" + dvar + "\"?");
                                }
                            });
                        }
                    });
                })();
            </script>
        </div>
    </body>
</html>