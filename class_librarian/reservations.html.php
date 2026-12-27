<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Prenotazioni e prestiti — Classe <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?></title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('class_librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
					<h1>Prenotazioni e prestiti · <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?></h1>
					<p>Monitora le prenotazioni in attesa di ritiro, i prestiti in corso e lo storico della tua classe.</p>
				</div>
				<a href="catalog.php" class="admin_btn_primary">
					<i class="material-icons" aria-hidden="true">bookmark_add</i>
					<span>Nuova prenotazione</span>
				</a>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra per stato">
					<a href="reservations.php?status=open" class="admin_filter_pill<?php echo $filterStatus === 'open' ? ' is_active' : ''; ?>">
						<span>Aperti</span>
						<span class="admin_pill_count"><?php echo $counts['open']; ?></span>
					</a>
					<a href="reservations.php?status=reserved" class="admin_filter_pill<?php echo $filterStatus === 'reserved' ? ' is_active' : ''; ?>">
						<span>Prenotati</span>
						<span class="admin_pill_count"><?php echo $counts['reserved']; ?></span>
					</a>
					<a href="reservations.php?status=active" class="admin_filter_pill<?php echo $filterStatus === 'active' ? ' is_active' : ''; ?>">
						<span>In prestito</span>
						<span class="admin_pill_count"><?php echo $counts['active']; ?></span>
					</a>
					<a href="reservations.php?status=holds" class="admin_filter_pill<?php echo $filterStatus === 'holds' ? ' is_active' : ''; ?>">
						<span>Lista d'attesa</span>
						<span class="admin_pill_count"><?php echo (int) ($counts['holds'] ?? 0); ?></span>
					</a>
					<a href="reservations.php?status=history" class="admin_filter_pill<?php echo $filterStatus === 'history' ? ' is_active' : ''; ?>">
						<span>Storico</span>
						<span class="admin_pill_count"><?php echo $counts['history']; ?></span>
					</a>
				</div>

				<div class="admin_search_box">
					<i class="material-icons" aria-hidden="true">search</i>
					<input type="search" id="loan_search" placeholder="Cerca per libro, codice o compagno..." aria-label="Cerca prenotazioni">
				</div>
			</div>

			<?php if ($filterStatus === 'holds'): ?>
				<?php if (count($holds) === 0): ?>
					<div class="admin_empty_state">
						<i class="material-icons" aria-hidden="true">hourglass_empty</i>
						<h3>Nessuno in lista d'attesa</h3>
						<p>Non risultano compagni della classe in attesa per libri attualmente occupati.</p>
					</div>
				<?php else: ?>
					<div class="loan_list" id="loans_list">
						<?php foreach ($holds as $hd):
							$holdId = (int) $hd['id'];
							$pos = (int) ($hd['queue_position'] ?? 1);
							$title = (string) ($hd['title'] ?? 'Senza titolo');
							$author = trim((string) ($hd['author'] ?? ''));
							$inventory = trim((string) ($hd['inventory'] ?? ''));
							$studName = trim((string) ($hd['student_last'] ?? '') . ' ' . (string) ($hd['student_first'] ?? ''));
							$coverFile = basename((string) ($hd['cover'] ?? 'blankbook_th.jpg'));
							$createdAt = !empty($hd['created_at']) ? date('d/m/Y H:i', strtotime((string) $hd['created_at'])) : '';
							$searchBlob = strtolower($title . ' ' . $author . ' ' . $inventory . ' ' . $studName);
						?>
							<div class="loan_card_row" data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">
								<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="loan_card_cover" loading="lazy">
								<div class="loan_card_main">
									<div class="loan_card_top">
										<span class="loan_badge loan_badge--class">#<?php echo $pos; ?> in coda</span>
										<span class="loan_card_title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php if ($inventory !== ''): ?>
											<span class="admin_code_pill"><?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php endif; ?>
									</div>
									<div class="loan_card_meta">
										<span><i class="material-icons" aria-hidden="true">person</i><strong><?php echo htmlspecialchars($studName, ENT_QUOTES, 'UTF-8'); ?></strong></span>
										<?php if ($createdAt !== ''): ?>
											<span><i class="material-icons" aria-hidden="true">schedule</i>Dal <?php echo htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php endif; ?>
									</div>
								</div>
								<div class="loan_card_actions">
									<button type="button" class="admin_btn_danger_ghost js-cancel-hold" data-id="<?php echo $holdId; ?>" data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" title="Rimuovi dalla lista d'attesa">
										<i class="material-icons" aria-hidden="true">close</i>
										<span>Annulla</span>
									</button>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php elseif (count($loans) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">bookmark_border</i>
					<h3>Nessun elemento in questa vista</h3>
					<p>Non risultano prenotazioni o prestiti corrispondenti al filtro selezionato.</p>
					<a href="catalog.php" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">search</i>
						<span>Cerca un libro</span>
					</a>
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
						$coverFile = basename((string) ($loan['cover'] ?? 'blankbook_th.jpg'));
						$notes = trim((string) ($loan['notes'] ?? ''));

						$locParts = [];
						if (!empty($loan['room_name'])) $locParts[] = $loan['room_name'];
						if (!empty($loan['bookcase_name'])) $locParts[] = $loan['bookcase_name'];
						if ((int) ($loan['shelf'] ?? 0) > 0) $locParts[] = 'Sc. ' . (int) $loan['shelf'];
						$locText = implode(' · ', $locParts);

						$isOverdue = ($status === 'active' && !empty($loan['due_date']) && strtotime($loan['due_date']) < time());
						$searchBlob = strtolower($title . ' ' . $author . ' ' . $inventory . ' ' . $studName . ' ' . $notes);
					?>
						<div class="loan_card_row" data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">
							<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="loan_card_cover" loading="lazy">
							<div class="loan_card_main">
								<div class="loan_card_top">
									<span class="loan_card_title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php if ($inventory !== ''): ?>
										<span class="admin_code_pill"><?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
								</div>
								<div class="loan_card_meta">
									<span><i class="material-icons" aria-hidden="true">person</i><strong><?php echo htmlspecialchars($studName, ENT_QUOTES, 'UTF-8'); ?></strong></span>
									<?php if ($status === 'reserved'): ?>
										<span><i class="material-icons" aria-hidden="true">event</i>Prenotato il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['reserved_at'] ?? null), ENT_QUOTES, 'UTF-8'); ?> · Ritiro entro il <strong><?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['expires_at'] ?? null), ENT_QUOTES, 'UTF-8'); ?></strong></span>
									<?php elseif ($status === 'active'): ?>
										<span><i class="material-icons" aria-hidden="true">event</i>Consegnato il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['loan_date'] ?? null), ENT_QUOTES, 'UTF-8'); ?> · Rientro entro il <strong<?php echo $isOverdue ? ' style="color:#dc2626;"' : ''; ?>><?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['due_date'] ?? null), ENT_QUOTES, 'UTF-8'); ?></strong></span>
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
									<span class="loan_badge loan_badge--reserved">Prenotato</span>
									<button type="button" class="admin_btn_danger_ghost js-cancel-res" data-id="<?php echo $loanId; ?>" data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" title="Annulla prenotazione">
										<i class="material-icons" aria-hidden="true">close</i>
										<span>Annulla</span>
									</button>
								<?php elseif ($status === 'active' && $isOverdue): ?>
									<span class="loan_badge loan_badge--overdue">In ritardo</span>
								<?php elseif ($status === 'active'): ?>
									<span class="loan_badge loan_badge--active">In prestito</span>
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
					<p>Nessuna prenotazione o prestito corrisponde alla ricerca inserita.</p>
				</div>
				<?php include "../share/pagination.php"; ?>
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
			var pendingAction = null;

			var closeConfirm = function () {
				fade('overlay', 'out', 0.1, 0);
				fade('confirm', 'out', 0.25, 0);
				pendingAction = null;
			};

			var cancelRes = function (loanId) {
				var xhr = new XMLHttpRequest();
				var fd = new FormData();
				xhr.open('post', 'reservation_manager.php');
				fd.append('action', 'cancel');
				fd.append('loan_id', loanId);
				xhr.responseType = 'json';
				xhr.onerror = function () {
					j_alert('error', "Errore di rete durante l'annullamento.");
				};
				xhr.onreadystatechange = function () {
					if (xhr.readyState === 4) {
						if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
							j_alert('alert', xhr.response.message || 'Prenotazione annullata');
							window.setTimeout(function () { window.location.reload(); }, 1000);
						} else {
							j_alert('error', (xhr.response && xhr.response.message) || 'Operazione non completata');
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
						var hBtn = ev.target.closest('.js-cancel-hold');
						if (hBtn) {
							ev.preventDefault();
							var hid = hBtn.getAttribute('data-id');
							var htitle = hBtn.getAttribute('data-title') || 'questo libro';
							pendingAction = function () {
								var xhr = new XMLHttpRequest();
								var fd = new FormData();
								fd.append('action', 'cancel_hold');
								fd.append('hold_id', hid);
								xhr.open('post', 'reservation_manager.php');
								xhr.responseType = 'json';
								xhr.onreadystatechange = function () {
									if (xhr.readyState === 4) {
										if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
											j_alert('alert', xhr.response.message || 'Rimossa dalla lista d\'attesa');
											window.setTimeout(function () { window.location.reload(); }, 900);
										} else {
											j_alert('error', (xhr.response && xhr.response.message) ? xhr.response.message : 'Operazione non completata.');
										}
									}
								};
								xhr.send(fd);
							};
							j_alert('confirm', 'Annullare la lista d\'attesa per "' + htitle + '"?');
							return;
						}
						var btn = ev.target.closest('.js-cancel-res');
						if (!btn) return;
						ev.preventDefault();
						var id = btn.getAttribute('data-id');
						var title = btn.getAttribute('data-title') || 'questo libro';
						pendingAction = function () { cancelRes(id); };
						j_alert('confirm', 'Annullare la prenotazione per "' + title + '"?');
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>
