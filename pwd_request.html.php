<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>E-Library — Recupera password</title>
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
				<div class="auth_header">
					<div class="auth_icon_badge" aria-hidden="true">
						<i class="material-icons">vpn_key</i>
					</div>
					<h1 class="auth_title">Recupera password</h1>
					<p class="auth_subtitle">Inserisci l'email con cui ti sei registrato per ricevere le istruzioni</p>
				</div>

				<div class="auth_alert auth_alert--info">
					<i class="material-icons" aria-hidden="true">info_outline</i>
					<span>Riceverai un'email con un link valido 24 ore per impostare una nuova password.</span>
				</div>

				<div id="pwdreq_feedback" class="auth_alert" role="alert" hidden>
					<i class="material-icons" id="pwdreq_feedback_icon" aria-hidden="true">info_outline</i>
					<span id="pwdreq_feedback_text"></span>
				</div>

				<form id="myformreq" class="auth_form" action="password_manager.php" method="post">
					<div class="auth_field">
						<label class="auth_label" for="my-username">Indirizzo email</label>
						<div class="auth_input_wrap">
							<i class="material-icons auth_input_icon" aria-hidden="true">mail_outline</i>
							<input required autofocus autocomplete="email" type="email" id="my-username" name="my-username" class="auth_input" placeholder="nome.cognome@scuola.edu.it">
						</div>
					</div>

					<button type="submit" class="auth_submit_btn" id="login_button">
						<i class="material-icons" aria-hidden="true">send</i>
						<span>Invia istruzioni</span>
					</button>
				</form>

				<div class="auth_links auth_links--center" id="pwd_req">
					<a href="index.php" class="auth_link auth_link--muted">
						<i class="material-icons" aria-hidden="true">arrow_back</i>
						<span>Torna al login</span>
					</a>
				</div>
			</div>
		</div>
	</section>
	<?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.js"></script>
<script>
	(function() {
		var form = document.getElementById('myformreq');
		if (form) {
			form.addEventListener('submit', function (event) {
				event.preventDefault();
				send_email();
			});
		}
	})();

	var show_feedback = function (type, message) {
		var box = document.getElementById('pwdreq_feedback');
		var icon = document.getElementById('pwdreq_feedback_icon');
		var text = document.getElementById('pwdreq_feedback_text');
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

	var send_email = function () {
		var mail = document.getElementById('my-username').value.trim();
		if (!mail) {
			show_feedback('error', 'Inserisci un indirizzo email valido.');
			return;
		}

		var btn = document.getElementById('login_button');
		var btnSpan = btn ? btn.querySelector('span') : null;
		if (btn) btn.disabled = true;
		if (btnSpan) btnSpan.textContent = 'Invio in corso...';

		var resetBtn = function () {
			if (btn) btn.disabled = false;
			if (btnSpan) btnSpan.textContent = 'Invia istruzioni';
		};

		var xhr = new XMLHttpRequest();
		var formData = new FormData();

		xhr.open('post', 'password_manager.php');
		formData.append('email', mail);
		formData.append('action', 'sendmail');
		xhr.responseType = 'json';
		xhr.onerror = function () {
			resetBtn();
			show_feedback('error', 'Errore di rete: impossibile inviare la richiesta.');
		};
		xhr.onreadystatechange = function () {
			var DONE = 4;
			var OK = 200;
			if (xhr.readyState === DONE) {
				resetBtn();
				if (xhr.status === OK && xhr.response) {
					if (xhr.response.status === 'ok') {
						show_feedback('success', xhr.response.message || 'Email inviata con successo.');
					} else {
						show_feedback('error', xhr.response.message || 'Operazione non completata.');
					}
				} else {
					var errMsg = (xhr.response && xhr.response.message)
						? xhr.response.message
						: ('Errore di comunicazione (' + xhr.status + ')');
					show_feedback('error', errMsg);
				}
			}
		};
		xhr.send(formData);
	};
</script>
</body>
</html>