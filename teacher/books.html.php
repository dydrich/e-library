<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Catalogo libri — Area Docente</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('teacher') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=15" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js?v=2"></script>
</head>
<body class="admin_dash_body">
<div id="page" class="page admin_dash_page">
	<?php include_once "../share/header.php" ?>
	<div id="main" class="admin_dash_main">
		<div id="left_space"></div>
		<div id="left_col">
			<div class="admin_page_header">
				<div class="admin_page_header_text">
					<h1>Catalogo libri</h1>
					<p>
						<?php
						$shownCount = count($books);
						echo $shownCount === 1 ? '1 volume' : $shownCount . ' volumi';
						if ($onlyAvailable) {
							echo ' disponibili';
						}
						if ($filterCid > 0 && isset($categories[$filterCid])) {
							echo ' nella categoria <strong>' . htmlspecialchars($categories[$filterCid]['category'], ENT_QUOTES, 'UTF-8') . '</strong>';
						}
						?>
						· Consultazione in sola lettura della disponibilità in biblioteca.
					</p>
				</div>
				<a href="book_requests.php" class="admin_btn_primary">
					<i class="material-icons" aria-hidden="true">bookmark_add</i>
					<span>Richiedi acquisto</span>
				</a>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra catalogo">
					<a href="books.php" class="admin_filter_pill<?php echo ($filterCid === 0 && !$onlyAvailable) ? ' is_active' : ''; ?>">
						<span>Tutti</span>
						<span class="admin_pill_count"><?php echo (int) $totalBooksAll; ?></span>
					</a>
					<a href="books.php?only=available<?php echo $filterCid > 0 ? ('&amp;cid=' . $filterCid) : ''; ?>" class="admin_filter_pill<?php echo $onlyAvailable ? ' is_active' : ''; ?>">
						<span>Solo disponibili</span>
						<span class="admin_pill_count"><?php echo (int) $availableBooksAll; ?></span>
					</a>
					<?php foreach ($categories as $cat):
						$catUrl = 'books.php?cid=' . (int) $cat['cid'];
						if ($onlyAvailable) {
							$catUrl .= '&only=available';
						}
					?>
						<a href="<?php echo htmlspecialchars($catUrl, ENT_QUOTES, 'UTF-8'); ?>" class="admin_filter_pill<?php echo $filterCid === (int) $cat['cid'] ? ' is_active' : ''; ?>">
							<span><?php echo htmlspecialchars($cat['category'], ENT_QUOTES, 'UTF-8'); ?></span>
							<span class="admin_pill_count"><?php echo (int) $cat['count']; ?></span>
						</a>
					<?php endforeach; ?>
				</div>

				<div class="admin_search_box">
					<i class="material-icons" aria-hidden="true">search</i>
					<input type="search" id="book_search" value="<?php echo htmlspecialchars($initialQuery, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Cerca per titolo, autore, editore o codice..." aria-label="Cerca libri">
				</div>
				<?php $viewToggleKey = 'elibrary_view_teacher_books'; include "../share/view_mode_toggle.php"; ?>
			</div>

			<?php if (count($books) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">menu_book</i>
					<h3>Nessun libro in questa vista</h3>
					<p>Prova a rimuovere i filtri attivi oppure proponi l'acquisto di un nuovo titolo.</p>
					<a href="books.php" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">restart_alt</i>
						<span>Mostra tutto il catalogo</span>
					</a>
				</div>
			<?php else: ?>
				<div class="lib_books_grid" id="books_grid">
					<script>try{if(localStorage.getItem('elibrary_view_teacher_books')==='compact'){document.getElementById('books_grid').classList.add('is_compact');}}catch(e){}</script>
					<?php foreach ($books as $row):
						$bid = (int) $row['bid'];
						$title = (string) ($row['title'] ?? 'Senza titolo');
						$author = trim((string) ($row['author'] ?? ''));
						$publisher = trim((string) ($row['publisher'] ?? ''));
						$inventory = trim((string) ($row['inventory'] ?? ''));
						$catName = trim((string) ($row['category_name'] ?? ''));
						$roomName = trim((string) ($row['room_name'] ?? ''));
						$bookcaseName = trim((string) ($row['bookcase_name'] ?? ''));
						$shelf = (int) ($row['shelf'] ?? 0);
						$coverFile = basename((string) ($row['cover'] ?? 'blankbook_th.jpg'));

						$locParts = [];
						if ($bookcaseName !== '') {
							$locParts[] = $bookcaseName;
						} else if ($roomName !== '') {
							$locParts[] = $roomName;
						}
						if ($shelf > 0) {
							$locParts[] = 'Sc. ' . $shelf;
						}
						$shelfmark = \elibrary\Archive::formatShelfmark(
							$row['venue_code'] ?? '',
							$row['room_code'] ?? '',
							$row['bookcase_code'] ?? '',
							$shelf
						);
						$locationText = implode(' · ', $locParts);

						$loanInfo = $availability[$bid] ?? null;
						$statusKey = 'available';
						$statusDetail = '';
						if ($loanInfo) {
							$statusKey = ($loanInfo['status'] === 'active') ? 'active' : 'reserved';
							if ($statusKey === 'reserved') {
								$exp = \elibrary\LoanManager::formatDate($loanInfo['expires_at'] ?? null);
								$statusDetail = $exp !== '' ? ('Prenotato fino al ' . $exp) : 'Attualmente prenotato';
							} else {
								$due = \elibrary\LoanManager::formatDate($loanInfo['due_date'] ?? null);
								$statusDetail = $due !== '' ? ('In prestito · rientro ' . $due) : 'Attualmente in prestito';
							}
						}

						$rowTags = $bookTagsMap[$bid] ?? [];
						$tagNamesText = implode(' ', array_column($rowTags, 'name'));
						$searchBlob = strtolower($title . ' ' . $author . ' ' . $publisher . ' ' . $inventory . ' ' . $shelfmark . ' ' . $catName . ' ' . $tagNamesText . ' ' . $roomName . ' ' . $bookcaseName);
					?>
						<div
							class="lib_book_card"
							id="item<?php echo $bid; ?>"
							data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
						>
							<div class="lib_book_cover_link" style="cursor: default;">
								<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" />
								<?php if ($catName !== ''): ?>
									<span class="lib_book_cat_chip"><?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?></span>
								<?php endif; ?>
							</div>

							<div class="lib_book_body">
								<div class="lib_book_title" title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>">
									<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
								</div>
								<?php if ($author !== ''): ?>
									<div class="lib_book_author" title="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>">
										<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>
									</div>
								<?php endif; ?>

								<div class="lib_book_details">
									<div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 2px;">
										<?php if ($statusKey === 'available'): ?>
											<span class="loan_badge loan_badge--available">Disponibile</span>
										<?php elseif ($statusKey === 'reserved'): ?>
											<span class="loan_badge loan_badge--reserved">Prenotato</span>
										<?php else: ?>
											<span class="loan_badge loan_badge--active">In prestito</span>
										<?php endif; ?>
										<?php if (!empty($ratingsMap[$bid])):
											$rt = $ratingsMap[$bid];
										?>
											<span style="font-size: 12px; font-weight: 600; color: #b45309; background: #fef3c7; padding: 2px 7px; border-radius: 999px;" title="Valutazione media">
												★ <?php echo number_format((float) $rt['avg'], 1, ',', ''); ?> (<?php echo (int) $rt['count']; ?>)
											</span>
										<?php endif; ?>
									</div>
									<?php if ($statusDetail !== ''): ?>
										<div class="lib_book_meta_row">
											<i class="material-icons" aria-hidden="true">schedule</i>
											<span><?php echo htmlspecialchars($statusDetail, ENT_QUOTES, 'UTF-8'); ?></span>
										</div>
									<?php endif; ?>
									<?php if ($locationText !== ''): ?>
										<div class="lib_book_meta_row">
											<i class="material-icons" aria-hidden="true">place</i>
											<span><?php echo htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8'); ?></span>
										</div>
									<?php endif; ?>
									<?php if ($inventory !== '' || $shelfmark !== ''): ?>
										<div class="lib_book_meta_row">
											<i class="material-icons" aria-hidden="true">qr_code_2</i>
											<span><?php echo htmlspecialchars(implode(' · ', array_filter([$inventory, $shelfmark])), ENT_QUOTES, 'UTF-8'); ?></span>
										</div>
									<?php endif; ?>
									<?php if (!empty($rowTags)): ?>
										<div class="lib_book_tags_row">
											<?php foreach ($rowTags as $t): ?>
												<span class="lib_tag_chip lib_tag_chip_sm" style="--tag-color: <?php echo htmlspecialchars($t['color'], ENT_QUOTES, 'UTF-8'); ?>;">
													<?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?>
												</span>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
									<?php if (!empty($teacherLists)): ?>
										<div style="margin-top: 8px;">
											<select
												aria-label="Aggiungi a una lista"
												style="width: 100%; padding: 5px 6px; border: 1px solid #cfd8dc; border-radius: 6px; font-size: 12px; background: #fff;"
												onchange="addBookToTeacherList(<?php echo $bid; ?>, this)"
											>
												<option value="">+ Aggiungi a lista...</option>
												<?php foreach ($teacherLists as $tl): ?>
													<option value="<?php echo (int) $tl['id']; ?>"><?php echo htmlspecialchars((string) $tl['name'], ENT_QUOTES, 'UTF-8'); ?></option>
												<?php endforeach; ?>
											</select>
										</div>
									<?php endif; ?>
									<?php
									$myRev = $myReviewsMap[$bid] ?? null;
									$hasMyRev = ($myRev !== null);
									?>
									<div style="margin-top: 6px;">
										<button
											type="button"
											class="admin_btn_ghost"
											style="width: 100%; justify-content: center; padding: 5px 10px; font-size: 12px;<?php echo $hasMyRev ? ' color: #006064; border-color: #80deea; background: #f0fbfc;' : ''; ?>"
											data-bid="<?php echo $bid; ?>"
											data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
											data-review-id="<?php echo $hasMyRev ? (int) $myRev['id'] : 0; ?>"
											data-rating="<?php echo $hasMyRev ? (int) $myRev['rating'] : 0; ?>"
											data-comment="<?php echo $hasMyRev ? htmlspecialchars((string) $myRev['comment'], ENT_QUOTES, 'UTF-8') : ''; ?>"
											onclick="openTeacherReviewModal(this)"
										>
											<i class="material-icons" aria-hidden="true" style="font-size: 15px;">rate_review</i>
											<span><?php echo $hasMyRev ? ('La tua recensione (' . (int) $myRev['rating'] . '★)') : 'Recensisci'; ?></span>
										</button>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div id="books_search_empty" class="admin_empty_state" style="display: none;">
					<i class="material-icons" aria-hidden="true">search_off</i>
					<h3>Nessun libro trovato</h3>
					<p>Prova a modificare i termini di ricerca o invia una richiesta di acquisto.</p>
				</div>
				<?php include "../share/pagination.php"; ?>
			<?php endif; ?>
		</div>
		<div id="right_col" class="admin_dash_right">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>

	<div id="teacher_review_backdrop" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 9998; align-items: center; justify-content: center; padding: 16px;">
		<div style="background: #fff; border-radius: 14px; border-top: 4px solid #00838f; width: 100%; max-width: 520px; padding: 20px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);">
			<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
				<h3 id="tr_modal_title" style="margin: 0; font-size: 17px; color: #263238;">Recensione docente</h3>
				<button type="button" onclick="closeTeacherReviewModal()" style="border: none; background: transparent; cursor: pointer; color: #607d8b; font-size: 20px;" aria-label="Chiudi">×</button>
			</div>
			<p id="tr_book_label" style="margin: 0 0 12px 0; font-size: 13px; color: #546e7a;"></p>
			<div style="margin-bottom: 12px;">
				<span style="display: block; font-size: 12px; font-weight: 600; color: #37474f; margin-bottom: 4px;">Valutazione *</span>
				<div id="tr_stars" style="display: flex; gap: 6px; font-size: 28px; cursor: pointer; user-select: none;">
					<?php for ($s = 1; $s <= 5; $s++): ?>
						<span data-star="<?php echo $s; ?>" style="color: #cfd8dc;" onclick="setTeacherReviewRating(<?php echo $s; ?>)">★</span>
					<?php endfor; ?>
				</div>
			</div>
			<div style="margin-bottom: 8px;">
				<label for="tr_comment" style="display: block; font-size: 12px; font-weight: 600; color: #37474f; margin-bottom: 4px;">Commento (max <?php echo \elibrary\ReviewManager::MAX_EXPERT_LENGTH; ?> caratteri)</label>
				<textarea id="tr_comment" rows="5" maxlength="<?php echo \elibrary\ReviewManager::MAX_EXPERT_LENGTH; ?>" placeholder="Scrivi un consiglio di lettura per studenti e colleghi..." style="width: 100%; box-sizing: border-box; padding: 9px 11px; border: 1px solid #cfd8dc; border-radius: 8px; font-size: 13px; font-family: inherit;"></textarea>
				<div style="display: flex; justify-content: space-between; font-size: 11px; color: #78909c; margin-top: 3px;">
					<span><?php echo $teacherAutoApprove ? 'Pubblicazione diretta (auto-approvazione attiva).' : 'Sarà verificata dal bibliotecario prima della pubblicazione.'; ?></span>
					<span id="tr_char_count">0 / <?php echo \elibrary\ReviewManager::MAX_EXPERT_LENGTH; ?></span>
				</div>
			</div>
			<div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-top: 14px;">
				<button type="button" id="tr_delete_btn" class="admin_btn_danger_ghost" style="display: none; padding: 6px 12px; font-size: 12px;" onclick="confirmDeleteTeacherReview()">Elimina</button>
				<div style="display: flex; gap: 8px; margin-left: auto;">
					<button type="button" class="admin_btn_ghost" onclick="closeTeacherReviewModal()">Annulla</button>
					<button type="button" id="tr_save_btn" class="admin_btn_primary" onclick="submitTeacherReview()">Pubblica recensione</button>
				</div>
			</div>
		</div>
	</div>

	<script>
		(function () {
			var trBid = 0;
			var trReviewId = 0;
			var trRating = 0;
			var pendingConfirmFn = null;
			var trMaxLen = <?php echo (int) \elibrary\ReviewManager::MAX_EXPERT_LENGTH; ?>;

			document.addEventListener('DOMContentLoaded', function () {
				var okBtn = document.getElementById('okbutton');
				var noBtn = document.getElementById('nobutton');
				if (okBtn) {
					okBtn.addEventListener('click', function () {
						if (typeof pendingConfirmFn === 'function') {
							var fn = pendingConfirmFn;
							pendingConfirmFn = null;
							if (typeof fade === 'function') {
								fade('confirm', 'out', 100, 0);
								fade('overlay', 'out', 100, 0);
							}
							fn();
						}
					});
				}
				if (noBtn) {
					noBtn.addEventListener('click', function () {
						pendingConfirmFn = null;
					});
				}

				var commentEl = document.getElementById('tr_comment');
				var countEl = document.getElementById('tr_char_count');
				if (commentEl && countEl) {
					commentEl.addEventListener('input', function () {
						countEl.textContent = commentEl.value.length + ' / ' + trMaxLen;
					});
				}

				var searchInput = document.getElementById('book_search');
				var grid = document.getElementById('books_grid');
				var emptyState = document.getElementById('books_search_empty');
				if (!searchInput || !grid) return;

				var applyFilter = function () {
					var q = searchInput.value.trim().toLowerCase();
					var cards = grid.querySelectorAll('.lib_book_card');
					var visible = 0;
					for (var i = 0; i < cards.length; i++) {
						var hay = cards[i].getAttribute('data-search') || '';
						var match = (q === '' || hay.indexOf(q) !== -1);
						cards[i].style.display = match ? '' : 'none';
						if (match) visible++;
					}
					if (emptyState) {
						emptyState.style.display = (visible === 0) ? '' : 'none';
					}
				};

				searchInput.addEventListener('input', applyFilter);
				if (searchInput.value.trim() !== '') {
					applyFilter();
				}
			});

			window.setTeacherReviewRating = function (n) {
				trRating = n;
				document.querySelectorAll('#tr_stars span').forEach(function (el) {
					var val = parseInt(el.getAttribute('data-star') || '0', 10);
					el.style.color = val <= n ? '#f59e0b' : '#cfd8dc';
				});
			};

			window.openTeacherReviewModal = function (btn) {
				trBid = parseInt(btn.getAttribute('data-bid') || '0', 10);
				trReviewId = parseInt(btn.getAttribute('data-review-id') || '0', 10);
				var title = btn.getAttribute('data-title') || '';
				var rating = parseInt(btn.getAttribute('data-rating') || '0', 10);
				var comment = btn.getAttribute('data-comment') || '';

				document.getElementById('tr_modal_title').textContent = trReviewId > 0 ? 'Modifica recensione docente' : 'Nuova recensione docente';
				document.getElementById('tr_book_label').textContent = title;
				var commentEl = document.getElementById('tr_comment');
				commentEl.value = comment;
				document.getElementById('tr_char_count').textContent = comment.length + ' / ' + trMaxLen;
				document.getElementById('tr_delete_btn').style.display = trReviewId > 0 ? 'inline-flex' : 'none';
				window.setTeacherReviewRating(rating);
				document.getElementById('teacher_review_backdrop').style.display = 'flex';
			};

			window.closeTeacherReviewModal = function () {
				document.getElementById('teacher_review_backdrop').style.display = 'none';
			};

			window.submitTeacherReview = function () {
				if (trRating < 1 || trRating > 5) {
					j_alert('error', 'Seleziona una valutazione da 1 a 5 stelle.');
					return;
				}
				var saveBtn = document.getElementById('tr_save_btn');
				saveBtn.disabled = true;
				var xhr = new XMLHttpRequest();
				xhr.open('POST', 'review_manager.php', true);
				xhr.responseType = 'json';
				var fd = new FormData();
				fd.append('action', 'submit');
				fd.append('bid', trBid);
				fd.append('rating', trRating);
				fd.append('comment', document.getElementById('tr_comment').value || '');
				xhr.onreadystatechange = function () {
					if (xhr.readyState !== 4) return;
					saveBtn.disabled = false;
					var resp = xhr.response || {};
					if (xhr.status === 200 && resp.status === 'ok') {
						window.closeTeacherReviewModal();
						j_alert('alert', resp.message || 'Recensione salvata.');
						window.setTimeout(function () { window.location.reload(); }, 800);
					} else {
						j_alert('error', resp.message || 'Errore durante il salvataggio.');
					}
				};
				xhr.send(fd);
			};

			window.confirmDeleteTeacherReview = function () {
				if (!trReviewId) return;
				pendingConfirmFn = function () {
					var xhr = new XMLHttpRequest();
					xhr.open('POST', 'review_manager.php', true);
					xhr.responseType = 'json';
					var fd = new FormData();
					fd.append('action', 'delete');
					fd.append('review_id', trReviewId);
					xhr.onreadystatechange = function () {
						if (xhr.readyState !== 4) return;
						var resp = xhr.response || {};
						if (xhr.status === 200 && resp.status === 'ok') {
							window.closeTeacherReviewModal();
							j_alert('alert', resp.message || 'Recensione eliminata.');
							window.setTimeout(function () { window.location.reload(); }, 700);
						} else {
							j_alert('error', resp.message || 'Impossibile eliminare la recensione.');
						}
					};
					xhr.send(fd);
				};
				j_alert('confirm', 'Eliminare definitivamente questa recensione?');
			};

			window.addBookToTeacherList = function (bid, selectEl) {
				var listId = parseInt(selectEl.value || '0', 10);
				if (!listId) return;
				selectEl.disabled = true;
				var xhr = new XMLHttpRequest();
				xhr.open('POST', 'list_manager.php', true);
				xhr.responseType = 'json';
				var fd = new FormData();
				fd.append('action', 'add_book');
				fd.append('list_id', listId);
				fd.append('bid', bid);
				xhr.onreadystatechange = function () {
					if (xhr.readyState !== 4) return;
					selectEl.disabled = false;
					selectEl.value = '';
					var resp = xhr.response || {};
					if (xhr.status === 200 && resp.status === 'ok') {
						j_alert('alert', resp.message || 'Libro aggiunto alla lista.');
					} else {
						j_alert('error', resp.message || 'Impossibile aggiungere il libro alla lista.');
					}
				};
				xhr.send(fd);
			};
		})();
	</script>
</div>
</body>
</html>
