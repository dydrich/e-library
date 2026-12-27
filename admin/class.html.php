<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Classi</title>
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
								<a href="classes.php">Classi</a>
								<i class="material-icons" aria-hidden="true">chevron_right</i>
								<span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
							</div>
							<h1><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></h1>
							<p>
								<?php echo $class ? "Aggiorna l'anno di corso, la sezione o l'anno scolastico di avvio." : "Configura i dati per aggiungere una nuova classe scolastica."; ?>
							</p>
						</div>
						<div class="admin_header_actions">
							<?php if ($class): ?>
								<a href="class_students.php?cid=<?php echo (int) $cid; ?>&amp;back=classes.php" class="admin_btn_soft">
									<i class="material-icons" aria-hidden="true">people</i>
									<span>Alunni</span>
								</a>
							<?php endif; ?>
							<a href="classes.php" class="admin_btn_ghost">
								<i class="material-icons" aria-hidden="true">arrow_back</i>
								<span>Torna alle classi</span>
							</a>
						</div>
					</div>

					<div class="admin_form_card">
						<form method="post" id="userform" class="admin_form">
							<div class="admin_form_row_3col">
								<div class="admin_field">
									<label for="year">Anno di corso</label>
									<select name="year" id="year" required>
										<?php foreach ($levels as $level):
											$isSelected = ($class && (int) $level === (int) $class->getGrade());
										?>
											<option value="<?php echo (int) $level; ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
												<?php echo (int) $level; ?>&ordf; classe
											</option>
										<?php endforeach; ?>
									</select>
								</div>

								<div class="admin_field">
									<label for="section">Sezione</label>
									<select name="section" id="section" required>
										<?php foreach ($sections as $section):
											$isSelected = ($class && $section === $class->getSection());
										?>
											<option value="<?php echo htmlspecialchars($section, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
												Sezione <?php echo htmlspecialchars($section, ENT_QUOTES, 'UTF-8'); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>

								<div class="admin_field">
									<label for="start">Anno scolastico di avvio</label>
									<select name="start" id="start" required>
										<?php foreach ($years as $row):
											$yid = (int) $row['_id'];
											$isSelected = $class
												? ($yid === (int) $class->getFirstYear())
												: ((int) ($row['current_year'] ?? 0) === 1);
										?>
											<option value="<?php echo $yid; ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
												<?php echo htmlspecialchars((string) $row['year'], ENT_QUOTES, 'UTF-8'); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="admin_form_actions">
								<button type="submit" id="submit_btn" class="admin_btn_primary">
									<i class="material-icons" aria-hidden="true">save</i>
									<span><?php echo $class ? 'Salva modifiche' : 'Crea classe'; ?></span>
								</button>
								<a href="classes.php" class="admin_btn_ghost">Annulla</a>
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
					var cid = <?php echo (int) $cid; ?>;
					var action = <?php echo ($cid > 0) ? (int) ACTION_UPDATE : (int) ACTION_INSERT; ?>;

					var submitData = function (event) {
						event.preventDefault();
						var form = document.getElementById('userform');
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
						xhr.open('post', 'class_manager.php');
						formData.append('cid', cid);
						formData.append('action', action);
						xhr.responseType = 'json';
						xhr.onerror = function () {
							resetBtn();
							j_alert("error", "Errore di rete durante il salvataggio.");
						};
						xhr.onreadystatechange = function () {
							if (xhr.readyState === 4) {
								if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
									j_alert("alert", xhr.response.message || "Classe salvata");
									window.setTimeout(function () {
										window.location = 'classes.php';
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
					};

					document.addEventListener("DOMContentLoaded", function () {
						var form = document.getElementById('userform');
						if (form) {
							form.addEventListener('submit', submitData);
						}
					});
				})();
			</script>
		</div>
	</body>
</html>