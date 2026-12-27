<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Backup database — Utility</title>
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
		.bk_kpi_row {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
			gap: 12px;
			margin-bottom: 18px;
		}
		.bk_kpi {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 14px 16px;
		}
		.bk_kpi_label { font-size: 12px; color: #607d8b; text-transform: uppercase; font-weight: 600; }
		.bk_kpi_val { font-size: 22px; font-weight: 700; color: var(--main-700, #1565c0); margin-top: 4px; }
		.bk_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 18px 20px;
			margin-bottom: 18px;
		}
		.bk_card h2 {
			margin: 0 0 12px 0;
			font-size: 16px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.bk_opts { display: flex; flex-wrap: wrap; gap: 18px; margin: 10px 0 16px 0; }
		.bk_opts label { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #37474f; cursor: pointer; }
		.bk_table { width: 100%; border-collapse: collapse; font-size: 13px; }
		.bk_table th, .bk_table td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #eceff1; }
		.bk_table th { font-size: 11px; text-transform: uppercase; color: #607d8b; background: #f8f9fa; }
		.bk_note {
			padding: 12px 14px;
			border-radius: 10px;
			background: #f8f9fa;
			border: 1px solid #e0e0e0;
			font-size: 12px;
			color: #455a64;
			line-height: 1.5;
		}
	</style>
</head>
<body class="admin_dash_body">
<?php
$formatBytes = function (int $bytes): string {
	if ($bytes >= 1048576) {
		return number_format($bytes / 1048576, 2, ',', '') . ' MB';
	}
	return number_format(max(1, $bytes) / 1024, 1, ',', '') . ' KB';
};
?>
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
						<span>Backup database</span>
					</div>
					<h1>Backup completo del database</h1>
					<p>Genera e scarica un dump SQL (o <code>.sql.gz</code>) di tutte o parte delle tabelle senza bisogno di accesso SSH o <code>mysqldump</code>.</p>
				</div>
				<a href="utilities.php" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">arrow_back</i>
					<span>Torna a Utility</span>
				</a>
			</div>

			<?php if ($errorMessage !== ''): ?>
				<div style="padding: 10px 14px; border-radius: 8px; background: #ffebee; border: 1px solid #ef9a9a; color: #b71c1c; margin-bottom: 14px; font-size: 13px;">
					<?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
				</div>
			<?php endif; ?>

			<div class="bk_kpi_row">
				<div class="bk_kpi">
					<div class="bk_kpi_label">Database</div>
					<div class="bk_kpi_val" style="font-size: 18px; word-break: break-all;"><?php echo htmlspecialchars($dbName !== '' ? $dbName : 'N/D', ENT_QUOTES, 'UTF-8'); ?></div>
				</div>
				<div class="bk_kpi">
					<div class="bk_kpi_label">Tabelle</div>
					<div class="bk_kpi_val"><?php echo count($tables); ?></div>
				</div>
				<div class="bk_kpi">
					<div class="bk_kpi_label">Righe stimate</div>
					<div class="bk_kpi_val"><?php echo number_format($totalRows, 0, ',', '.'); ?></div>
				</div>
				<div class="bk_kpi">
					<div class="bk_kpi_label">Dimensione stimata</div>
					<div class="bk_kpi_val"><?php echo $formatBytes($totalBytes); ?></div>
				</div>
			</div>

			<form method="post" action="backup.php">
				<?php echo csrf_field(); ?>
				<input type="hidden" name="action" value="download_sql">

				<div class="bk_card">
					<h2><i class="material-icons" aria-hidden="true">settings_backup_restore</i> Opzioni di esportazione</h2>
					<div class="bk_opts">
						<label>
							<input type="checkbox" name="include_drop" value="1" checked>
							Includi <code>DROP TABLE IF EXISTS</code>
						</label>
						<label>
							<input type="checkbox" name="schema_only" value="1">
							Solo struttura (senza dati)
						</label>
						<?php if ($gzipAvailable): ?>
							<label>
								<input type="checkbox" name="use_gzip" value="1" checked>
								Comprimi in <code>.sql.gz</code> (Gzip)
							</label>
						<?php endif; ?>
					</div>

					<button type="submit" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">download</i>
						<span>Scarica backup database</span>
					</button>
				</div>

				<div class="bk_card">
					<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
						<h2 style="margin: 0;"><i class="material-icons" aria-hidden="true">table_chart</i> Tabelle incluse</h2>
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
							<input type="checkbox" id="bk_select_all" checked>
							Seleziona / deseleziona tutte
						</label>
					</div>

					<div style="overflow-x: auto;">
						<table class="bk_table">
							<thead>
								<tr>
									<th style="width: 36px;"></th>
									<th>Tabella</th>
									<th>Engine</th>
									<th>Righe (stima)</th>
									<th>Dimensione</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($tables as $t): ?>
								<tr>
									<td>
										<input type="checkbox" class="js-bk-table" name="tables[]" value="<?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?>" checked>
									</td>
									<td><code><?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?></code></td>
									<td><?php echo htmlspecialchars($t['engine'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo number_format((int) $t['rows'], 0, ',', '.'); ?></td>
									<td><?php echo $formatBytes((int) $t['size']); ?></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</form>

			<div class="bk_note">
				<strong>Come ripristinare un backup:</strong> importa il file scaricato tramite <strong>phpMyAdmin</strong> oppure da riga di comando con
				<code>mysql -u UTENTE -p NOMEDB &lt; backup_elibrary.sql</code>
				(per file <code>.sql.gz</code>: <code>gunzip -c backup_elibrary.sql.gz | mysql -u UTENTE -p NOMEDB</code>).
			</div>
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
	var selectAll = document.getElementById('bk_select_all');
	if (!selectAll) return;
	selectAll.addEventListener('change', function () {
		var boxes = document.querySelectorAll('.js-bk-table');
		for (var i = 0; i < boxes.length; i++) {
			boxes[i].checked = selectAll.checked;
		}
	});
})();
</script>
</body>
</html>
