<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Area Docente — E-Library</title>
	<link rel="stylesheet" href="../css/general.css">
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('teacher') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
					<h1>Buongiorno, <?php echo htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8'); ?></h1>
					<p>
						Benvenuto nell'<strong>Area Docente</strong>: da qui potrai consultare il catalogo, creare liste di lettura per le classi, pubblicare recensioni e proporre nuovi acquisti.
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
				<a href="books.php?only=available" class="admin_kpi_card" style="--kpi-color: #00838f; --kpi-bg: #e0f7fa;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">local_library</i></span>
						<span class="admin_kpi_label">Volumi disponibili</span>
					</div>
					<div class="admin_kpi_value"><?php echo (int) $stats['available_books']; ?></div>
					<div class="admin_kpi_meta">su <?php echo (int) $stats['total_books']; ?> in catalogo</div>
				</a>

				<a href="lists.php" class="admin_kpi_card" style="--kpi-color: #006064; --kpi-bg: #e0f7fa;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">auto_stories</i></span>
						<span class="admin_kpi_label">Le mie liste</span>
					</div>
					<div class="admin_kpi_value"><?php echo (int) $stats['my_lists']; ?></div>
					<div class="admin_kpi_meta">Percorsi e bibliografie</div>
				</a>

				<div class="admin_kpi_card" style="--kpi-color: #1565c0; --kpi-bg: #e3f2fd;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">rate_review</i></span>
						<span class="admin_kpi_label">Le mie recensioni</span>
					</div>
					<div class="admin_kpi_value"><?php echo (int) $stats['my_reviews']; ?></div>
					<div class="admin_kpi_meta">Consigli di lettura</div>
				</div>

				<a href="book_requests.php" class="admin_kpi_card" style="--kpi-color: #d97706; --kpi-bg: #fffbeb;">
					<div class="admin_kpi_top">
						<span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">bookmark_add</i></span>
						<span class="admin_kpi_label">Richieste acquisto</span>
					</div>
					<div class="admin_kpi_value"><?php echo (int) $stats['my_requests']; ?></div>
					<div class="admin_kpi_meta">Titoli suggeriti</div>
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

			<div class="admin_info_card" style="margin-bottom: 24px;">
				<h2 class="admin_info_card_title">
					<i class="material-icons" aria-hidden="true">check_circle_outline</i>
					<span>Area Docente completa (v0.9.11)</span>
				</h2>
				<p style="margin: 0; color: #546e7a; font-size: 0.95rem; line-height: 1.55;">
					Tutti i moduli sono attivi: <strong>Catalogo in sola lettura</strong>, <strong>Richieste di acquisto</strong>,
					<strong>Liste di lettura condivise</strong> (tutta la scuola, gradi o più classi),
					<strong>Recensioni docente senza vincolo di prestito</strong> e
					<a href="class_loans.php" style="color: #006064; font-weight: 600;">Prestiti e ritardi classe</a>.
				</p>
			</div>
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
