<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Richieste di acquisto — Area Biblioteca</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js"></script>
	<style>
		.req_status_badge {
			display: inline-flex;
			align-items: center;
			gap: 4px;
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
			border-left: 3px solid var(--main-200, #d1c4e9);
			background: #f8f9fa;
			border-radius: 0 6px 6px 0;
			font-size: 13px;
			color: #455a64;
			word-break: break-word;
		}
		.req_card_actions {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 6px;
			justify-content: flex-end;
		}
		.req_icon_badge {
			width: 44px;
			height: 44px;
			border-radius: 10px;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
			background: var(--main-50, #ede7f6);
			color: var(--main-700, #512da8);
		}
		@media (max-width: 760px) {
			.req_card_actions {
				justify-content: flex-start;
				width: 100%;
			}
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
					<h1>Richieste di acquisto</h1>
					<p>
						Valuta i suggerimenti titolo ricevuti via API esterne, aggiorna lo stato e converti direttamente i titoli approvati in nuovi libri a catalogo.
					</p>
				</div>
				<a href="book.php?book_id=0" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">library_add</i>
					<span>Nuovo libro</span>
				</a>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra richieste di acquisto">
					<a href="book_requests.php?status=pending" class="admin_filter_pill<?php echo $filterStatus === 'pending' ? ' is_active' : ''; ?>">
						<span>In attesa</span>
						<span class="admin_pill_count"><?php echo (int) $counts['pending']; ?></span>
					</a>
					<a href="book_requests.php?status=approved" class="admin_filter_pill<?php echo $filterStatus === 'approved' ? ' is_active' : ''; ?>">
						<span>Approvate</span>
						<span class="admin_pill_count"><?php echo (int) $counts['approved']; ?></span>
					</a>
					<a href="book_requests.php?status=acquired" class="admin_filter_pill<?php echo $filterStatus === 'acquired' ? ' is_active' : ''; ?>">
						<span>Acquisite</span>
						<span class="admin_pill_count"><?php echo (int) $counts['acquired']; ?></span>
					</a>
					<a href="book_requests.php?status=rejected" class="admin_filter_pill<?php echo $filterStatus === 'rejected' ? ' is_active' : ''; ?>">
						<span>Rifiutate</span>
						<span class="admin_pill_count"><?php echo (int) $counts['rejected']; ?></span>
					</a>
					<a href="book_requests.php?status=all" class="admin_filter_pill<?php echo $filterStatus === 'all' ? ' is_active' : ''; ?>">
						<span>Tutte</span>
						<span class="admin_pill_count"><?php echo (int) $counts['all']; ?></span>
					</a>
				</div>

				<div class="admin_search_box">
					<i class="material-icons" aria-hidden="true">search</i>
					<input type="search" id="req_search" placeholder="Cerca per titolo, autore, ISBN o richiedente..." aria-label="Cerca richieste">
				</div>
			</div>

			<?php if (count($requests) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">inbox</i>
					<h3>Nessuna richiesta in questa vista</h3>
					<p>
						<?php if ($filterStatus === 'pending'): ?>
							Non ci sono richieste di acquisto in attesa di valutazione al momento.
						<?php elseif ($filterStatus === 'approved'): ?>
							Nessuna richiesta risulta approvata e in attesa di acquisizione.
						<?php elseif ($filterStatus === 'acquired'): ?>
							Non sono ancora presenti richieste convertite o segnate come acquisite.
						<?php elseif ($filterStatus === 'rejected'): ?>
							Nessuna richiesta è stata rifiutata.
						<?php else: ?>
							Le richieste di acquisto inviate tramite <code>POST /api/v1/book-requests</code> compariranno qui.
						<?php endif; ?>
					</p>
				</div>
			<?php else: ?>
				<div class="loan_list" id="requests_list">
					<?php foreach ($requests as $req):
						$reqId = (int) $req['id'];
						$status = (string) ($req['status'] ?? 'pending');
						$statusLabel = $statusLabels[$status] ?? $status;
						$title = (string) ($req['title'] ?? '');
						$author = trim((string) ($req['author'] ?? ''));
						$isbn = trim((string) ($req['isbn'] ?? ''));
						$requesterName = trim((string) ($req['requester_name'] ?? ''));
						$requesterEmail = trim((string) ($req['requester_email'] ?? ''));
						$notes = trim((string) ($req['notes'] ?? ''));
						$clientName = trim((string) ($req['client_name'] ?? ''));
						$handlerName = trim((string) ($req['handled_first'] ?? '') . ' ' . (string) ($req['handled_last'] ?? ''));
						$createdAt = !empty($req['created_at']) ? date('d/m/Y H:i', strtotime((string) $req['created_at'])) : '';
						$handledAt = !empty($req['handled_at']) ? date('d/m/Y H:i', strtotime((string) $req['handled_at'])) : '';

						$searchBlob = strtolower($title . ' ' . $author . ' ' . $isbn . ' ' . $requesterName . ' ' . $requesterEmail . ' ' . $notes . ' ' . $clientName);
					?>
						<div class="loan_card_row" id="req_row_<?php echo $reqId; ?>" data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">
							<span class="req_icon_badge" aria-hidden="true">
								<i class="material-icons">bookmark_add</i>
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
									<?php if ($author !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">edit</i><?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
									<?php if ($requesterName !== '' || $requesterEmail !== ''): ?>
										<span>
											<i class="material-icons" aria-hidden="true">person</i>
											<?php
											$who = $requesterName !== '' ? $requesterName : $requesterEmail;
											echo htmlspecialchars($who, ENT_QUOTES, 'UTF-8');
											if ($requesterName !== '' && $requesterEmail !== '') {
												echo ' (' . htmlspecialchars($requesterEmail, ENT_QUOTES, 'UTF-8') . ')';
											}
											?>
										</span>
									<?php endif; ?>
									<?php if ($clientName !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">vpn_key</i><?php echo htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
									<?php if ($createdAt !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">schedule</i><?php echo htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
									<?php if ($handledAt !== '' && $handlerName !== ''): ?>
										<span><i class="material-icons" aria-hidden="true">verified_user</i><?php echo htmlspecialchars($handlerName, ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($handledAt, ENT_QUOTES, 'UTF-8'); ?></span>
									<?php endif; ?>
								</div>

								<?php if ($notes !== ''): ?>
									<div class="req_card_notes"><?php echo htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'); ?></div>
								<?php endif; ?>
							</div>

							<div class="req_card_actions">
								<?php $linkedBookId = (int) ($req['book_id'] ?? 0); ?>
								<?php if ($linkedBookId > 0): ?>
									<a href="book.php?book_id=<?php echo $linkedBookId; ?>" class="admin_btn_soft" title="Apri la scheda del libro in catalogo">
										<i class="material-icons" aria-hidden="true">menu_book</i>
										<span>Vedi libro<?php echo !empty($req['book_inventory']) ? ' (' . htmlspecialchars((string) $req['book_inventory'], ENT_QUOTES, 'UTF-8') . ')' : ''; ?></span>
									</a>
								<?php elseif ($status === 'pending' || $status === 'approved' || $status === 'acquired'): ?>
									<a href="book.php?book_id=0&amp;request_id=<?php echo $reqId; ?>" class="admin_btn_primary" title="Apri la scheda nuovo libro precompilata">
										<i class="material-icons" aria-hidden="true">library_add</i>
										<span>Converti in libro</span>
									</a>
								<?php endif; ?>

								<?php if ($status === 'pending'): ?>
									<button type="button" class="admin_btn_soft js-req-status" data-id="<?php echo $reqId; ?>" data-status="approved">
										<i class="material-icons" aria-hidden="true">thumb_up</i>
										<span>Approva</span>
									</button>
									<button type="button" class="admin_btn_danger_ghost js-req-status" data-id="<?php echo $reqId; ?>" data-status="rejected" title="Rifiuta richiesta">
										<i class="material-icons" aria-hidden="true">close</i>
										<span>Rifiuta</span>
									</button>
								<?php elseif ($status === 'approved'): ?>
									<button type="button" class="admin_btn_soft js-req-status" data-id="<?php echo $reqId; ?>" data-status="acquired">
										<i class="material-icons" aria-hidden="true">check_circle</i>
										<span>Segna acquisita</span>
									</button>
									<button type="button" class="admin_btn_danger_ghost js-req-status" data-id="<?php echo $reqId; ?>" data-status="rejected" title="Rifiuta richiesta">
										<i class="material-icons" aria-hidden="true">close</i>
									</button>
								<?php elseif ($status === 'rejected'): ?>
									<button type="button" class="admin_btn_soft js-req-status" data-id="<?php echo $reqId; ?>" data-status="pending">
										<i class="material-icons" aria-hidden="true">restore</i>
										<span>Ripristina</span>
									</button>
								<?php endif; ?>

								<button
									type="button"
									class="admin_btn_danger_ghost js-req-delete"
									data-id="<?php echo $reqId; ?>"
									data-title="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>"
									title="Elimina richiesta"
								>
									<i class="material-icons" aria-hidden="true">delete_outline</i>
								</button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div id="req_search_empty" class="admin_empty_state" style="display: none;">
					<i class="material-icons" aria-hidden="true">search_off</i>
					<h3>Nessuna richiesta trovata</h3>
					<p>Nessun elemento corrisponde alla ricerca inserita.</p>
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
			var pendingDeleteId = null;

			var sendRequestAction = function (payload) {
				var xhr = new XMLHttpRequest();
				var formData = new FormData();
				Object.keys(payload).forEach(function (k) {
					formData.append(k, payload[k]);
				});
				xhr.open('post', 'book_request_manager.php');
				xhr.responseType = 'json';
				xhr.onerror = function () {
					j_alert("error", "Errore di rete durante l'operazione.");
				};
				xhr.onreadystatechange = function () {
					if (xhr.readyState === 4) {
						if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
							j_alert("alert", xhr.response.message || "Operazione completata");
							window.setTimeout(function () {
								window.location.reload();
							}, 850);
						} else {
							var msg = (xhr.response && xhr.response.message)
								? xhr.response.message
								: ("Operazione non completata (" + xhr.status + ")");
							j_alert("error", msg);
						}
					}
				};
				xhr.send(formData);
			};

			document.addEventListener('DOMContentLoaded', function () {
				var statusButtons = document.querySelectorAll('.js-req-status');
				statusButtons.forEach(function (btn) {
					btn.addEventListener('click', function () {
						var id = btn.getAttribute('data-id');
						var status = btn.getAttribute('data-status');
						if (!id || !status) return;
						sendRequestAction({
							action: 'set_status',
							id: id,
							status: status
						});
					});
				});

				var deleteButtons = document.querySelectorAll('.js-req-delete');
				deleteButtons.forEach(function (btn) {
					btn.addEventListener('click', function () {
						pendingDeleteId = btn.getAttribute('data-id');
						var title = btn.getAttribute('data-title') || 'questa richiesta';
						j_alert("confirm", "Vuoi eliminare definitivamente la richiesta \"" + title + "\"?");
					});
				});

				var okBtn = document.getElementById('okbutton');
				if (okBtn) {
					okBtn.addEventListener('click', function (ev) {
						if (pendingDeleteId !== null) {
							ev.preventDefault();
							var idToDelete = pendingDeleteId;
							pendingDeleteId = null;
							fade('overlay', 'out', 0.1, 0);
							fade('confirm', 'out', 0.25, 0);
							sendRequestAction({
								action: 'delete',
								id: idToDelete
							});
						}
					});
				}

				var cancelBtn = document.getElementById('nobutton');
				if (cancelBtn) {
					cancelBtn.addEventListener('click', function () {
						pendingDeleteId = null;
					});
				}

				var searchInput = document.getElementById('req_search');
				var list = document.getElementById('requests_list');
				var emptyBox = document.getElementById('req_search_empty');
				if (searchInput && list) {
					searchInput.addEventListener('input', function () {
						var q = (searchInput.value || '').trim().toLowerCase();
						var rows = list.querySelectorAll('.loan_card_row');
						var visible = 0;
						rows.forEach(function (row) {
							var hay = row.getAttribute('data-search') || '';
							var match = (q === '' || hay.indexOf(q) !== -1);
							row.style.display = match ? '' : 'none';
							if (match) visible++;
						});
						if (emptyBox) {
							emptyBox.style.display = (visible === 0) ? '' : 'none';
						}
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>
