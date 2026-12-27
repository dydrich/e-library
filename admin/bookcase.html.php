<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Armadi</title>
		<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
		<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
		<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
		<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
		<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
		<link rel="stylesheet" href="../css/base/reg.css?v=13" type="text/css" media="screen,projection" />
		<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
		<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
		<script type="application/javascript" src="../js/page.js"></script>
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
								<a href="libraries.php">Librerie</a>
								<i class="material-icons" aria-hidden="true">chevron_right</i>
								<a href="bookcases.php">Armadi</a>
								<i class="material-icons" aria-hidden="true">chevron_right</i>
								<span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
							</div>
							<h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
							<p>
								<?php echo $bookcase ? "Aggiorna la descrizione o il numero di scaffali dell'armadio." : "Seleziona il locale per generare automaticamente il codice armadio e imposta gli scaffali."; ?>
							</p>
						</div>
						<a href="bookcases.php" class="admin_btn_ghost">
							<i class="material-icons" aria-hidden="true">arrow_back</i>
							<span>Torna agli armadi</span>
						</a>
					</div>

					<div class="admin_form_card">
						<form method="post" id="bookcaseform" class="admin_form">
							<div class="admin_field">
								<label for="room">Locale</label>
								<select name="room" id="room" required <?php if ($bookcase) echo 'disabled'; ?>>
									<?php if (!$bookcase): ?>
										<option value="0">Seleziona un locale...</option>
									<?php endif; ?>
									<?php foreach ($rooms as $row):
										$rId = (int) $row['rid'];
										$isSelected = $bookcase ? ($rId === (int) $bookcase['room']) : ($preselectRid > 0 && $rId === $preselectRid);
									?>
										<option value="<?php echo $rId; ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
											<?php echo htmlspecialchars($row['name'] . ' (' . $row['venue'] . ')', ENT_QUOTES, 'UTF-8'); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<?php if ($bookcase): ?>
									<input type="hidden" name="room" value="<?php echo (int) $bookcase['room']; ?>">
								<?php endif; ?>
							</div>

							<div class="admin_form_row_2col">
								<div class="admin_field">
									<label for="bookcase">Nome armadio</label>
									<input
										type="text"
										required
										id="bookcase"
										name="bookcase"
										placeholder="es. Armadio 1"
										value="<?php echo $bookcase ? htmlspecialchars((string) $bookcase['description'], ENT_QUOTES, 'UTF-8') : ('Armadio ' . $progressive); ?>"
									>
								</div>
								<div class="admin_field">
									<label for="shelves">Numero di scaffali</label>
									<input
										type="number"
										required
										min="1"
										max="99"
										id="shelves"
										name="shelves"
										value="<?php echo $bookcase ? (int) $bookcase['shelves'] : 4; ?>"
									>
								</div>
							</div>

							<div class="admin_field">
								<label for="code">Codice armadio</label>
								<input
									type="text"
									required
									readonly
									id="code"
									name="code"
									placeholder="Generato automaticamente"
									value="<?php echo $bookcase ? htmlspecialchars((string) $bookcase['code'], ENT_QUOTES, 'UTF-8') : ''; ?>"
								>
								<span class="admin_field_hint">Generato automaticamente in base al locale selezionato.</span>
							</div>

							<div class="admin_form_actions">
								<button type="submit" id="submit_btn" class="admin_btn_primary">
									<i class="material-icons" aria-hidden="true">save</i>
									<span><?php echo $bookcase ? 'Salva modifiche' : 'Crea armadio'; ?></span>
								</button>
								<a href="bookcases.php" class="admin_btn_ghost">Annulla</a>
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
			<script>
				(function () {
					var bid = <?php echo (int) $bid; ?>;
					var action = <?php echo ($bid > 0) ? (int) ACTION_UPDATE : (int) ACTION_INSERT; ?>;

					var fetchBookcaseCode = function (rid) {
						var codeInput = document.getElementById('code');
						if (!rid || rid === '0') {
							if (codeInput) codeInput.value = '';
							return;
						}
						var xhr = new XMLHttpRequest();
						var formData = new FormData();
						xhr.open('post', 'get_locale_code.php');
						formData.append('type', 'bookcase');
						formData.append('object_id', rid);
						formData.append('object_action', bid);
						xhr.responseType = 'json';
						xhr.onreadystatechange = function () {
							if (xhr.readyState === 4 && xhr.status === 200 && xhr.response && xhr.response.code) {
								if (codeInput) codeInput.value = xhr.response.code;
							}
						};
						xhr.send(formData);
					};

					document.addEventListener("DOMContentLoaded", function () {
						var roomSel = document.getElementById('room');
						if (roomSel && bid === 0) {
							roomSel.addEventListener('change', function () {
								fetchBookcaseCode(this.value);
							});
							if (roomSel.value && roomSel.value !== '0') {
								fetchBookcaseCode(roomSel.value);
							}
						}

						var form = document.getElementById('bookcaseform');
						if (!form) return;

						form.addEventListener('submit', function (event) {
							event.preventDefault();
							var roomVal = roomSel ? roomSel.value : '0';
							var bkVal = document.getElementById('bookcase').value.trim();
							var codeVal = document.getElementById('code').value.trim();
							var shelvesVal = parseInt(document.getElementById('shelves').value || '0', 10);

							if (bid === 0 && (!roomVal || roomVal === '0')) {
								j_alert("error", "Seleziona prima un locale.");
								return;
							}
							if (bkVal === '') {
								j_alert("error", "Inserisci il nome dell'armadio.");
								return;
							}
							if (codeVal === '') {
								j_alert("error", "Codice armadio non generato: seleziona un locale valido.");
								return;
							}
							if (!shelvesVal || shelvesVal < 1) {
								j_alert("error", "Inserisci un numero valido di scaffali (almeno 1).");
								return;
							}

							var btn = document.getElementById('submit_btn');
							var btnSpan = btn ? btn.querySelector('span') : null;
							var originalLabel = btnSpan ? btnSpan.textContent : 'Salva';
							var resetBtn = function () {
								if (btn) btn.disabled = false;
								if (btnSpan) btnSpan.textContent = originalLabel;
							};

							if (btn) btn.disabled = true;
							if (btnSpan) btnSpan.textContent = 'Salvataggio...';

							var xhr = new XMLHttpRequest();
							var formData = new FormData(form);
							xhr.open('post', 'bookcase_manager.php');
							formData.append('bid', bid);
							formData.append('action', action);
							xhr.responseType = 'json';
							xhr.onerror = function () {
								resetBtn();
								j_alert("error", "Errore di rete durante il salvataggio.");
							};
							xhr.onreadystatechange = function () {
								if (xhr.readyState === 4) {
									if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
										j_alert("alert", xhr.response.message || "Armadio salvato");
										window.setTimeout(function () {
											window.location = 'bookcases.php';
										}, 1400);
									} else {
										resetBtn();
										var msg = (xhr.response && xhr.response.message)
											? xhr.response.message
											: ("Operazione non completata (" + xhr.status + ")");
										j_alert("error", msg);
									}
								}
							};
							xhr.send(formData);
						});
					});
				})();
			</script>
		</div>
	</body>
</html>