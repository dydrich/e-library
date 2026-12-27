<!DOCTYPE html>
<html lang="it" class="mdc-typography">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title>Utility — Area Amministrazione</title>
		<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
		<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
		<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
		<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
		<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
							<h1>Funzioni utili</h1>
							<p>Strumenti di importazione massiva e manutenzione per l'area amministrazione.</p>
						</div>
					</div>

					<div class="admin_dash_actions">
						<a href="insert_users.php" class="admin_action_card" style="--act-color: #0288d1; --act-bg: #e1f5fe;">
							<span class="admin_action_icon" aria-hidden="true">
								<i class="material-icons">group_add</i>
							</span>
							<span class="admin_action_body">
								<span class="admin_action_title">Carica utenti da file CSV</span>
								<span class="admin_action_desc">Importa in blocco gli studenti associandoli automaticamente alla classe.</span>
							</span>
							<i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
						</a>

						<a href="class_students.php?cid=0" class="admin_action_card" style="--act-color: #ef6c00; --act-bg: #fff3e0;">
							<span class="admin_action_icon" aria-hidden="true">
								<i class="material-icons">school</i>
							</span>
							<span class="admin_action_body">
								<span class="admin_action_title">Studenti senza classe</span>
								<span class="admin_action_desc">Verifica e assegna rapidamente gli studenti attivi privi di classe.</span>
							</span>
							<i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
						</a>

						<a href="users.php?active=0" class="admin_action_card" style="--act-color: #6a1b9a; --act-bg: #f3e5f5;">
							<span class="admin_action_icon" aria-hidden="true">
								<i class="material-icons">person_off</i>
							</span>
							<span class="admin_action_body">
								<span class="admin_action_title">Account non attivi</span>
								<span class="admin_action_desc">Controlla gli utenti in attesa di attivazione o disattivati.</span>
							</span>
							<i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
						</a>

						<a href="backup.php" class="admin_action_card" style="--act-color: #2e7d32; --act-bg: #e8f5e9;">
							<span class="admin_action_icon" aria-hidden="true">
								<i class="material-icons">settings_backup_restore</i>
							</span>
							<span class="admin_action_body">
								<span class="admin_action_title">Backup database</span>
								<span class="admin_action_desc">Esporta un dump completo SQL o .sql.gz di tutte o parte delle tabelle.</span>
							</span>
							<i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
						</a>
					</div>
				</div>
				<div id="right_col">
					<?php include_once "menu.php" ?>
				</div>
				<div id="right_space"></div>
			</div>
			<?php include_once "../share/footer.php" ?>
		</div>
	</body>
</html>