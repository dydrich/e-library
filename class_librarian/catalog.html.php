<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Cerca e prenota — Classe <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?></title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('class_librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
					<h1>Cerca e prenota</h1>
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
						$lim = (int) $loanConfig['max_loans_per_student'];
						echo ' · Prenotazione valida ' . (int) $loanConfig['reservation_days'] . ' giorni';
						if ($lim > 0) {
							echo ' · Max ' . $lim . ($lim === 1 ? ' libro' : ' libri') . ' per alunno';
						}
						?>
					</p>
				</div>
				<a href="reservations.php" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">bookmark_border</i>
					<span>Prenotazioni classe</span>
				</a>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra catalogo">
					<a href="catalog.php<?php echo $preselectStudent > 0 ? ('?student=' . $preselectStudent) : ''; ?>" class="admin_filter_pill<?php echo ($filterCid === 0 && !$onlyAvailable) ? ' is_active' : ''; ?>">
						<span>Tutti</span>
						<span class="admin_pill_count"><?php echo $totalBooksAll; ?></span>
					</a>
					<a href="catalog.php?only=available<?php echo $filterCid > 0 ? ('&amp;cid=' . $filterCid) : ''; ?><?php echo $preselectStudent > 0 ? ('&amp;student=' . $preselectStudent) : ''; ?>" class="admin_filter_pill<?php echo $onlyAvailable ? ' is_active' : ''; ?>">
						<span>Solo disponibili</span>
						<span class="admin_pill_count"><?php echo $availableBooksAll; ?></span>
					</a>
					<?php foreach ($categories as $cat):
						$catUrl = 'catalog.php?cid=' . (int) $cat['cid'];
						if ($onlyAvailable) {
							$catUrl .= '&only=available';
						}
						if ($preselectStudent > 0) {
							$catUrl .= '&student=' . $preselectStudent;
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
				<?php $viewToggleKey = 'elibrary_view_class_librarian_books'; include "../share/view_mode_toggle.php"; ?>
			</div>

			<?php if (count($books) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">menu_book</i>
					<h3>Nessun libro in questa vista</h3>
					<p>Prova a rimuovere i filtri attivi per visualizzare l'intero catalogo della biblioteca.</p>
					<a href="catalog.php" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">restart_alt</i>
						<span>Mostra tutto il catalogo</span>
					</a>
				</div>
			<?php else: ?>
				<div class="lib_books_grid" id="books_grid">
					<script>try{if(localStorage.getItem('elibrary_view_class_librarian_books')==='compact'){document.getElementById('books_grid').classList.add('is_compact');}}catch(e){}</script>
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
						$sameClass = false;
						if ($loanInfo) {
							$statusKey = ($loanInfo['status'] === 'active') ? 'active' : 'reserved';
							$sameClass = ((int) ($loanInfo['cid'] ?? 0) === $managedCid);
							$studDisplay = trim((string) ($loanInfo['student_last'] ?? '') . ' ' . (string) ($loanInfo['student_first'] ?? ''));
							if ($statusKey === 'reserved') {
								$exp = \elibrary\LoanManager::formatDate($loanInfo['expires_at'] ?? null);
								if ($sameClass && $studDisplay !== '') {
									$statusDetail = 'Per ' . $studDisplay . ($exp !== '' ? ' · fino al ' . $exp : '');
								} else {
									$statusDetail = $exp !== '' ? ('Prenotato fino al ' . $exp) : 'Prenotato';
								}
							} else {
								$due = \elibrary\LoanManager::formatDate($loanInfo['due_date'] ?? null);
								if ($sameClass && $studDisplay !== '') {
									$statusDetail = 'A ' . $studDisplay . ($due !== '' ? ' · rientro ' . $due : '');
								} else {
									$statusDetail = $due !== '' ? ('In prestito · rientro ' . $due) : 'Attualmente in prestito';
								}
							}
						}

						$rowTags = $bookTagsMap[$bid] ?? [];
						$tagNamesText = implode(' ', array_column($rowTags, 'name'));
						$searchBlob = strtolower($title . ' ' . $author . ' ' . $publisher . ' ' . $inventory . ' ' . $shelfmark . ' ' . $catName . ' ' . $tagNamesText . ' ' . $roomName . ' ' . $bookcaseName);
					?>
						<div
							class="lib_book_card"
							id="item<?php echo $bid; ?>"
							data-id="<?php echo $bid; ?>"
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
										<?php if ($inventory !== ''): ?>
											<span class="admin_code_pill" title="Codice inventario"><?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php endif; ?>
										<?php if ($shelfmark !== ''): ?>
											<span class="admin_code_pill" title="Collocazione"><?php echo htmlspecialchars($shelfmark, ENT_QUOTES, 'UTF-8'); ?></span>
										<?php endif; ?>
									</div>
									<?php if (!empty($rowTags)): ?>
										<div class="lib_book_tags_row">
											<?php foreach ($rowTags as $t): ?>
												<span class="lib_tag_chip lib_tag_chip_sm" style="--tag-color: <?php echo htmlspecialchars($t['color'], ENT_QUOTES, 'UTF-8'); ?>;">
													<?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?>
												</span>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
									<?php if ($statusDetail !== ''): ?>
										<div class="lib_book_detail_row" title="<?php echo htmlspecialchars($statusDetail, ENT_QUOTES, 'UTF-8'); ?>">
											<i class="material-icons" aria-hidden="true">info_outline</i>
											<span><?php echo htmlspecialchars($statusDetail, ENT_QUOTES, 'UTF-8'); ?></span>
										</div>
									<?php endif; ?>
									<?php if ($publisher !== ''): ?>
										<div class="lib_book_detail_row" title="<?php echo htmlspecialchars($publisher, ENT_QUOTES, 'UTF-8'); ?>">
											<i class="material-icons" aria-hidden="true">business</i>
											<span><?php echo htmlspecialchars($publisher, ENT_QUOTES, 'UTF-8'); ?></span>
										</div>
									<?php endif; ?>
									<?php if ($locationText !== ''): ?>
										<div class="lib_book_detail_row" title="<?php echo htmlspecialchars(($roomName !== '' ? $roomName . ' · ' : '') . $locationText, ENT_QUOTES, 'UTF-8'); ?>">
											<i class="material-icons" aria-hidden="true">location_on</i>
											<span><?php echo htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8'); ?></span>
										</div>
									<?php endif; ?>
								</div>
							</div>

							<div class="lib_book_actions">
								<?php if ($statusKey === 'available'): ?>
									<button
										type="button"
										class="admin_btn_primary js-open-reserve"
										style="flex: 1; justify-content: center;"
										data-bid="<?php echo $bid; ?>"
										data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
										data-author="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>"
										data-inventory="<?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?>"
										data-location="<?php echo htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8'); ?>"
										data-cover="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>"
									>
										<i class="material-icons" aria-hidden="true">bookmark_add</i>
										<span>Prenota</span>
									</button>
								<?php elseif ($sameClass): ?>
									<a href="reservations.php?status=<?php echo $statusKey; ?>" class="admin_btn_soft" style="flex: 1; justify-content: center;">
										<i class="material-icons" aria-hidden="true">visibility</i>
										<span>Gestisci in classe</span>
									</a>
									<button
										type="button"
										class="admin_btn_ghost js-open-reserve"
										data-mode="create_hold"
										data-bid="<?php echo $bid; ?>"
										data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
										data-author="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>"
										data-inventory="<?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?>"
										data-location="<?php echo htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8'); ?>"
										data-cover="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>"
										title="Metti un altro compagno in lista d'attesa"
									>
										<i class="material-icons" aria-hidden="true">hourglass_empty</i>
									</button>
								<?php else: ?>
									<button
										type="button"
										class="admin_btn_soft js-open-reserve"
										style="flex: 1; justify-content: center;"
										data-mode="create_hold"
										data-bid="<?php echo $bid; ?>"
										data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
										data-author="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>"
										data-inventory="<?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?>"
										data-location="<?php echo htmlspecialchars($locationText, ENT_QUOTES, 'UTF-8'); ?>"
										data-cover="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>"
									>
										<i class="material-icons" aria-hidden="true">hourglass_empty</i>
										<span>Lista d'attesa</span>
									</button>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div id="books_search_empty" class="admin_empty_state" style="display: none;">
					<i class="material-icons" aria-hidden="true">search_off</i>
					<h3>Nessun libro trovato</h3>
					<p>Nessun volume corrisponde alla ricerca inserita.</p>
				</div>
				<?php include "../share/pagination.php"; ?>
			<?php endif; ?>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>

	<div id="reserve_backdrop" class="cl_modal_backdrop" style="display: none;"></div>
	<div id="reserve_modal" class="cl_booking_modal" role="dialog" aria-modal="true" aria-labelledby="res_modal_title" style="display: none;">
		<div class="cl_modal_header">
			<div class="cl_modal_title_wrap">
				<span class="cl_modal_icon"><i class="material-icons" aria-hidden="true">bookmark_add</i></span>
				<div>
					<h2 id="res_modal_title">Prenota per un compagno</h2>
					<p>Classe <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?> · Validità <?php echo (int) $loanConfig['reservation_days']; ?> giorni</p>
				</div>
			</div>
			<button type="button" class="cl_modal_close" id="res_close_btn" aria-label="Chiudi">
				<i class="material-icons" aria-hidden="true">close</i>
			</button>
		</div>
		<form id="reserve_form" class="cl_modal_body">
			<input type="hidden" id="res_bid" name="bid" value="0">
			<div class="cl_modal_book_preview">
				<img id="res_cover" src="" alt="" class="cl_modal_book_cover">
				<div class="cl_modal_book_info">
					<div id="res_book_title" class="cl_modal_book_title"></div>
					<div id="res_book_meta" class="cl_modal_book_meta"></div>
				</div>
			</div>

			<div class="admin_form_field" style="margin-bottom: 14px;">
				<label for="res_student_uid">Compagno di classe</label>
				<select id="res_student_uid" name="student_uid" required>
					<option value="">— Seleziona uno studente —</option>
					<?php
					$maxLoans = (int) $loanConfig['max_loans_per_student'];
					foreach ($classmates as $st):
						$suid = (int) $st['uid'];
						$sname = trim((string) ($st['lastname'] ?? '') . ' ' . (string) ($st['firstname'] ?? ''));
						if ($sname === '') {
							$sname = (string) ($st['username'] ?? ('Studente #' . $suid));
						}
						$openCnt = (int) $st['total_open'];
						$atLimit = ($maxLoans > 0 && $openCnt >= $maxLoans);
						$selected = ($preselectStudent === $suid && !$atLimit);
						$label = $sname;
						if ($atLimit) {
							$label .= ' — limite raggiunto (' . $openCnt . '/' . $maxLoans . ')';
						} else if ($openCnt > 0) {
							$label .= ' (' . $openCnt . ' in corso)';
						}
					?>
						<option value="<?php echo $suid; ?>"<?php echo $atLimit ? ' disabled' : ''; ?><?php echo $selected ? ' selected' : ''; ?>>
							<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="admin_form_field" style="margin-bottom: 14px;">
				<label for="res_notes">Note (facoltative)</label>
				<input type="text" id="res_notes" name="notes" maxlength="250" placeholder="Es. richiesta in classe, ritiro in biblioteca...">
			</div>

			<div class="cl_modal_hint">
				<i class="material-icons" aria-hidden="true">info_outline</i>
				<span>Il libro verrà riservato per <strong><?php echo (int) $loanConfig['reservation_days']; ?> giorni</strong>. Il docente bibliotecario confermerà la consegna fisica in biblioteca.</span>
			</div>

			<div class="cl_modal_footer">
				<button type="button" class="admin_btn_ghost" id="res_cancel_btn">Annulla</button>
				<button type="submit" class="admin_btn_primary" id="res_submit_btn">
					<i class="material-icons" aria-hidden="true">check</i>
					<span>Conferma prenotazione</span>
				</button>
			</div>
		</form>
	</div>

	<?php include_once "../share/footer.php" ?>
	<script>
		(function () {
			var backdrop = null;
			var modal = null;
			var bidInput = null;
			var studentSelect = null;
			var notesInput = null;
			var submitBtn = null;
			var modalMode = 'reserve';
			var defaultTitleText = 'Prenota per un compagno';
			var defaultSubmitText = 'Conferma prenotazione';
			var defaultHintHtml = '';

			var openModal = function (btn) {
				if (!modal || !backdrop) return;
				modalMode = (btn.getAttribute('data-mode') === 'create_hold') ? 'create_hold' : 'reserve';
				var isHold = (modalMode === 'create_hold');
				var titleEl = document.getElementById('res_modal_title');
				var hintEl = modal.querySelector('.cl_modal_hint span');
				var submitSpan = submitBtn ? submitBtn.querySelector('span') : null;
				if (titleEl) {
					titleEl.textContent = isHold ? 'Metti in lista d\'attesa' : defaultTitleText;
				}
				if (submitSpan) {
					submitSpan.textContent = isHold ? 'Aggiungi in coda' : defaultSubmitText;
				}
				if (hintEl) {
					if (!defaultHintHtml) defaultHintHtml = hintEl.innerHTML;
					hintEl.innerHTML = isHold
						? 'Quando il libro verrà restituito, passerà <strong>automaticamente</strong> al primo studente in lista d\'attesa (ordine FIFO).'
						: defaultHintHtml;
				}
				if (studentSelect) {
					for (var i = 0; i < studentSelect.options.length; i++) {
						var opt = studentSelect.options[i];
						if (!opt.hasAttribute('data-orig-disabled')) {
							opt.setAttribute('data-orig-disabled', opt.disabled ? '1' : '0');
						}
						opt.disabled = isHold ? false : (opt.getAttribute('data-orig-disabled') === '1');
					}
					if (studentSelect.selectedOptions.length && studentSelect.selectedOptions[0].disabled) {
						studentSelect.value = '';
					}
				}

				bidInput.value = btn.getAttribute('data-bid') || '0';
				document.getElementById('res_book_title').textContent = btn.getAttribute('data-title') || '';
				var metaParts = [];
				var author = btn.getAttribute('data-author') || '';
				var inv = btn.getAttribute('data-inventory') || '';
				var loc = btn.getAttribute('data-location') || '';
				if (author) metaParts.push(author);
				if (inv) metaParts.push('Inv. ' + inv);
				if (loc) metaParts.push(loc);
				document.getElementById('res_book_meta').textContent = metaParts.join(' · ');
				document.getElementById('res_cover').src = btn.getAttribute('data-cover') || '';
				notesInput.value = '';
				backdrop.style.display = 'block';
				modal.style.display = 'block';
				if (studentSelect) studentSelect.focus();
			};

			var closeModal = function () {
				if (backdrop) backdrop.style.display = 'none';
				if (modal) modal.style.display = 'none';
			};

			document.addEventListener('DOMContentLoaded', function () {
				backdrop = document.getElementById('reserve_backdrop');
				modal = document.getElementById('reserve_modal');
				bidInput = document.getElementById('res_bid');
				studentSelect = document.getElementById('res_student_uid');
				notesInput = document.getElementById('res_notes');
				submitBtn = document.getElementById('res_submit_btn');

				var searchInput = document.getElementById('book_search');
				var grid = document.getElementById('books_grid');
				var emptySearch = document.getElementById('books_search_empty');

				var applySearch = function () {
					if (!searchInput || !grid) return;
					var q = searchInput.value.trim().toLowerCase();
					var cards = grid.querySelectorAll('.lib_book_card');
					var visible = 0;
					for (var i = 0; i < cards.length; i++) {
						var hay = cards[i].getAttribute('data-search') || '';
						var match = (q === '' || hay.indexOf(q) !== -1);
						cards[i].style.display = match ? '' : 'none';
						if (match) visible++;
					}
					if (emptySearch) {
						emptySearch.style.display = (visible === 0) ? '' : 'none';
					}
				};

				if (searchInput && grid) {
					searchInput.addEventListener('input', applySearch);
					if (searchInput.value.trim() !== '') {
						applySearch();
					}
				}

				if (grid) {
					grid.addEventListener('click', function (ev) {
						var btn = ev.target.closest('.js-open-reserve');
						if (!btn) return;
						ev.preventDefault();
						openModal(btn);
					});
				}

				var closeBtn = document.getElementById('res_close_btn');
				var cancelBtn = document.getElementById('res_cancel_btn');
				if (closeBtn) closeBtn.addEventListener('click', closeModal);
				if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
				if (backdrop) backdrop.addEventListener('click', closeModal);

				document.addEventListener('keydown', function (ev) {
					if (ev.key === 'Escape' && modal && modal.style.display === 'block') {
						closeModal();
					}
				});

				var form = document.getElementById('reserve_form');
				if (form) {
					form.addEventListener('submit', function (ev) {
						ev.preventDefault();
						var bid = bidInput.value;
						var studentUid = studentSelect ? studentSelect.value : '';
						if (!studentUid) {
							j_alert('error', 'Seleziona un compagno di classe.');
							return;
						}
						if (submitBtn) submitBtn.disabled = true;

						var xhr = new XMLHttpRequest();
						var fd = new FormData();
						xhr.open('post', 'reservation_manager.php');
						fd.append('action', modalMode);
						fd.append('bid', bid);
						fd.append('student_uid', studentUid);
						fd.append('notes', notesInput ? notesInput.value : '');
						xhr.responseType = 'json';
						xhr.onerror = function () {
							if (submitBtn) submitBtn.disabled = false;
							closeModal();
							j_alert('error', 'Errore di rete durante l\'operazione.');
						};
						xhr.onreadystatechange = function () {
							if (xhr.readyState === 4) {
								if (submitBtn) submitBtn.disabled = false;
								closeModal();
								if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
									var okFallback = (modalMode === 'create_hold') ? 'Aggiunto alla lista d\'attesa' : 'Prenotazione registrata';
									j_alert('alert', xhr.response.message || okFallback);
									window.setTimeout(function () { window.location.reload(); }, 1100);
								} else {
									var msg = (xhr.response && xhr.response.message)
										? xhr.response.message
										: ('Operazione non completata (' + xhr.status + ')');
									j_alert('error', msg);
								}
							}
						};
						xhr.send(fd);
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>
