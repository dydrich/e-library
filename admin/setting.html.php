<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Impostazioni</title>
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
							<a href="settings.php">Impostazioni</a>
							<i class="material-icons" aria-hidden="true">chevron_right</i>
							<span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
						</div>
						<h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
						<p>
							<?php echo $setting ? "Aggiorna il valore della variabile di configurazione." : "Inserisci il nome chiave e il valore della nuova variabile d'ambiente."; ?>
						</p>
					</div>
					<a href="settings.php" class="admin_btn_ghost">
						<i class="material-icons" aria-hidden="true">arrow_back</i>
						<span>Torna alle impostazioni</span>
					</a>
				</div>

				<div class="admin_form_card">
					<form method="post" id="userform" class="admin_form">
						<div class="admin_form_row_2col">
							<div class="admin_field">
								<label for="name">Nome variabile</label>
								<input
									type="text"
									required
									autofocus
									id="name"
									name="name"
									placeholder="es. school_name"
									<?php if ($setting) echo 'readonly'; ?>
									value="<?php echo $setting ? htmlspecialchars((string) $setting['var'], ENT_QUOTES, 'UTF-8') : ''; ?>"
								>
							</div>
							<div class="admin_field">
								<label for="val">Valore</label>
								<input
									type="text"
									required
									id="val"
									name="val"
									placeholder="Valore della variabile"
									value="<?php echo $setting ? htmlspecialchars(stripslashes((string) $setting['value']), ENT_QUOTES, 'UTF-8') : ''; ?>"
								>
							</div>
						</div>

						<div class="admin_form_actions">
							<button type="submit" id="submit_btn" class="admin_btn_primary">
								<i class="material-icons" aria-hidden="true">save</i>
								<span><?php echo $setting ? 'Salva modifiche' : 'Crea variabile'; ?></span>
							</button>
							<a href="settings.php" class="admin_btn_ghost">Annulla</a>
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
				var sid = <?php echo (int) $sid; ?>;
				var action = <?php echo ($sid > 0) ? (int) ACTION_UPDATE : (int) ACTION_INSERT; ?>;

				document.addEventListener("DOMContentLoaded", function () {
					var form = document.getElementById('userform');
					if (!form) return;

					form.addEventListener('submit', function (event) {
						event.preventDefault();
						var nameVal = document.getElementById('name').value.trim();
						var valVal = document.getElementById('val').value;
						if (nameVal === '') {
							j_alert("error", "Inserisci il nome della variabile.");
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
						xhr.open('post', 'setting_manager.php');
						formData.append('sid', sid);
						formData.append('action', action);
						if (action === <?php echo (int) ACTION_INSERT; ?>) {
							xhr.responseType = 'json';
						}
						xhr.onerror = function () {
							resetBtn();
							j_alert("error", "Errore di rete durante il salvataggio.");
						};
						xhr.onreadystatechange = function () {
							if (xhr.readyState === 4) {
								if (xhr.status === 200) {
									if (action === <?php echo (int) ACTION_INSERT; ?>) {
										if (xhr.response && xhr.response.status === 'ok') {
											j_alert("alert", xhr.response.message || "Variabile inserita");
											window.setTimeout(function () {
												window.location = 'settings.php';
											}, 1400);
										} else {
											resetBtn();
											j_alert("error", (xhr.response && xhr.response.message) || "Operazione non completata");
										}
									} else {
										j_alert("alert", "Variabile aggiornata");
										window.setTimeout(function () {
											window.location = 'settings.php';
										}, 1400);
									}
								} else {
									resetBtn();
									j_alert("error", "Operazione non completata (" + xhr.status + ")");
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