<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Import massivo studenti — Utility</title>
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
		.isu_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 18px 20px;
			margin-bottom: 18px;
		}
		.isu_card h2 {
			margin: 0 0 10px 0;
			font-size: 16px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.isu_result_box {
			padding: 14px 16px;
			border-radius: 10px;
			margin-bottom: 16px;
			font-size: 13px;
		}
		.isu_result_box.is_ok {
			background: #e8f5e9;
			border: 1px solid #a5d6a7;
			color: #1b5e20;
		}
		.isu_result_box.is_warn {
			background: #fff8e1;
			border: 1px solid #ffe082;
			color: #6d4c00;
		}
		.isu_table {
			width: 100%;
			border-collapse: collapse;
			font-size: 12px;
			margin-top: 10px;
		}
		.isu_table th, .isu_table td {
			text-align: left;
			padding: 6px 8px;
			border-bottom: 1px solid #e0e0e0;
		}
		.isu_table th {
			background: rgba(0, 0, 0, 0.04);
			font-weight: 600;
		}
		.isu_field_row {
			display: flex;
			flex-wrap: wrap;
			gap: 14px;
			margin: 12px 0;
			align-items: flex-end;
		}
		.isu_field label {
			display: block;
			font-size: 12px;
			font-weight: 600;
			color: #546e7a;
			margin-bottom: 4px;
		}
		.isu_field input[type="file"], .isu_field select {
			padding: 8px 10px;
			border: 1px solid #cfd8dc;
			border-radius: 8px;
			font-size: 13px;
			background: #fff;
		}
		.isu_class_pills {
			display: flex;
			flex-wrap: wrap;
			gap: 6px;
			margin-top: 8px;
		}
		.isu_class_pill {
			display: inline-block;
			padding: 2px 8px;
			border-radius: 999px;
			background: #eceff1;
			color: #37474f;
			font-size: 12px;
			font-weight: 600;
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
					<div class="admin_breadcrumb">
						<a href="utilities.php">Utility</a>
						<i class="material-icons" aria-hidden="true">chevron_right</i>
						<span>Import massivo studenti</span>
					</div>
					<h1>Importa studenti da CSV</h1>
					<p>Carica un elenco di studenti associandoli automaticamente alla classe. <strong>Email</strong> e <strong>Classe</strong> obbligatorie; <strong>Nome</strong> e <strong>Cognome</strong> facoltativi.</p>
				</div>
				<a href="insert_users.php?export=template" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">download</i>
					<span>Scarica modello CSV</span>
				</a>
			</div>

			<?php if ($importResult !== null):
				$hasErrors = !empty($importResult['errors']);
			?>
				<div class="isu_result_box <?php echo $hasErrors ? 'is_warn' : 'is_ok'; ?>">
					<strong>
						<?php echo $importResult['dry_run'] ? 'Simulazione import completata' : 'Importazione completata'; ?>:
					</strong>
					<?php echo (int) $importResult['imported']; ?> <?php echo $importResult['dry_run'] ? 'studenti pronti per l\'import' : 'studenti inseriti'; ?>,
					<?php echo (int) $importResult['skipped']; ?> saltati
					(su <?php echo (int) $importResult['total_rows']; ?> righe lette).

					<?php if (!empty($importResult['credentials_log'])): ?>
						<div style="margin-top: 8px;">
							<a href="../upload/<?php echo htmlspecialchars($importResult['credentials_log'], ENT_QUOTES, 'UTF-8'); ?>" class="admin_btn_soft" download>
								<i class="material-icons" aria-hidden="true">download</i>
								<span>Scarica log credenziali</span>
							</a>
						</div>
					<?php endif; ?>

					<?php if ($hasErrors): ?>
						<ul style="margin: 8px 0 0 0; padding-left: 18px;">
							<?php foreach ($importResult['errors'] as $err): ?>
								<li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if (!empty($importResult['preview'])): ?>
						<table class="isu_table">
							<thead>
								<tr>
									<th>Riga</th>
									<th>Email</th>
									<th>Classe</th>
									<th>Nome</th>
									<th>Cognome</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($importResult['preview'] as $pv): ?>
								<tr>
									<td><?php echo (int) $pv['line']; ?></td>
									<td><?php echo htmlspecialchars($pv['email'], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><strong><?php echo htmlspecialchars($pv['classe'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
									<td><?php echo htmlspecialchars($pv['nome'], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars($pv['cognome'], ENT_QUOTES, 'UTF-8'); ?></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="isu_card">
				<h2><i class="material-icons" aria-hidden="true">info_outline</i> Formato richiesto</h2>
				<ul class="admin_rules_list" style="margin: 0;">
					<li>Separatore rilevato automaticamente: punto e virgola (<code>;</code>) o virgola (<code>,</code>), codifica UTF-8 (anche da Excel).</li>
					<li>Colonne obbligatorie: <code>email</code> (o <code>mail</code> / <code>username</code>) e <code>classe</code> (es. <code>1A</code>, <code>2B</code>).</li>
					<li>Colonne facoltative: <code>nome</code> (o <code>firstname</code>) e <code>cognome</code> (o <code>lastname</code>).</li>
					<li>L'ordine delle colonne è libero purché sia presente la riga di intestazione.</li>
				</ul>
				<div class="admin_csv_sample" style="margin-top: 10px;">email;classe;nome;cognome
mario.rossi@scuola.edu.it;1A;Mario;Rossi
anna.bianchi@scuola.edu.it;2B;;</div>

				<?php if (!empty($classesList)): ?>
					<div style="margin-top: 12px; font-size: 12px; color: #546e7a;">
						<strong>Classi attive disponibili:</strong>
						<div class="isu_class_pills">
							<?php foreach ($classesList as $clLabel): ?>
								<span class="isu_class_pill"><?php echo htmlspecialchars($clLabel, ENT_QUOTES, 'UTF-8'); ?></span>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<div class="isu_card">
				<h2><i class="material-icons" aria-hidden="true">group_add</i> Carica elenco studenti</h2>
				<form method="post" action="insert_users.php" enctype="multipart/form-data">
					<?php echo csrf_field(); ?>
					<input type="hidden" name="action" value="import_students_csv">

					<div class="isu_field_row">
						<div class="isu_field" style="flex: 1 1 260px;">
							<label for="csv_file">File CSV</label>
							<input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required style="width: 100%; box-sizing: border-box;">
						</div>
						<div class="isu_field">
							<label for="initial_active">Stato account creati</label>
							<select id="initial_active" name="initial_active">
								<option value="0" selected>In attesa di attivazione (default)</option>
								<option value="1">Attivi subito</option>
							</select>
						</div>
					</div>

					<div style="display: flex; flex-wrap: wrap; gap: 18px; align-items: center; margin: 12px 0;">
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
							<input type="checkbox" name="skip_duplicates" value="1" checked>
							Salta email già registrate
						</label>
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
							<input type="checkbox" name="dry_run" value="1" checked>
							Modalità simulazione (anteprima senza salvare sul DB)
						</label>
					</div>

					<div class="admin_form_actions">
						<button type="submit" class="admin_btn_primary">
							<i class="material-icons" aria-hidden="true">cloud_upload</i>
							<span>Avvia importazione</span>
						</button>
						<a href="utilities.php" class="admin_btn_ghost">Torna a Utility</a>
					</div>
				</form>
			</div>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
</body>
</html>