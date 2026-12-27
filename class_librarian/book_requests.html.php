<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Richieste acquisto — Classe <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?></title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('class_librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js"></script>
	<style>
		.req_status_badge {
			display: inline-flex;
			align-items: center;
			padding: 2px 9px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
			line-height: 1.4;
			white-space: nowrap;
		}
		.req_status_badge--pending { background: #fff8e1; color: #8c6d00; }
		.req_status_badge--approved { background: #e3f2fd; color: #1565c0; }
		.req_status_badge--acquired { background: #e8f5e9; color: #2e7d32; }
		.req_status_badge--rejected { background: #ffebee; color: #c62828; }
		.req_card_notes {
			margin-top: 6px;
			padding: 6px 10px;
			border-left: 3px solid var(--main-200, #9fa8da);
			background: #f8f9fa;
			border-radius: 0 6px 6px 0;
			font-size: 13px;
			color: #455a64;
			word-break: break-word;
		}
		.req_icon_badge {
			width: 42px;
			height: 42px;
			border-radius: 10px;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
			background: var(--main-50, #e8eaf6);
			color: var(--main-700, #303f9f);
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
					<h1>Richieste acquisto — Classe <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?></h1>
					<p>
						Proponi nuovi libri al docente bibliotecario per te o per un compagno di classe e monitora lo stato delle richieste della sezione.
					</p>
				</div>
				<a href="catalog.php" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">search</i>
					<span>Cerca nel catalogo</span>
				</a>
			</div>

			<div class="admin_form_card" style="margin-bottom: 24px;">
				<form method="post" id="cl_book_req_form" class="admin_form">
					<h2 class="admin_form_section_title">
						<i class="material-icons" aria-hidden="true">bookmark_add</i>
						<span>Nuova richiesta per la classe</span>
					</h2>

					<div class="admin_form_row_2col">
						<div class="admin_field">
							<label for="cl_student_uid">Richiedente *</label>
							<select id="cl_student_uid" name="student_uid" required>
								<?php foreach ($classmates as $cm):
									$cmUid = (int) $cm['uid'];
									$cmLabel = trim((string) ($cm['lastname'] ?? '') . ' ' . (string) ($cm['firstname'] ?? ''));
									if ($cmUid === $actorUid) {
										$cmLabel .= ' (tu)';
									}
								?>
									<option value="<?php echo $cmUid; ?>"<?php echo $cmUid === $actorUid ? ' selected' : ''; ?>>
										<?php echo htmlspecialchars($cmLabel, ENT_QUOTES, 'UTF-8'); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="admin_field">
							<label for="cl_req_isbn">ISBN (opzionale)</label>
							<input type="text" id="cl_req_isbn" name="isbn" maxlength="32" placeholder="es. 9788804668237">
						</div>
					</div>

					<div class="admin_form_row_2col">
						<div class="admin_field">
							<label for="cl_req_title">Titolo del libro *</label>
							<input type="text" id="cl_req_title" name="title" maxlength="200" required placeholder="es. Il barone rampante">
						</div>
						<div class="admin_field">
							<label for="cl_req_author">Autore</label>
							<input type="text" id="cl_req_author" name="author" maxlength="160" placeholder="es. Italo Calvino">
						</div>
					</div>

					<div class="admin_field">
						<label for="cl_req_notes">Note o motivazione (opzionale)</label>
						<textarea id="cl_req_notes" name="notes" rows="3" maxlength="400" placeholder="Es. libro richiesto per il club di lettura della classe, collana specifica, ecc."></textarea>
					</div>

					<div class="admin_form_actions" style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px;">
						<button type="submit" class="admin_btn_primary" id="cl_req_submit_btn">
							<i class="material-icons" aria-hidden="true">send</i>
							<span>Invia richiesta</span>
						</button>
					</div>
				</form>
			</div>

			<div class="admin_dash_section_head" style="margin-bottom: 12px;">
				<h2>Richieste della classe <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?> (<?php echo count($classRequests); ?>)</h2>
			</div>

			<?php if (count($classRequests) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">inbox</i>
					<h3>Nessuna richiesta della classe</h3>
					<p>Le proposte di acquisto inviate da te o dai tuoi compagni appariranno in questo elenco.</p>
				</div>
			<?php else: ?>
				<div class="loan_list">
					<?php foreach ($classRequests as $req):
						$reqId = (int) $req['id'];
						$status = (string) ($req['status'] ?? 'pending');
						$statusLabel = $statusLabels[$status] ?? $status;
						$title = (string) ($req['title'] ?? '');
						$author = trim((string) ($req['author'] ?? ''));
						$isbn = trim((string) ($req['isbn'] ?? ''));
						$notes = trim((string) ($req['notes'] ?? ''));
						$studName = trim((string) ($req['student_last'] ?? '') . ' ' . (string) ($req['student_first'] ?? ''));
						$createdAt = !empty($req['created_at']) ? date('d/m/Y H:i', strtotime((string) $req['created_at'])) : '';
					?>
						<div class="loan_card_row">
							<span class="req_icon_badge" aria-hidden="true">
								<i class="material-icons">menu_book</i>
							</span>
							<div class="loan_card_main">
								<div class="loan_card_top">
									<span class="loan_card_title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
									<span class="req_status_badge req_status_badge--<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
										<?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
									</span>
									<?php if ($isbn !== ''): ?>
										<span class="admin_code_pill">ISBN <?php echo htmlspecialchars($isbn, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
								</div>
								<div class="loan_card_meta">
									<?php if ($studName !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">person</i><strong><?php echo htmlspecialchars($studName, ENT_QUOTES, 'UTF-8'); ?></strong></span>
									<?php endif; ?>
									<?php if ($author !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">edit</i><?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
									<?php if ($createdAt !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">schedule</i><?php echo htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
								</div>
								<?php if ($notes !== ''): ?>
									<div class="req_card_notes"><?php echo htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</div>
							<?php if ($status === 'pending'): ?>
								<div class="loan_card_actions">
									<button type="button" class="admin_btn_danger_ghost js-cancel-req" data-id="<?php echo $reqId; ?>" data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" title="Annulla richiesta">
										<i class="material-icons" aria-hidden="true">delete_outline</i>
										<span>Annulla</span>
									</button>
								</div>
							<?php endif; ?>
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
			var pendingCancelId = null;

			document.addEventListener('DOMContentLoaded', function () {
				var form = document.getElementById('cl_book_req_form');
				var submitBtn = document.getElementById('cl_req_submit_btn');
				if (form) {
					form.addEventListener('submit', function (ev) {
						ev.preventDefault();
						var titleEl = document.getElementById('cl_req_title');
						if (!titleEl || (titleEl.value || '').trim() === '') {
							j_alert("error", "Inserisci almeno il titolo del libro.");
							return;
						}
						var span = submitBtn ? submitBtn.querySelector('span') : null;
						var orig = span ? span.textContent : 'Invia richiesta';
						if (submitBtn) submitBtn.disabled = true;
						if (span) span.textContent = 'Invio in corso...';

						var xhr = new XMLHttpRequest();
						var formData = new FormData(form);
						formData.append('action', 'create');
						xhr.open('post', 'book_request_manager.php');
						xhr.responseType = 'json';
						xhr.onerror = function () {
							if (submitBtn) submitBtn.disabled = false;
							if (span) span.textContent = orig;
							j_alert("error", "Errore di rete durante l'invio.");
						};
						xhr.onreadystatechange = function () {
							if (xhr.readyState === 4) {
								if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
									j_alert("alert", xhr.response.message || "Richiesta registrata!");
									window.setTimeout(function () {
										window.location.reload();
									}, 900);
								} else {
									if (submitBtn) submitBtn.disabled = false;
									if (span) span.textContent = orig;
									var msg = (xhr.response && xhr.response.message)
										? xhr.response.message
										: ("Impossibile inviare la richiesta (" + xhr.status + ")");
									j_alert("error", msg);
								}
							}
						};
						xhr.send(formData);
					});
				}

				document.querySelectorAll('.js-cancel-req').forEach(function (btn) {
					btn.addEventListener('click', function () {
						pendingCancelId = btn.getAttribute('data-id');
						var title = btn.getAttribute('data-title') || 'questa richiesta';
						j_alert("confirm", "Vuoi annullare la richiesta per \"" + title + "\"?");
					});
				});

				var okBtn = document.getElementById('okbutton');
				if (okBtn) {
					okBtn.addEventListener('click', function (ev) {
						if (pendingCancelId !== null) {
							ev.preventDefault();
							var idToCancel = pendingCancelId;
							pendingCancelId = null;
							fade('overlay', 'out', 0.1, 0);
							fade('confirm', 'out', 0.25, 0);

							var xhr = new XMLHttpRequest();
							var fd = new FormData();
							fd.append('action', 'cancel');
							fd.append('id', idToCancel);
							xhr.open('post', 'book_request_manager.php');
							xhr.responseType = 'json';
							xhr.onerror = function () {
								j_alert("error", "Errore di rete durante l'annullamento.");
							};
							xhr.onreadystatechange = function () {
								if (xhr.readyState === 4) {
									if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
										j_alert("alert", xhr.response.message || "Richiesta annullata");
										window.setTimeout(function () {
											window.location.reload();
										}, 800);
									} else {
										var msg = (xhr.response && xhr.response.message)
											? xhr.response.message
											: "Impossibile annullare la richiesta.";
										j_alert("error", msg);
									}
								}
							};
							xhr.send(fd);
						}
					});
				}

				var cancelBtn = document.getElementById('nobutton');
				if (cancelBtn) {
					cancelBtn.addEventListener('click', function () {
						pendingCancelId = null;
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>
