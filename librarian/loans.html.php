<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Prestiti e prenotazioni — Area Biblioteca</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
					<h1>Prestiti e prenotazioni</h1>
					<p>
						Conferma la consegna dei libri prenotati dai bibliotecari di classe, registra le restituzioni o avvia un prestito diretto.
						<?php
						$lim = (int) $loanConfig['max_loans_per_student'];
						$maxRen = (int) ($loanConfig['max_renewals_per_loan'] ?? 1);
						$renDays = (int) ($loanConfig['renewal_days'] ?? 15);
						echo ' · Limite: ' . ($lim > 0 ? ($lim . ($lim === 1 ? ' libro' : ' libri') . '/alunno') : 'illimitato');
						echo ' · Durata prestito: ' . (int) $loanConfig['loan_days'] . ' gg';
						echo ' · Rinnovi: ' . ($maxRen > 0 ? ('max ' . $maxRen . ' (+' . $renDays . ' gg)') : 'disabilitati');
						?>
					</p>
				</div>
				<button type="button" class="admin_btn_primary" id="open_direct_loan_btn">
					<i class="material-icons" aria-hidden="true">add</i>
					<span>Nuovo prestito diretto</span>
				</button>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra prestiti e prenotazioni">
					<a href="loans.php?status=reserved" class="admin_filter_pill<?php echo $filterStatus === 'reserved' ? ' is_active' : ''; ?>">
						<span>Prenotazioni in attesa</span>
						<span class="admin_pill_count"><?php echo $counts['reserved']; ?></span>
					</a>
					<a href="loans.php?status=active" class="admin_filter_pill<?php echo $filterStatus === 'active' ? ' is_active' : ''; ?>">
						<span>Prestiti in corso</span>
						<span class="admin_pill_count"><?php echo $counts['active']; ?></span>
					</a>
					<a href="loans.php?status=overdue" class="admin_filter_pill<?php echo $filterStatus === 'overdue' ? ' is_active' : ''; ?>">
						<span>In ritardo</span>
						<span class="admin_pill_count"><?php echo $counts['overdue']; ?></span>
					</a>
					<a href="loans.php?status=history" class="admin_filter_pill<?php echo $filterStatus === 'history' ? ' is_active' : ''; ?>">
						<span>Storico</span>
						<span class="admin_pill_count"><?php echo $counts['history']; ?></span>
					</a>
				</div>

				<div class="admin_search_box">
					<i class="material-icons" aria-hidden="true">search</i>
					<input type="search" id="loan_search" placeholder="Cerca per libro, inventario, alunno o classe..." aria-label="Cerca prestiti">
				</div>
			</div>

			<?php if (count($loans) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">swap_horiz</i>
					<h3>Nessun elemento in questa vista</h3>
					<p>
						<?php if ($filterStatus === 'reserved'): ?>
							Non ci sono prenotazioni in attesa di consegna al momento.
						<?php elseif ($filterStatus === 'active'): ?>
							Non ci sono prestiti attualmente in corso.
						<?php elseif ($filterStatus === 'overdue'): ?>
							Ottimo! Nessun prestito risulta scaduto.
						<?php else: ?>
							Lo storico dei prestiti e delle prenotazioni concluse è vuoto.
						<?php endif; ?>
					</p>
				</div>
			<?php else: ?>
				<div class="loan_list" id="loans_list">
					<?php foreach ($loans as $loan):
						$loanId = (int) $loan['id'];
						$status = (string) $loan['status'];
						$title = (string) ($loan['title'] ?? 'Senza titolo');
						$author = trim((string) ($loan['author'] ?? ''));
						$inventory = trim((string) ($loan['inventory'] ?? ''));
						$studName = trim((string) ($loan['student_last'] ?? '') . ' ' . (string) ($loan['student_first'] ?? ''));
						$reqName = trim((string) ($loan['req_last'] ?? '') . ' ' . (string) ($loan['req_first'] ?? ''));
						$classCode = trim((string) ($loan['class_year'] ?? '') . (string) ($loan['class_section'] ?? ''));
						$coverFile = basename((string) ($loan['cover'] ?? 'blankbook_th.jpg'));
						$notes = trim((string) ($loan['notes'] ?? ''));

						$locParts = [];
						if (!empty($loan['room_name'])) $locParts[] = $loan['room_name'];
						if (!empty($loan['bookcase_name'])) $locParts[] = $loan['bookcase_name'];
						if ((int) ($loan['shelf'] ?? 0) > 0) $locParts[] = 'Sc. ' . (int) $loan['shelf'];
						$locText = implode(' · ', $locParts);

						$isOverdue = ($status === 'active' && !empty($loan['due_date']) && strtotime($loan['due_date']) < time());
						$searchBlob = strtolower($title . ' ' . $author . ' ' . $inventory . ' ' . $studName . ' ' . $classCode . ' ' . $reqName . ' ' . $notes);
					?>
						<div class="loan_card_row" data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">
							<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="loan_card_cover" loading="lazy">
							<div class="loan_card_main">
								<div class="loan_card_top">
									<span class="loan_card_title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php if ($inventory !== ''): ?>
										<span class="admin_code_pill"><?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
									<?php if ($classCode !== ''): ?>
										<span class="loan_badge loan_badge--class">Classe <?php echo htmlspecialchars($classCode, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
								</div>
								<div class="loan_card_meta">
									<span><i class="material-icons" aria-hidden="true">person</i><strong><?php echo htmlspecialchars($studName, ENT_QUOTES, 'UTF-8'); ?></strong></span>
									<?php if ($reqName !== '' && (int) ($loan['requested_by_uid'] ?? 0) !== (int) ($loan['handled_by_uid'] ?? 0)): ?>
										<span><i class="material-icons" aria-hidden="true">how_to_reg</i>Prenotato da <?php echo htmlspecialchars($reqName, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
									<?php if ($status === 'reserved'): ?>
										<span><i class="material-icons" aria-hidden="true">event</i>Scade il <strong><?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['expires_at'] ?? null), ENT_QUOTES, 'UTF-8'); ?></strong></span>
									<?php elseif ($status === 'active'): ?>
										<span><i class="material-icons" aria-hidden="true">event</i>Dal <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['loan_date'] ?? null), ENT_QUOTES, 'UTF-8'); ?> · Rientro <strong<?php echo $isOverdue ? ' style="color:#dc2626;"' : ''; ?>><?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['due_date'] ?? null), ENT_QUOTES, 'UTF-8'); ?></strong></span>
									<?php elseif ($status === 'returned'): ?>
										<span><i class="material-icons" aria-hidden="true">assignment_turned_in</i>Restituito il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['return_date'] ?? null), ENT_QUOTES, 'UTF-8'); ?></span>
									<?php elseif ($status === 'expired'): ?>
										<span><i class="material-icons" aria-hidden="true">timer_off</i>Scaduta il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['expires_at'] ?? null), ENT_QUOTES, 'UTF-8'); ?></span>
									<?php else: ?>
										<span><i class="material-icons" aria-hidden="true">cancel</i>Annullata</span>
									<?php endif; ?>
									<?php if ($locText !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">location_on</i><?php echo htmlspecialchars($locText, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
								</div>
								<?php if ($notes !== ''): ?>
									<div class="loan_card_notes">Note: <?php echo htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</div>
							<div class="loan_card_actions">
								<?php if ($status === 'reserved'): ?>
									<button type="button" class="admin_btn_primary js-confirm-loan" data-id="<?php echo $loanId; ?>" data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>">
										<i class="material-icons" aria-hidden="true">check</i>
										<span>Conferma consegna</span>
									</button>
									<button type="button" class="admin_btn_danger_ghost js-cancel-res" data-id="<?php echo $loanId; ?>" data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" title="Annulla prenotazione">
										<i class="material-icons" aria-hidden="true">close</i>
									</button>
								<?php elseif ($status === 'active'):
									$renewalsCount = (int) ($loan['renewals_count'] ?? 0);
									$canRenew = ($maxRen > 0 && $renewalsCount < $maxRen);
								?>
									<?php if ($isOverdue): ?>
										<span class="loan_badge loan_badge--overdue">In ritardo</span>
									<?php endif; ?>
									<?php if ($renewalsCount > 0): ?>
										<span class="loan_badge loan_badge--muted" title="Rinnovi utilizzati">Rinnovato <?php echo $renewalsCount; ?><?php echo $maxRen > 0 ? ('/' . $maxRen) : ''; ?></span>
									<?php endif; ?>
									<?php if ($canRenew): ?>
										<button type="button" class="admin_btn_ghost js-renew-loan" data-id="<?php echo $loanId; ?>" data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" data-days="<?php echo $renDays; ?>" title="Estendi scadenza di <?php echo $renDays; ?> giorni">
											<i class="material-icons" aria-hidden="true">autorenew</i>
											<span>Rinnova</span>
										</button>
									<?php endif; ?>
									<button type="button" class="admin_btn_soft js-return-loan" data-id="<?php echo $loanId; ?>" data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>">
										<i class="material-icons" aria-hidden="true">assignment_return</i>
										<span>Registra restituzione</span>
									</button>
								<?php elseif ($status === 'returned'): ?>
									<span class="loan_badge loan_badge--available">Restituito</span>
								<?php elseif ($status === 'expired'): ?>
									<span class="loan_badge loan_badge--muted">Scaduta</span>
								<?php else: ?>
									<span class="loan_badge loan_badge--muted">Annullata</span>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div id="loans_search_empty" class="admin_empty_state" style="display: none;">
					<i class="material-icons" aria-hidden="true">search_off</i>
					<h3>Nessun risultato</h3>
					<p>Nessun elemento corrisponde alla ricerca inserita.</p>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>

	<div id="direct_loan_backdrop" class="cl_modal_backdrop" style="display: none;"></div>
	<div id="direct_loan_modal" class="cl_booking_modal" role="dialog" aria-modal="true" aria-labelledby="dl_modal_title" style="display: none;">
		<div class="cl_modal_header">
			<div class="cl_modal_title_wrap">
				<span class="cl_modal_icon"><i class="material-icons" aria-hidden="true">menu_book</i></span>
				<div>
					<h2 id="dl_modal_title">Nuovo prestito diretto</h2>
					<p>Durata prevista: <?php echo (int) $loanConfig['loan_days']; ?> giorni</p>
				</div>
			</div>
			<button type="button" class="cl_modal_close" id="dl_close_btn" aria-label="Chiudi">
				<i class="material-icons" aria-hidden="true">close</i>
			</button>
		</div>
		<form id="direct_loan_form" class="cl_modal_body">
			<div class="admin_form_field" style="margin-bottom: 14px;">
				<label for="dl_bid">Libro disponibile</label>
				<select id="dl_bid" name="bid" required>
					<option value="">— Seleziona un volume disponibile —</option>
					<?php foreach ($availableBooks as $bk):
						$bLabel = (string) $bk['title'];
						if (!empty($bk['author'])) $bLabel .= ' — ' . $bk['author'];
						if (!empty($bk['inventory'])) $bLabel .= ' [' . $bk['inventory'] . ']';
					?>
						<option value="<?php echo (int) $bk['bid']; ?>"><?php echo htmlspecialchars($bLabel, ENT_QUOTES, 'UTF-8'); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="admin_form_field" style="margin-bottom: 14px;">
				<label for="dl_student_uid">Studente</label>
				<select id="dl_student_uid" name="student_uid" required>
					<option value="">— Seleziona uno studente —</option>
					<?php
					$maxLoans = (int) $loanConfig['max_loans_per_student'];
					foreach ($allStudents as $st):
						$suid = (int) $st['uid'];
						$sname = trim((string) ($st['lastname'] ?? '') . ' ' . (string) ($st['firstname'] ?? ''));
						if ($sname === '') $sname = (string) ($st['username'] ?? ('Studente #' . $suid));
						$cc = trim((string) ($st['class_year'] ?? '') . (string) ($st['class_section'] ?? ''));
						$openCnt = (int) ($st['open_count'] ?? 0);
						$atLimit = ($maxLoans > 0 && $openCnt >= $maxLoans);
						$sLabel = ($cc !== '' ? ('[' . $cc . '] ') : '') . $sname;
						if ($atLimit) {
							$sLabel .= ' — limite raggiunto (' . $openCnt . '/' . $maxLoans . ')';
						}
					?>
						<option value="<?php echo $suid; ?>"<?php echo $atLimit ? ' disabled' : ''; ?>>
							<?php echo htmlspecialchars($sLabel, ENT_QUOTES, 'UTF-8'); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="admin_form_field" style="margin-bottom: 14px;">
				<label for="dl_notes">Note (facoltative)</label>
				<input type="text" id="dl_notes" name="notes" maxlength="250" placeholder="Note opzionali sul prestito...">
			</div>

			<div class="cl_modal_footer">
				<button type="button" class="admin_btn_ghost" id="dl_cancel_btn">Annulla</button>
				<button type="submit" class="admin_btn_primary" id="dl_submit_btn">
					<i class="material-icons" aria-hidden="true">check</i>
					<span>Registra prestito</span>
				</button>
			</div>
		</form>
	</div>

	<?php include_once "../share/footer.php" ?>
	<script>
		(function () {
			var pendingAction = null;

			var closeConfirm = function () {
				fade('overlay', 'out', 0.1, 0);
				fade('confirm', 'out', 0.25, 0);
				pendingAction = null;
			};

			var postAction = function (action, payload, onDone) {
				var xhr = new XMLHttpRequest();
				var fd = new FormData();
				xhr.open('post', 'loan_manager.php');
				fd.append('action', action);
				Object.keys(payload).forEach(function (k) {
					fd.append(k, payload[k]);
				});
				xhr.responseType = 'json';
				xhr.onerror = function () {
					if (onDone) onDone();
					j_alert('error', "Errore di rete durante l'operazione.");
				};
				xhr.onreadystatechange = function () {
					if (xhr.readyState === 4) {
						if (onDone) onDone();
						if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
							j_alert('alert', xhr.response.message || 'Operazione completata');
							window.setTimeout(function () { window.location.reload(); }, 1000);
						} else {
							j_alert('error', (xhr.response && xhr.response.message) || ('Operazione non completata (' + xhr.status + ')'));
						}
					}
				};
				xhr.send(fd);
			};

			document.addEventListener('DOMContentLoaded', function () {
				var okBtn = document.getElementById('okbutton');
				if (okBtn) {
					okBtn.addEventListener('click', function (ev) {
						ev.preventDefault();
						var fn = pendingAction;
						closeConfirm();
						if (typeof fn === 'function') fn();
					});
				}
				var noBtn = document.getElementById('nobutton');
				if (noBtn) {
					noBtn.addEventListener('click', function (ev) {
						ev.preventDefault();
						closeConfirm();
					});
				}

				var searchInput = document.getElementById('loan_search');
				var list = document.getElementById('loans_list');
				var emptySearch = document.getElementById('loans_search_empty');
				if (searchInput && list) {
					searchInput.addEventListener('input', function () {
						var q = this.value.trim().toLowerCase();
						var rows = list.querySelectorAll('.loan_card_row');
						var visible = 0;
						for (var i = 0; i < rows.length; i++) {
							var hay = rows[i].getAttribute('data-search') || '';
							var match = (q === '' || hay.indexOf(q) !== -1);
							rows[i].style.display = match ? '' : 'none';
							if (match) visible++;
						}
						if (emptySearch) {
							emptySearch.style.display = (visible === 0) ? '' : 'none';
						}
					});
				}

				if (list) {
					list.addEventListener('click', function (ev) {
						var confirmBtn = ev.target.closest('.js-confirm-loan');
						if (confirmBtn) {
							ev.preventDefault();
							confirmBtn.disabled = true;
							postAction('confirm_loan', { loan_id: confirmBtn.getAttribute('data-id') }, function () {
								confirmBtn.disabled = false;
							});
							return;
						}

						var renewBtn = ev.target.closest('.js-renew-loan');
						if (renewBtn) {
							ev.preventDefault();
							var renId = renewBtn.getAttribute('data-id');
							var renTitle = renewBtn.getAttribute('data-title') || 'questo libro';
							var renDays = renewBtn.getAttribute('data-days') || '15';
							pendingAction = function () {
								postAction('renew_loan', { loan_id: renId });
							};
							j_alert('confirm', 'Rinnovare il prestito di "' + renTitle + '" (+' + renDays + ' giorni)?');
							return;
						}

						var returnBtn = ev.target.closest('.js-return-loan');
						if (returnBtn) {
							ev.preventDefault();
							var rid = returnBtn.getAttribute('data-id');
							var rtitle = returnBtn.getAttribute('data-title') || 'questo libro';
							pendingAction = function () {
								postAction('return_loan', { loan_id: rid });
							};
							j_alert('confirm', 'Registrare la restituzione di "' + rtitle + '"?');
							return;
						}

						var cancelBtn = ev.target.closest('.js-cancel-res');
						if (cancelBtn) {
							ev.preventDefault();
							var cid = cancelBtn.getAttribute('data-id');
							var ctitle = cancelBtn.getAttribute('data-title') || 'questo libro';
							pendingAction = function () {
								postAction('cancel_reservation', { loan_id: cid });
							};
							j_alert('confirm', 'Annullare la prenotazione per "' + ctitle + '"?');
						}
					});
				}

				// Direct loan modal
				var dlBackdrop = document.getElementById('direct_loan_backdrop');
				var dlModal = document.getElementById('direct_loan_modal');
				var openDlBtn = document.getElementById('open_direct_loan_btn');
				var closeDlBtn = document.getElementById('dl_close_btn');
				var cancelDlBtn = document.getElementById('dl_cancel_btn');
				var dlForm = document.getElementById('direct_loan_form');
				var dlSubmit = document.getElementById('dl_submit_btn');

				var openDl = function () {
					if (dlBackdrop) dlBackdrop.style.display = 'block';
					if (dlModal) dlModal.style.display = 'block';
				};
				var closeDl = function () {
					if (dlBackdrop) dlBackdrop.style.display = 'none';
					if (dlModal) dlModal.style.display = 'none';
				};

				if (openDlBtn) openDlBtn.addEventListener('click', openDl);
				if (closeDlBtn) closeDlBtn.addEventListener('click', closeDl);
				if (cancelDlBtn) cancelDlBtn.addEventListener('click', closeDl);
				if (dlBackdrop) dlBackdrop.addEventListener('click', closeDl);
				document.addEventListener('keydown', function (ev) {
					if (ev.key === 'Escape' && dlModal && dlModal.style.display === 'block') closeDl();
				});

				if (dlForm) {
					dlForm.addEventListener('submit', function (ev) {
						ev.preventDefault();
						var bid = document.getElementById('dl_bid').value;
						var suid = document.getElementById('dl_student_uid').value;
						var notes = document.getElementById('dl_notes').value;
						if (!bid || !suid) {
							j_alert('error', 'Seleziona un libro e uno studente.');
							return;
						}
						if (dlSubmit) dlSubmit.disabled = true;
						postAction('direct_loan', { bid: bid, student_uid: suid, notes: notes }, function () {
							if (dlSubmit) dlSubmit.disabled = false;
							closeDl();
						});
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>
