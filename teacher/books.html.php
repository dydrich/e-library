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
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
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
	<script>
		(function () {
			document.addEventListener('DOMContentLoaded', function () {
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
