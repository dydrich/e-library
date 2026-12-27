<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Etichette QR / Barcode — Area Biblioteca</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js?v=2"></script>
	<script src="https://unpkg.com/qrcode-generator@1.4.4/qrcode.js"></script>
	<style>
		.labels_controls_card {
			background: #fff;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			padding: 16px;
			margin-bottom: 18px;
		}
		.labels_filters_row {
			display: flex;
			flex-wrap: wrap;
			gap: 10px;
			align-items: flex-end;
		}
		.labels_filters_row .admin_field {
			flex: 1 1 170px;
			margin-bottom: 0;
		}
		.labels_toolbar {
			display: flex;
			flex-wrap: wrap;
			justify-content: space-between;
			align-items: center;
			gap: 10px;
			margin-top: 12px;
			padding-top: 12px;
			border-top: 1px solid #eef2f7;
		}
		.labels_toolbar_group {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
			align-items: center;
		}
		.labels_grid {
			display: grid;
			grid-template-columns: repeat(<?php echo (int) $cols; ?>, minmax(0, 1fr));
			gap: 12px;
		}
		.label_card {
			position: relative;
			background: #fff;
			border: 1px dashed #94a3b8;
			border-radius: 8px;
			padding: 10px 12px;
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			gap: 6px;
			break-inside: avoid;
			page-break-inside: avoid;
			transition: border-color 0.15s, opacity 0.15s;
		}
		.label_card.is_unselected {
			opacity: 0.38;
			border-color: #cbd5e1;
		}
		.label_select_toggle {
			position: absolute;
			top: 6px;
			right: 6px;
			width: 18px;
			height: 18px;
			cursor: pointer;
		}
		.label_head {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			gap: 8px;
			padding-right: 22px;
		}
		.label_title {
			font-size: 12.5px;
			font-weight: 700;
			color: #0f172a;
			line-height: 1.25;
			display: -webkit-box;
			-webkit-line-clamp: 2;
			-webkit-box-orient: vertical;
			overflow: hidden;
		}
		.label_author {
			font-size: 11px;
			color: #475569;
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
		}
		.label_codes_row {
			display: flex;
			align-items: center;
			gap: 10px;
			margin-top: 2px;
		}
		.label_qr_box {
			width: 58px;
			height: 58px;
			flex-shrink: 0;
			display: flex;
			align-items: center;
			justify-content: center;
		}
		.label_qr_box img, .label_qr_box svg {
			width: 58px !important;
			height: 58px !important;
			display: block;
		}
		.label_barcode_wrap {
			flex: 1 1 auto;
			min-width: 0;
			display: flex;
			flex-direction: column;
			gap: 3px;
		}
		.label_inv_code {
			font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
			font-size: 12px;
			font-weight: 700;
			letter-spacing: 0.04em;
			color: #111827;
		}
		.label_shelfmark {
			display: inline-block;
			font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
			font-size: 11.5px;
			font-weight: 700;
			padding: 2px 6px;
			border-radius: 4px;
			background: #f1f5f9;
			color: #1e293b;
			border: 1px solid #cbd5e1;
			width: fit-content;
		}
		.label_foot {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 6px;
			margin-top: 2px;
		}
		@media (max-width: 900px) {
			.labels_grid {
				grid-template-columns: repeat(2, minmax(0, 1fr));
			}
		}
		@media (max-width: 560px) {
			.labels_grid {
				grid-template-columns: 1fr;
			}
		}
		@media print {
			@page {
				size: A4;
				margin: 10mm;
			}
			html, body, #page, #main, #left_col {
				background: #fff !important;
				margin: 0 !important;
				padding: 0 !important;
				width: 100% !important;
				max-width: none !important;
				display: block !important;
				box-shadow: none !important;
			}
			header, #header, #right_col, #left_space, #right_space, footer, #footer,
			.admin_page_header, .labels_controls_card, .label_select_toggle, .label_card.is_unselected {
				display: none !important;
			}
			.labels_grid {
				display: grid !important;
				grid-template-columns: repeat(<?php echo (int) $cols; ?>, minmax(0, 1fr)) !important;
				gap: 4mm !important;
			}
			.label_card {
				border: 1px dashed #64748b !important;
				border-radius: 4px !important;
				padding: 3mm !important;
				opacity: 1 !important;
			}
			.label_head {
				padding-right: 0 !important;
			}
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
					<h1>Etichette QR e Barcode</h1>
					<p>
						Genera fogli A4 stampabili con codice inventario <strong>LIB-NNNNN</strong>, segnatura dinamica, QR code e barcode Code 39.
					</p>
				</div>
				<button type="button" class="admin_btn_primary" id="print_labels_btn">
					<i class="material-icons" aria-hidden="true">print</i>
					<span>Stampa selezionate</span>
				</button>
			</div>

			<div class="labels_controls_card">
				<form method="get" action="labels.php" class="labels_filters_row">
					<div class="admin_field">
						<label for="lbl_q">Ricerca</label>
						<input type="search" id="lbl_q" name="q" placeholder="Titolo, autore o LIB-..." value="<?php echo htmlspecialchars($filterQuery, ENT_QUOTES, 'UTF-8'); ?>">
					</div>
					<div class="admin_field">
						<label for="lbl_cid">Categoria</label>
						<select id="lbl_cid" name="cid">
							<option value="0">Tutte</option>
							<?php foreach ($categories as $cat): ?>
								<option value="<?php echo (int) $cat['cid']; ?>"<?php echo $filterCid === (int) $cat['cid'] ? ' selected' : ''; ?>>
									<?php echo htmlspecialchars((string) $cat['category'], ENT_QUOTES, 'UTF-8'); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="admin_field">
						<label for="lbl_room">Locale</label>
						<select id="lbl_room" name="room">
							<option value="0">Tutti</option>
							<?php foreach ($rooms as $rm): ?>
								<option value="<?php echo (int) $rm['rid']; ?>"<?php echo $filterRoom === (int) $rm['rid'] ? ' selected' : ''; ?>>
									<?php echo htmlspecialchars(trim(($rm['name'] ?? '') . (!empty($rm['venue_name']) ? ' (' . $rm['venue_name'] . ')' : '')), ENT_QUOTES, 'UTF-8'); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="admin_field">
						<label for="lbl_format">Formato</label>
						<select id="lbl_format" name="format">
							<option value="both"<?php echo $format === 'both' ? ' selected' : ''; ?>>QR + Barcode</option>
							<option value="qr"<?php echo $format === 'qr' ? ' selected' : ''; ?>>Solo QR code</option>
							<option value="barcode"<?php echo $format === 'barcode' ? ' selected' : ''; ?>>Solo Barcode</option>
							<option value="shelfmark"<?php echo $format === 'shelfmark' ? ' selected' : ''; ?>>Solo segnatura</option>
						</select>
					</div>
					<div class="admin_field" style="max-width: 130px;">
						<label for="lbl_cols">Colonne A4</label>
						<select id="lbl_cols" name="cols">
							<option value="2"<?php echo $cols === 2 ? ' selected' : ''; ?>>2 colonne</option>
							<option value="3"<?php echo $cols === 3 ? ' selected' : ''; ?>>3 colonne</option>
							<option value="4"<?php echo $cols === 4 ? ' selected' : ''; ?>>4 colonne</option>
						</select>
					</div>
					<div style="display: flex; gap: 6px;">
						<button type="submit" class="admin_btn_soft">
							<i class="material-icons" aria-hidden="true">filter_alt</i>
							<span>Applica</span>
						</button>
					</div>
				</form>

				<div class="labels_toolbar">
					<div class="labels_toolbar_group">
						<button type="button" class="admin_btn_ghost" id="select_all_btn">
							<i class="material-icons" aria-hidden="true">select_all</i>
							<span>Seleziona tutte</span>
						</button>
						<button type="button" class="admin_btn_ghost" id="deselect_all_btn">
							<i class="material-icons" aria-hidden="true">deselect</i>
							<span>Deseleziona tutte</span>
						</button>
					</div>
					<div style="font-size: 13px; color: #475569;">
						Selezionate: <strong id="selected_labels_count"><?php echo count($books); ?></strong> / <?php echo count($books); ?>
					</div>
				</div>
			</div>

			<?php if (count($books) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">qr_code_2</i>
					<h3>Nessun libro trovato</h3>
					<p>Prova a modificare i filtri di categoria, locale o ricerca.</p>
				</div>
			<?php else: ?>
				<div class="labels_grid" id="labels_grid">
					<?php foreach ($books as $bk):
						$invCode = (string) $bk['inventory_display'];
						$shelfmark = trim((string) ($bk['shelfmark'] ?? ''));
						$title = (string) ($bk['title'] ?? 'Senza titolo');
						$author = trim((string) ($bk['author'] ?? ''));
					?>
						<div class="label_card" data-code="<?php echo htmlspecialchars($invCode, ENT_QUOTES, 'UTF-8'); ?>">
							<input type="checkbox" class="label_select_toggle" checked aria-label="Includi etichetta <?php echo htmlspecialchars($invCode, ENT_QUOTES, 'UTF-8'); ?>">
							<div class="label_head">
								<div style="min-width: 0;">
									<div class="label_title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></div>
									<?php if ($author !== ''): ?>
										<div class="label_author"><?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?></div>
									<?php endif; ?>
								</div>
							</div>

							<div class="label_codes_row">
								<?php if ($format === 'both' || $format === 'qr'): ?>
									<div class="label_qr_box js-qr-target" data-qr="<?php echo htmlspecialchars($invCode, ENT_QUOTES, 'UTF-8'); ?>"></div>
								<?php endif; ?>

								<div class="label_barcode_wrap">
									<?php if ($format === 'both' || $format === 'barcode'): ?>
										<div class="label_barcode_svg"><?php echo renderCode39Svg($invCode, 34); ?></div>
									<?php endif; ?>
									<div class="label_foot">
										<span class="label_inv_code"><?php echo htmlspecialchars($invCode, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php if ($shelfmark !== ''): ?>
											<span class="label_shelfmark"><?php echo htmlspecialchars($shelfmark, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php endif; ?>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>
	<script>
		(function () {
			document.addEventListener('DOMContentLoaded', function () {
				// Render QR codes purely client-side (no external image requests)
				if (typeof qrcode === 'function') {
					document.querySelectorAll('.js-qr-target').forEach(function (el) {
						var val = el.getAttribute('data-qr') || '';
						if (!val) return;
						try {
							var qr = qrcode(0, 'M');
							qr.addData(val);
							qr.make();
							el.innerHTML = qr.createSvgTag(2, 0);
						} catch (e) {
							el.textContent = val;
						}
					});
				}

				var countEl = document.getElementById('selected_labels_count');
				var updateCount = function () {
					var checked = document.querySelectorAll('.label_select_toggle:checked').length;
					if (countEl) countEl.textContent = String(checked);
				};

				document.querySelectorAll('.label_select_toggle').forEach(function (cb) {
					cb.addEventListener('change', function () {
						var card = cb.closest('.label_card');
						if (card) {
							card.classList.toggle('is_unselected', !cb.checked);
						}
						updateCount();
					});
				});

				var selAllBtn = document.getElementById('select_all_btn');
				if (selAllBtn) {
					selAllBtn.addEventListener('click', function () {
						document.querySelectorAll('.label_select_toggle').forEach(function (cb) {
							cb.checked = true;
							var card = cb.closest('.label_card');
							if (card) card.classList.remove('is_unselected');
						});
						updateCount();
					});
				}

				var deselAllBtn = document.getElementById('deselect_all_btn');
				if (deselAllBtn) {
					deselAllBtn.addEventListener('click', function () {
						document.querySelectorAll('.label_select_toggle').forEach(function (cb) {
							cb.checked = false;
							var card = cb.closest('.label_card');
							if (card) card.classList.add('is_unselected');
						});
						updateCount();
					});
				}

				var printBtn = document.getElementById('print_labels_btn');
				if (printBtn) {
					printBtn.addEventListener('click', function () {
						var checked = document.querySelectorAll('.label_select_toggle:checked').length;
						if (checked === 0) {
							j_alert('error', 'Seleziona almeno un\'etichetta da stampare.');
							return;
						}
						window.print();
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>
