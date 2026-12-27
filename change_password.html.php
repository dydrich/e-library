<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>E-Library — Reimposta password</title>
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<link rel="stylesheet" href="css/general.css">
	<link rel="stylesheet" href="css/site_themes/<?php echo getTheme('base') ?>/theme.css?v=1">
	<link rel="stylesheet" href="css/base/index.css?v=8">
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="css/layouts/index/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="css/layouts/index/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="css/layouts/index/normal.css">
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<script type="application/javascript" src="js/page.js"></script>
</head>
<body class="welcome_body">
<div id="page" class="hp">
	<?php include "header.php" ?>
	<section id="main" class="welcome_main">
		<div id="content" class="welcome_content">
			<div id="login" class="auth_card">
				<?php if ($token != null): ?>
					<div class="auth_header">
						<div class="auth_icon_badge" aria-hidden="true">
							<i class="material-icons">lock</i>
						</div>
						<h1 class="auth_title">Imposta nuova password</h1>
						<p class="auth_subtitle">Scegli una nuova password per il tuo account</p>
					</div>

					<div id="chpwd_feedback" class="auth_alert" role="alert" hidden>
						<i class="material-icons" id="chpwd_feedback_icon" aria-hidden="true">info_outline</i>
						<span id="chpwd_feedback_text"></span>
					</div>

					<form id="myform" class="auth_form" method="post" action="#">
						<div class="auth_field">
							<label class="auth_label" for="pwd1">Nuova password</label>
							<div class="auth_input_wrap">
								<i class="material-icons auth_input_icon" aria-hidden="true">lock_outline</i>
								<input required autofocus autocomplete="new-password" type="password" id="pwd1" name="pwd1" class="auth_input auth_input--has_toggle" placeholder="Almeno 8 caratteri">
								<button type="button" class="auth_pwd_toggle" data-toggle-pwd="pwd1" aria-label="Mostra password" title="Mostra o nascondi password">
									<i class="material-icons" aria-hidden="true">visibility</i>
								</button>
							</div>
							<p class="auth_hint">La password deve contenere almeno 8 caratteri.</p>
						</div>

						<div class="auth_field">
							<label class="auth_label" for="pwd2">Conferma password</label>
							<div class="auth_input_wrap">
								<i class="material-icons auth_input_icon" aria-hidden="true">lock_outline</i>
								<input required autocomplete="new-password" type="password" id="pwd2" name="pwd2" class="auth_input auth_input--has_toggle" placeholder="Ripeti la nuova password">
								<button type="button" class="auth_pwd_toggle" data-toggle-pwd="pwd2" aria-label="Mostra password" title="Mostra o nascondi password">
									<i class="material-icons" aria-hidden="true">visibility</i>
								</button>
							</div>
						</div>

						<button type="submit" class="auth_submit_btn" id="login_button">
							<i class="material-icons" aria-hidden="true">check</i>
							<span>Salva nuova password</span>
						</button>
					</form>

					<div class="auth_links auth_links--center">
						<a href="index.php" class="auth_link auth_link--muted">
							<i class="material-icons" aria-hidden="true">arrow_back</i>
							<span>Torna al login</span>
						</a>
					</div>
				<?php else: ?>
					<div class="auth_header">
						<div class="auth_icon_badge auth_icon_badge--warn" aria-hidden="true">
							<i class="material-icons">warning</i>
						</div>
						<h1 class="auth_title">Link non valido o scaduto</h1>
						<p class="auth_subtitle">Non &egrave; possibile completare il recupero con questo indirizzo</p>
					</div>

					<div class="auth_alert auth_alert--warn">
						<i class="material-icons" aria-hidden="true">schedule</i>
						<span>L'indirizzo utilizzato non &egrave; pi&ugrave; valido oppure sono trascorse pi&ugrave; di 24 ore dalla richiesta. Effettua una nuova richiesta di recupero.</span>
					</div>

					<a href="pwd_request.php" class="auth_submit_btn">
						<i class="material-icons" aria-hidden="true">vpn_key</i>
						<span>Richiedi un nuovo link</span>
					</a>

					<div class="auth_links auth_links--center">
						<a href="<?php echo htmlspecialchars(ROOT_SITE, ENT_QUOTES, 'UTF-8') ?>" class="auth_link auth_link--muted">
							<i class="material-icons" aria-hidden="true">arrow_back</i>
							<span>Torna al login</span>
						</a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.js"></script>
<script type="text/javascript">
	(function () {
		var form = document.getElementById('myform');
		if (form) {
			form.addEventListener('submit', function (event) {
				event.preventDefault();
				registra();
			});
		}

		var toggles = document.querySelectorAll('[data-toggle-pwd]');
		for (var i = 0; i < toggles.length; i++) {
			toggles[i].addEventListener('click', function () {
				var targetId = this.getAttribute('data-toggle-pwd');
				var input = document.getElementById(targetId);
				if (!input) return;
				var icon = this.querySelector('i.material-icons');
				if (input.type === 'password') {
					input.type = 'text';
					if (icon) icon.textContent = 'visibility_off';
					this.setAttribute('aria-label', 'Nascondi password');
				} else {
					input.type = 'password';
					if (icon) icon.textContent = 'visibility';
					this.setAttribute('aria-label', 'Mostra password');
				}
			});
		}
	})();

	var show_chpwd_feedback = function (type, message) {
		var box = document.getElementById('chpwd_feedback');
		var icon = document.getElementById('chpwd_feedback_icon');
		var text = document.getElementById('chpwd_feedback_text');
		if (!box || !text) {
			j_alert(type === 'success' ? 'alert' : 'error', message);
			return;
		}
		box.className = 'auth_alert ' + (type === 'success' ? 'auth_alert--success' : 'auth_alert--error');
		if (icon) {
			icon.textContent = type === 'success' ? 'check_circle_outline' : 'error_outline';
		}
		text.textContent = message;
		box.hidden = false;
	};

	var registra = function () {
		var pwd1 = document.getElementById('pwd1').value;
		var pwd2 = document.getElementById('pwd2').value;
		if (pwd1 === '' || pwd1.length < 8) {
			show_chpwd_feedback('error', 'Password non valida: inserisci almeno 8 caratteri.');
			return false;
		}
		if (pwd1 !== pwd2) {
			show_chpwd_feedback('error', 'Le password inserite sono differenti. Ricontrolla.');
			return false;
		}

		var btn = document.getElementById('login_button');
		var btnSpan = btn ? btn.querySelector('span') : null;
		if (btn) btn.disabled = true;
		if (btnSpan) btnSpan.textContent = 'Salvataggio...';

		var resetBtn = function () {
			if (btn) btn.disabled = false;
			if (btnSpan) btnSpan.textContent = 'Salva nuova password';
		};

		var token = <?php echo json_encode($raw_token ?? ''); ?>;
		var xhr = new XMLHttpRequest();
		var formData = new FormData();

		xhr.open('post', 'password_manager.php');
		formData.append('token', token);
		formData.append('action', 'change');
		formData.append('new_pwd', pwd1);

		xhr.responseType = 'json';
		xhr.onerror = function () {
			resetBtn();
			show_chpwd_feedback('error', 'Errore di rete: impossibile aggiornare la password.');
		};
		xhr.onreadystatechange = function () {
			var DONE = 4;
			var OK = 200;
			if (xhr.readyState === DONE) {
				if (xhr.status === OK && xhr.response) {
					if (xhr.response.status === 'ok') {
						show_chpwd_feedback('success', (xhr.response.message || 'Password aggiornata.') + ' Reindirizzamento al login...');
						setTimeout(function () {
							window.location = 'index.php';
						}, 2000);
					} else {
						resetBtn();
						show_chpwd_feedback('error', xhr.response.message || 'Operazione non completata.');
					}
				} else {
					resetBtn();
					var errMsg = (xhr.response && xhr.response.message)
						? xhr.response.message
						: ('Errore di comunicazione (' + xhr.status + ')');
					show_chpwd_feedback('error', errMsg);
				}
			}
		};
		xhr.send(formData);
	};
</script>
</body>
</html>
