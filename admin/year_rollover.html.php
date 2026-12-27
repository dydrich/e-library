<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Passaggio anno scolastico — Amministrazione</title>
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
		.ro_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 18px 20px;
			margin-bottom: 18px;
		}
		.ro_card h2 {
			margin: 0 0 12px 0;
			font-size: 16px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.ro_row_flex {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 14px;
			margin-top: 10px;
		}
		.ro_input, .ro_select {
			padding: 8px 10px;
			border: 1px solid #cfd8dc;
			border-radius: 8px;
			font-size: 14px;
			background: #fff;
		}
		.ro_warn_box {
			background: #fff8e1;
			border: 1px solid #ffe082;
			border-radius: 12px;
			padding: 14px 16px;
			margin-bottom: 18px;
			font-size: 13px;
			color: #6d4c00;
		}
		.ro_warn_box strong {
			display: inline-flex;
			align-items: center;
			gap: 6px;
		}
		.ro_table {
			width: 100%;
			border-collapse: collapse;
			font-size: 14px;
		}
		.ro_table th, .ro_table td {
			text-align: left;
			padding: 10px 12px;
			border-bottom: 1px solid #eceff1;
		}
		.ro_table th {
			font-size: 12px;
			text-transform: uppercase;
			letter-spacing: 0.03em;
			color: #607d8b;
			background: #f8f9fa;
		}
		.ro_badge_loans {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 2px 8px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			background: #ffebee;
			color: #c62828;
		}
		.ro_badge_ok {
			display: inline-flex;
			align-items: center;
			padding: 2px 8px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			background: #e8f5e9;
			color: #2e7d32;
		}
		.ro_actions_bar {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
			margin-top: 14px;
		}
		.ro_open_list {
			margin: 8px 0 0 0;
			padding-left: 18px;
			font-size: 12px;
			color: #5d4037;
			max-height: 180px;
			overflow-y: auto;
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
					<h1>Passaggio anno scolastico</h1>
					<p>
						Avanza automaticamente le classi di grado (es. 1A → 2A), archivia le classi finali e imposta il nuovo anno scolastico corrente in un'unica transazione sicura.
					</p>
				</div>
				<a href="years.php" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">calendar_today</i>
					<span>Anni scolastici</span>
				</a>
			</div>

			<?php if ($openLoansTotal > 0): ?>
			<div class="ro_warn_box">
				<strong>
					<i class="material-icons" aria-hidden="true" style="font-size: 18px;">warning</i>
					Attenzione: ci sono <?php echo (int) $openLoansTotal; ?> prestiti o prenotazioni ancora aperte nelle classi attive.
				</strong>
				<p style="margin: 6px 0 4px 0;">
					Verifica le restituzioni prima di archiviare le classi in uscita. Per impostazione predefinita la procedura blocca l'archiviazione se una classe ha libri ancora non restituiti.
				</p>
				<?php if (!empty($openLoansDetail)): ?>
				<details style="margin-top: 6px;">
					<summary style="cursor: pointer; font-weight: 600;">Mostra elenco volumi ancora aperti (primi <?php echo count($openLoansDetail); ?>)</summary>
					<ul class="ro_open_list">
						<?php foreach ($openLoansDetail as $ol): ?>
							<li>
								<strong><?php echo htmlspecialchars((string) $ol['class_label'], ENT_QUOTES, 'UTF-8'); ?></strong> —
								<?php echo htmlspecialchars(trim((string) $ol['firstname'] . ' ' . (string) $ol['lastname']), ENT_QUOTES, 'UTF-8'); ?>:
								<em><?php echo htmlspecialchars((string) $ol['title'], ENT_QUOTES, 'UTF-8'); ?></em>
								(<?php echo $ol['status'] === 'reserved' ? 'prenotato' : 'in prestito'; ?>)
							</li>
						<?php endforeach; ?>
					</ul>
				</details>
				<?php endif; ?>
			</div>
			<?php endif; ?>

			<form id="rollover_form">
				<div class="ro_card">
					<h2><i class="material-icons" aria-hidden="true">calendar_today</i> 1. Anno scolastico</h2>
					<div style="font-size: 13px; color: #546e7a;">
						Anno corrente attuale:
						<strong><?php echo htmlspecialchars($currentYear ? (string) $currentYear['year'] : 'Non impostato', ENT_QUOTES, 'UTF-8'); ?></strong>
					</div>
					<div class="ro_row_flex">
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 14px; cursor: pointer;">
							<input type="checkbox" id="switch_year" name="switch_year" value="1" checked>
							Aggiorna anno scolastico corrente
						</label>
					</div>
					<div id="target_year_opts" class="ro_row_flex">
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px;">
							<input type="radio" name="target_year_mode" value="new" checked>
							Crea e attiva nuovo anno:
							<input type="text" class="ro_input" name="new_year_label" id="new_year_label" value="<?php echo htmlspecialchars($suggestedYear, ENT_QUOTES, 'UTF-8'); ?>" placeholder="es. 2026-2027" style="width: 140px;">
						</label>
						<?php if (!empty($years)): ?>
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px;">
							<input type="radio" name="target_year_mode" value="existing">
							Oppure attiva esistente:
							<select name="target_year_id" class="ro_select">
								<?php foreach ($years as $y): ?>
									<option value="<?php echo (int) $y['_id']; ?>">
										<?php echo htmlspecialchars((string) $y['year'], ENT_QUOTES, 'UTF-8'); ?>
										<?php echo !empty($y['current_year']) ? ' (corrente)' : ''; ?>
									</option>
								<?php endforeach; ?>
							</select>
						</label>
						<?php endif; ?>
					</div>
				</div>

				<div class="ro_card">
					<h2><i class="material-icons" aria-hidden="true">school</i> 2. Azioni sulle classi attive</h2>
					<div class="ro_row_flex" style="margin-bottom: 12px;">
						<label style="font-size: 13px; color: #546e7a;">
							Grado finale da archiviare automaticamente:
							<select id="max_grade_preset" class="ro_select" style="margin-left: 6px;">
								<option value="3"<?php echo $maxGrade === 3 ? ' selected' : ''; ?>>3ª (Secondaria I grado)</option>
								<option value="5"<?php echo $maxGrade === 5 ? ' selected' : ''; ?>>5ª (Primaria / Secondaria II grado)</option>
								<option value="<?php echo (int) $maxGrade; ?>"<?php echo !in_array($maxGrade, [3, 5], true) ? ' selected' : ''; ?>>Grado massimo rilevato (<?php echo (int) $maxGrade; ?>ª)</option>
							</select>
						</label>
						<button type="button" class="admin_btn_ghost" id="btn_apply_preset" style="padding: 6px 12px;">
							Applica suggerimento
						</button>
					</div>

					<?php if (empty($classes)): ?>
						<p style="font-size: 13px; color: #78909c;">Non ci sono classi attive da promuovere o archiviare.</p>
					<?php else: ?>
						<div style="overflow-x: auto;">
							<table class="ro_table">
								<thead>
									<tr>
										<th>Classe attuale</th>
										<th>Studenti attivi</th>
										<th>Prestiti/prenotazioni aperte</th>
										<th>Azione prevista</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($classes as $cl):
										$cid = (int) $cl['cid'];
										$grade = (int) $cl['year'];
										$sec = (string) $cl['section'];
										$open = (int) $cl['open_loans'];
										$defaultOp = ($grade >= $maxGrade) ? 'archive' : 'promote';
									?>
									<tr data-grade="<?php echo $grade; ?>">
										<td><strong><?php echo htmlspecialchars($grade . $sec, ENT_QUOTES, 'UTF-8'); ?></strong></td>
										<td><?php echo (int) $cl['active_students']; ?></td>
										<td>
											<?php if ($open > 0): ?>
												<span class="ro_badge_loans"><?php echo $open; ?> aperti</span>
											<?php else: ?>
												<span class="ro_badge_ok">Nessuno</span>
											<?php endif; ?>
										</td>
										<td>
											<select name="class_actions[<?php echo $cid; ?>]" class="ro_select ro_class_op">
												<option value="promote"<?php echo $defaultOp === 'promote' ? ' selected' : ''; ?>>
													Promuovi → <?php echo htmlspecialchars(($grade + 1) . $sec, ENT_QUOTES, 'UTF-8'); ?>
												</option>
												<option value="archive"<?php echo $defaultOp === 'archive' ? ' selected' : ''; ?>>
													Archivia classe e disattiva studenti
												</option>
												<option value="keep">Lascia invariata</option>
											</select>
										</td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<div class="ro_actions_bar">
							<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #37474f; cursor: pointer;">
								<input type="checkbox" name="block_open_loans" value="1" checked>
								Blocca la procedura se una classe da archiviare ha ancora prestiti o prenotazioni aperte
							</label>
							<button type="submit" class="admin_btn_primary" id="btn_execute_rollover">
								<i class="material-icons" aria-hidden="true">fast_forward</i>
								<span>Esegui passaggio anno</span>
							</button>
						</div>
					<?php endif; ?>
				</div>
			</form>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
<script type="application/javascript">
(function() {
	var csrfToken = <?php echo json_encode(csrf_token()); ?>;
	var switchYear = document.getElementById('switch_year');
	var targetYearOpts = document.getElementById('target_year_opts');
	var presetSelect = document.getElementById('max_grade_preset');
	var btnPreset = document.getElementById('btn_apply_preset');
	var form = document.getElementById('rollover_form');
	var btnExec = document.getElementById('btn_execute_rollover');

	if (switchYear && targetYearOpts) {
		switchYear.addEventListener('change', function() {
			targetYearOpts.style.opacity = switchYear.checked ? '1' : '0.5';
		});
	}

	if (btnPreset && presetSelect) {
		btnPreset.addEventListener('click', function() {
			var maxG = parseInt(presetSelect.value, 10) || 3;
			var rows = document.querySelectorAll('tr[data-grade]');
			rows.forEach(function(row) {
				var g = parseInt(row.getAttribute('data-grade'), 10) || 0;
				var sel = row.querySelector('.ro_class_op');
				if (sel) {
					sel.value = (g >= maxG) ? 'archive' : 'promote';
				}
			});
		});
	}

	var pendingRolloverAction = null;

	function closeConfirmModal() {
		fade('overlay', 'out', 100, 0);
		fade('confirm', 'out', 250, 0);
		pendingRolloverAction = null;
	}

	function executeRollover() {
		if (btnExec) btnExec.disabled = true;

		var fd = new FormData(form);
		fd.append('action', 'execute');
		if (!fd.has('_csrf_token')) {
			fd.append('_csrf_token', csrfToken);
		}

		var xhr = new XMLHttpRequest();
		xhr.open('POST', 'year_rollover_manager.php', true);
		xhr.onreadystatechange = function() {
			if (xhr.readyState !== 4) return;
			if (btnExec) btnExec.disabled = false;
			var res = null;
			try {
				res = JSON.parse(xhr.responseText);
			} catch (err) {
				j_alert('error', 'Risposta non valida dal server.');
				return;
			}
			if (!res || res.status !== 'ok') {
				j_alert('error', (res && res.message) ? res.message : 'Errore durante il passaggio anno.');
				return;
			}
			j_alert('alert', res.message || 'Passaggio anno completato.');
			setTimeout(function() {
				window.location.reload();
			}, 1200);
		};
		xhr.send(fd);
	}

	var okBtn = document.getElementById('okbutton');
	var noBtn = document.getElementById('nobutton');
	if (okBtn) {
		okBtn.addEventListener('click', function(ev) {
			ev.preventDefault();
			var fn = pendingRolloverAction;
			closeConfirmModal();
			if (typeof fn === 'function') fn();
		});
	}
	if (noBtn) {
		noBtn.addEventListener('click', function(ev) {
			ev.preventDefault();
			pendingRolloverAction = null;
		});
	}

	if (form) {
		form.addEventListener('submit', function(e) {
			e.preventDefault();
			var ops = document.querySelectorAll('.ro_class_op');
			var nProm = 0, nArch = 0, nKeep = 0;
			ops.forEach(function(sel) {
				if (sel.value === 'promote') nProm++;
				else if (sel.value === 'archive') nArch++;
				else nKeep++;
			});
			var msg = 'Confermi il passaggio anno scolastico?<br/>'
				+ '• Classi da promuovere: <strong>' + nProm + '</strong><br/>'
				+ '• Classi da archiviare (studenti disattivati): <strong>' + nArch + '</strong><br/>'
				+ '• Classi invariate: <strong>' + nKeep + '</strong>';
			pendingRolloverAction = executeRollover;
			j_alert('confirm', msg);
		});
	}
})();
</script>
</body>
</html>
