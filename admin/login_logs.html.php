<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Log accessi — Area Amministrazione</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js"></script>
	<style>
		.ls_policy_bar {
			padding: 12px 16px;
			border-radius: 10px;
			background: #f8f9fa;
			border: 1px solid #e0e0e0;
			margin-bottom: 16px;
			font-size: 13px;
			color: #37474f;
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
		}
		.ls_badge {
			display: inline-flex;
			align-items: center;
			padding: 2px 9px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			white-space: nowrap;
		}
		.ls_badge--failed { background: #ffebee; color: #c62828; }
		.ls_badge--blocked { background: #fff3e0; color: #e65100; }
		.ls_badge--success { background: #e8f5e9; color: #2e7d32; }
		.ls_table { width: 100%; border-collapse: collapse; font-size: 13px; }
		.ls_table th, .ls_table td { text-align: left; padding: 9px 10px; border-bottom: 1px solid #eceff1; }
		.ls_table th { font-size: 11px; text-transform: uppercase; letter-spacing: 0.03em; color: #607d8b; background: #f8f9fa; }
		.ls_ua { max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11px; color: #78909c; }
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
					<h1>Log accessi e sicurezza login</h1>
					<p>Monitoraggio dei tentativi di login falliti, dei blocchi automatici (rate-limiting) e degli accessi riusciti.</p>
				</div>
				<form method="post" action="login_logs.php" id="purge_logs_form" style="margin: 0;">
					<?php echo csrf_field(); ?>
					<input type="hidden" name="action" value="purge_old">
					<button type="button" class="admin_btn_ghost" id="btn_purge_logs">
						<i class="material-icons" aria-hidden="true">delete_sweep</i>
						<span>Svuota &gt; 30 gg</span>
					</button>
				</form>
			</div>

			<?php if ($purgeMessage !== ''): ?>
				<div style="padding: 10px 14px; border-radius: 8px; background: #e8f5e9; border: 1px solid #a5d6a7; color: #1b5e20; margin-bottom: 14px; font-size: 13px;">
					<?php echo htmlspecialchars($purgeMessage, ENT_QUOTES, 'UTF-8'); ?>
				</div>
			<?php endif; ?>

			<div class="ls_policy_bar">
				<span>
					<strong>Policy rate-limiting attiva:</strong>
					max <strong><?php echo (int) \elibrary\LoginSecurityManager::MAX_FAILED_PER_USERNAME; ?></strong> tentativi falliti per account
					o <strong><?php echo (int) \elibrary\LoginSecurityManager::MAX_FAILED_PER_IP; ?></strong> per IP
					ogni <strong><?php echo (int) \elibrary\LoginSecurityManager::WINDOW_MINUTES; ?> minuti</strong>.
				</span>
				<span style="font-size: 12px; color: #607d8b;">Le password non vengono mai salvate nel log.</span>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra log accessi">
					<a href="login_logs.php?status=failed" class="admin_filter_pill<?php echo $filterStatus === 'failed' ? ' is_active' : ''; ?>">
						<span>Falliti</span>
						<span class="admin_pill_count"><?php echo (int) $counts['failed']; ?></span>
					</a>
					<a href="login_logs.php?status=blocked" class="admin_filter_pill<?php echo $filterStatus === 'blocked' ? ' is_active' : ''; ?>">
						<span>Bloccati</span>
						<span class="admin_pill_count"><?php echo (int) $counts['blocked']; ?></span>
					</a>
					<a href="login_logs.php?status=success" class="admin_filter_pill<?php echo $filterStatus === 'success' ? ' is_active' : ''; ?>">
						<span>Riusciti</span>
						<span class="admin_pill_count"><?php echo (int) $counts['success']; ?></span>
					</a>
					<a href="login_logs.php?status=all" class="admin_filter_pill<?php echo $filterStatus === 'all' ? ' is_active' : ''; ?>">
						<span>Tutti</span>
						<span class="admin_pill_count"><?php echo (int) $counts['all']; ?></span>
					</a>
				</div>
			</div>

			<?php if (empty($attempts)): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">security</i>
					<h3>Nessun evento registrato</h3>
					<p>Non ci sono tentativi di accesso in questa vista.</p>
				</div>
			<?php else: ?>
				<div class="admin_table_card">
					<div class="admin_table_wrap">
						<table class="ls_table">
							<thead>
								<tr>
									<th>Data e ora</th>
									<th>Esito</th>
									<th>Username / email</th>
									<th>IP</th>
									<th>Dettaglio</th>
									<th>Browser</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($attempts as $row):
									$st = (string) ($row['status'] ?? 'failed');
									$dt = !empty($row['created_at']) ? date('d/m/Y H:i:s', strtotime((string) $row['created_at'])) : '';
									$ua = (string) ($row['user_agent'] ?? '');
								?>
								<tr>
									<td style="white-space: nowrap;"><?php echo htmlspecialchars($dt, ENT_QUOTES, 'UTF-8'); ?></td>
									<td>
										<span class="ls_badge ls_badge--<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>">
											<?php echo htmlspecialchars($statusLabels[$st] ?? $st, ENT_QUOTES, 'UTF-8'); ?>
										</span>
									</td>
									<td><code><?php echo htmlspecialchars((string) ($row['username'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></code></td>
									<td style="white-space: nowrap;"><?php echo htmlspecialchars((string) ($row['ip_address'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars((string) ($row['reason'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
									<td class="ls_ua" title="<?php echo htmlspecialchars($ua, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($ua ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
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
<script type="application/javascript">
(function () {
	var pendingPurge = null;
	var purgeBtn = document.getElementById('btn_purge_logs');
	var purgeForm = document.getElementById('purge_logs_form');
	var okBtn = document.getElementById('okbutton');
	var noBtn = document.getElementById('nobutton');

	function closeConfirm() {
		fade('overlay', 'out', 100, 0);
		fade('confirm', 'out', 250, 0);
		pendingPurge = null;
	}

	if (okBtn) {
		okBtn.addEventListener('click', function (ev) {
			ev.preventDefault();
			var fn = pendingPurge;
			closeConfirm();
			if (typeof fn === 'function') fn();
		});
	}
	if (noBtn) {
		noBtn.addEventListener('click', function (ev) {
			ev.preventDefault();
			pendingPurge = null;
		});
	}
	if (purgeBtn && purgeForm) {
		purgeBtn.addEventListener('click', function () {
			pendingPurge = function () { purgeForm.submit(); };
			j_alert('confirm', 'Eliminare definitivamente tutte le voci del log accessi più vecchie di <strong>30 giorni</strong>?');
		});
	}
})();
</script>
</body>
</html>
