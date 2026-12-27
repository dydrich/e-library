<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Sicurezza account (2FA) — E-Library</title>
	<link rel="stylesheet" href="css/general.css">
	<link rel="stylesheet" href="css/site_themes/<?php echo getTheme('base'); ?>/theme.css?v=1">
	<link rel="stylesheet" href="css/base/reg.css?v=15">
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<script src="https://unpkg.com/qrcode-generator@1.4.4/qrcode.js"></script>
	<script src="js/page.js?v=2"></script>
	<style>
		body.tfa_body {
			background: #f4f6f9;
			margin: 0;
			min-height: 100vh;
			font-family: Roboto, "Segoe UI", system-ui, sans-serif;
		}
		.tfa_topbar {
			background: #fff;
			border-bottom: 1px solid #e2e8f0;
			padding: 12px 24px;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 12px;
		}
		.tfa_topbar_brand {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			font-weight: 700;
			color: #1e293b;
			text-decoration: none;
		}
		.tfa_container {
			max-width: 720px;
			margin: 28px auto;
			padding: 0 16px 40px 16px;
		}
		.tfa_card {
			background: #fff;
			border: 1px solid #e2e8f0;
			border-radius: 14px;
			padding: 22px 24px;
			margin-bottom: 18px;
			box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
		}
		.tfa_status_pill {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			padding: 4px 12px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 700;
		}
		.tfa_status_pill--on { background: #e8f5e9; color: #2e7d32; }
		.tfa_status_pill--off { background: #f1f5f9; color: #64748b; }
		.tfa_qr_wrap {
			display: flex;
			flex-wrap: wrap;
			gap: 20px;
			align-items: center;
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 12px;
			padding: 16px;
			margin: 14px 0;
		}
		.tfa_qr_box {
			background: #fff;
			padding: 10px;
			border-radius: 8px;
			border: 1px solid #e2e8f0;
			line-height: 0;
		}
		.tfa_secret {
			font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
			font-size: 14px;
			font-weight: 600;
			letter-spacing: 0.08em;
			background: #fff;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			padding: 6px 10px;
			display: inline-block;
			user-select: all;
		}
		.tfa_codes_grid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
			gap: 8px;
			margin: 14px 0;
		}
		.tfa_code_chip {
			font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
			font-size: 14px;
			font-weight: 700;
			text-align: center;
			background: #f8fafc;
			border: 1px solid #cbd5e1;
			border-radius: 8px;
			padding: 8px;
			color: #0f172a;
		}
		.tfa_msg {
			padding: 10px 14px;
			border-radius: 9px;
			font-size: 13px;
			margin-bottom: 14px;
			display: none;
		}
		.tfa_msg--ok { background: #e8f5e9; color: #1b5e20; border: 1px solid #a5d6a7; display: block; }
		.tfa_msg--err { background: #ffebee; color: #b71c1c; border: 1px solid #ef9a9a; display: block; }
		.tfa_input {
			padding: 8px 12px;
			border: 1px solid #cbd5e1;
			border-radius: 8px;
			font-size: 14px;
			letter-spacing: 0.1em;
			width: 180px;
		}
		@media print {
			.tfa_topbar, .tfa_no_print { display: none !important; }
			.tfa_card { border: none; box-shadow: none; }
		}
	</style>
</head>
<body class="tfa_body">
<?php echo csrf_script(); ?>
<header class="tfa_topbar">
	<a href="welcome.php" class="tfa_topbar_brand">
		<i class="material-icons" aria-hidden="true">verified_user</i>
		<span>e-Library · Sicurezza account (2FA)</span>
	</a>
	<a href="welcome.php" class="admin_btn_ghost">
		<i class="material-icons" aria-hidden="true">arrow_back</i>
		<span>Torna alle aree</span>
	</a>
</header>

<main class="tfa_container">
	<div id="tfa_feedback" class="tfa_msg" role="status"></div>

	<div class="tfa_card">
		<div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
			<div>
				<h1 style="margin: 0 0 4px 0; font-size: 20px; color: #0f172a;">Autenticazione a due fattori (2FA)</h1>
				<p style="margin: 0; font-size: 13px; color: #64748b;">
					Account: <strong><?php echo htmlspecialchars((string) $user->getUsername(), ENT_QUOTES, 'UTF-8'); ?></strong> ·
					Policy: <?php echo htmlspecialchars($policyLabel, ENT_QUOTES, 'UTF-8'); ?>
				</p>
			</div>
			<?php if ($isEnabled): ?>
				<span class="tfa_status_pill tfa_status_pill--on">
					<i class="material-icons" aria-hidden="true" style="font-size: 15px;">check_circle</i>
					<span>2FA Attiva</span>
				</span>
			<?php else: ?>
				<span class="tfa_status_pill tfa_status_pill--off">
					<i class="material-icons" aria-hidden="true" style="font-size: 15px;">lock_open</i>
					<span>Non attiva</span>
				</span>
			<?php endif; ?>
		</div>
		<p style="margin: 12px 0 0 0; font-size: 13px; color: #475569; line-height: 1.5;">
			Aggiunge un codice temporaneo a 6 cifre (Google Authenticator, Microsoft Authenticator, Authy, Bitwarden o FreeOTP) oltre alla password.
			<?php if ($mailEnabled): ?>
				In caso di necessità potrai richiedere anche un codice OTP monouso via email al login.
			<?php endif; ?>
		</p>
	</div>

	<div id="recovery_codes_card" class="tfa_card" style="display: none; border-top: 4px solid #0284c7;">
		<h2 style="margin: 0 0 6px 0; font-size: 17px; color: #0f172a;">Salva i tuoi codici di recupero monouso</h2>
		<p style="margin: 0; font-size: 13px; color: #475569;">
			Questi codici sono mostrati <strong>una sola volta</strong>. Ogni codice permette un accesso di emergenza se non hai accesso all'app Authenticator.
		</p>
		<div id="recovery_codes_grid" class="tfa_codes_grid"></div>
		<div class="tfa_no_print" style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px;">
			<button type="button" class="admin_btn_soft" onclick="copyRecoveryCodes()">
				<i class="material-icons" aria-hidden="true">content_copy</i>
				<span>Copia codici</span>
			</button>
			<button type="button" class="admin_btn_ghost" onclick="window.print()">
				<i class="material-icons" aria-hidden="true">print</i>
				<span>Stampa</span>
			</button>
			<a href="account_2fa.php" class="admin_btn_primary" style="margin-left: auto;">
				<span>Ho salvato i codici</span>
			</a>
		</div>
	</div>

	<?php if (!$isEnabled): ?>
		<div class="tfa_card" id="enroll_start_card">
			<h2 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a;">Attiva la protezione 2FA</h2>
			<p style="margin: 0 0 14px 0; font-size: 13px; color: #475569;">
				Clicca il pulsante qui sotto per generare il codice QR da inquadrare con la tua app Authenticator.
			</p>
			<button type="button" class="admin_btn_primary" id="btn_start_2fa" onclick="startEnrollment()">
				<i class="material-icons" aria-hidden="true">qr_code_2</i>
				<span>Attiva 2FA</span>
			</button>
		</div>

		<div class="tfa_card" id="enroll_verify_card" style="display: none;">
			<h2 style="margin: 0 0 6px 0; font-size: 16px; color: #0f172a;">1. Inquadra il QR code con la tua app Authenticator</h2>
			<div class="tfa_qr_wrap">
				<div id="tfa_qr_box" class="tfa_qr_box"></div>
				<div style="flex: 1 1 220px;">
					<div style="font-size: 12px; color: #64748b; margin-bottom: 4px;">Oppure inserisci manualmente questa chiave:</div>
					<div id="tfa_secret_text" class="tfa_secret"></div>
				</div>
			</div>
			<h2 style="margin: 14px 0 6px 0; font-size: 16px; color: #0f172a;">2. Inserisci il codice a 6 cifre generato dall'app</h2>
			<form onsubmit="confirmEnrollment(event)" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
				<input type="text" id="enroll_code" class="tfa_input" placeholder="123456" maxlength="10" autocomplete="one-time-code" required>
				<button type="submit" class="admin_btn_primary" id="btn_confirm_2fa">
					<i class="material-icons" aria-hidden="true">check_circle</i>
					<span>Conferma e attiva</span>
				</button>
			</form>
		</div>
	<?php else: ?>
		<div class="tfa_card tfa_no_print">
			<h2 style="margin: 0 0 6px 0; font-size: 16px; color: #0f172a;">Stato configurazione</h2>
			<p style="margin: 0 0 10px 0; font-size: 13px; color: #475569;">
				<?php if ($confirmedAt !== ''): ?>
					Attivata il <strong><?php echo htmlspecialchars($confirmedAt, ENT_QUOTES, 'UTF-8'); ?></strong> ·
				<?php endif; ?>
				Codici di recupero disponibili: <strong><?php echo (int) $unusedRecoveryCount; ?></strong>
			</p>
			<div style="border-top: 1px solid #eef2f5; padding-top: 14px; margin-top: 12px;">
				<label for="manage_code" style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">
					Inserisci un codice Authenticator a 6 cifre (o un codice di recupero per la disattivazione)
				</label>
				<div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
					<input type="text" id="manage_code" class="tfa_input" placeholder="123456" maxlength="20" autocomplete="one-time-code">
					<button type="button" class="admin_btn_soft" onclick="regenerateCodes()">
						<i class="material-icons" aria-hidden="true">refresh</i>
						<span>Rigenera codici</span>
					</button>
					<button type="button" class="admin_btn_danger_ghost" onclick="disableTwoFactor()">
						<i class="material-icons" aria-hidden="true">no_encryption</i>
						<span>Disattiva 2FA</span>
					</button>
				</div>
			</div>
		</div>
	<?php endif; ?>
</main>

<script>
(function () {
	var lastRecoveryCodes = [];

	function showMsg(text, isOk) {
		var el = document.getElementById('tfa_feedback');
		if (!el) return;
		el.textContent = text;
		el.className = 'tfa_msg ' + (isOk ? 'tfa_msg--ok' : 'tfa_msg--err');
	}

	function postForm(data, onDone) {
		var xhr = new XMLHttpRequest();
		xhr.open('POST', 'account_2fa_manager.php', true);
		xhr.responseType = 'json';
		var fd = new FormData();
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		xhr.onreadystatechange = function () {
			if (xhr.readyState !== 4) return;
			onDone(xhr.status, xhr.response || {});
		};
		xhr.send(fd);
	}

	function renderRecoveryCodes(codes) {
		lastRecoveryCodes = codes || [];
		var grid = document.getElementById('recovery_codes_grid');
		var card = document.getElementById('recovery_codes_card');
		if (!grid || !card) return;
		grid.innerHTML = '';
		lastRecoveryCodes.forEach(function (c) {
			var div = document.createElement('div');
			div.className = 'tfa_code_chip';
			div.textContent = c;
			grid.appendChild(div);
		});
		card.style.display = 'block';
	}

	window.copyRecoveryCodes = function () {
		if (!lastRecoveryCodes.length) return;
		var text = lastRecoveryCodes.join('\n');
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(function () {
				showMsg('Codici di recupero copiati negli appunti.', true);
			});
		} else {
			showMsg('Seleziona e copia manualmente i codici qui sotto.', true);
		}
	};

	window.startEnrollment = function () {
		var btn = document.getElementById('btn_start_2fa');
		if (btn) btn.disabled = true;
		postForm({ action: 'start' }, function (status, resp) {
			if (btn) btn.disabled = false;
			if (status !== 200 || resp.status !== 'ok') {
				showMsg(resp.message || 'Errore durante l\'avvio.', false);
				return;
			}
			document.getElementById('enroll_start_card').style.display = 'none';
			document.getElementById('enroll_verify_card').style.display = 'block';
			document.getElementById('tfa_secret_text').textContent = resp.secret || '';
			var qrBox = document.getElementById('tfa_qr_box');
			if (qrBox && typeof qrcode === 'function' && resp.otpauth_uri) {
				var qr = qrcode(0, 'M');
				qr.addData(resp.otpauth_uri);
				qr.make();
				qrBox.innerHTML = qr.createSvgTag(4, 2);
			}
			var codeInput = document.getElementById('enroll_code');
			if (codeInput) codeInput.focus();
		});
	};

	window.confirmEnrollment = function (ev) {
		ev.preventDefault();
		var code = (document.getElementById('enroll_code').value || '').trim();
		if (!code) return;
		var btn = document.getElementById('btn_confirm_2fa');
		if (btn) btn.disabled = true;
		postForm({ action: 'confirm', code: code }, function (status, resp) {
			if (btn) btn.disabled = false;
			if (status !== 200 || resp.status !== 'ok') {
				showMsg(resp.message || 'Codice non valido.', false);
				return;
			}
			document.getElementById('enroll_verify_card').style.display = 'none';
			showMsg(resp.message || '2FA attivata con successo!', true);
			renderRecoveryCodes(resp.recovery_codes || []);
		});
	};

	window.regenerateCodes = function () {
		var code = (document.getElementById('manage_code').value || '').trim();
		if (!code) {
			showMsg('Inserisci prima il codice a 6 cifre dall\'app Authenticator.', false);
			return;
		}
		postForm({ action: 'regenerate_codes', code: code }, function (status, resp) {
			if (status !== 200 || resp.status !== 'ok') {
				showMsg(resp.message || 'Impossibile rigenerare i codici.', false);
				return;
			}
			document.getElementById('manage_code').value = '';
			showMsg(resp.message || 'Nuovi codici generati.', true);
			renderRecoveryCodes(resp.recovery_codes || []);
		});
	};

	window.disableTwoFactor = function () {
		var code = (document.getElementById('manage_code').value || '').trim();
		if (!code) {
			showMsg('Inserisci prima un codice Authenticator o di recupero.', false);
			return;
		}
		postForm({ action: 'disable', code: code }, function (status, resp) {
			if (status !== 200 || resp.status !== 'ok') {
				showMsg(resp.message || 'Impossibile disattivare la 2FA.', false);
				return;
			}
			showMsg(resp.message || '2FA disattivata.', true);
			window.setTimeout(function () { window.location.reload(); }, 900);
		});
	};
})();
</script>
</body>
</html>
