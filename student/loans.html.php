<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>I miei prestiti — Area Studente</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('student') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
					<h1>I miei prestiti</h1>
					<p>Controlla le tue prenotazioni in attesa di ritiro, i prestiti in corso e lo storico dei libri letti.</p>
				</div>
				<a href="books.php" class="admin_btn_primary">
					<i class="material-icons" aria-hidden="true">local_library</i>
					<span>Catalogo libri</span>
				</a>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra i miei prestiti">
					<a href="loans.php?status=open" class="admin_filter_pill<?php echo $filterStatus === 'open' ? ' is_active' : ''; ?>">
						<span>Attivi</span>
						<span class="admin_pill_count"><?php echo $counts['open']; ?></span>
					</a>
					<a href="loans.php?status=active" class="admin_filter_pill<?php echo $filterStatus === 'active' ? ' is_active' : ''; ?>">
						<span>In prestito</span>
						<span class="admin_pill_count"><?php echo $counts['active']; ?></span>
					</a>
					<a href="loans.php?status=reserved" class="admin_filter_pill<?php echo $filterStatus === 'reserved' ? ' is_active' : ''; ?>">
						<span>Prenotati</span>
						<span class="admin_pill_count"><?php echo $counts['reserved']; ?></span>
					</a>
					<a href="loans.php?status=history" class="admin_filter_pill<?php echo $filterStatus === 'history' ? ' is_active' : ''; ?>">
						<span>Storico</span>
						<span class="admin_pill_count"><?php echo $counts['history']; ?></span>
					</a>
				</div>
			</div>

			<?php if (count($loans) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">menu_book</i>
					<h3>Nessun elemento in questa sezione</h3>
					<p>
						<?php if ($filterStatus === 'reserved'): ?>
							Non hai prenotazioni in attesa di ritiro.
						<?php elseif ($filterStatus === 'active'): ?>
							Non hai libri attualmente in prestito.
						<?php elseif ($filterStatus === 'history'): ?>
							Lo storico dei tuoi prestiti e prenotazioni concluse è vuoto.
						<?php else: ?>
							Non hai prestiti o prenotazioni attive in questo momento.
						<?php endif; ?>
					</p>
					<a href="books.php" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">search</i>
						<span>Esplora il catalogo</span>
					</a>
				</div>
			<?php else: ?>
				<div class="lib_recent_card">
					<?php foreach ($loans as $loan):
						$st = (string) ($loan['status'] ?? '');
						$isOverdue = ($st === 'active' && !empty($loan['due_date']) && strtotime($loan['due_date']) < time());
						$coverFile = basename((string) ($loan['cover'] ?? 'blankbook_th.jpg'));
						$author = trim((string) ($loan['author'] ?? ''));
						$inventory = trim((string) ($loan['inventory'] ?? ''));
					?>
						<div class="lib_recent_item" style="cursor: default;">
							<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="lib_recent_cover" loading="lazy">
							<div class="lib_recent_info">
								<span class="lib_recent_title"><?php echo htmlspecialchars((string) $loan['title'], ENT_QUOTES, 'UTF-8'); ?></span>
								<span class="lib_recent_meta">
									<?php if ($author !== ''): ?>
										<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>
									<?php endif; ?>
									<?php if ($inventory !== ''): ?>
										· Cod. <?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?>
									<?php endif; ?>
									<?php if ($st === 'reserved' && !empty($loan['expires_at'])): ?>
										· Ritiro entro il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['expires_at']), ENT_QUOTES, 'UTF-8'); ?>
									<?php elseif ($st === 'active' && !empty($loan['due_date'])): ?>
										· Restituzione entro il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['due_date']), ENT_QUOTES, 'UTF-8'); ?>
									<?php elseif ($st === 'returned' && !empty($loan['return_date'])): ?>
										· Restituito il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['return_date']), ENT_QUOTES, 'UTF-8'); ?>
									<?php elseif ($st === 'expired' && !empty($loan['expires_at'])): ?>
										· Prenotazione scaduta il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['expires_at']), ENT_QUOTES, 'UTF-8'); ?>
									<?php endif; ?>
								</span>
							</div>
							<span class="lib_recent_right">
								<?php
								$loanBid = (int) ($loan['bid'] ?? 0);
								$existingRev = $studentReviewsMap[$loanBid] ?? null;
								$canRev = in_array($st, ['active', 'returned'], true);
								?>
								<?php if ($st === 'reserved'): ?>
									<span class="loan_badge loan_badge--reserved">Prenotato</span>
									<?php if (!empty($canSelfReserve)): ?>
										<button type="button" class="admin_btn_ghost" style="margin-left: 6px; padding: 4px 10px; font-size: 12px;" onclick="cancelStudentReservation(<?php echo (int) $loan['id']; ?>, this)">
											Annulla
										</button>
									<?php endif; ?>
								<?php elseif ($isOverdue): ?>
									<span class="loan_badge loan_badge--overdue">In ritardo</span>
								<?php elseif ($st === 'active'): ?>
									<span class="loan_badge loan_badge--active">In prestito</span>
								<?php elseif ($st === 'returned'): ?>
									<span class="loan_badge loan_badge--available">Restituito</span>
								<?php elseif ($st === 'expired'): ?>
									<span class="loan_badge loan_badge--muted">Scaduto</span>
								<?php else: ?>
									<span class="loan_badge loan_badge--muted">Annullato</span>
								<?php endif; ?>

								<?php if ($canRev):
									$revRating = $existingRev ? (int) $existingRev['rating'] : 0;
									$revComment = $existingRev ? (string) $existingRev['comment'] : '';
									$revStatus = $existingRev ? (string) $existingRev['status'] : '';
								?>
									<button
										type="button"
										class="admin_btn_ghost"
										style="margin-left: 6px; padding: 4px 10px; font-size: 12px;"
										data-bid="<?php echo $loanBid; ?>"
										data-title="<?php echo htmlspecialchars((string) $loan['title'], ENT_QUOTES, 'UTF-8'); ?>"
										data-rating="<?php echo $revRating; ?>"
										data-comment="<?php echo htmlspecialchars($revComment, ENT_QUOTES, 'UTF-8'); ?>"
										onclick="openReviewModal(this)"
									>
										<?php if ($existingRev): ?>
											<span style="color: #f59e0b;"><?php echo str_repeat('★', $revRating); ?></span>
											<?php if ($revStatus === 'pending'): ?>
												(in attesa)
											<?php elseif ($revStatus === 'rejected'): ?>
												(rifiutata)
											<?php else: ?>
												(pubblicata)
											<?php endif; ?>
										<?php else: ?>
											<i class="material-icons" aria-hidden="true" style="font-size: 15px; vertical-align: middle;">rate_review</i>
											<span>Recensisci</span>
										<?php endif; ?>
									</button>
								<?php endif; ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col" class="admin_dash_right">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>

	<div id="review_modal_overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 9999; align-items: center; justify-content: center; padding: 16px;">
		<div style="background: #fff; border-radius: 14px; max-width: 440px; width: 100%; padding: 20px 22px; box-shadow: 0 12px 32px rgba(0,0,0,0.2);">
			<h3 style="margin: 0 0 6px 0; font-size: 17px; color: #263238;">Scrivi una recensione</h3>
			<p id="review_modal_book" style="margin: 0 0 14px 0; font-size: 13px; color: #607d8b;"></p>
			<div style="margin-bottom: 12px;">
				<div style="font-size: 12px; font-weight: 600; color: #546e7a; margin-bottom: 6px;">Valutazione (1–5 stelle)</div>
				<div id="review_stars" style="display: inline-flex; gap: 6px; font-size: 30px; cursor: pointer; user-select: none;">
					<?php for ($s = 1; $s <= 5; $s++): ?>
						<span class="js-rev-star" data-val="<?php echo $s; ?>" style="color: #cfd8dc;">★</span>
					<?php endfor; ?>
				</div>
			</div>
			<div style="margin-bottom: 14px;">
				<label for="review_comment" style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; color: #546e7a; margin-bottom: 6px;">
					<span>Commento <?php echo !empty($isExpertReviewer) ? '(Recensore esperto)' : 'breve'; ?> — max <?php echo (int) $maxReviewLen; ?> caratteri</span>
					<span id="review_char_count" style="font-weight: 400; color: #78909c;">0 / <?php echo (int) $maxReviewLen; ?></span>
				</label>
				<textarea id="review_comment" rows="<?php echo !empty($isExpertReviewer) ? '6' : '4'; ?>" maxlength="<?php echo (int) $maxReviewLen; ?>" placeholder="Cosa ti è piaciuto di questo libro?" style="width: 100%; box-sizing: border-box; padding: 8px 10px; border: 1px solid #cfd8dc; border-radius: 8px; font-size: 13px; resize: vertical;"></textarea>
			</div>
			<?php if (!empty($isExpertReviewer) && !empty($expertAutoApprove)): ?>
				<p style="margin: 0 0 14px 0; font-size: 11px; color: #1b5e20; background: #e8f5e9; padding: 6px 10px; border-radius: 6px;">
					★ In quanto <strong>Recensore esperto</strong>, la tua recensione sarà pubblicata immediatamente senza moderazione.
				</p>
			<?php else: ?>
				<p style="margin: 0 0 14px 0; font-size: 11px; color: #78909c;">La recensione sarà visibile agli altri studenti dopo l'approvazione del bibliotecario.</p>
			<?php endif; ?>
			<div style="display: flex; justify-content: flex-end; gap: 8px;">
				<button type="button" class="admin_btn_ghost" onclick="closeReviewModal()">Annulla</button>
				<button type="button" class="admin_btn_primary" id="btn_submit_review" onclick="submitStudentReview()">Invia recensione</button>
			</div>
		</div>
	</div>

	<script type="application/javascript">
		var currentReviewBid = 0;
		var currentReviewRating = 0;
		var maxReviewLen = <?php echo (int) $maxReviewLen; ?>;

		function updateReviewCharCount() {
			var ta = document.getElementById('review_comment');
			var cnt = document.getElementById('review_char_count');
			if (ta && cnt) {
				cnt.textContent = ta.value.length + ' / ' + maxReviewLen;
			}
		}

		function paintReviewStars(val) {
			var stars = document.querySelectorAll('.js-rev-star');
			for (var i = 0; i < stars.length; i++) {
				var sv = parseInt(stars[i].getAttribute('data-val'), 10);
				stars[i].style.color = (sv <= val) ? '#f59e0b' : '#cfd8dc';
			}
		}

		function openReviewModal(btn) {
			currentReviewBid = parseInt(btn.getAttribute('data-bid'), 10) || 0;
			currentReviewRating = parseInt(btn.getAttribute('data-rating'), 10) || 0;
			document.getElementById('review_modal_book').textContent = btn.getAttribute('data-title') || '';
			document.getElementById('review_comment').value = btn.getAttribute('data-comment') || '';
			updateReviewCharCount();
			paintReviewStars(currentReviewRating);
			document.getElementById('review_modal_overlay').style.display = 'flex';
		}

		function closeReviewModal() {
			document.getElementById('review_modal_overlay').style.display = 'none';
		}

		document.addEventListener('DOMContentLoaded', function () {
			var ta = document.getElementById('review_comment');
			if (ta) ta.addEventListener('input', updateReviewCharCount);
			var stars = document.querySelectorAll('.js-rev-star');
			for (var i = 0; i < stars.length; i++) {
				stars[i].addEventListener('click', function () {
					currentReviewRating = parseInt(this.getAttribute('data-val'), 10) || 0;
					paintReviewStars(currentReviewRating);
				});
			}
			var ov = document.getElementById('review_modal_overlay');
			if (ov) {
				ov.addEventListener('click', function (e) {
					if (e.target === ov) closeReviewModal();
				});
			}
		});

		function submitStudentReview() {
			if (currentReviewBid <= 0) return;
			if (currentReviewRating < 1 || currentReviewRating > 5) {
				j_alert('error', 'Seleziona da 1 a 5 stelle prima di inviare.');
				return;
			}
			var btn = document.getElementById('btn_submit_review');
			if (btn) btn.disabled = true;
			var fd = new FormData();
			fd.append('action', 'submit_review');
			fd.append('bid', currentReviewBid);
			fd.append('rating', currentReviewRating);
			fd.append('comment', document.getElementById('review_comment').value || '');
			var xhr = new XMLHttpRequest();
			xhr.open('POST', 'review_manager.php', true);
			xhr.onreadystatechange = function () {
				if (xhr.readyState !== 4) return;
				if (btn) btn.disabled = false;
				var res = null;
				try { res = JSON.parse(xhr.responseText); } catch (e) {}
				if (res && res.status === 'ok') {
					closeReviewModal();
					j_alert('alert', res.message || 'Recensione inviata.');
					setTimeout(function () { window.location.reload(); }, 900);
				} else {
					j_alert('error', (res && res.message) ? res.message : 'Errore durante l\'invio.');
				}
			};
			xhr.send(fd);
		}
	</script>

	<?php if (!empty($canSelfReserve)): ?>
	<script type="application/javascript">
		(function () {
			var pendingCancelAction = null;

			function closeConfirmModal() {
				fade('overlay', 'out', 100, 0);
				fade('confirm', 'out', 250, 0);
				pendingCancelAction = null;
			}

			function executeCancelReservation(loanId, btn) {
				if (btn) btn.disabled = true;
				var fd = new FormData();
				fd.append('action', 'cancel_reservation');
				fd.append('loan_id', loanId);
				var xhr = new XMLHttpRequest();
				xhr.open('POST', 'reservation_manager.php', true);
				xhr.onreadystatechange = function () {
					if (xhr.readyState !== 4) return;
					if (btn) btn.disabled = false;
					var res = null;
					try { res = JSON.parse(xhr.responseText); } catch (e) {}
					if (res && res.status === 'ok') {
						j_alert('alert', res.message || 'Prenotazione annullata.');
						setTimeout(function () { window.location.reload(); }, 700);
					} else {
						j_alert('error', (res && res.message) ? res.message : 'Errore durante l\'annullamento.');
					}
				};
				xhr.send(fd);
			}

			document.addEventListener('DOMContentLoaded', function () {
				var okBtn = document.getElementById('okbutton');
				var noBtn = document.getElementById('nobutton');
				if (okBtn) {
					okBtn.addEventListener('click', function (ev) {
						ev.preventDefault();
						var fn = pendingCancelAction;
						closeConfirmModal();
						if (typeof fn === 'function') fn();
					});
				}
				if (noBtn) {
					noBtn.addEventListener('click', function (ev) {
						ev.preventDefault();
						pendingCancelAction = null;
					});
				}
			});

			window.cancelStudentReservation = function (loanId, btn) {
				pendingCancelAction = function () {
					executeCancelReservation(loanId, btn);
				};
				j_alert('confirm', 'Vuoi annullare questa prenotazione?');
			};
		})();
	</script>
	<?php endif; ?>
</div>
</body>
</html>
