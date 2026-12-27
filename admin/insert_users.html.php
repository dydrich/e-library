<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Caricamento utenti — Utility</title>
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
                                <a href="utilities.php">Utility</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span>Caricamento utenti</span>
                            </div>
                            <h1>Importa utenti da file CSV</h1>
                            <p>Carica un elenco di studenti associandoli automaticamente alla classe.</p>
                        </div>
                        <a href="utilities.php" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna a Utility</span>
                        </a>
                    </div>

                    <div class="admin_info_card">
                        <h2 class="admin_info_card_title">
                            <i class="material-icons" aria-hidden="true">info_outline</i>
                            <span>Formato richiesto per il file CSV</span>
                        </h2>
                        <p class="admin_info_lead">
                            Puoi esportare l'elenco studenti da Excel o LibreOffice Calc in formato CSV rispettando queste regole:
                        </p>
                        <ul class="admin_rules_list">
                            <li>Ogni riga deve contenere i dati di un singolo alunno, con tutti i campi presenti.</li>
                            <li>I campi devono essere separati dal punto e virgola (<code>;</code>) e <strong>non</strong> racchiusi da virgolette.</li>
                            <li>Ordine dei campi: <strong>Cognome</strong> (obbligatorio), <strong>Nome</strong> (obbligatorio), <strong>Classe</strong> (2 caratteri senza spazi, es. <code>2F</code>), <strong>Email</strong>.</li>
                        </ul>
                        <div class="admin_csv_sample">Rossi;Mario;2F;mario.rossi@scuola.edu.it</div>
                    </div>

                    <div class="admin_form_card">
                        <form class="admin_form" onsubmit="return false;">
                            <div class="admin_field">
                                <label>Seleziona il file da caricare</label>
                                <div class="admin_upload_frame_wrap">
                                    <iframe src="upload_manager.php" id="aframe" title="Caricamento file CSV"></iframe>
                                    <a href="#" onclick="del_file(event)" id="del_upl" class="admin_btn_danger_ghost" style="display: none;">
                                        <i class="material-icons" aria-hidden="true">close</i>
                                        <span>Annulla upload</span>
                                    </a>
                                </div>
                            </div>

                            <div id="info_div" class="admin_import_status" style="display: none;">
                                <span>
                                    Risultato importazione: inseriti <strong id="load_info">0</strong> su <strong id="tot">0</strong> con <strong id="err">0</strong> errori.
                                </span>
                                <span id="log_div" style="display: none;">
                                    <a href="" id="errors_info" class="admin_btn_soft" download>
                                        <i class="material-icons" aria-hidden="true">download</i>
                                        <span>Scarica log</span>
                                    </a>
                                </span>
                            </div>

                            <div class="admin_form_actions">
                                <button type="button" class="admin_btn_primary" id="import_button">
                                    <i class="material-icons" aria-hidden="true">cloud_upload</i>
                                    <span>Importa file</span>
                                </button>
                                <a href="utilities.php" class="admin_btn_ghost">Annulla</a>
                            </div>

                            <input type="hidden" name="server_file" id="server_file" />
                        </form>
                    </div>
                </div>
                <div id="right_col">
                    <?php include_once "menu.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
            <script type="application/javascript">
                document.addEventListener("DOMContentLoaded", function () {
                    var importBtn = document.getElementById('import_button');
                    if (importBtn) {
                        importBtn.addEventListener('click', function (event) {
                            event.preventDefault();
                            import_data();
                        }, false);
                    }
                });

                var del_file = function (event) {
                    if (event && typeof event.preventDefault === 'function') {
                        event.preventDefault();
                    }
                    var file = document.getElementById('server_file').value;
                    if (file === "") {
                        j_alert("error", "Non hai ancora caricato alcun file.");
                        return false;
                    }

                    var xhr = new XMLHttpRequest();
                    var formData = new FormData();
                    xhr.open('post', 'file_manager.php');
                    formData.append('file', file);
                    formData.append('action', <?php echo (int) ACTION_DELETE; ?>);
                    xhr.responseType = 'json';
                    xhr.onerror = function () {
                        j_alert("error", "Errore di rete durante l'annullamento.");
                    };
                    xhr.onreadystatechange = function () {
                        if (xhr.readyState === 4) {
                            if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                j_alert('alert', xhr.response.message || "File rimosso");
                                reload_iframe();
                                document.getElementById('server_file').value = "";
                            } else {
                                var msg = (xhr.response && xhr.response.message)
                                    ? xhr.response.message
                                    : ("Errore durante la rimozione (" + xhr.status + ")");
                                j_alert('error', msg);
                            }
                        }
                    };
                    xhr.send(formData);
                };

                var import_data = function () {
                    var file = document.getElementById('server_file').value;
                    if (file === "") {
                        j_alert("error", "Carica prima un file CSV prima di avviare l'importazione.");
                        return;
                    }

                    var btn = document.getElementById('import_button');
                    if (btn) btn.disabled = true;
                    background_process("Operazione in corso", 20, true);

                    var xhr = new XMLHttpRequest();
                    var formData = new FormData();
                    xhr.open('post', 'import_students.php');
                    formData.append('file', file);
                    xhr.responseType = 'json';
                    xhr.onerror = function () {
                        if (btn) btn.disabled = false;
                        loaded("Errore di rete");
                        j_alert("error", "Errore di rete durante l'importazione.");
                    };
                    xhr.onreadystatechange = function () {
                        if (xhr.readyState === 4) {
                            if (btn) btn.disabled = false;
                            if (xhr.status === 200 && xhr.response) {
                                if (xhr.response.status && xhr.response.status !== 'ok') {
                                    loaded("Operazione interrotta");
                                    j_alert("error", xhr.response.message || "Errore durante l'importazione.");
                                    return;
                                }
                                document.getElementById('load_info').textContent = xhr.response.ok;
                                document.getElementById('tot').textContent = xhr.response.tot;
                                document.getElementById('err').textContent = xhr.response.ko;
                                document.getElementById('info_div').style.display = 'flex';
                                if (xhr.response.log_path) {
                                    document.getElementById('log_div').style.display = '';
                                    document.getElementById('errors_info').setAttribute("href", "../upload/" + xhr.response.log_path);
                                }
                                loaded("Operazione conclusa");
                            } else {
                                loaded("Operazione fallita");
                                var errMsg = (xhr.response && xhr.response.message)
                                    ? xhr.response.message
                                    : ("Errore durante l'importazione (" + xhr.status + ")");
                                j_alert("error", errMsg);
                            }
                        }
                    };
                    xhr.send(formData);
                };

                var reload_iframe = function (msg) {
                    document.getElementById('aframe').setAttribute('src', 'upload_manager.php');
                    if (typeof msg === 'string' && msg !== '') {
                        var parts = msg.split(';');
                        j_alert('error', parts.length > 1 ? parts.slice(1).join(';') : msg);
                    }
                };
            </script>
        </div>
    </body>
</html>