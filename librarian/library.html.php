<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Catalogo libri — Area Biblioteca</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
						if ($filterCid > 0 && isset($categories[$filterCid])) {
							echo ' nella categoria <strong>' . htmlspecialchars($categories[$filterCid]['category'], ENT_QUOTES, 'UTF-8') . '</strong>';
						}
						if ($activeTag) {
							echo ' con tag <strong>' . htmlspecialchars($activeTag['name'], ENT_QUOTES, 'UTF-8') . '</strong>';
						}
						if (!($filterCid > 0 && isset($categories[$filterCid])) && !$activeTag) {
							echo ' in archivio';
						}
						?>
					</p>
				</div>
				<div class="admin_header_actions">
					<a href="labels.php<?php echo $filterCid > 0 ? '?cid=' . (int) $filterCid : ''; ?>" class="admin_btn_soft">
						<i class="material-icons" aria-hidden="true">qr_code_2</i>
						<span>Stampa etichette</span>
					</a>
					<a href="book.php?book_id=0&amp;back=library.php" class="admin_btn_primary" id="newbook">
						<i class="material-icons" aria-hidden="true">add</i>
						<span>Nuovo libro</span>
					</a>
				</div>
			</div>

			<?php if ($activeTag): ?>
				<div class="lib_tag_filter_banner">
					<div class="lib_tag_filter_banner_info">
						<i class="material-icons" aria-hidden="true">filter_alt</i>
						<span>Filtro tag attivo:</span>
						<span class="lib_tag_chip" style="--tag-color: <?php echo htmlspecialchars($activeTag['color'], ENT_QUOTES, 'UTF-8'); ?>;">
							<?php echo htmlspecialchars($activeTag['name'], ENT_QUOTES, 'UTF-8'); ?>
						</span>
					</div>
					<a href="library.php<?php echo $filterCid > 0 ? '?cid=' . (int) $filterCid : ''; ?>" class="admin_btn_ghost">
						<i class="material-icons" aria-hidden="true">close</i>
						<span>Rimuovi filtro</span>
					</a>
				</div>
			<?php endif; ?>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra libri per categoria">
					<a href="library.php<?php echo $filterTid > 0 ? '?tid=' . (int) $filterTid : ''; ?>" class="admin_filter_pill<?php echo $filterCid === 0 ? ' is_active' : ''; ?>">
						<span>Tutti</span>
						<span class="admin_pill_count"><?php echo $totalBooksAll; ?></span>
					</a>
					<?php foreach ($categories as $cat):
						$catParams = ['cid' => (int) $cat['cid']];
						if ($filterTid > 0) $catParams['tid'] = (int) $filterTid;
					?>
						<a href="library.php?<?php echo htmlspecialchars(http_build_query($catParams), ENT_QUOTES, 'UTF-8'); ?>" class="admin_filter_pill<?php echo $filterCid === (int) $cat['cid'] ? ' is_active' : ''; ?>">
							<span><?php echo htmlspecialchars($cat['category'], ENT_QUOTES, 'UTF-8'); ?></span>
							<span class="admin_pill_count"><?php echo (int) $cat['count']; ?></span>
						</a>
					<?php endforeach; ?>
				</div>

				<div class="admin_search_box">
					<i class="material-icons" aria-hidden="true">search</i>
					<input type="search" id="book_search" placeholder="Cerca per titolo, autore, tag, editore o codice..." aria-label="Cerca libri">
				</div>
				<?php $viewToggleKey = 'elibrary_view_librarian_books'; include "../share/view_mode_toggle.php"; ?>
			</div>

			<?php if (count($books) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">menu_book</i>
					<h3>Nessun libro in questa vista</h3>
					<p><?php echo $activeTag ? 'Nessun volume è associato al tag selezionato.' : 'Aggiungi il primo volume al catalogo della biblioteca.'; ?></p>
					<?php if ($activeTag): ?>
						<a href="library.php" class="admin_btn_ghost">
							<i class="material-icons" aria-hidden="true">close</i>
							<span>Mostra tutto il catalogo</span>
						</a>
					<?php else: ?>
						<a href="book.php?book_id=0&amp;back=library.php" class="admin_btn_primary">
							<i class="material-icons" aria-hidden="true">add</i>
							<span>Nuovo libro</span>
						</a>
					<?php endif; ?>
				</div>
			<?php else: ?>
				<div class="lib_books_grid" id="books_grid">
					<script>try{if(localStorage.getItem('elibrary_view_librarian_books')==='compact'){document.getElementById('books_grid').classList.add('is_compact');}}catch(e){}</script>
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
						$rowTags = $bookTagsMap[$bid] ?? [];
						$tagNamesText = implode(' ', array_column($rowTags, 'name'));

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
						$searchBlob = strtolower($title . ' ' . $author . ' ' . $publisher . ' ' . $inventory . ' ' . $shelfmark . ' ' . $catName . ' ' . $tagNamesText . ' ' . $roomName . ' ' . $bookcaseName);
					?>
						<div
							class="lib_book_card"
							id="item<?php echo $bid; ?>"
							data-id="<?php echo $bid; ?>"
							data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
						>
							<a href="book.php?book_id=<?php echo $bid; ?>&amp;back=library.php" class="lib_book_cover_link">
								<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" />
								<?php if ($catName !== ''): ?>
									<span class="lib_book_cat_chip"><?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?></span>
								<?php endif; ?>
							</a>

							<div class="lib_book_body">
								<a href="book.php?book_id=<?php echo $bid; ?>&amp;back=library.php" class="lib_book_title" title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>">
									<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>
								</a>
								<?php if ($author !== ''): ?>
									<div class="lib_book_author" title="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>">
										<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>
									</div>
								<?php endif; ?>

								<div class="lib_book_details">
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
									<?php if ($inventory !== '' || $shelfmark !== ''): ?>
										<div style="margin-top: 2px; display: flex; flex-wrap: wrap; gap: 4px; align-items: center;">
											<?php if ($inventory !== ''): ?>
												<span class="admin_code_pill" title="Codice inventario"><?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?></span>
											<?php endif; ?>
											<?php if ($shelfmark !== ''): ?>
												<span class="admin_code_pill" title="Collocazione"><?php echo htmlspecialchars($shelfmark, ENT_QUOTES, 'UTF-8'); ?></span>
											<?php endif; ?>
										</div>
									<?php endif; ?>
									<?php if (!empty($rowTags)): ?>
										<div class="lib_book_tags_row">
											<?php foreach ($rowTags as $t): ?>
												<a href="library.php?tid=<?php echo (int) $t['tid']; ?>" class="lib_tag_chip lib_tag_chip_sm" style="--tag-color: <?php echo htmlspecialchars($t['color'], ENT_QUOTES, 'UTF-8'); ?>;" title="Filtra per tag <?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?>">
													<?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?>
												</a>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>

							<div class="lib_book_actions">
								<a href="book.php?book_id=<?php echo $bid; ?>&amp;back=library.php" class="admin_btn_soft">
									<i class="material-icons" aria-hidden="true">edit</i>
									<span>Modifica</span>
								</a>
								<button
									type="button"
									class="admin_btn_danger_ghost js-delete-book"
									data-id="<?php echo $bid; ?>"
									data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
									title="Elimina libro"
								>
									<i class="material-icons" aria-hidden="true">delete_outline</i>
								</button>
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
			<?php include_once "menu_books.php" ?>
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

			var deleteBook = function (bookId) {
				var xhr = new XMLHttpRequest();
				var formData = new FormData();
				xhr.open('post', 'book_manager.php');
				formData.append('book_id', bookId);
				formData.append('action', <?php echo (int) ACTION_DELETE; ?>);
				xhr.responseType = 'json';
				xhr.onerror = function () {
					j_alert("error", "Errore di rete durante l'eliminazione.");
				};
				xhr.onreadystatechange = function () {
					if (xhr.readyState === 4) {
						if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
							j_alert("alert", xhr.response.message || "Libro eliminato");
							window.setTimeout(function () {
								window.location.reload();
							}, 1000);
						} else {
							var msg = (xhr.response && xhr.response.message)
								? xhr.response.message
								: ("Errore durante l'eliminazione (" + xhr.status + ")");
							j_alert("error", msg);
						}
					}
				};
				xhr.send(formData);
			};

			document.addEventListener("DOMContentLoaded", function () {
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

				var searchInput = document.getElementById('book_search');
				var grid = document.getElementById('books_grid');
				var emptySearch = document.getElementById('books_search_empty');
				if (searchInput && grid) {
					searchInput.addEventListener('input', function () {
						var q = this.value.trim().toLowerCase();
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
					});
				}

				if (grid) {
					grid.addEventListener('click', function (ev) {
						var delBtn = ev.target.closest('.js-delete-book');
						if (!delBtn) return;
						ev.preventDefault();
						var bid = delBtn.getAttribute('data-id');
						var title = delBtn.getAttribute('data-title') || 'questo libro';
						pendingAction = function () { deleteBook(bid); };
						j_alert("confirm", "Eliminare definitivamente \"" + title + "\" dal catalogo?");
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>