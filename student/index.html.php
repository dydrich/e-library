<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Area Studente — E-Library</title>
	<link rel="stylesheet" href="../css/general.css">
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
		<div id="left_col" class="admin_dash_left">
			<div class="admin_dash_welcome">
				<div class="admin_dash_welcome_text">
					<h1>Ciao, <?php echo htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8'); ?></h1>
					<p>
						<?php if ($studentClassCode !== ''): ?>
							Classe <strong><?php echo htmlspecialchars($studentClassCode, ENT_QUOTES, 'UTF-8'); ?></strong> ·
						<?php endif; ?>
						Consulta il catalogo della biblioteca e controlla lo stato dei tuoi prestiti e prenotazioni.
					</p>
				</div>
				<div class="admin_header_actions">
					<span class="admin_dash_year_pill">
						<i class="material-icons" aria-hidden="true">calendar_today</i>
						<span>A.S. <strong><?php echo htmlspecialchars($stats['current_year'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
					</span>
					<a href="books.php" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">local_library</i>
						<span>Sfoglia catalogo</span>
					</a>
				</div>
			</div>

			<div class="admin_dash_kpis">
				<a href="loans.php?status=active" class="admin_kpi_card" style="--kpi-color: #1565c0; --kpi-bg: #e3f2fd;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">menu_book</i></span>
						<span class="admin_kpi_label">Prestiti in corso</span>
					</div>
					<div class="admin_kpi_value"><?php echo $stats['active']; ?></div>
					<div class="admin_kpi_meta">
						<?php if ($stats['overdue'] > 0): ?>
							<strong style="color: #dc2626;"><?php echo $stats['overdue']; ?> in ritardo</strong>
						<?php else: ?>
							Tutti in regola
						<?php endif; ?>
					</div>
				</a>

				<a href="loans.php?status=reserved" class="admin_kpi_card" style="--kpi-color: #d97706; --kpi-bg: #fffbeb;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">bookmark_border</i></span>
						<span class="admin_kpi_label">Prenotazioni attive</span>
					</div>
					<div class="admin_kpi_value"><?php echo $stats['reserved']; ?></div>
					<div class="admin_kpi_meta">In attesa di ritiro (<?php echo (int) $loanConfig['reservation_days']; ?> gg)</div>
				</a>

				<a href="books.php?only=available" class="admin_kpi_card" style="--kpi-color: #1b5e20; --kpi-bg: #e8f5e9;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">check_circle_outline</i></span>
						<span class="admin_kpi_label">Libri disponibili</span>
					</div>
					<div class="admin_kpi_value"><?php echo $stats['available_books']; ?></div>
					<div class="admin_kpi_meta">su <?php echo $stats['total_books']; ?> in catalogo</div>
				</a>

				<a href="loans.php?status=history" class="admin_kpi_card" style="--kpi-color: #00796b; --kpi-bg: #e0f2f1;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">history</i></span>
						<span class="admin_kpi_label">Libri restituiti</span>
					</div>
					<div class="admin_kpi_value"><?php echo $stats['returned']; ?></div>
					<div class="admin_kpi_meta">
						<?php
						$lim = (int) $loanConfig['max_loans_per_student'];
						echo $lim > 0 ? ('Max ' . $lim . ($lim === 1 ? ' libro' : ' libri') . ' attivo') : 'Nessun limite';
						?>
					</div>
				</a>
			</div>

			<div class="admin_info_card" style="margin-bottom: 24px;">
				<h2 class="admin_info_card_title">
					<i class="material-icons" aria-hidden="true">search</i>
					<span>Ricerca rapida nel catalogo</span>
				</h2>
				<form action="books.php" method="get" class="cl_quick_search_form">
					<div class="admin_search_box" style="max-width: none; flex: 1;">
						<i class="material-icons" aria-hidden="true">search</i>
						<input type="search" name="q" placeholder="Cerca per titolo, autore, editore o codice inventario..." aria-label="Cerca nel catalogo">
					</div>
					<button type="submit" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">search</i>
						<span>Cerca</span>
					</button>
				</form>
			</div>

			<div class="admin_dash_section_head" style="display: flex; align-items: center; justify-content: space-between;">
				<h2>I miei prestiti e prenotazioni</h2>
				<a href="loans.php" class="admin_btn_ghost">
					<span>Vedi tutto</span>
				</a>
			</div>

			<?php if (count($openLoans) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">menu_book</i>
					<h3>Nessun prestito o prenotazione attiva</h3>
					<p>Esplora il catalogo e rivolgiti al bibliotecario della tua classe o al docente bibliotecario per prenotare un libro.</p>
					<a href="books.php" class="admin_btn_primary">
						<i class="material-icons" aria-hidden="true">local_library</i>
						<span>Esplora il catalogo</span>
					</a>
				</div>
			<?php else: ?>
				<div class="lib_recent_card">
					<?php foreach ($openLoans as $loan):
						$isReserved = ($loan['status'] === 'reserved');
						$isOverdue = (!$isReserved && !empty($loan['due_date']) && strtotime($loan['due_date']) < time());
						$coverFile = basename((string) ($loan['cover'] ?? 'blankbook_th.jpg'));
						$author = trim((string) ($loan['author'] ?? ''));
					?>
						<div class="lib_recent_item" style="cursor: default;">
							<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="lib_recent_cover" loading="lazy">
							<div class="lib_recent_info">
								<span class="lib_recent_title"><?php echo htmlspecialchars((string) $loan['title'], ENT_QUOTES, 'UTF-8'); ?></span>
								<span class="lib_recent_meta">
									<?php if ($author !== ''): ?>
										<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?> ·
									<?php endif; ?>
									<?php if ($isReserved && !empty($loan['expires_at'])): ?>
										Ritiro entro il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['expires_at']), ENT_QUOTES, 'UTF-8'); ?>
									<?php elseif (!$isReserved && !empty($loan['due_date'])): ?>
										Restituzione entro il <?php echo htmlspecialchars(\elibrary\LoanManager::formatDate($loan['due_date']), ENT_QUOTES, 'UTF-8'); ?>
									<?php endif; ?>
								</span>
							</div>
							<span class="lib_recent_right">
								<?php if ($isReserved): ?>
									<span class="loan_badge loan_badge--reserved">Prenotato</span>
								<?php elseif ($isOverdue): ?>
									<span class="loan_badge loan_badge--overdue">In ritardo</span>
								<?php else: ?>
									<span class="loan_badge loan_badge--active">In prestito</span>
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
</div>
</body>
</html>
