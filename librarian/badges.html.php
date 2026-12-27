<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Badge e Recensori esperti — Area Biblioteca</title>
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
		.bdg_banner {
			padding: 12px 16px;
			border-radius: 10px;
			margin-bottom: 16px;
			font-size: 13px;
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
		}
		.bdg_banner.is_auto { background: #e8f5e9; border: 1px solid #a5d6a7; color: #1b5e20; }
		.bdg_banner.is_mod { background: #fff8e1; border: 1px solid #ffe082; color: #6d4c00; }
		.bdg_table {
			width: 100%;
			border-collapse: collapse;
			font-size: 14px;
		}
		.bdg_table th, .bdg_table td {
			text-align: left;
			padding: 10px 12px;
			border-bottom: 1px solid #eceff1;
		}
		.bdg_table th {
			font-size: 12px;
			text-transform: uppercase;
			letter-spacing: 0.03em;
			color: #607d8b;
			background: #f8f9fa;
		}
		.bdg_expert_pill {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 3px 9px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			background: #fef3c7;
			color: #b45309;
		}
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
					<h1>Badge e Recensori esperti</h1>
					<p>
						Assegna o revoca il badge speciale <strong>Recensore esperto</strong>: gli studenti abilitati possono scrivere recensioni lunghe (fino a 3000 caratteri).
					</p>
				</div>
				<a href="reviews.php" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">rate_review</i>
					<span>Recensioni</span>
				</a>
			</div>

			<div class="bdg_banner <?php echo $expertAutoApprove ? 'is_auto' : 'is_mod'; ?>">
				<span>
					<strong>Auto-approvazione recensioni esperti:</strong>
					<?php echo $expertAutoApprove ? 'ATTIVA (pubblicazione immediata senza moderazione)' : 'DISATTIVA (tutte le recensioni passano in moderazione)'; ?>
				</span>
				<span style="font-size: 12px;">Impostazione admin: <code>expert_reviews_auto_approve</code></span>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra studenti">
					<a href="badges.php?filter=all<?php echo $search !== '' ? ('&amp;q=' . urlencode($search)) : ''; ?>" class="admin_filter_pill<?php echo $filter === 'all' ? ' is_active' : ''; ?>">
						<span>Tutti</span>
					</a>
					<a href="badges.php?filter=expert<?php echo $search !== '' ? ('&amp;q=' . urlencode($search)) : ''; ?>" class="admin_filter_pill<?php echo $filter === 'expert' ? ' is_active' : ''; ?>">
						<span>Recensori esperti</span>
						<span class="admin_pill_count"><?php echo (int) $countExpert; ?></span>
					</a>
					<a href="badges.php?filter=standard<?php echo $search !== '' ? ('&amp;q=' . urlencode($search)) : ''; ?>" class="admin_filter_pill<?php echo $filter === 'standard' ? ' is_active' : ''; ?>">
						<span>Standard</span>
					</a>
				</div>

				<form method="get" action="badges.php" class="admin_search_box">
					<input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter, ENT_QUOTES, 'UTF-8'); ?>">
					<i class="material-icons" aria-hidden="true">search</i>
					<input type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Cerca studente o classe..." aria-label="Cerca studenti">
				</form>
			</div>

			<?php if (empty($students)): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">workspace_premium</i>
					<h3>Nessuno studente trovato</h3>
					<p>Prova a modificare i filtri o la ricerca.</p>
				</div>
			<?php else: ?>
				<div class="admin_table_card">
					<div class="admin_table_wrap">
						<table class="bdg_table">
							<thead>
								<tr>
									<th>Studente</th>
									<th>Classe</th>
									<th>Prestiti</th>
									<th>Recensioni approvate</th>
									<th>Stato badge</th>
									<th style="text-align: right;">Azione</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($students as $st):
									$uid = (int) $st['uid'];
									$name = trim((string) ($st['firstname'] ?? '') . ' ' . (string) ($st['lastname'] ?? ''));
									if ($name === '') {
										$name = (string) ($st['username'] ?? ('Utente #' . $uid));
									}
									$isExpert = !empty($st['expert_badge_id']);
								?>
								<tr>
									<td>
										<strong><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></strong>
										<div style="font-size: 12px; color: #78909c;"><?php echo htmlspecialchars((string) ($st['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
									</td>
									<td><?php echo htmlspecialchars((string) ($st['class_label'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo (int) ($st['loans_count'] ?? 0); ?></td>
									<td><?php echo (int) ($st['approved_reviews'] ?? 0); ?></td>
									<td>
										<?php if ($isExpert): ?>
											<span class="bdg_expert_pill">
												<i class="material-icons" aria-hidden="true" style="font-size: 14px;">workspace_premium</i>
												Recensore esperto
											</span>
										<?php else: ?>
											<span style="font-size: 12px; color: #90a4ae;">Standard</span>
										<?php endif; ?>
									</td>
									<td style="text-align: right;">
										<?php if ($isExpert): ?>
											<button type="button" class="admin_btn_danger_ghost" style="padding: 5px 10px; font-size: 12px;" onclick="toggleExpertBadge(<?php echo $uid; ?>, 'revoke', this)">
												Revoca badge
											</button>
										<?php else: ?>
											<button type="button" class="admin_btn_primary" style="padding: 5px 12px; font-size: 12px;" onclick="toggleExpertBadge(<?php echo $uid; ?>, 'award', this)">
												Assegna esperto
											</button>
										<?php endif; ?>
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
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
<script type="application/javascript">
(function () {
	var pendingBadgeAction = null;

	function closeConfirmModal() {
		fade('overlay', 'out', 100, 0);
		fade('confirm', 'out', 250, 0);
		pendingBadgeAction = null;
	}

	function executeExpertBadge(uid, action, btn) {
		if (btn) btn.disabled = true;
		var fd = new FormData();
		fd.append('action', action);
		fd.append('uid', uid);
		fd.append('badge_code', 'expert_reviewer');
		var xhr = new XMLHttpRequest();
		xhr.open('POST', 'badge_manager.php', true);
		xhr.onreadystatechange = function () {
			if (xhr.readyState !== 4) return;
			if (btn) btn.disabled = false;
			var res = null;
			try { res = JSON.parse(xhr.responseText); } catch (e) {}
			if (res && res.status === 'ok') {
				j_alert('alert', res.message || 'Operazione completata.');
				setTimeout(function () { window.location.reload(); }, 600);
			} else {
				j_alert('error', (res && res.message) ? res.message : 'Errore durante l\'operazione.');
			}
		};
		xhr.send(fd);
	}

	document.addEventListener('DOMContentLoaded', function () {
		var okBtn = document.getElementById('okbutton');
		var noBtn = document.getElementById('nobutton');
		if (okBtn) {
			okBtn.addEventListener('click', function (ev) {
				ev.preventDefault();
				var fn = pendingBadgeAction;
				closeConfirmModal();
				if (typeof fn === 'function') fn();
			});
		}
		if (noBtn) {
			noBtn.addEventListener('click', function (ev) {
				ev.preventDefault();
				pendingBadgeAction = null;
			});
		}
	});

	window.toggleExpertBadge = function (uid, action, btn) {
		var msg = action === 'award'
			? 'Assegnare il badge speciale <strong>"Recensore esperto"</strong> a questo studente?'
			: 'Revocare il badge <strong>"Recensore esperto"</strong> a questo studente?';
		pendingBadgeAction = function () {
			executeExpertBadge(uid, action, btn);
		};
		j_alert('confirm', msg);
	};
})();
</script>
</body>
</html>
