<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Preferiti e liste — Area Studente</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('student') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js"></script>
	<style>
		.sl_new_form {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
			align-items: center;
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 12px 14px;
			margin-bottom: 16px;
		}
		.sl_new_form input[type="text"] {
			flex: 1 1 220px;
			padding: 8px 10px;
			border: 1px solid #cfd8dc;
			border-radius: 8px;
			font-size: 13px;
		}
		.sl_list_header {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
			margin-bottom: 12px;
		}
		.sl_list_header h2 {
			margin: 0;
			font-size: 18px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 6px;
		}
		.sl_actions {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
		}
		.sl_shared_box {
			background: #f8fdff;
			border: 1px solid #b2ebf2;
			border-left: 4px solid #00838f;
			border-radius: 12px;
			padding: 12px 14px;
			margin-bottom: 16px;
		}
		.sl_shared_box_title {
			font-size: 11px;
			font-weight: 700;
			text-transform: uppercase;
			letter-spacing: 0.04em;
			color: #00838f;
			margin-bottom: 8px;
			display: flex;
			align-items: center;
			gap: 5px;
		}
		.sl_active_list_card {
			background: #fff;
			border: 1px solid #dce6ea;
			border-top: 3px solid #00897b;
			border-radius: 12px;
			overflow: hidden;
			box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
			margin-bottom: 20px;
		}
		.sl_active_list_card--shared {
			border-color: #b2ebf2;
			border-top-color: #00838f;
		}
		.sl_active_list_head {
			padding: 16px 18px 12px 18px;
			display: flex;
			flex-wrap: wrap;
			align-items: flex-start;
			justify-content: space-between;
			gap: 10px;
			border-bottom: 1px solid #eef2f5;
		}
		.sl_active_list_head h2 {
			margin: 0;
			font-size: 18px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 7px;
			flex-wrap: wrap;
		}
		.sl_active_list_meta {
			margin: 4px 0 0 0;
			font-size: 13px;
			color: #546e7a;
		}
		.sl_active_ext_bar {
			padding: 10px 18px;
			background: #f7faf9;
			border-bottom: 1px solid #e6eeec;
		}
		.sl_active_list_body .lib_recent_card {
			border: none;
			border-radius: 0;
			box-shadow: none;
			margin: 0;
		}
		.sl_active_list_body .lib_recent_item {
			border-radius: 0;
			border-bottom: 1px solid #eef2f5;
		}
		.sl_active_list_body .lib_recent_item:last-child {
			border-bottom: none;
		}
		.sl_active_list_body .admin_empty_state {
			border: none;
			box-shadow: none;
			margin: 0;
			border-radius: 0;
			padding: 28px 18px;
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
					<h1>Preferiti e liste</h1>
					<p>Organizza i tuoi libri preferiti e crea liste di lettura personali dal catalogo.</p>
				</div>
				<a href="books.php" class="admin_btn_primary">
					<i class="material-icons" aria-hidden="true">local_library</i>
					<span>Esplora il catalogo</span>
				</a>
			</div>

			<form id="create_list_form" class="sl_new_form">
				<i class="material-icons" aria-hidden="true" style="color: #00897b;">playlist_add</i>
				<input type="text" id="new_list_name" maxlength="80" placeholder="Crea una nuova lista (es. Da leggere quest'estate)..." required>
				<button type="submit" class="admin_btn_primary" id="btn_create_list">
					<span>Crea lista</span>
				</button>
			</form>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Le tue liste">
					<?php foreach ($lists as $l):
						$lid = (int) $l['id'];
						$isDefault = !empty($l['is_default']);
					?>
						<a href="lists.php?list_id=<?php echo $lid; ?>" class="admin_filter_pill<?php echo (!$isViewingShared && $selectedListId === $lid) ? ' is_active' : ''; ?>">
							<?php if ($isDefault): ?>
								<i class="material-icons" aria-hidden="true" style="font-size: 15px;">favorite</i>
							<?php endif; ?>
							<span><?php echo htmlspecialchars((string) $l['name'], ENT_QUOTES, 'UTF-8'); ?></span>
							<span class="admin_pill_count"><?php echo (int) $l['item_count']; ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if (!empty($sharedLists)): ?>
				<div class="sl_shared_box">
					<div class="sl_shared_box_title">
						<i class="material-icons" aria-hidden="true" style="font-size: 16px;">auto_stories</i>
						<span>Percorsi consigliati dai docenti</span>
					</div>
					<div class="admin_filter_pills" role="tablist" aria-label="Liste dei docenti">
						<?php foreach ($sharedLists as $sl):
							$slid = (int) $sl['id'];
							$slSummary = trim((string) ($sl['target_summary'] ?? ($sl['target_class_code'] ?? '')));
						?>
							<a href="lists.php?shared_id=<?php echo $slid; ?>" class="admin_filter_pill<?php echo ($isViewingShared && $selectedSharedId === $slid) ? ' is_active' : ''; ?>">
								<i class="material-icons" aria-hidden="true" style="font-size: 15px;">public</i>
								<span><?php echo htmlspecialchars((string) $sl['name'], ENT_QUOTES, 'UTF-8'); ?></span>
								<?php if ($slSummary !== ''): ?>
									<span style="font-size: 11px; opacity: 0.85;">(<?php echo htmlspecialchars($slSummary, ENT_QUOTES, 'UTF-8'); ?>)</span>
								<?php endif; ?>
								<span class="admin_pill_count"><?php echo (int) $sl['item_count']; ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if (($isViewingShared && $selectedSharedList) || $selectedList): ?>
				<div class="sl_active_list_card<?php echo $isViewingShared ? ' sl_active_list_card--shared' : ''; ?>">
					<?php if ($isViewingShared && $selectedSharedList):
						$shOwner = trim((string) ($selectedSharedList['owner_name'] ?? ''));
						$shDesc = trim((string) ($selectedSharedList['description'] ?? ''));
						$shSummary = trim((string) ($selectedSharedList['target_summary'] ?? ($selectedSharedList['target_class_code'] ?? '')));
					?>
						<div class="sl_active_list_head">
							<div>
								<h2>
									<i class="material-icons" aria-hidden="true" style="color: #00838f;">auto_stories</i>
									<span><?php echo htmlspecialchars((string) $selectedSharedList['name'], ENT_QUOTES, 'UTF-8'); ?></span>
								</h2>
								<p class="sl_active_list_meta">
									<?php if ($shOwner !== ''): ?>
										Consigliata da <strong><?php echo htmlspecialchars($shOwner, ENT_QUOTES, 'UTF-8'); ?></strong> ·
									<?php endif; ?>
									<?php echo $shSummary !== '' ? htmlspecialchars($shSummary, ENT_QUOTES, 'UTF-8') : 'Tutta la scuola'; ?>
									<?php if ($shDesc !== ''): ?>
										· <?php echo htmlspecialchars($shDesc, ENT_QUOTES, 'UTF-8'); ?>
									<?php endif; ?>
								</p>
							</div>
						</div>
					<?php elseif ($selectedList):
						$isSelDefault = !empty($selectedList['is_default']);
					?>
						<div class="sl_active_list_head">
							<h2>
								<i class="material-icons" aria-hidden="true" style="color: <?php echo $isSelDefault ? '#e53935' : '#00897b'; ?>;">
									<?php echo $isSelDefault ? 'favorite' : 'format_list_bulleted'; ?>
								</i>
								<span><?php echo htmlspecialchars((string) $selectedList['name'], ENT_QUOTES, 'UTF-8'); ?></span>
							</h2>
							<?php if (!$isSelDefault): ?>
								<div class="sl_actions">
									<button type="button" class="admin_btn_danger_ghost" style="padding: 5px 10px; font-size: 12px;" onclick="deleteCustomList(<?php echo $selectedListId; ?>, <?php echo htmlspecialchars(json_encode((string) $selectedList['name']), ENT_QUOTES, 'UTF-8'); ?>)">
										<i class="material-icons" aria-hidden="true" style="font-size: 15px;">delete_outline</i>
										<span>Elimina lista</span>
									</button>
								</div>
							<?php endif; ?>
						</div>

						<div class="sl_active_ext_bar">
							<details>
								<summary style="cursor: pointer; font-size: 13px; font-weight: 600; color: #00695c; display: flex; align-items: center; gap: 6px; list-style: none;">
									<i class="material-icons" aria-hidden="true" style="font-size: 18px;">post_add</i>
									<span>Aggiungi un libro non presente in catalogo</span>
								</summary>
								<form id="add_external_book_form" style="margin-top: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px; align-items: end;">
									<input type="hidden" id="ext_list_id" value="<?php echo $selectedListId; ?>">
									<div>
										<label for="ext_title" style="display: block; font-size: 11px; font-weight: 600; color: #546e7a; margin-bottom: 3px;">Titolo *</label>
										<input type="text" id="ext_title" maxlength="255" required placeholder="Titolo del libro" style="width: 100%; box-sizing: border-box; padding: 7px 9px; border: 1px solid #cfd8dc; border-radius: 8px; font-size: 13px;">
									</div>
									<div>
										<label for="ext_author" style="display: block; font-size: 11px; font-weight: 600; color: #546e7a; margin-bottom: 3px;">Autore</label>
										<input type="text" id="ext_author" maxlength="255" placeholder="Facoltativo" style="width: 100%; box-sizing: border-box; padding: 7px 9px; border: 1px solid #cfd8dc; border-radius: 8px; font-size: 13px;">
									</div>
									<div>
										<label for="ext_isbn" style="display: block; font-size: 11px; font-weight: 600; color: #546e7a; margin-bottom: 3px;">ISBN</label>
										<input type="text" id="ext_isbn" maxlength="32" placeholder="Facoltativo" style="width: 100%; box-sizing: border-box; padding: 7px 9px; border: 1px solid #cfd8dc; border-radius: 8px; font-size: 13px;">
									</div>
									<div>
										<label for="ext_notes" style="display: block; font-size: 11px; font-weight: 600; color: #546e7a; margin-bottom: 3px;">Note</label>
										<input type="text" id="ext_notes" maxlength="255" placeholder="Es. consigliato da un amico" style="width: 100%; box-sizing: border-box; padding: 7px 9px; border: 1px solid #cfd8dc; border-radius: 8px; font-size: 13px;">
									</div>
									<div>
										<button type="submit" class="admin_btn_primary" style="width: 100%; justify-content: center; padding: 8px 12px;">
											<span>Aggiungi</span>
										</button>
									</div>
								</form>
							</details>
						</div>
					<?php endif; ?>

					<div class="sl_active_list_body">
						<?php if (empty($books)): ?>
							<div class="admin_empty_state">
								<i class="material-icons" aria-hidden="true">favorite_border</i>
								<h3>Questa lista è ancora vuota</h3>
								<p>
									<?php if ($isViewingShared): ?>
										Il docente non ha ancora inserito titoli in questa lista.
									<?php else: ?>
										Apri il catalogo e clicca sul cuoricino ♥ o su "Salva in lista", oppure aggiungi qui sopra un titolo non ancora presente in catalogo.
									<?php endif; ?>
								</p>
								<a href="books.php" class="admin_btn_primary">
									<i class="material-icons" aria-hidden="true">search</i>
									<span>Vai al catalogo</span>
								</a>
							</div>
						<?php else: ?>
							<div class="lib_recent_card">
								<?php foreach ($books as $b):
									$itemId = (int) ($b['item_id'] ?? 0);
									$bid = (int) ($b['bid'] ?? 0);
									$isExternal = !empty($b['is_external']);
									$coverFile = basename((string) ($b['cover'] ?? 'blankbook_th.jpg'));
									$loanInfo = (!$isExternal && $bid > 0) ? ($availability[$bid] ?? null) : null;
									$isAvail = (!$isExternal && !$loanInfo);
									$extNotes = trim((string) ($b['ext_notes'] ?? ''));
									$isbnVal = trim((string) ($b['isbn'] ?? ''));
								?>
									<div class="lib_recent_item" style="cursor: default;">
										<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="lib_recent_cover" loading="lazy">
										<div class="lib_recent_info">
											<span class="lib_recent_title"><?php echo htmlspecialchars((string) $b['title'], ENT_QUOTES, 'UTF-8'); ?></span>
											<span class="lib_recent_meta">
												<?php echo htmlspecialchars((string) ($b['author'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
												<?php if (!empty($b['inventory'])): ?>
													· Cod. <?php echo htmlspecialchars((string) $b['inventory'], ENT_QUOTES, 'UTF-8'); ?>
												<?php elseif ($isbnVal !== ''): ?>
													· ISBN <?php echo htmlspecialchars($isbnVal, ENT_QUOTES, 'UTF-8'); ?>
												<?php endif; ?>
												<?php if ($isExternal && $extNotes !== ''): ?>
													· <em><?php echo htmlspecialchars($extNotes, ENT_QUOTES, 'UTF-8'); ?></em>
												<?php endif; ?>
											</span>
										</div>
										<span class="lib_recent_right" style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap;">
											<?php if ($isExternal):
												$match = !$isViewingShared ? ($isbnMatches[$itemId] ?? null) : null;
											?>
												<?php if ($match): ?>
													<span class="loan_badge loan_badge--available" title="Corrispondenza trovata tramite ISBN nel catalogo">
														In catalogo<?php echo !empty($match['inventory']) ? (' (' . htmlspecialchars((string) $match['inventory'], ENT_QUOTES, 'UTF-8') . ')') : ''; ?>
													</span>
													<button
														type="button"
														class="admin_btn_primary"
														style="padding: 4px 10px; font-size: 12px;"
														data-list-id="<?php echo $selectedListId; ?>"
														data-item-id="<?php echo $itemId; ?>"
														data-bid="<?php echo (int) $match['bid']; ?>"
														data-title="<?php echo htmlspecialchars((string) $match['title'], ENT_QUOTES, 'UTF-8'); ?>"
														data-inv="<?php echo htmlspecialchars((string) $match['inventory'], ENT_QUOTES, 'UTF-8'); ?>"
														onclick="confirmLinkExternalBook(this)"
													>
														Collega al catalogo
													</button>
												<?php else: ?>
													<span class="loan_badge loan_badge--muted">Non in catalogo</span>
													<?php if (!$isViewingShared): ?>
														<button
															type="button"
															class="admin_btn_ghost"
															style="padding: 4px 9px; font-size: 12px;"
															data-title="<?php echo htmlspecialchars((string) $b['title'], ENT_QUOTES, 'UTF-8'); ?>"
															data-author="<?php echo htmlspecialchars((string) ($b['author'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
															data-isbn="<?php echo htmlspecialchars($isbnVal, ENT_QUOTES, 'UTF-8'); ?>"
															data-notes="<?php echo htmlspecialchars($extNotes, ENT_QUOTES, 'UTF-8'); ?>"
															onclick="confirmRequestPurchase(this)"
															title="Invia richiesta di acquisto alla biblioteca"
														>
															Richiedi acquisto
														</button>
													<?php endif; ?>
												<?php endif; ?>
											<?php elseif ($isAvail): ?>
												<span class="loan_badge loan_badge--available">Disponibile</span>
											<?php else: ?>
												<span class="loan_badge loan_badge--active"><?php echo ($loanInfo['status'] === 'active') ? 'In prestito' : 'Prenotato'; ?></span>
											<?php endif; ?>
											<?php if (!$isViewingShared): ?>
												<button type="button" class="admin_btn_danger_ghost" style="padding: 4px 9px; font-size: 12px;" onclick="removeItemFromCurrentList(<?php echo $selectedListId; ?>, <?php echo $itemId; ?>, this)">
													Rimuovi
												</button>
											<?php endif; ?>
										</span>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col" class="admin_dash_right">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
<script type="application/javascript">
(function () {
	var pendingConfirmFn = null;
	var okBtn = document.getElementById('okbutton');
	var noBtn = document.getElementById('nobutton');
	var createForm = document.getElementById('create_list_form');
	var extForm = document.getElementById('add_external_book_form');

	function escapeHtml(str) {
		return String(str || '').replace(/[&<>"']/g, function (c) {
			return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
		});
	}

	function closeConfirm() {
		fade('overlay', 'out', 100, 0);
		fade('confirm', 'out', 250, 0);
		pendingConfirmFn = null;
	}

	if (okBtn) {
		okBtn.addEventListener('click', function (ev) {
			ev.preventDefault();
			var fn = pendingConfirmFn;
			closeConfirm();
			if (typeof fn === 'function') fn();
		});
	}
	if (noBtn) {
		noBtn.addEventListener('click', function (ev) {
			ev.preventDefault();
			pendingConfirmFn = null;
		});
	}

	function postListAction(fields, onSuccess) {
		var fd = new FormData();
		Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
		var xhr = new XMLHttpRequest();
		xhr.open('POST', 'list_manager.php', true);
		xhr.onreadystatechange = function () {
			if (xhr.readyState !== 4) return;
			var res = null;
			try { res = JSON.parse(xhr.responseText); } catch (e) {}
			if (res && res.status === 'ok') {
				j_alert('alert', res.message || 'Operazione completata.');
				if (typeof onSuccess === 'function') onSuccess(res);
			} else {
				j_alert('error', (res && res.message) ? res.message : 'Errore durante l\'operazione.');
			}
		};
		xhr.send(fd);
	}

	if (createForm) {
		createForm.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var input = document.getElementById('new_list_name');
			var name = input ? input.value.trim() : '';
			if (!name) return;
			postListAction({ action: 'create_list', name: name }, function (res) {
				setTimeout(function () {
					window.location.href = 'lists.php?list_id=' + encodeURIComponent(res.list_id || '');
				}, 500);
			});
		});
	}

	if (extForm) {
		extForm.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var listId = document.getElementById('ext_list_id').value;
			var title = document.getElementById('ext_title').value.trim();
			var author = document.getElementById('ext_author').value.trim();
			var isbn = document.getElementById('ext_isbn').value.trim();
			var notes = document.getElementById('ext_notes').value.trim();
			if (!title) return;
			postListAction({
				action: 'add_external_book',
				list_id: listId,
				title: title,
				author: author,
				isbn: isbn,
				notes: notes
			}, function () {
				setTimeout(function () { window.location.reload(); }, 500);
			});
		});
	}

	window.deleteCustomList = function (listId, name) {
		pendingConfirmFn = function () {
			postListAction({ action: 'delete_list', list_id: listId }, function () {
				setTimeout(function () { window.location.href = 'lists.php'; }, 500);
			});
		};
		j_alert('confirm', 'Eliminare definitivamente la lista <strong>"' + escapeHtml(name) + '"</strong>?');
	};

	window.removeItemFromCurrentList = function (listId, itemId, btn) {
		if (btn) btn.disabled = true;
		postListAction({ action: 'remove_item', list_id: listId, item_id: itemId }, function () {
			setTimeout(function () { window.location.reload(); }, 450);
		});
	};

	window.confirmLinkExternalBook = function (btn) {
		var listId = btn.getAttribute('data-list-id');
		var itemId = btn.getAttribute('data-item-id');
		var bid = btn.getAttribute('data-bid');
		var title = btn.getAttribute('data-title') || '';
		var inv = btn.getAttribute('data-inv') || '';
		var label = inv ? (title + ' (' + inv + ')') : title;
		pendingConfirmFn = function () {
			btn.disabled = true;
			postListAction({ action: 'link_external_book', list_id: listId, item_id: itemId, bid: bid }, function () {
				setTimeout(function () { window.location.reload(); }, 500);
			});
		};
		j_alert('confirm', 'Collegare questa voce al libro in catalogo <strong>"' + escapeHtml(label) + '"</strong>?');
	};

	window.confirmRequestPurchase = function (btn) {
		var title = btn.getAttribute('data-title') || '';
		var author = btn.getAttribute('data-author') || '';
		var isbn = btn.getAttribute('data-isbn') || '';
		var notes = btn.getAttribute('data-notes') || '';
		if (!title) return;
		pendingConfirmFn = function () {
			btn.disabled = true;
			var fd = new FormData();
			fd.append('action', 'create');
			fd.append('title', title);
			fd.append('author', author);
			fd.append('isbn', isbn);
			fd.append('notes', notes);
			var xhr = new XMLHttpRequest();
			xhr.open('POST', 'book_request_manager.php', true);
			xhr.onreadystatechange = function () {
				if (xhr.readyState !== 4) return;
				btn.disabled = false;
				var res = null;
				try { res = JSON.parse(xhr.responseText); } catch (e) {}
				if (res && res.status === 'ok') {
					btn.textContent = 'Richiesta inviata';
					btn.disabled = true;
					j_alert('alert', res.message || 'Richiesta di acquisto inviata!');
				} else {
					j_alert('error', (res && res.message) ? res.message : 'Errore durante l\'invio della richiesta.');
				}
			};
			xhr.send(fd);
		};
		j_alert('confirm', 'Inviare una richiesta di acquisto alla biblioteca per <strong>"' + escapeHtml(title) + '"</strong>?');
	};
})();
</script>
</body>
</html>
