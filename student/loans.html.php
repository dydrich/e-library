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
	<?php if (!empty($canSelfReserve)): ?>
	<script type="application/javascript">
		function cancelStudentReservation(loanId, btn) {
			if (!window.confirm('Vuoi annullare questa prenotazione?')) return;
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
	</script>
	<?php endif; ?>
</div>
</body>
</html>
