<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Recensioni studenti — Area Biblioteca</title>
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
		.rev_list { display: flex; flex-direction: column; gap: 12px; }
		.rev_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 14px 16px;
			display: flex;
			flex-direction: column;
			gap: 8px;
		}
		.rev_top {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
		}
		.rev_stars { color: #f59e0b; font-size: 16px; letter-spacing: 1px; }
		.rev_badge {
			display: inline-flex;
			align-items: center;
			padding: 2px 9px;
			border-radius: 999px;
			font-size: 12px;
			font-weight: 600;
		}
		.rev_badge--pending { background: #fff8e1; color: #8c6d00; }
		.rev_badge--approved { background: #e8f5e9; color: #2e7d32; }
		.rev_badge--rejected { background: #ffebee; color: #c62828; }
		.rev_comment {
			margin: 0;
			padding: 8px 12px;
			border-left: 3px solid var(--main-200, #d1c4e9);
			background: #f8f9fa;
			border-radius: 0 6px 6px 0;
			font-size: 13px;
			color: #37474f;
			white-space: pre-wrap;
			word-break: break-word;
		}
		.rev_meta { font-size: 12px; color: #607d8b; display: flex; flex-wrap: wrap; gap: 10px; }
		.rev_actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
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
					<h1>Recensioni studenti</h1>
					<p>Approva o rifiuta le recensioni brevi e le valutazioni a stelle inviate dagli studenti dopo il prestito.</p>
				</div>
			</div>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Filtra recensioni">
					<a href="reviews.php?status=pending" class="admin_filter_pill<?php echo $filterStatus === 'pending' ? ' is_active' : ''; ?>">
						<span>In attesa</span>
						<span class="admin_pill_count"><?php echo (int) $counts['pending']; ?></span>
					</a>
					<a href="reviews.php?status=approved" class="admin_filter_pill<?php echo $filterStatus === 'approved' ? ' is_active' : ''; ?>">
						<span>Approvate</span>
						<span class="admin_pill_count"><?php echo (int) $counts['approved']; ?></span>
					</a>
					<a href="reviews.php?status=rejected" class="admin_filter_pill<?php echo $filterStatus === 'rejected' ? ' is_active' : ''; ?>">
						<span>Rifiutate</span>
						<span class="admin_pill_count"><?php echo (int) $counts['rejected']; ?></span>
					</a>
					<a href="reviews.php?status=all" class="admin_filter_pill<?php echo $filterStatus === 'all' ? ' is_active' : ''; ?>">
						<span>Tutte</span>
						<span class="admin_pill_count"><?php echo (int) $counts['all']; ?></span>
					</a>
				</div>
			</div>

			<?php if (empty($reviews)): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">rate_review</i>
					<h3>Nessuna recensione in questa vista</h3>
					<p>Non ci sono recensioni con il filtro selezionato.</p>
				</div>
			<?php else: ?>
				<div class="rev_list">
					<?php foreach ($reviews as $rv):
						$rid = (int) $rv['id'];
						$st = (string) ($rv['status'] ?? 'pending');
						$isTeacherRev = !empty($rv['is_teacher']);
						$rating = max(1, min(5, (int) ($rv['rating'] ?? 0)));
						$studentName = trim((string) ($rv['firstname'] ?? '') . ' ' . (string) ($rv['lastname'] ?? ''));
						if ($studentName === '') {
							$studentName = ($isTeacherRev ? 'Docente #' : 'Studente #') . (int) ($rv['student_uid'] ?? 0);
						}
						$classLabel = trim((string) ($rv['class_label'] ?? ''));
						$comment = trim((string) ($rv['comment'] ?? ''));
						$createdAt = !empty($rv['created_at']) ? date('d/m/Y H:i', strtotime((string) $rv['created_at'])) : '';
					?>
						<div class="rev_card" id="rev_card_<?php echo $rid; ?>">
							<div class="rev_top">
								<div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
									<span class="rev_stars" title="<?php echo $rating; ?> su 5"><?php echo \elibrary\ReviewManager::renderStarsText($rating); ?></span>
									<span class="rev_badge rev_badge--<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>">
										<?php echo htmlspecialchars($statusLabels[$st] ?? $st, ENT_QUOTES, 'UTF-8'); ?>
									</span>
									<?php if ($isTeacherRev): ?>
										<span style="display: inline-flex; align-items: center; gap: 3px; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #e0f7fa; color: #006064;">
											Docente
										</span>
									<?php endif; ?>
									<a href="book.php?book_id=<?php echo (int) $rv['bid']; ?>" style="font-weight: 600; color: #263238; text-decoration: none;">
										<?php echo htmlspecialchars((string) $rv['title'], ENT_QUOTES, 'UTF-8'); ?>
									</a>
								</div>
								<span style="font-size: 12px; color: #78909c;"><?php echo htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8'); ?></span>
							</div>

							<div class="rev_meta">
								<span><strong><?php echo $isTeacherRev ? 'Docente:' : 'Studente:'; ?></strong> <?php echo htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8'); ?><?php echo (!$isTeacherRev && $classLabel !== '') ? (' (' . htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8') . ')') : ''; ?></span>
								<?php if (!empty($rv['inventory'])): ?>
									<span><strong>Inventario:</strong> <?php echo htmlspecialchars((string) $rv['inventory'], ENT_QUOTES, 'UTF-8'); ?></span>
								<?php endif; ?>
							</div>

							<?php if ($comment !== ''): ?>
								<p class="rev_comment"><?php echo htmlspecialchars($comment, ENT_QUOTES, 'UTF-8'); ?></p>
							<?php else: ?>
								<div style="font-size: 12px; color: #90a4ae; font-style: italic;">Solo valutazione a stelle (nessun commento).</div>
							<?php endif; ?>

							<div class="rev_actions">
								<?php if ($st !== 'approved'): ?>
									<button type="button" class="admin_btn_primary" style="padding: 5px 12px; font-size: 12px;" onclick="moderateReview(<?php echo $rid; ?>, 'approve', this)">
										<i class="material-icons" aria-hidden="true" style="font-size: 15px;">check</i>
										<span>Approva</span>
									</button>
								<?php endif; ?>
								<?php if ($st !== 'rejected'): ?>
									<button type="button" class="admin_btn_ghost" style="padding: 5px 12px; font-size: 12px;" onclick="moderateReview(<?php echo $rid; ?>, 'reject', this)">
										<i class="material-icons" aria-hidden="true" style="font-size: 15px;">close</i>
										<span>Rifiuta</span>
									</button>
								<?php endif; ?>
								<button type="button" class="admin_btn_danger_ghost" style="padding: 5px 10px; font-size: 12px;" onclick="moderateReview(<?php echo $rid; ?>, 'delete', this)">
									<i class="material-icons" aria-hidden="true" style="font-size: 15px;">delete_outline</i>
									<span>Elimina</span>
								</button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
<script type="application/javascript">
(function () {
	var pendingReviewAction = null;

	function closeConfirmModal() {
		fade('overlay', 'out', 100, 0);
		fade('confirm', 'out', 250, 0);
		pendingReviewAction = null;
	}

	function executeModerateReview(id, action, btn) {
		if (btn) btn.disabled = true;
		var fd = new FormData();
		fd.append('action', action);
		fd.append('id', id);
		var xhr = new XMLHttpRequest();
		xhr.open('POST', 'review_manager.php', true);
		xhr.onreadystatechange = function () {
			if (xhr.readyState !== 4) return;
			if (btn) btn.disabled = false;
			var res = null;
			try { res = JSON.parse(xhr.responseText); } catch (e) {}
			if (res && res.status === 'ok') {
				j_alert('alert', res.message || 'Operazione completata.');
				setTimeout(function () { window.location.reload(); }, 600);
			} else {
				j_alert('error', (res && res.message) ? res.message : 'Errore durante l\'operazione.');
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
				var fn = pendingReviewAction;
				closeConfirmModal();
				if (typeof fn === 'function') fn();
			});
		}
		if (noBtn) {
			noBtn.addEventListener('click', function (ev) {
				ev.preventDefault();
				pendingReviewAction = null;
			});
		}
	});

	window.moderateReview = function (id, action, btn) {
		if (action === 'delete') {
			pendingReviewAction = function () {
				executeModerateReview(id, action, btn);
			};
			j_alert('confirm', 'Vuoi eliminare definitivamente questa recensione?');
			return;
		}
		executeModerateReview(id, action, btn);
	};
})();
</script>
</body>
</html>
