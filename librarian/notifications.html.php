<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Notifiche email — Area Biblioteca</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js"></script>
	<style>
		.notif_config_banner {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			padding: 14px 18px;
			margin-bottom: 18px;
			border-radius: 12px;
			background: #f8f9fa;
			border: 1px solid #e0e0e0;
			font-size: 13px;
			color: #37474f;
		}
		.notif_config_banner.is_enabled {
			background: #e8f5e9;
			border-color: #a5d6a7;
			color: #1b5e20;
		}
		.notif_config_banner.is_disabled {
			background: #fff8e1;
			border-color: #ffe082;
			color: #6d4c00;
		}
		.notif_config_meta {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 14px;
		}
		.notif_config_meta span {
			display: inline-flex;
			align-items: center;
			gap: 5px;
		}
		.notif_config_meta code {
			background: rgba(0, 0, 0, 0.06);
			padding: 2px 6px;
			border-radius: 4px;
			font-size: 12px;
		}
		.notif_header_actions {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
		}
		.notif_badge {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 2px 9px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			line-height: 1.4;
			white-space: nowrap;
		}
		.notif_badge--sent { background: #e8f5e9; color: #2e7d32; }
		.notif_badge--skipped { background: #fff8e1; color: #8c6d00; }
		.notif_badge--failed { background: #ffebee; color: #c62828; }
		.notif_badge--queued { background: #e3f2fd; color: #1565c0; }
		.notif_type_badge {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 2px 9px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			line-height: 1.4;
			white-space: nowrap;
			background: var(--main-50, #ede7f6);
			color: var(--main-700, #512da8);
		}
		.notif_error_box {
			margin-top: 6px;
			padding: 6px 10px;
			border-left: 3px solid #ef9a9a;
			background: #fff5f5;
			border-radius: 0 6px 6px 0;
			font-size: 12px;
			color: #b71c1c;
			word-break: break-word;
		}
		.notif_card_note {
			margin-top: 6px;
			padding: 6px 10px;
			border-left: 3px solid #ffe082;
			background: #fffdf2;
			border-radius: 0 6px 6px 0;
			font-size: 12px;
			color: #6d4c00;
			word-break: break-word;
		}
		.notif_icon_badge {
			width: 44px;
			height: 44px;
			border-radius: 10px;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
			background: var(--main-50, #ede7f6);
			color: var(--main-700, #512da8);
		}
		.notif_list {
			display: flex;
			flex-direction: column;
			gap: 10px;
		}
		.notif_card {
			display: flex;
			align-items: flex-start;
			gap: 14px;
			padding: 14px 16px;
			background: #ffffff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
		}
		.notif_card_body {
			flex: 1 1 auto;
			min-width: 0;
		}
		.notif_card_top {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
			margin-bottom: 6px;
		}
		.notif_card_title {
			font-size: 15px;
			font-weight: 600;
			color: #263238;
			margin: 0 0 4px 0;
			word-break: break-word;
		}
		.notif_card_meta {
			font-size: 13px;
			color: #607d8b;
			display: flex;
			flex-wrap: wrap;
			gap: 12px;
		}
		.notif_preview_box {
			display: none;
			margin-bottom: 18px;
			padding: 14px 16px;
			border-radius: 12px;
			background: #ffffff;
			border: 1px solid #cfd8dc;
		}
		.notif_preview_box h3 {
			margin: 0 0 8px 0;
			font-size: 15px;
			color: #263238;
		}
		.notif_preview_list {
			margin: 0;
			padding-left: 18px;
			font-size: 13px;
			color: #455a64;
		}
		.notif_preview_list li {
			margin-bottom: 4px;
		}
	</style>
</head>
<body class="admin_dash_body">
<?php
$mailEnabled = defined('MAIL_ENABLED') && MAIL_ENABLED;
$mailFrom = defined('MAIL_FROM') ? MAIL_FROM : 'noreply@tuascuola.edu.it';
$dueSoonDays = defined('MAIL_DUE_SOON_DAYS') ? (int) MAIL_DUE_SOON_DAYS : 3;
?>
<div id="page" class="page admin_dash_page">
	<?php include_once "../share/header.php" ?>
	<div id="main" class="admin_dash_main">
		<div id="left_space"></div>
		<div id="left_col">
			<div class="admin_page_header">
				<div class="admin_page_header_text">
					<h1>Notifiche email</h1>
					<p>
						Registro degli avvisi automatici per scadenze imminenti, prestiti in ritardo, ritiro prenotazioni e libri disponibili dalla lista d'attesa.
					</p>
				</div>
				<div class="notif_header_actions">
					<button type="button" class="admin_btn_ghost" id="btn_dry_run">
						<i class="material-icons" aria-hidden="true">science</i>
						<span>Simulazione (dry-run)</span>
					</button>
					<button type="button" class="admin_btn_primary" id="btn_run_reminders">
						<i class="material-icons" aria-hidden="true">send</i>
						<span>Esegui controllo promemoria</span>
					</button>
				</div>
			</div>

			<div class="notif_config_banner <?php echo $mailEnabled ? 'is_enabled' : 'is_disabled'; ?>">
				<div class="notif_config_meta">
					<span>
						<i class="material-icons" aria-hidden="true" style="font-size: 18px;"><?php echo $mailEnabled ? 'check_circle' : 'info'; ?></i>
						<strong><?php echo $mailEnabled ? 'Invio email attivo' : 'Invio email disattivato (MAIL_ENABLED=false)'; ?></strong>
					</span>
					<span>Mittente: <code><?php echo htmlspecialchars($mailFrom, ENT_QUOTES, 'UTF-8'); ?></code></span>
					<span>Preavviso scadenza: <strong><?php echo $dueSoonDays; ?> giorni</strong></span>
				</div>
				<span>Cron CLI: <code>php bin/send_notifications.php</code></span>
			</div>

			<div id="notif_preview_box" class="notif_preview_box">
				<h3 id="notif_preview_title">Risultato simulazione</h3>
				<ul id="notif_preview_list" class="notif_preview_list"></ul>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra notifiche email">
					<a href="notifications.php?status=all" class="admin_filter_pill<?php echo $filterStatus === 'all' ? ' is_active' : ''; ?>">
						<span>Tutte</span>
						<span class="admin_pill_count"><?php echo (int) $counts['all']; ?></span>
					</a>
					<a href="notifications.php?status=sent" class="admin_filter_pill<?php echo $filterStatus === 'sent' ? ' is_active' : ''; ?>">
						<span>Inviate</span>
						<span class="admin_pill_count"><?php echo (int) $counts['sent']; ?></span>
					</a>
					<a href="notifications.php?status=skipped" class="admin_filter_pill<?php echo $filterStatus === 'skipped' ? ' is_active' : ''; ?>">
						<span>Simulate / saltate</span>
						<span class="admin_pill_count"><?php echo (int) $counts['skipped']; ?></span>
					</a>
					<a href="notifications.php?status=failed" class="admin_filter_pill<?php echo $filterStatus === 'failed' ? ' is_active' : ''; ?>">
						<span>Fallite</span>
						<span class="admin_pill_count"><?php echo (int) $counts['failed']; ?></span>
					</a>
				</div>
			</div>

			<?php if (count($notifications) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">notifications_none</i>
					<h3>Nessuna notifica registrata</h3>
					<p>Non ci sono ancora notifiche in questa vista. Usa "Simulazione (dry-run)" o "Esegui controllo promemoria" per verificare eventuali scadenze.</p>
				</div>
			<?php else: ?>
				<div class="notif_list">
					<?php foreach ($notifications as $n):
						$st = (string) ($n['status'] ?? 'skipped');
						$type = (string) ($n['type'] ?? '');
						$typeLabel = $typeLabels[$type] ?? $type;
						$statusLabel = $statusLabels[$st] ?? $st;
						$recipientName = trim((string) ($n['firstname'] ?? '') . ' ' . (string) ($n['lastname'] ?? ''));
						if ($recipientName === '') {
							$recipientName = 'Utente #' . (int) ($n['recipient_uid'] ?? 0);
						}
						$recipientEmail = (string) ($n['recipient_email'] ?? '');
						$subject = (string) ($n['subject'] ?? '');
						$createdAt = !empty($n['created_at']) ? date('d/m/Y H:i', strtotime((string) $n['created_at'])) : '';
						$errorMessage = trim((string) ($n['error_message'] ?? ''));
						$loanId = !empty($n['loan_id']) ? (int) $n['loan_id'] : 0;
						$icon = 'mail_outline';
						if ($type === 'overdue') {
							$icon = 'warning';
						} elseif ($type === 'hold_promoted') {
							$icon = 'playlist_add_check';
						} elseif ($type === 'due_soon') {
							$icon = 'schedule';
						} elseif ($type === 'reservation_ready') {
							$icon = 'event_available';
						}
					?>
					<div class="notif_card">
						<div class="notif_icon_badge">
							<i class="material-icons" aria-hidden="true"><?php echo $icon; ?></i>
						</div>
						<div class="notif_card_body">
							<div class="notif_card_top">
								<span class="notif_type_badge"><?php echo htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
								<span class="notif_badge notif_badge--<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>">
									<?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
								</span>
								<?php if ($loanId > 0): ?>
									<span style="font-size: 12px; color: #78909c;">Prestito #<?php echo $loanId; ?></span>
								<?php endif; ?>
							</div>
							<div class="notif_card_title"><?php echo htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?></div>
							<div class="notif_card_meta">
								<span><strong>Destinatario:</strong> <?php echo htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8'); ?> &lt;<?php echo htmlspecialchars($recipientEmail, ENT_QUOTES, 'UTF-8'); ?>&gt;</span>
								<?php if ($createdAt !== ''): ?>
									<span><strong>Data:</strong> <?php echo htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?></span>
								<?php endif; ?>
							</div>
							<?php if ($errorMessage !== ''): ?>
								<div class="<?php echo $st === 'failed' ? 'notif_error_box' : 'notif_card_note'; ?>">
									<?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
<script type="application/javascript">
(function() {
	var csrfToken = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;
	var btnDry = document.getElementById('btn_dry_run');
	var btnRun = document.getElementById('btn_run_reminders');
	var previewBox = document.getElementById('notif_preview_box');
	var previewTitle = document.getElementById('notif_preview_title');
	var previewList = document.getElementById('notif_preview_list');

	function setBusy(busy) {
		if (btnDry) btnDry.disabled = busy;
		if (btnRun) btnRun.disabled = busy;
	}

	function callReminders(action) {
		setBusy(true);
		var fd = new FormData();
		fd.append('action', action);
		fd.append('csrf_token', csrfToken);

		var xhr = new XMLHttpRequest();
		xhr.open('POST', 'notification_manager.php', true);
		xhr.setRequestHeader('X-CSRF-Token', csrfToken);
		xhr.onreadystatechange = function() {
			if (xhr.readyState !== 4) return;
			setBusy(false);
			var res = null;
			try {
				res = JSON.parse(xhr.responseText);
			} catch (e) {
				j_alert('error', 'Risposta non valida dal server.');
				return;
			}
			if (!res || res.status !== 'ok') {
				j_alert('error', (res && res.message) ? res.message : 'Errore durante l\'operazione.');
				return;
			}
			if (action === 'dry_run') {
				j_alert('info', res.message || 'Simulazione completata.');
				if (previewBox && previewTitle && previewList) {
					previewTitle.textContent = res.message || 'Risultato simulazione';
					previewList.innerHTML = '';
					var items = (res.summary && Array.isArray(res.summary.items)) ? res.summary.items : [];
					if (items.length === 0) {
						var liEmpty = document.createElement('li');
						liEmpty.textContent = 'Nessuna notifica da inviare in questo momento.';
						previewList.appendChild(liEmpty);
					} else {
						items.forEach(function(item) {
							var li = document.createElement('li');
							li.textContent = '[' + (item.type || '') + '] ' + (item.email || '—') + ' — ' + (item.subject || '');
							previewList.appendChild(li);
						});
					}
					previewBox.style.display = 'block';
				}
			} else {
				j_alert('alert', res.message || 'Controllo promemoria completato.');
				setTimeout(function() {
					window.location.reload();
				}, 900);
			}
		};
		xhr.send(fd);
	}

	if (btnDry) {
		btnDry.addEventListener('click', function() {
			callReminders('dry_run');
		});
	}
	if (btnRun) {
		btnRun.addEventListener('click', function() {
			callReminders('run_reminders');
		});
	}
})();
</script>
</body>
</html>
