<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Statistiche biblioteca — Area Biblioteca</title>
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
		.stats_kpi_grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
			gap: 12px;
			margin-bottom: 20px;
		}
		.stats_kpi_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 14px 16px;
			display: flex;
			flex-direction: column;
			gap: 4px;
		}
		.stats_kpi_label {
			font-size: 12px;
			color: #607d8b;
			font-weight: 600;
			text-transform: uppercase;
			letter-spacing: 0.03em;
		}
		.stats_kpi_value {
			font-size: 26px;
			font-weight: 700;
			color: var(--main-700, #512da8);
			line-height: 1.2;
		}
		.stats_kpi_sub {
			font-size: 12px;
			color: #78909c;
		}
		.stats_section {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 18px 20px;
			margin-bottom: 18px;
		}
		.stats_section h2 {
			margin: 0 0 14px 0;
			font-size: 16px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.stats_grid_2 {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
			gap: 18px;
			margin-bottom: 18px;
		}
		.stats_grid_2 .stats_section {
			margin-bottom: 0;
		}
		.stats_chart_wrap {
			display: flex;
			align-items: flex-end;
			gap: 8px;
			height: 190px;
			padding: 12px 4px 0 4px;
			border-bottom: 1px solid #cfd8dc;
			overflow-x: auto;
		}
		.stats_month_col {
			flex: 1 1 0;
			min-width: 34px;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: flex-end;
			height: 100%;
		}
		.stats_month_bars {
			display: flex;
			align-items: flex-end;
			gap: 3px;
			height: 140px;
			width: 100%;
			justify-content: center;
		}
		.stats_bar_v {
			width: 11px;
			border-radius: 4px 4px 0 0;
			min-height: 2px;
			transition: opacity 0.15s ease;
		}
		.stats_bar_v--started { background: var(--main-700, #5e35b1); }
		.stats_bar_v--returned { background: #26a69a; }
		.stats_month_count {
			font-size: 10px;
			color: #546e7a;
			margin-bottom: 3px;
		}
		.stats_month_label {
			font-size: 11px;
			color: #607d8b;
			margin-top: 6px;
			white-space: nowrap;
		}
		.stats_legend {
			display: flex;
			gap: 16px;
			margin-top: 10px;
			font-size: 12px;
			color: #546e7a;
		}
		.stats_legend_dot {
			display: inline-block;
			width: 10px;
			height: 10px;
			border-radius: 3px;
			margin-right: 5px;
			vertical-align: middle;
		}
		.stats_bar_list {
			display: flex;
			flex-direction: column;
			gap: 10px;
		}
		.stats_bar_row {
			display: flex;
			flex-direction: column;
			gap: 4px;
		}
		.stats_bar_row_top {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 8px;
			font-size: 13px;
			color: #263238;
		}
		.stats_bar_row_label {
			min-width: 0;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
		}
		.stats_bar_row_val {
			font-weight: 700;
			color: var(--main-700, #512da8);
			white-space: nowrap;
		}
		.stats_track {
			width: 100%;
			height: 8px;
			background: #eceff1;
			border-radius: 999px;
			overflow: hidden;
		}
		.stats_fill {
			height: 100%;
			border-radius: 999px;
			background: var(--main-700, #5e35b1);
		}
		.stats_tag_dot {
			display: inline-block;
			width: 9px;
			height: 9px;
			border-radius: 50%;
			margin-right: 6px;
			vertical-align: middle;
		}
		.stats_empty_msg {
			font-size: 13px;
			color: #78909c;
			margin: 4px 0;
		}
		.stats_never_list {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
			gap: 8px 16px;
			margin: 0;
			padding: 0;
			list-style: none;
		}
		.stats_never_list li {
			font-size: 13px;
			padding: 6px 10px;
			background: #f8f9fa;
			border-radius: 8px;
			border: 1px solid #eceff1;
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 8px;
		}
		.stats_never_list a {
			color: #263238;
			text-decoration: none;
			font-weight: 500;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
		}
		.stats_never_list a:hover {
			text-decoration: underline;
			color: var(--main-700, #512da8);
		}
		@media print {
			#right_col, .admin_filter_bar, .stats_print_btn, header, footer { display: none !important; }
			#main, #left_col { width: 100% !important; max-width: 100% !important; }
			.stats_section, .stats_kpi_card { break-inside: avoid; }
		}
	</style>
</head>
<body class="admin_dash_body">
<?php
$periodLabels = [
	1 => 'Ultimo mese',
	3 => 'Ultimi 3 mesi',
	6 => 'Ultimi 6 mesi',
	12 => 'Ultimo anno',
	0 => 'Tutto lo storico',
];
$maxTrend = 1;
foreach ($monthlyTrend as $pt) {
	$maxTrend = max($maxTrend, (int) $pt['started'], (int) $pt['returned']);
}
$maxBook = !empty($topBooks) ? max(1, (int) $topBooks[0]['loans_count']) : 1;
$maxCat = !empty($topCategories) ? max(1, (int) $topCategories[0]['loans_count']) : 1;
$maxTag = !empty($topTags) ? max(1, (int) $topTags[0]['loans_count']) : 1;
$maxClass = !empty($topClasses) ? max(1, (int) $topClasses[0]['loans_count']) : 1;
?>
<div id="page" class="page admin_dash_page">
	<?php include_once "../share/header.php" ?>
	<div id="main" class="admin_dash_main">
		<div id="left_space"></div>
		<div id="left_col">
			<div class="admin_page_header">
				<div class="admin_page_header_text">
					<h1>Statistiche biblioteca</h1>
					<p>
						Andamento dei prestiti, volumi più richiesti, categorie/tag più letti e classi più attive — <?php echo htmlspecialchars($periodLabels[$period] ?? '', ENT_QUOTES, 'UTF-8'); ?>.
					</p>
				</div>
				<button type="button" class="admin_btn_ghost stats_print_btn" onclick="window.print()">
					<i class="material-icons" aria-hidden="true">print</i>
					<span>Stampa report</span>
				</button>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Periodo statistiche">
					<?php foreach ($periodLabels as $pVal => $pLabel): ?>
						<a href="stats.php?period=<?php echo $pVal; ?>" class="admin_filter_pill<?php echo $period === $pVal ? ' is_active' : ''; ?>">
							<span><?php echo htmlspecialchars($pLabel, ENT_QUOTES, 'UTF-8'); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="stats_kpi_grid">
				<div class="stats_kpi_card">
					<span class="stats_kpi_label">Prestiti nel periodo</span>
					<span class="stats_kpi_value"><?php echo (int) $summary['period_loans']; ?></span>
					<span class="stats_kpi_sub"><?php echo (int) $summary['returned_loans']; ?> restituiti</span>
				</div>
				<div class="stats_kpi_card">
					<span class="stats_kpi_label">Prestiti attivi ora</span>
					<span class="stats_kpi_value"><?php echo (int) $summary['active_loans']; ?></span>
					<span class="stats_kpi_sub"><?php echo (int) $summary['overdue_loans']; ?> in ritardo</span>
				</div>
				<div class="stats_kpi_card">
					<span class="stats_kpi_label">Lettori unici</span>
					<span class="stats_kpi_value"><?php echo (int) $summary['unique_readers']; ?></span>
					<span class="stats_kpi_sub">Studenti nel periodo</span>
				</div>
				<div class="stats_kpi_card">
					<span class="stats_kpi_label">Durata media</span>
					<span class="stats_kpi_value"><?php echo $summary['avg_loan_days'] !== null ? number_format((float) $summary['avg_loan_days'], 1, ',', '') . ' gg' : '—'; ?></span>
					<span class="stats_kpi_sub">Prestiti conclusi</span>
				</div>
				<div class="stats_kpi_card">
					<span class="stats_kpi_label">Patrimonio librario</span>
					<span class="stats_kpi_value"><?php echo (int) $summary['total_books']; ?></span>
					<span class="stats_kpi_sub"><?php echo (int) $summary['total_works']; ?> opere · <?php echo (int) $summary['never_loaned']; ?> mai prestati</span>
				</div>
			</div>

			<div class="stats_section">
				<h2><i class="material-icons" aria-hidden="true">show_chart</i> Andamento mensile prestiti</h2>
				<div class="stats_chart_wrap">
					<?php foreach ($monthlyTrend as $pt):
						$hStarted = (int) round(((int) $pt['started'] / $maxTrend) * 130);
						$hReturned = (int) round(((int) $pt['returned'] / $maxTrend) * 130);
					?>
					<div class="stats_month_col" title="<?php echo htmlspecialchars($pt['label'] . ': ' . $pt['started'] . ' avviati, ' . $pt['returned'] . ' restituiti', ENT_QUOTES, 'UTF-8'); ?>">
						<div class="stats_month_count"><?php echo (int) $pt['started']; ?></div>
						<div class="stats_month_bars">
							<div class="stats_bar_v stats_bar_v--started" style="height: <?php echo max(2, $hStarted); ?>px;"></div>
							<div class="stats_bar_v stats_bar_v--returned" style="height: <?php echo max(2, $hReturned); ?>px;"></div>
						</div>
						<div class="stats_month_label"><?php echo htmlspecialchars($pt['label'], ENT_QUOTES, 'UTF-8'); ?></div>
					</div>
					<?php endforeach; ?>
				</div>
				<div class="stats_legend">
					<span><span class="stats_legend_dot" style="background: var(--main-700, #5e35b1);"></span>Prestiti / prenotazioni</span>
					<span><span class="stats_legend_dot" style="background: #26a69a;"></span>Restituzioni</span>
				</div>
			</div>

			<div class="stats_grid_2">
				<div class="stats_section">
					<h2><i class="material-icons" aria-hidden="true">menu_book</i> Libri più prestati</h2>
					<?php if (empty($topBooks)): ?>
						<p class="stats_empty_msg">Nessun dato nel periodo selezionato.</p>
					<?php else: ?>
						<div class="stats_bar_list">
							<?php foreach ($topBooks as $b):
								$pct = round(((int) $b['loans_count'] / $maxBook) * 100);
							?>
							<div class="stats_bar_row">
								<div class="stats_bar_row_top">
									<span class="stats_bar_row_label">
										<a href="book.php?book_id=<?php echo (int) $b['bid']; ?>" style="color: inherit; text-decoration: none; font-weight: 500;">
											<?php echo htmlspecialchars((string) $b['title'], ENT_QUOTES, 'UTF-8'); ?>
										</a>
										<?php if (!empty($b['author'])): ?>
											<span style="color: #78909c;"> — <?php echo htmlspecialchars((string) $b['author'], ENT_QUOTES, 'UTF-8'); ?></span>
										<?php endif; ?>
									</span>
									<span class="stats_bar_row_val"><?php echo (int) $b['loans_count']; ?></span>
								</div>
								<div class="stats_track"><div class="stats_fill" style="width: <?php echo $pct; ?>%;"></div></div>
							</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="stats_section">
					<h2><i class="material-icons" aria-hidden="true">group</i> Classi più attive</h2>
					<?php if (empty($topClasses)): ?>
						<p class="stats_empty_msg">Nessun dato nel periodo selezionato.</p>
					<?php else: ?>
						<div class="stats_bar_list">
							<?php foreach ($topClasses as $cl):
								$pct = round(((int) $cl['loans_count'] / $maxClass) * 100);
							?>
							<div class="stats_bar_row">
								<div class="stats_bar_row_top">
									<span class="stats_bar_row_label">
										<strong><?php echo htmlspecialchars((string) $cl['class_label'], ENT_QUOTES, 'UTF-8'); ?></strong>
										<span style="color: #78909c;"> · <?php echo (int) $cl['readers_count']; ?> lettori</span>
										<?php if (empty($cl['active'])): ?>
											<span style="font-size: 11px; color: #90a4ae;">(archiviata)</span>
										<?php endif; ?>
									</span>
									<span class="stats_bar_row_val"><?php echo (int) $cl['loans_count']; ?></span>
								</div>
								<div class="stats_track"><div class="stats_fill" style="width: <?php echo $pct; ?>%; background: #26a69a;"></div></div>
							</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<div class="stats_grid_2">
				<div class="stats_section">
					<h2><i class="material-icons" aria-hidden="true">category</i> Categorie più richieste</h2>
					<?php if (empty($topCategories)): ?>
						<p class="stats_empty_msg">Nessun dato nel periodo selezionato.</p>
					<?php else: ?>
						<div class="stats_bar_list">
							<?php foreach ($topCategories as $cat):
								$pct = round(((int) $cat['loans_count'] / $maxCat) * 100);
							?>
							<div class="stats_bar_row">
								<div class="stats_bar_row_top">
									<span class="stats_bar_row_label"><?php echo htmlspecialchars((string) $cat['category'], ENT_QUOTES, 'UTF-8'); ?></span>
									<span class="stats_bar_row_val"><?php echo (int) $cat['loans_count']; ?></span>
								</div>
								<div class="stats_track"><div class="stats_fill" style="width: <?php echo $pct; ?>%; background: #1e88e5;"></div></div>
							</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="stats_section">
					<h2><i class="material-icons" aria-hidden="true">label</i> Tag più letti</h2>
					<?php if (empty($topTags)): ?>
						<p class="stats_empty_msg">Nessun dato nel periodo selezionato.</p>
					<?php else: ?>
						<div class="stats_bar_list">
							<?php foreach ($topTags as $tg):
								$pct = round(((int) $tg['loans_count'] / $maxTag) * 100);
								$tColor = !empty($tg['color']) ? (string) $tg['color'] : '#5e35b1';
							?>
							<div class="stats_bar_row">
								<div class="stats_bar_row_top">
									<span class="stats_bar_row_label">
										<span class="stats_tag_dot" style="background: <?php echo htmlspecialchars($tColor, ENT_QUOTES, 'UTF-8'); ?>;"></span>
										<?php echo htmlspecialchars((string) $tg['name'], ENT_QUOTES, 'UTF-8'); ?>
									</span>
									<span class="stats_bar_row_val"><?php echo (int) $tg['loans_count']; ?></span>
								</div>
								<div class="stats_track"><div class="stats_fill" style="width: <?php echo $pct; ?>%; background: <?php echo htmlspecialchars($tColor, ENT_QUOTES, 'UTF-8'); ?>;"></div></div>
							</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<div class="stats_section">
				<h2><i class="material-icons" aria-hidden="true">inventory_2</i> Volumi mai prestati (primi 15)</h2>
				<?php if (empty($neverLoaned)): ?>
					<p class="stats_empty_msg">Tutti i volumi a catalogo risultano essere stati prestati almeno una volta!</p>
				<?php else: ?>
					<ul class="stats_never_list">
						<?php foreach ($neverLoaned as $nb): ?>
							<li>
								<a href="book.php?book_id=<?php echo (int) $nb['bid']; ?>">
									<?php echo htmlspecialchars((string) $nb['title'], ENT_QUOTES, 'UTF-8'); ?>
								</a>
								<span style="font-size: 11px; color: #78909c; white-space: nowrap;">
									<?php echo htmlspecialchars((string) ($nb['inventory'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
</body>
</html>
