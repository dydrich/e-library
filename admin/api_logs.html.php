<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Log API esterne — Area Amministrazione</title>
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
            .api_logs_filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 16px; }
            .api_logs_filters select, .api_logs_filters input { padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; background: #fff; }
            .api_status_pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
            .api_status_2xx { background: #dcfce7; color: #166534; }
            .api_status_4xx { background: #fef3c7; color: #92400e; }
            .api_status_5xx { background: #fee2e2; color: #991b1b; }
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
                            <h1>Log chiamate API</h1>
                            <p>
                                Oggi: <strong><?php echo (int) $logStats['calls_today']; ?></strong> chiamate
                                · <strong><?php echo (int) $logStats['errors_today']; ?></strong> errori
                                · <strong><?php echo (int) $logStats['rate_limited_today']; ?></strong> bloccate (429).
                            </p>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button type="button" class="admin_btn_ghost" id="btn_purge_logs" data-days="<?php echo (int) API_LOG_RETENTION_DAYS; ?>">
                                <i class="material-icons" aria-hidden="true">delete_sweep</i>
                                <span>Pulisci &gt; <?php echo (int) API_LOG_RETENTION_DAYS; ?>g</span>
                            </button>
                            <a href="api_clients.php" class="admin_btn_soft">
                                <i class="material-icons" aria-hidden="true">vpn_key</i>
                                <span>Client API</span>
                            </a>
                        </div>
                    </div>

                    <form method="get" action="api_logs.php" class="api_logs_filters">
                        <select name="client_id" aria-label="Filtra per client">
                            <option value="0">Tutti i client</option>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?php echo (int) $c['id']; ?>" <?php echo ((int) $filters['client_id'] === (int) $c['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) $c['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="status_group" aria-label="Filtra per stato HTTP">
                            <option value="">Tutti gli esiti</option>
                            <option value="2xx" <?php echo ($filters['status_group'] === '2xx') ? 'selected' : ''; ?>>2xx Successo</option>
                            <option value="4xx" <?php echo ($filters['status_group'] === '4xx') ? 'selected' : ''; ?>>4xx Errori client / auth</option>
                            <option value="5xx" <?php echo ($filters['status_group'] === '5xx') ? 'selected' : ''; ?>>5xx Errori server</option>
                        </select>
                        <input type="search" name="q" value="<?php echo htmlspecialchars((string) $filters['q'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Cerca endpoint, errore o IP..." aria-label="Cerca nei log">
                        <button type="submit" class="admin_btn_primary">
                            <i class="material-icons" aria-hidden="true">filter_list</i>
                            <span>Filtra</span>
                        </button>
                    </form>

                    <?php if (count($logs) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">history</i>
                            <h3>Nessuna chiamata registrata</h3>
                            <p>Le chiamate verso gli endpoint <code>/api/v1/*</code> appariranno qui.</p>
                        </div>
                    <?php else: ?>
                        <div class="admin_table_card">
                            <div class="admin_table_wrap">
                                <table class="admin_table_modern">
                                    <thead>
                                        <tr>
                                            <th>Data</th>
                                            <th>Client</th>
                                            <th>Richiesta</th>
                                            <th>Esito</th>
                                            <th>IP</th>
                                            <th style="text-align:right;">Tempo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logs as $log):
                                            $status = (int) $log['status_code'];
                                            $pillClass = $status >= 500 ? 'api_status_5xx' : ($status >= 400 ? 'api_status_4xx' : 'api_status_2xx');
                                        ?>
                                        <tr>
                                            <td style="font-size:12px; white-space:nowrap; color:#475569;">
                                                <?php echo date('d/m/Y H:i:s', strtotime((string) $log['created_at'])); ?>
                                            </td>
                                            <td style="font-size:13px;">
                                                <?php if (!empty($log['client_name'])): ?>
                                                    <strong><?php echo htmlspecialchars((string) $log['client_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <?php else: ?>
                                                    <span style="color:#64748b;">Anonimo / non valido</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size:12px;">
                                                <span class="admin_code_pill"><?php echo htmlspecialchars((string) $log['method'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                <code><?php echo htmlspecialchars((string) $log['endpoint'], ENT_QUOTES, 'UTF-8'); ?></code>
                                                <?php if (!empty($log['query_string'])): ?>
                                                    <div style="color:#64748b; max-width:340px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">?<?php echo htmlspecialchars((string) $log['query_string'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="api_status_pill <?php echo $pillClass; ?>"><?php echo $status; ?></span>
                                                <?php if (!empty($log['error_code'])): ?>
                                                    <div style="font-size:11px; color:#64748b; margin-top:2px;"><?php echo htmlspecialchars((string) $log['error_code'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size:12px; font-family:monospace; color:#475569;">
                                                <?php echo htmlspecialchars((string) ($log['ip_address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                            </td>
                                            <td style="text-align:right; font-size:12px; color:#475569; white-space:nowrap;">
                                                <?php echo (int) $log['duration_ms']; ?> ms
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

        <script>
            (function () {
                var btnPurge = document.getElementById('btn_purge_logs');
                if (btnPurge) {
                    btnPurge.addEventListener('click', function () {
                        var days = this.getAttribute('data-days') || '90';
                        if (!confirm('Eliminare i log API più vecchi di ' + days + ' giorni?')) {
                            return;
                        }
                        var fd = new FormData();
                        fd.append('action', 'purge_logs');
                        fd.append('days', days);
                        if (window.__CSRF_TOKEN__) {
                            fd.append('_csrf_token', window.__CSRF_TOKEN__);
                        }
                        fetch('api_client_manager.php', {
                            method: 'POST',
                            headers: window.__CSRF_TOKEN__ ? { 'X-CSRF-Token': window.__CSRF_TOKEN__ } : {},
                            body: fd
                        }).then(function (r) { return r.json(); }).then(function (data) {
                            alert(data.message || 'Operazione completata.');
                            if (data.status === 'ok') {
                                window.location.reload();
                            }
                        });
                    });
                }
            })();
        </script>
    </body>
</html>
