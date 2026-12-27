<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Prestiti e ritardi classe — Area Docente</title>
	<link rel="stylesheet" href="../css/general.css">
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('teacher') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=15" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js?v=2"></script>
	<style>
		.tc_toolbar {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 12px;
			margin-bottom: 18px;
		}
		.tc_class_select {
			padding: 8px 12px;
			border-radius: 8px;
			border: 1px solid #cfd8dc;
			background: #fff;
			color: #263238;
			font-size: 0.95rem;
			min-width: 150px;
		}
		.tc_table_wrap {
			background: #fff;
			border: 1px solid #e0e7ec;
			border-radius: 12px;
			overflow-x: auto;
			box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
		}
		.tc_table {
			width: 100%;
			border-collapse: collapse;
			font-size: 0.92rem;
		}
		.tc_table th,
		.tc_table td {
			padding: 12px 14px;
			border-bottom: 1px solid #edf2f5;
			text-align: left;
			vertical-align: top;
		}
		.tc_table th {
			background: #f5fafb;
			color: #006064;
			font-weight: 600;
			font-size: 0.82rem;
			text-transform: uppercase;
			letter-spacing: 0.03em;
			white-space: nowrap;
		}
		.tc_table tr:last-child td {
			border-bottom: none;
		}
		.tc_table tr.is_overdue_row {
			background: #fff8f8;
		}
		.tc_student_name {
			font-weight: 600;
			color: #263238;
		}
		.tc_student_email {
			font-size: 0.8rem;
			color: #607d8b;
			margin-top: 2px;
		}
		.tc_loan_item {
			display: flex;
			flex-direction: column;
			gap: 2px;
			padding: 6px 0;
			border-bottom: 1px dashed #e0e7ec;
		}
		.tc_loan_item:last-child {
			border-bottom: none;
			padding-bottom: 0;
		}
		.tc_loan_item:first-child {
			padding-top: 0;
		}
		.tc_loan_title {
			font-weight: 500;
			color: #263238;
		}
		.tc_loan_meta {
			font-size: 0.8rem;
			color: #546e7a;
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 8px;
		}
		.tc_pill {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 2px 8px;
			border-radius: 999px;
			font-size: 0.75rem;
			font-weight: 600;
			white-space: nowrap;
		}
		.tc_pill_overdue {
			background: #ffebee;
			color: #c62828;
		}
		.tc_pill_active {
			background: #e0f7fa;
			color: #006064;
		}
		.tc_pill_reserved {
			background: #fff3e0;
			color: #e65100;
		}
		.tc_pill_none {
			background: #f1f5f9;
			color: #64748b;
		}
		@media print {
			#right_col, #right_space, #left_space, #header, footer, .tc_no_print {
				display: none !important;
			}
			#main, #left_col {
				width: 100% !important;
				max-width: none !important;
				margin: 0 !important;
				padding: 0 !important;
			}
			.tc_table_wrap {
				box-shadow: none;
				border: 1px solid #ccc;
			}
		}
	</style>
</head>
<body class="admin_dash_body">
<div id="page" class="page admin_dash_page">
	<?php include_once "../share/header.php" ?>
	<div id="main" class="admin_dash_main">
		<div id="left_space"></div>
		<div id="left_col" class="admin_dash_left">
			<div class="admin_page_header">
				<div class="admin_page_header_text">
					<h1>Prestiti e ritardi<?php echo $selectedClass ? ' · Classe ' . htmlspecialchars($selectedClass['code'], ENT_QUOTES, 'UTF-8') : ''; ?></h1>
					<p>Vista sintetica in sola lettura dei prestiti attivi, prenotazioni e ritardi degli studenti della classe selezionata.</p>
				</div>
				<div class="admin_header_actions tc_no_print">
					<?php if ($selectedClass): ?>
						<button type="button" class="admin_btn_ghost" onclick="window.print();">
							<i class="material-icons" aria-hidden="true">print</i>
							<span>Stampa</span>
						</button>
					<?php endif; ?>
				</div>
			</div>

			<?php if (empty($classes)): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">class</i>
					<h3>Nessuna classe attiva</h3>
					<p>Non risultano classi attive nell'anno scolastico corrente.</p>
				</div>
			<?php else: ?>
				<div class="tc_toolbar tc_no_print">
					<form method="get" action="class_loans.php" style="display:flex; align-items:center; gap:8px;">
						<label for="cid_select" style="font-weight:600; color:#37474f; font-size:0.9rem;">Classe:</label>
						<select id="cid_select" name="cid" class="tc_class_select" onchange="this.form.submit();">
							<?php foreach ($classes as $c): ?>
								<option value="<?php echo (int) $c['cid']; ?>"<?php echo ((int) $c['cid'] === $selectedCid) ? ' selected' : ''; ?>>
									<?php echo htmlspecialchars($c['code'], ENT_QUOTES, 'UTF-8'); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<?php if ($filter !== 'all'): ?>
							<input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter, ENT_QUOTES, 'UTF-8'); ?>">
						<?php endif; ?>
					</form>

					<div class="admin_filter_pills" role="tablist" aria-label="Filtra studenti">
						<a href="class_loans.php?cid=<?php echo (int) $selectedCid; ?>&amp;filter=all" class="admin_filter_pill<?php echo $filter === 'all' ? ' is_active' : ''; ?>">
							<span>Tutti</span>
							<span class="admin_pill_count"><?php echo (int) $summary['total_students']; ?></span>
						</a>
						<a href="class_loans.php?cid=<?php echo (int) $selectedCid; ?>&amp;filter=open" class="admin_filter_pill<?php echo $filter === 'open' ? ' is_active' : ''; ?>">
							<span>Con prestiti</span>
							<span class="admin_pill_count"><?php echo (int) $summary['students_with_loans']; ?></span>
						</a>
						<a href="class_loans.php?cid=<?php echo (int) $selectedCid; ?>&amp;filter=overdue" class="admin_filter_pill<?php echo $filter === 'overdue' ? ' is_active' : ''; ?>">
							<span>In ritardo</span>
							<span class="admin_pill_count"><?php echo (int) $summary['overdue_loans']; ?></span>
						</a>
					</div>

					<div class="admin_search_box" style="margin-left:auto;">
						<i class="material-icons" aria-hidden="true">search</i>
						<input type="search" id="tc_search" placeholder="Cerca studente o libro..." aria-label="Cerca studente o libro">
					</div>
				</div>

				<div class="admin_dash_kpis" style="margin-bottom: 20px;">
					<div class="admin_kpi_card" style="--kpi-color: #00838f; --kpi-bg: #e0f7fa;">
						<div class="admin_kpi_top">
							<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">groups</i></span>
							<span class="admin_kpi_label">Studenti</span>
						</div>
						<div class="admin_kpi_value"><?php echo (int) $summary['total_students']; ?></div>
						<div class="admin_kpi_meta"><?php echo (int) $summary['students_with_loans']; ?> con libri in corso</div>
					</div>

					<div class="admin_kpi_card" style="--kpi-color: #006064; --kpi-bg: #e0f7fa;">
						<div class="admin_kpi_top">
							<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">menu_book</i></span>
							<span class="admin_kpi_label">Prestiti attivi</span>
						</div>
						<div class="admin_kpi_value"><?php echo (int) $summary['active_loans']; ?></div>
						<div class="admin_kpi_meta">Attualmente in mano agli studenti</div>
					</div>

					<div class="admin_kpi_card" style="--kpi-color: #d97706; --kpi-bg: #fffbeb;">
						<div class="admin_kpi_top">
							<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">bookmark</i></span>
							<span class="admin_kpi_label">Prenotazioni</span>
						</div>
						<div class="admin_kpi_value"><?php echo (int) $summary['reserved_loans']; ?></div>
						<div class="admin_kpi_meta">In attesa di ritiro</div>
					</div>

					<div class="admin_kpi_card" style="--kpi-color: <?php echo $summary['overdue_loans'] > 0 ? '#c62828' : '#2e7d32'; ?>; --kpi-bg: <?php echo $summary['overdue_loans'] > 0 ? '#ffebee' : '#e8f5e9'; ?>;">
						<div class="admin_kpi_top">
							<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true"><?php echo $summary['overdue_loans'] > 0 ? 'warning_amber' : 'check_circle'; ?></i></span>
							<span class="admin_kpi_label">In ritardo</span>
						</div>
						<div class="admin_kpi_value"><?php echo (int) $summary['overdue_loans']; ?></div>
						<div class="admin_kpi_meta"><?php echo $summary['overdue_loans'] > 0 ? 'Da sollecitare alla restituzione' : 'Nessun ritardo nella classe'; ?></div>
					</div>
				</div>

				<?php
				$filteredStudents = array_values(array_filter($students, static function (array $st) use ($filter): bool {
					if ($filter === 'open') {
						return ((int) $st['total_open']) > 0;
					}
					if ($filter === 'overdue') {
						return ((int) $st['overdue_count']) > 0;
					}
					return true;
				}));
				?>

				<?php if (empty($filteredStudents)): ?>
					<div class="admin_empty_state">
						<i class="material-icons" aria-hidden="true">done_all</i>
						<h3>Nessuno studente da mostrare</h3>
						<p>Non ci sono studenti corrispondenti al filtro selezionato nella classe <?php echo htmlspecialchars($selectedClass['code'], ENT_QUOTES, 'UTF-8'); ?>.</p>
					</div>
				<?php else: ?>
					<div class="tc_table_wrap">
						<table class="tc_table" id="tc_table">
							<thead>
								<tr>
									<th>Studente</th>
									<th>Stato</th>
									<th>Volumi in prestito / prenotati</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($filteredStudents as $st):
									$fullName = trim((string) ($st['lastname'] ?? '') . ' ' . (string) ($st['firstname'] ?? ''));
									if ($fullName === '') {
										$fullName = (string) ($st['username'] ?? '');
									}
									$hasOverdue = ((int) $st['overdue_count']) > 0;
									$booksText = [];
									foreach ($st['open_books'] as $b) {
										$booksText[] = ($b['title'] ?? '') . ' ' . ($b['author'] ?? '') . ' ' . ($b['inventory_code'] ?? '');
									}
									$searchHay = strtolower($fullName . ' ' . ($st['username'] ?? '') . ' ' . implode(' ', $booksText));
								?>
								<tr class="tc_row<?php echo $hasOverdue ? ' is_overdue_row' : ''; ?>" data-search="<?php echo htmlspecialchars($searchHay, ENT_QUOTES, 'UTF-8'); ?>">
									<td style="min-width: 200px;">
										<div class="tc_student_name"><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></div>
										<?php if (!empty($st['username'])): ?>
											<div class="tc_student_email"><?php echo htmlspecialchars((string) $st['username'], ENT_QUOTES, 'UTF-8'); ?></div>
										<?php endif; ?>
									</td>
									<td style="min-width: 140px;">
										<?php if ($hasOverdue): ?>
											<span class="tc_pill tc_pill_overdue">
												<i class="material-icons" style="font-size:14px;" aria-hidden="true">warning_amber</i>
												<?php echo (int) $st['overdue_count']; ?> in ritardo
											</span>
										<?php elseif ((int) $st['active_count'] > 0): ?>
											<span class="tc_pill tc_pill_active">
												<?php echo (int) $st['active_count']; ?> <?php echo ((int) $st['active_count'] === 1) ? 'attivo' : 'attivi'; ?>
											</span>
										<?php elseif ((int) $st['reserved_count'] > 0): ?>
											<span class="tc_pill tc_pill_reserved">
												<?php echo (int) $st['reserved_count']; ?> <?php echo ((int) $st['reserved_count'] === 1) ? 'prenotato' : 'prenotati'; ?>
											</span>
										<?php else: ?>
											<span class="tc_pill tc_pill_none">Nessuno</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if (empty($st['open_books'])): ?>
											<span style="color:#90a4ae; font-size:0.86rem;">Nessun prestito o prenotazione in corso</span>
										<?php else: ?>
											<?php foreach ($st['open_books'] as $loan):
												$isRes = ($loan['status'] === 'reserved');
												$isOd = !empty($loan['is_overdue']);
												$dateLabel = '';
												if ($isRes && !empty($loan['expires_at'])) {
													$ts = strtotime((string) $loan['expires_at']);
													$dateLabel = 'Scade ritiro: ' . ($ts ? date('d/m/Y', $ts) : $loan['expires_at']);
												} elseif (!$isRes && !empty($loan['due_date'])) {
													$ts = strtotime((string) $loan['due_date']);
													$dateLabel = 'Scadenza: ' . ($ts ? date('d/m/Y', $ts) : $loan['due_date']);
												}
											?>
											<div class="tc_loan_item">
												<div class="tc_loan_title">
													<?php echo htmlspecialchars((string) ($loan['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
													<?php if (!empty($loan['author'])): ?>
														<span style="color:#607d8b; font-weight:400;"> — <?php echo htmlspecialchars((string) $loan['author'], ENT_QUOTES, 'UTF-8'); ?></span>
													<?php endif; ?>
												</div>
												<div class="tc_loan_meta">
													<?php if ($isOd): ?>
														<span class="tc_pill tc_pill_overdue">In ritardo di <?php echo (int) $loan['days_overdue']; ?> gg</span>
													<?php elseif ($isRes): ?>
														<span class="tc_pill tc_pill_reserved">Prenotato</span>
													<?php else: ?>
														<span class="tc_pill tc_pill_active">In prestito</span>
													<?php endif; ?>
													<?php if ($dateLabel !== ''): ?>
														<span><?php echo htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8'); ?></span>
													<?php endif; ?>
													<?php if (!empty($loan['inventory_code'])): ?>
														<span><code><?php echo htmlspecialchars((string) $loan['inventory_code'], ENT_QUOTES, 'UTF-8'); ?></code></span>
													<?php endif; ?>
												</div>
											</div>
											<?php endforeach; ?>
										<?php endif; ?>
									</td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div class="admin_empty_state" id="tc_search_empty" style="display:none; margin-top: 16px;">
						<i class="material-icons" aria-hidden="true">search_off</i>
						<h3>Nessun risultato</h3>
						<p>Nessuno studente o libro corrisponde alla ricerca inserita.</p>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<div id="right_col" class="admin_dash_right">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>
	<script>
	(function () {
		var input = document.getElementById('tc_search');
		if (!input) return;
		input.addEventListener('input', function () {
			var q = input.value.trim().toLowerCase();
			var rows = document.querySelectorAll('#tc_table .tc_row');
			var shown = 0;
			for (var i = 0; i < rows.length; i++) {
				var hay = rows[i].getAttribute('data-search') || '';
				if (q === '' || hay.indexOf(q) !== -1) {
					rows[i].style.display = '';
					shown++;
				} else {
					rows[i].style.display = 'none';
				}
			}
			var empty = document.getElementById('tc_search_empty');
			if (empty) {
				empty.style.display = (shown === 0 && rows.length > 0) ? 'block' : 'none';
			}
		});
	})();
	</script>
</div>
</body>
</html>
