<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Locali</title>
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
								<a href="rooms.php">Locali</a>
								<i class="material-icons" aria-hidden="true">chevron_right</i>
								<span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
							</div>
							<h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
							<p>
								<?php echo $res ? "Aggiorna il nome del locale associato alla sede." : "Scegli il plesso per generare automaticamente il codice locale e inserisci il nome."; ?>
							</p>
						</div>
						<a href="rooms.php" class="admin_btn_ghost">
							<i class="material-icons" aria-hidden="true">arrow_back</i>
							<span>Torna ai locali</span>
						</a>
					</div>

					<div class="admin_form_card">
						<form method="post" id="userform" class="admin_form">
							<div class="admin_field">
								<label for="venue">Plesso / Sede</label>
								<select name="venue" id="venue" required <?php if ($res) echo 'disabled'; ?>>
									<?php if (!$res): ?>
										<option value="0">Seleziona un plesso...</option>
									<?php endif; ?>
									<?php foreach ($venues as $row):
										$vId = (int) $row['vid'];
										$isSelected = $res ? ($vId === (int) $res['vid']) : ($preselectVid > 0 && $vId === $preselectVid);
									?>
										<option value="<?php echo $vId; ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
											<?php echo htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8'); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<?php if ($res): ?>
									<input type="hidden" name="venue" value="<?php echo (int) $res['vid']; ?>">
								<?php endif; ?>
							</div>

							<div class="admin_form_row_2col">
								<div class="admin_field">
									<label for="room">Nome locale</label>
									<input
										type="text"
										required
										id="room"
										name="room"
										placeholder="es. Biblioteca piano terra"
										value="<?php echo $res ? htmlspecialchars((string) $res['name'], ENT_QUOTES, 'UTF-8') : ''; ?>"
									>
								</div>
								<div class="admin_field">
									<label for="code">Codice locale</label>
									<input
										type="text"
										required
										readonly
										id="code"
										name="code"
										placeholder="Generato automaticamente"
										value="<?php echo $res ? htmlspecialchars((string) $res['code'], ENT_QUOTES, 'UTF-8') : ''; ?>"
									>
									<span class="admin_field_hint">Generato automaticamente in base alla sede selezionata.</span>
								</div>
							</div>

							<div class="admin_form_actions">
								<button type="submit" id="submit_btn" class="admin_btn_primary">
									<i class="material-icons" aria-hidden="true">save</i>
									<span><?php echo $res ? 'Salva modifiche' : 'Crea locale'; ?></span>
								</button>
								<a href="rooms.php" class="admin_btn_ghost">Annulla</a>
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
					var rid = <?php echo (int) $rid; ?>;
					var action = <?php echo ($rid > 0) ? (int) ACTION_UPDATE : (int) ACTION_INSERT; ?>;

					var fetchRoomCode = function (vid) {
						var codeInput = document.getElementById('code');
						if (!vid || vid === '0') {
							if (codeInput) codeInput.value = '';
							return;
						}
						var xhr = new XMLHttpRequest();
						var formData = new FormData();
						xhr.open('post', 'get_locale_code.php');
						formData.append('type', 'room');
						formData.append('object_id', vid);
						formData.append('object_action', rid);
						xhr.responseType = 'json';
						xhr.onreadystatechange = function () {
							if (xhr.readyState === 4 && xhr.status === 200 && xhr.response && xhr.response.code) {
								if (codeInput) codeInput.value = xhr.response.code;
							}
						};
						xhr.send(formData);
					};

					document.addEventListener("DOMContentLoaded", function () {
						var venueSel = document.getElementById('venue');
						if (venueSel && rid === 0) {
							venueSel.addEventListener('change', function () {
								fetchRoomCode(this.value);
							});
							if (venueSel.value && venueSel.value !== '0') {
								fetchRoomCode(venueSel.value);
							}
						}

						var form = document.getElementById('userform');
						if (!form) return;

						form.addEventListener('submit', function (event) {
							event.preventDefault();
							var venueVal = venueSel ? venueSel.value : '0';
							var roomVal = document.getElementById('room').value.trim();
							var codeVal = document.getElementById('code').value.trim();

							if (rid === 0 && (!venueVal || venueVal === '0')) {
								j_alert("error", "Seleziona prima un plesso.");
								return;
							}
							if (roomVal === '') {
								j_alert("error", "Inserisci il nome del locale.");
								return;
							}
							if (codeVal === '') {
								j_alert("error", "Codice locale non generato: seleziona un plesso valido.");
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
							xhr.open('post', 'room_manager.php');
							formData.append('rid', rid);
							formData.append('action', action);
							xhr.responseType = 'json';
							xhr.onerror = function () {
								resetBtn();
								j_alert("error", "Errore di rete durante il salvataggio.");
							};
							xhr.onreadystatechange = function () {
								if (xhr.readyState === 4) {
									if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
										j_alert("alert", xhr.response.message || "Locale salvato");
										window.setTimeout(function () {
											window.location = 'rooms.php';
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