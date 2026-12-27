<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>API esterne — Area Amministrazione</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
        <link rel="stylesheet" href="../css/base/reg.css?v=13" type="text/css" media="screen,projection" />
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
        <script type="application/javascript" src="../js/page.js"></script>
        <style>
            .api_kpi_row { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 18px; }
            .api_kpi_card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; }
            .api_kpi_label { display: block; font-size: 12px; color: #64748b; margin-bottom: 4px; }
            .api_kpi_value { font-size: 22px; font-weight: 600; color: #0f172a; }
            .api_key_banner { display: none; background: #ecfdf5; border: 1px solid #10b981; border-radius: 12px; padding: 16px; margin-bottom: 18px; }
            .api_key_banner.is_visible { display: block; }
            .api_key_banner h3 { margin: 0 0 6px 0; font-size: 15px; color: #065f46; display: flex; align-items: center; gap: 6px; }
            .api_key_banner p { margin: 0 0 10px 0; font-size: 13px; color: #047857; }
            .api_key_copy_row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
            .api_key_copy_row input { flex: 1 1 320px; font-family: monospace; font-size: 13px; padding: 8px 10px; border: 1px solid #6ee7b7; border-radius: 8px; background: #fff; color: #0f172a; }
            .api_notice { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 14px; margin-bottom: 16px; font-size: 13px; color: #334155; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; align-items: center; }
            .api_modal_backdrop { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
            .api_modal_backdrop.is_open { display: flex; }
            .api_modal { background: #fff; border-radius: 14px; width: 100%; max-width: 560px; max-height: 92vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25); }
            .api_modal_head { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid #e2e8f0; }
            .api_modal_head h2 { margin: 0; font-size: 18px; color: #0f172a; }
            .api_modal_body { padding: 18px 20px; display: flex; flex-direction: column; gap: 14px; }
            .api_field label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 4px; }
            .api_field input[type="text"], .api_field input[type="number"], .api_field input[type="date"], .api_field textarea {
                width: 100%; box-sizing: border-box; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; font-family: inherit;
            }
            .api_field small { display: block; font-size: 12px; color: #64748b; margin-top: 3px; }
            .api_field_row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
            .api_scope_item { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #1e293b; padding: 6px 8px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
            .api_modal_foot { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 20px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
            .api_status_msg { font-size: 13px; margin-top: 6px; min-height: 18px; }
            .api_actions_cell { display: flex; gap: 4px; justify-content: flex-end; align-items: center; flex-wrap: wrap; }
        </style>
    </head>
    <body class="admin_dash_body">
        <div id="page" class="page admin_dash_page">
            <?php include_once "../share/header.php" ?>
            <div id="main" class="admin_dash_main">
                <div id="left_space"></div>
                <div id="left_col">
                    <div class="admin_page_header">
                        <div class="admin_page_header_text">
                            <h1>API esterne</h1>
                            <p>
                                Gestisci i siti e le app autorizzate ad interrogare la biblioteca via <code>/api/v1/</code>.
                            </p>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="api_logs.php" class="admin_btn_ghost">
                                <i class="material-icons" aria-hidden="true">history</i>
                                <span>Log chiamate</span>
                            </a>
                            <button type="button" class="admin_btn_primary" id="btn_new_client">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Nuovo client API</span>
                            </button>
                        </div>
                    </div>

                    <div class="api_notice">
                        <span>
                            Stato API: <strong><?php echo API_ENABLED ? 'Attive' : 'Disabilitate'; ?></strong>
                            · Catalogo pubblico senza chiave: <strong><?php echo API_PUBLIC_CATALOG ? 'Abilitato' : 'Disabilitato (chiave obbligatoria)'; ?></strong>
                        </span>
                        <span>Limite predefinito: <strong><?php echo (int) API_DEFAULT_RATE_LIMIT; ?> req/min</strong></span>
                    </div>

                    <div class="api_kpi_row">
                        <div class="api_kpi_card">
                            <span class="api_kpi_label">Client registrati</span>
                            <span class="api_kpi_value"><?php echo count($clients); ?></span>
                        </div>
                        <div class="api_kpi_card">
                            <span class="api_kpi_label">Chiamate oggi</span>
                            <span class="api_kpi_value"><?php echo (int) $logStats['calls_today']; ?></span>
                        </div>
                        <div class="api_kpi_card">
                            <span class="api_kpi_label">Errori oggi (4xx/5xx)</span>
                            <span class="api_kpi_value" style="color:<?php echo $logStats['errors_today'] > 0 ? '#dc2626' : '#0f172a'; ?>;"><?php echo (int) $logStats['errors_today']; ?></span>
                        </div>
                        <div class="api_kpi_card">
                            <span class="api_kpi_label">Latenza media oggi</span>
                            <span class="api_kpi_value"><?php echo (int) $logStats['avg_ms_today']; ?> ms</span>
                        </div>
                    </div>

                    <div id="api_key_banner" class="api_key_banner" role="alert">
                        <h3>
                            <i class="material-icons" aria-hidden="true">vpn_key</i>
                            <span>Chiave API generata (visibile una sola volta)</span>
                        </h3>
                        <p id="api_key_banner_msg">Copia e salva subito questa chiave in un luogo sicuro: nel database è memorizzato solo l'hash.</p>
                        <div class="api_key_copy_row">
                            <input type="text" id="api_key_plain_value" readonly aria-label="Nuova chiave API">
                            <button type="button" class="admin_btn_soft" id="btn_copy_api_key">
                                <i class="material-icons" aria-hidden="true">content_copy</i>
                                <span>Copia chiave</span>
                            </button>
                            <button type="button" class="admin_btn_ghost" id="btn_close_key_banner">Chiudi</button>
                        </div>
                    </div>

                    <?php if (count($clients) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">vpn_key</i>
                            <h3>Nessun client API configurato</h3>
                            <p>Crea il primo client per autorizzare un sito o un'app della scuola ad interrogare il catalogo.</p>
                            <button type="button" class="admin_btn_primary" id="btn_new_client_empty">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Crea client API</span>
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="admin_table_card">
                            <div class="admin_table_wrap">
                                <table class="admin_table_modern">
                                    <thead>
                                        <tr>
                                            <th>Client</th>
                                            <th>Chiave</th>
                                            <th>Permessi / Origini</th>
                                            <th>Stato</th>
                                            <th>24h / Ultimo uso</th>
                                            <th style="text-align:right;">Azioni</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($clients as $c):
                                            $cid = (int) $c['id'];
                                            $isActive = ((int) $c['active'] === 1);
                                            $isExpired = !empty($c['expires_at']) && strtotime((string) $c['expires_at']) < time();
                                            $lastUsed = !empty($c['last_used_at']) ? date('d/m/Y H:i', strtotime((string) $c['last_used_at'])) : 'Mai';
                                            $expiresLabel = !empty($c['expires_at']) ? date('d/m/Y', strtotime((string) $c['expires_at'])) : '';
                                            $clientJson = htmlspecialchars(json_encode([
                                                'id' => $cid,
                                                'name' => $c['name'],
                                                'description' => $c['description'] ?? '',
                                                'scopes' => $c['scopes_list'],
                                                'allowed_origins' => $c['allowed_origins'] ?? '',
                                                'allowed_ips' => $c['allowed_ips'] ?? '',
                                                'rate_limit_per_min' => (int) $c['rate_limit_per_min'],
                                                'expires_at' => !empty($c['expires_at']) ? substr((string) $c['expires_at'], 0, 10) : '',
                                            ]), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <?php if (!empty($c['description'])): ?>
                                                    <div style="font-size:12px; color:#64748b;"><?php echo htmlspecialchars((string) $c['description'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="admin_code_pill"><?php echo htmlspecialchars((string) $c['key_prefix'], ENT_QUOTES, 'UTF-8'); ?>…</span>
                                                <div style="font-size:12px; color:#64748b; margin-top:2px;"><?php echo (int) $c['rate_limit_per_min']; ?> req/min</div>
                                            </td>
                                            <td style="font-size:12px; color:#334155;">
                                                <div><strong>Scope:</strong> <?php echo htmlspecialchars(implode(', ', $c['scopes_list']), ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php if (!empty($c['allowed_origins'])): ?>
                                                    <div><strong>CORS:</strong> <?php echo htmlspecialchars((string) $c['allowed_origins'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($c['allowed_ips'])): ?>
                                                    <div><strong>IP:</strong> <?php echo htmlspecialchars((string) $c['allowed_ips'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!$isActive): ?>
                                                    <span class="admin_badge_muted">Sospeso</span>
                                                <?php elseif ($isExpired): ?>
                                                    <span class="admin_badge_muted" style="color:#b91c1c; background:#fee2e2;">Scaduto</span>
                                                <?php else: ?>
                                                    <span class="admin_badge_active">Attivo</span>
                                                <?php endif; ?>
                                                <?php if ($expiresLabel !== ''): ?>
                                                    <div style="font-size:11px; color:#64748b; margin-top:2px;">Scad. <?php echo $expiresLabel; ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size:12px; color:#334155;">
                                                <div><strong><?php echo (int) $c['calls_24h']; ?></strong> chiamate</div>
                                                <div style="color:#64748b;"><?php echo $lastUsed; ?></div>
                                            </td>
                                            <td>
                                                <div class="api_actions_cell">
                                                    <button type="button" class="admin_btn_ghost js-edit-client" data-client="<?php echo $clientJson; ?>" title="Modifica">
                                                        <i class="material-icons" aria-hidden="true">edit</i>
                                                    </button>
                                                    <button type="button" class="admin_btn_ghost js-regen-key" data-id="<?php echo $cid; ?>" data-name="<?php echo htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8'); ?>" title="Rigenera chiave">
                                                        <i class="material-icons" aria-hidden="true">autorenew</i>
                                                    </button>
                                                    <button type="button" class="admin_btn_soft js-toggle-active" data-id="<?php echo $cid; ?>" data-active="<?php echo $isActive ? 0 : 1; ?>" title="<?php echo $isActive ? 'Sospendi' : 'Riattiva'; ?>">
                                                        <i class="material-icons" aria-hidden="true"><?php echo $isActive ? 'pause' : 'play_arrow'; ?></i>
                                                    </button>
                                                    <button type="button" class="admin_btn_danger_ghost js-delete-client" data-id="<?php echo $cid; ?>" data-name="<?php echo htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8'); ?>" title="Elimina">
                                                        <i class="material-icons" aria-hidden="true">delete_outline</i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div id="right_col">
                    <?php include_once "menu.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
        </div>

        <div id="api_modal_backdrop" class="api_modal_backdrop" aria-hidden="true">
            <div class="api_modal" role="dialog" aria-modal="true" aria-labelledby="api_modal_title">
                <div class="api_modal_head">
                    <h2 id="api_modal_title">Nuovo client API</h2>
                    <button type="button" class="admin_btn_ghost" id="btn_close_modal" aria-label="Chiudi">
                        <i class="material-icons" aria-hidden="true">close</i>
                    </button>
                </div>
                <form id="api_client_form">
                    <input type="hidden" name="id" id="client_id" value="0">
                    <div class="api_modal_body">
                        <div class="api_field">
                            <label for="client_name">Nome sito o app *</label>
                            <input type="text" name="name" id="client_name" maxlength="120" required placeholder="es. Sito principale scuola">
                        </div>
                        <div class="api_field">
                            <label for="client_description">Descrizione</label>
                            <input type="text" name="description" id="client_description" maxlength="255" placeholder="Uso previsto o referente">
                        </div>
                        <div class="api_field">
                            <label>Permessi (scope) *</label>
                            <?php foreach ($availableScopes as $scopeKey => $scopeLabel): ?>
                                <label class="api_scope_item" style="font-weight:400; margin-top:4px;">
                                    <input type="checkbox" name="scopes[]" value="<?php echo htmlspecialchars($scopeKey, ENT_QUOTES, 'UTF-8'); ?>" class="js-scope-cb" <?php echo ($scopeKey === \elibrary\ApiManager::SCOPE_CATALOG_READ) ? 'checked' : ''; ?>>
                                    <span><code><?php echo htmlspecialchars($scopeKey, ENT_QUOTES, 'UTF-8'); ?></code> — <?php echo htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="api_field">
                            <label for="client_origins">Domini CORS autorizzati (allowed_origins)</label>
                            <textarea name="allowed_origins" id="client_origins" rows="2" placeholder="https://www.scuola.edu.it"></textarea>
                            <small>Uno per riga o separati da virgola. Obbligatorio se il browser chiama direttamente l'API; lascialo vuoto solo per chiamate server-to-server.</small>
                        </div>
                        <div class="api_field">
                            <label for="client_ips">IP autorizzati (opzionale)</label>
                            <input type="text" name="allowed_ips" id="client_ips" placeholder="es. 203.0.113.10, 203.0.113.11">
                            <small>Se compilato, accetta richieste solo da questi indirizzi IP.</small>
                        </div>
                        <div class="api_field_row">
                            <div class="api_field">
                                <label for="client_rate_limit">Limite richieste/minuto</label>
                                <input type="number" name="rate_limit_per_min" id="client_rate_limit" min="1" max="10000" value="<?php echo (int) API_DEFAULT_RATE_LIMIT; ?>">
                            </div>
                            <div class="api_field">
                                <label for="client_expires_at">Data scadenza (opzionale)</label>
                                <input type="date" name="expires_at" id="client_expires_at">
                            </div>
                        </div>
                        <div id="api_form_msg" class="api_status_msg" role="status"></div>
                    </div>
                    <div class="api_modal_foot">
                        <button type="button" class="admin_btn_ghost" id="btn_cancel_modal">Annulla</button>
                        <button type="submit" class="admin_btn_primary" id="btn_submit_client">Salva</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            (function () {
                var backdrop = document.getElementById('api_modal_backdrop');
                var form = document.getElementById('api_client_form');
                var modalTitle = document.getElementById('api_modal_title');
                var formMsg = document.getElementById('api_form_msg');
                var keyBanner = document.getElementById('api_key_banner');
                var keyBannerMsg = document.getElementById('api_key_banner_msg');
                var keyPlainInput = document.getElementById('api_key_plain_value');
                var pendingReload = false;

                function apiPost(formData) {
                    if (window.__CSRF_TOKEN__) {
                        formData.append('_csrf_token', window.__CSRF_TOKEN__);
                    }
                    return fetch('api_client_manager.php', {
                        method: 'POST',
                        headers: window.__CSRF_TOKEN__ ? { 'X-CSRF-Token': window.__CSRF_TOKEN__ } : {},
                        body: formData
                    }).then(function (r) { return r.json(); });
                }

                function openModal(client) {
                    formMsg.textContent = '';
                    formMsg.style.color = '';
                    if (client) {
                        modalTitle.textContent = 'Modifica client API';
                        document.getElementById('client_id').value = client.id;
                        document.getElementById('client_name').value = client.name || '';
                        document.getElementById('client_description').value = client.description || '';
                        document.getElementById('client_origins').value = client.allowed_origins || '';
                        document.getElementById('client_ips').value = client.allowed_ips || '';
                        document.getElementById('client_rate_limit').value = client.rate_limit_per_min || <?php echo (int) API_DEFAULT_RATE_LIMIT; ?>;
                        document.getElementById('client_expires_at').value = client.expires_at || '';
                        var cbs = form.querySelectorAll('.js-scope-cb');
                        for (var i = 0; i < cbs.length; i++) {
                            cbs[i].checked = (client.scopes || []).indexOf(cbs[i].value) !== -1;
                        }
                    } else {
                        modalTitle.textContent = 'Nuovo client API';
                        form.reset();
                        document.getElementById('client_id').value = '0';
                        document.getElementById('client_rate_limit').value = <?php echo (int) API_DEFAULT_RATE_LIMIT; ?>;
                        var cbsNew = form.querySelectorAll('.js-scope-cb');
                        for (var j = 0; j < cbsNew.length; j++) {
                            cbsNew[j].checked = (cbsNew[j].value === 'catalog:read');
                        }
                    }
                    backdrop.classList.add('is_open');
                    backdrop.setAttribute('aria-hidden', 'false');
                }

                function closeModal() {
                    backdrop.classList.remove('is_open');
                    backdrop.setAttribute('aria-hidden', 'true');
                }

                function showGeneratedKey(apiKey, msg) {
                    keyPlainInput.value = apiKey;
                    keyBannerMsg.textContent = msg || 'Copia e salva subito questa chiave: non sarà più visibile.';
                    keyBanner.classList.add('is_visible');
                    keyBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    pendingReload = true;
                }

                var btnNew = document.getElementById('btn_new_client');
                if (btnNew) btnNew.addEventListener('click', function () { openModal(null); });
                var btnNewEmpty = document.getElementById('btn_new_client_empty');
                if (btnNewEmpty) btnNewEmpty.addEventListener('click', function () { openModal(null); });
                document.getElementById('btn_close_modal').addEventListener('click', closeModal);
                document.getElementById('btn_cancel_modal').addEventListener('click', closeModal);

                document.getElementById('btn_copy_api_key').addEventListener('click', function () {
                    keyPlainInput.select();
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(keyPlainInput.value);
                    } else {
                        document.execCommand('copy');
                    }
                    this.querySelector('span').textContent = 'Copiata!';
                });

                document.getElementById('btn_close_key_banner').addEventListener('click', function () {
                    keyBanner.classList.remove('is_visible');
                    if (pendingReload) {
                        window.location.reload();
                    }
                });

                form.addEventListener('submit', function (ev) {
                    ev.preventDefault();
                    var fd = new FormData(form);
                    var cid = parseInt(document.getElementById('client_id').value, 10) || 0;
                    fd.append('action', cid > 0 ? 'update' : 'create');
                    formMsg.style.color = '#334155';
                    formMsg.textContent = 'Salvataggio in corso...';

                    apiPost(fd).then(function (data) {
                        if (data.status === 'ok') {
                            closeModal();
                            if (data.api_key) {
                                showGeneratedKey(data.api_key, data.message);
                            } else {
                                window.location.reload();
                            }
                        } else {
                            formMsg.style.color = '#dc2626';
                            formMsg.textContent = data.message || 'Errore durante il salvataggio.';
                        }
                    }).catch(function () {
                        formMsg.style.color = '#dc2626';
                        formMsg.textContent = 'Errore di comunicazione con il server.';
                    });
                });

                var editBtns = document.querySelectorAll('.js-edit-client');
                for (var e = 0; e < editBtns.length; e++) {
                    editBtns[e].addEventListener('click', function () {
                        var data = JSON.parse(this.getAttribute('data-client') || '{}');
                        openModal(data);
                    });
                }

                var toggleBtns = document.querySelectorAll('.js-toggle-active');
                for (var t = 0; t < toggleBtns.length; t++) {
                    toggleBtns[t].addEventListener('click', function () {
                        var fd = new FormData();
                        fd.append('action', 'toggle_active');
                        fd.append('id', this.getAttribute('data-id'));
                        fd.append('active', this.getAttribute('data-active'));
                        apiPost(fd).then(function (data) {
                            if (data.status === 'ok') {
                                window.location.reload();
                            } else {
                                alert(data.message || 'Operazione non riuscita.');
                            }
                        });
                    });
                }

                var regenBtns = document.querySelectorAll('.js-regen-key');
                for (var r = 0; r < regenBtns.length; r++) {
                    regenBtns[r].addEventListener('click', function () {
                        var name = this.getAttribute('data-name');
                        if (!confirm('Rigenerare la chiave API per "' + name + '"? La chiave precedente smetterà subito di funzionare.')) {
                            return;
                        }
                        var fd = new FormData();
                        fd.append('action', 'regenerate_key');
                        fd.append('id', this.getAttribute('data-id'));
                        apiPost(fd).then(function (data) {
                            if (data.status === 'ok' && data.api_key) {
                                showGeneratedKey(data.api_key, data.message);
                            } else {
                                alert(data.message || 'Operazione non riuscita.');
                            }
                        });
                    });
                }

                var delBtns = document.querySelectorAll('.js-delete-client');
                for (var d = 0; d < delBtns.length; d++) {
                    delBtns[d].addEventListener('click', function () {
                        var name = this.getAttribute('data-name');
                        if (!confirm('Eliminare definitivamente il client API "' + name + '"?')) {
                            return;
                        }
                        var fd = new FormData();
                        fd.append('action', 'delete');
                        fd.append('id', this.getAttribute('data-id'));
                        apiPost(fd).then(function (data) {
                            if (data.status === 'ok') {
                                window.location.reload();
                            } else {
                                alert(data.message || 'Operazione non riuscita.');
                            }
                        });
                    });
                }
            })();
        </script>
    </body>
</html>
