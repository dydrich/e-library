<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Import / Export e Reportistica — Area Biblioteca</title>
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
		.ie_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 18px 20px;
			margin-bottom: 18px;
		}
		.ie_card h2 {
			margin: 0 0 10px 0;
			font-size: 16px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.ie_export_grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
			gap: 12px;
			margin-top: 12px;
		}
		.ie_export_item {
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			gap: 10px;
			padding: 14px;
			border: 1px solid #e0e0e0;
			border-radius: 10px;
			background: #fafafa;
		}
		.ie_export_item strong {
			font-size: 14px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 6px;
		}
		.ie_export_item p {
			margin: 0;
			font-size: 12px;
			color: #607d8b;
			line-height: 1.4;
		}
		.ie_form_grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
			gap: 12px;
			margin: 12px 0;
		}
		.ie_field label {
			display: block;
			font-size: 12px;
			font-weight: 600;
			color: #546e7a;
			margin-bottom: 4px;
		}
		.ie_field select, .ie_field input[type="number"], .ie_field input[type="file"] {
			width: 100%;
			padding: 8px 10px;
			border: 1px solid #cfd8dc;
			border-radius: 8px;
			font-size: 13px;
			background: #fff;
			box-sizing: border-box;
		}
		.ie_result_box {
			padding: 14px 16px;
			border-radius: 10px;
			margin-bottom: 16px;
			font-size: 13px;
		}
		.ie_result_box.is_ok {
			background: #e8f5e9;
			border: 1px solid #a5d6a7;
			color: #1b5e20;
		}
		.ie_result_box.is_warn {
			background: #fff8e1;
			border: 1px solid #ffe082;
			color: #6d4c00;
		}
		.ie_table {
			width: 100%;
			border-collapse: collapse;
			font-size: 12px;
			margin-top: 10px;
		}
		.ie_table th, .ie_table td {
			text-align: left;
			padding: 6px 8px;
			border-bottom: 1px solid #e0e0e0;
		}
		.ie_table th {
			background: rgba(0, 0, 0, 0.04);
			font-weight: 600;
		}
		.ie_hint {
			font-size: 12px;
			color: #607d8b;
			margin: 6px 0 0 0;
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
					<h1>Import / Export e Reportistica</h1>
					<p>
						Esporta catalogo e report in formato CSV compatibile con Microsoft Excel (UTF-8 con BOM, separatore <code>;</code>) oppure importa nuovi libri in blocco.
					</p>
				</div>
				<a href="import_export.php?export=template" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">download</i>
					<span>Scarica modello CSV</span>
				</a>
			</div>

			<?php if ($importResult !== null):
				$hasErrors = !empty($importResult['errors']);
			?>
				<div class="ie_result_box <?php echo $hasErrors ? 'is_warn' : 'is_ok'; ?>">
					<strong>
						<?php echo $importResult['dry_run'] ? 'Simulazione import completata' : 'Import CSV completato'; ?>:
					</strong>
					<?php echo (int) $importResult['imported']; ?> <?php echo $importResult['dry_run'] ? 'righe pronte per l\'import' : 'libri importati'; ?>,
					<?php echo (int) $importResult['skipped']; ?> saltate
					(su <?php echo (int) $importResult['total_rows']; ?> righe lette).

					<?php if ($hasErrors): ?>
						<ul style="margin: 8px 0 0 0; padding-left: 18px;">
							<?php foreach ($importResult['errors'] as $err): ?>
								<li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if (!empty($importResult['preview'])): ?>
						<table class="ie_table">
							<thead>
								<tr>
									<th>Riga</th>
									<th>Titolo</th>
									<th>Autore</th>
									<th>ISBN</th>
									<th>Categoria</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($importResult['preview'] as $pv): ?>
								<tr>
									<td><?php echo (int) $pv['line']; ?></td>
									<td><?php echo htmlspecialchars($pv['title'], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars($pv['author'], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars($pv['isbn'], ENT_QUOTES, 'UTF-8'); ?></td>
									<td><?php echo htmlspecialchars($pv['category'], ENT_QUOTES, 'UTF-8'); ?></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="ie_card">
				<h2><i class="material-icons" aria-hidden="true">file_download</i> Export CSV e Report</h2>
				<div class="ie_export_grid">
					<div class="ie_export_item">
						<div>
							<strong><i class="material-icons" aria-hidden="true" style="font-size: 18px;">menu_book</i> Catalogo completo</strong>
							<p>Tutti i volumi con inventario, ID opera, ISBN, metadati, stato di conservazione, categoria, tag e collocazione.</p>
						</div>
						<a href="import_export.php?export=catalog" class="admin_btn_primary" style="text-align: center; justify-content: center;">
							<span>Esporta catalogo</span>
						</a>
					</div>

					<div class="ie_export_item">
						<div>
							<strong><i class="material-icons" aria-hidden="true" style="font-size: 18px;">swap_horiz</i> Prestiti attivi e prenotazioni</strong>
							<p>Elenco aggiornato dei volumi attualmente in prestito o prenotati, con studente, classe, scadenza e rinnovi.</p>
						</div>
						<a href="import_export.php?export=active_loans" class="admin_btn_primary" style="text-align: center; justify-content: center;">
							<span>Esporta prestiti attivi</span>
						</a>
					</div>

					<div class="ie_export_item">
						<div>
							<strong><i class="material-icons" aria-hidden="true" style="font-size: 18px;">warning</i> Ritardi per classe</strong>
							<p>Report dei prestiti scaduti ordinato per classe e giorni di ritardo, utile per solleciti ai docenti.</p>
						</div>
						<a href="import_export.php?export=overdue_loans" class="admin_btn_primary" style="text-align: center; justify-content: center;">
							<span>Esporta ritardi</span>
						</a>
					</div>

					<div class="ie_export_item">
						<div>
							<strong><i class="material-icons" aria-hidden="true" style="font-size: 18px;">inventory</i> Inventario annuale</strong>
							<p>Prospetto sintetico ordinato per codice <code>LIB-NNNNN</code> con stato conservazione, collocazione e disponibilità.</p>
						</div>
						<a href="import_export.php?export=annual_inventory" class="admin_btn_primary" style="text-align: center; justify-content: center;">
							<span>Esporta inventario</span>
						</a>
					</div>
				</div>
			</div>

			<div class="ie_card">
				<h2><i class="material-icons" aria-hidden="true">file_upload</i> Importazione massiva libri (CSV)</h2>
				<p class="ie_hint">
					Accetta file CSV separati da <code>;</code> o <code>,</code> (UTF-8). Colonna obbligatoria: <code>title</code> (o <code>Titolo</code>).
					Colonne opzionali: <code>author</code>, <code>publisher</code>, <code>isbn</code>, <code>publication_year</code>, <code>pages</code>, <code>language</code>, <code>book_condition</code>, <code>category</code>, <code>tags</code> (separati da <code>|</code>), <code>synopsis</code>.
				</p>

				<form method="post" action="import_export.php" enctype="multipart/form-data">
					<?php echo csrf_field(); ?>
					<input type="hidden" name="action" value="import_csv">

					<div class="ie_form_grid">
						<div class="ie_field" style="grid-column: span 2;">
							<label for="csv_file">File CSV</label>
							<input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required>
						</div>
						<div class="ie_field">
							<label for="default_category">Categoria predefinita</label>
							<select id="default_category" name="default_category">
								<option value="0">— Nessuna —</option>
								<?php foreach ($categories as $c): ?>
									<option value="<?php echo (int) $c['cid']; ?>"><?php echo htmlspecialchars((string) $c['category'], ENT_QUOTES, 'UTF-8'); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="ie_form_grid">
						<div class="ie_field">
							<label for="default_venue">Sede predefinita</label>
							<select id="default_venue" name="default_venue">
								<option value="0">— Nessuna —</option>
								<?php foreach ($venues as $v): ?>
									<option value="<?php echo (int) $v['id']; ?>"><?php echo htmlspecialchars((string) $v['name'], ENT_QUOTES, 'UTF-8'); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ie_field">
							<label for="default_room">Locale predefinito</label>
							<select id="default_room" name="default_room">
								<option value="0">— Nessuno —</option>
								<?php foreach ($rooms as $r): ?>
									<option value="<?php echo (int) $r['id']; ?>"><?php echo htmlspecialchars((string) $r['name'], ENT_QUOTES, 'UTF-8'); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ie_field">
							<label for="default_bookcase">Armadio predefinito</label>
							<select id="default_bookcase" name="default_bookcase">
								<option value="0">— Nessuno —</option>
								<?php foreach ($bookcases as $bc): ?>
									<option value="<?php echo (int) $bc['id']; ?>"><?php echo htmlspecialchars((string) $bc['name'], ENT_QUOTES, 'UTF-8'); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ie_field">
							<label for="default_shelf">Ripiano predefinito</label>
							<input type="number" id="default_shelf" name="default_shelf" value="0" min="0">
						</div>
					</div>

					<div style="display: flex; flex-wrap: wrap; gap: 18px; align-items: center; margin: 12px 0;">
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
							<input type="checkbox" name="skip_duplicates" value="1" checked>
							Salta libri con ISBN già presente a catalogo
						</label>
						<label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
							<input type="checkbox" name="dry_run" value="1" checked>
							Modalità simulazione (anteprima senza salvare sul DB)
						</label>
					</div>

					<button type="submit" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">upload</i>
						<span>Avvia importazione</span>
					</button>
				</form>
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
