<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width,initial-scale=1">
		<title>Librerie — Area Amministrazione</title>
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
							<h1>Librerie</h1>
							<p>Gestisci la struttura fisica dell'archivio: sedi scolastiche, locali e armadi.</p>
						</div>
						<div class="admin_header_actions">
							<a href="school_complex.php?vid=0&amp;back=school_complexes.php" class="admin_btn_primary">
								<i class="material-icons" aria-hidden="true">add</i>
								<span>Nuova sede</span>
							</a>
						</div>
					</div>

					<div class="admin_lib_kpis">
						<a href="school_complexes.php" class="admin_lib_card" style="--lib-color: #0288d1; --lib-bg: #e1f5fe;">
							<div class="admin_lib_card_top">
								<div>
									<div class="admin_lib_value"><?php echo $count_venues; ?></div>
									<div class="admin_lib_label"><?php echo $count_venues === 1 ? 'Sede scolastica' : 'Sedi scolastiche'; ?></div>
									<div class="admin_lib_desc">Plessi e codici sede</div>
								</div>
								<span class="admin_lib_icon" aria-hidden="true">
									<i class="material-icons">home</i>
								</span>
							</div>
							<div class="admin_lib_card_footer">
								<span>Gestisci sedi</span>
								<i class="material-icons" aria-hidden="true">arrow_forward</i>
							</div>
						</a>

						<a href="rooms.php" class="admin_lib_card" style="--lib-color: #00796b; --lib-bg: #e0f2f1;">
							<div class="admin_lib_card_top">
								<div>
									<div class="admin_lib_value"><?php echo $count_rooms; ?></div>
									<div class="admin_lib_label"><?php echo $count_rooms === 1 ? 'Locale' : 'Locali'; ?></div>
									<div class="admin_lib_desc">Stanze e spazi biblioteca</div>
								</div>
								<span class="admin_lib_icon" aria-hidden="true">
									<i class="material-icons">room</i>
								</span>
							</div>
							<div class="admin_lib_card_footer">
								<span>Gestisci locali</span>
								<i class="material-icons" aria-hidden="true">arrow_forward</i>
							</div>
						</a>

						<a href="bookcases.php" class="admin_lib_card" style="--lib-color: #c62828; --lib-bg: #ffebee;">
							<div class="admin_lib_card_top">
								<div>
									<div class="admin_lib_value"><?php echo $count_bookcases; ?></div>
									<div class="admin_lib_label"><?php echo $count_bookcases === 1 ? 'Armadio' : 'Armadi'; ?></div>
									<div class="admin_lib_desc">Scaffalature e ripiani</div>
								</div>
								<span class="admin_lib_icon" aria-hidden="true">
									<i class="material-icons">dashboard</i>
								</span>
							</div>
							<div class="admin_lib_card_footer">
								<span>Gestisci armadi</span>
								<i class="material-icons" aria-hidden="true">arrow_forward</i>
							</div>
						</a>
					</div>

					<?php if (count($venues) > 0): ?>
						<div class="admin_group_section">
							<div class="admin_group_header">
								<h2 class="admin_group_title">
									<i class="material-icons" aria-hidden="true">account_tree</i>
									<span>Panoramica sedi</span>
								</h2>
								<a href="school_complexes.php" class="admin_btn_ghost">
									<span>Vedi tutte</span>
								</a>
							</div>
							<div class="admin_users_grid">
								<?php foreach ($venues as $v): ?>
									<div class="admin_user_card" style="--role-color: <?php echo htmlspecialchars($v['color'], ENT_QUOTES, 'UTF-8'); ?>; --role-bg: #f1f5f9;">
										<div class="admin_user_card_top">
											<span class="admin_user_avatar" aria-hidden="true" style="background-color: #e1f5fe; color: <?php echo htmlspecialchars($v['color'], ENT_QUOTES, 'UTF-8'); ?>;">
												<i class="material-icons">home</i>
											</span>
											<div class="admin_user_meta">
												<div class="admin_user_name"><?php echo htmlspecialchars($v['venue'], ENT_QUOTES, 'UTF-8'); ?></div>
												<div class="admin_class_meta_row">
													<span class="admin_class_meta_item">
														<i class="material-icons" aria-hidden="true">room</i>
														<?php echo $v['rooms'] === 1 ? '1 locale' : $v['rooms'] . ' locali'; ?>
													</span>
													<span class="admin_class_meta_item">
														<i class="material-icons" aria-hidden="true">dashboard</i>
														<?php echo $v['bookcases'] === 1 ? '1 armadio' : $v['bookcases'] . ' armadi'; ?>
													</span>
												</div>
												<?php if ($v['code'] !== ''): ?>
													<div class="admin_user_badges">
														<span class="admin_code_pill"><?php echo htmlspecialchars($v['code'], ENT_QUOTES, 'UTF-8'); ?></span>
													</div>
												<?php endif; ?>
											</div>
										</div>
										<div class="admin_user_card_actions">
											<a href="rooms.php?vid=<?php echo (int) $v['vid']; ?>" class="admin_btn_soft">
												<i class="material-icons" aria-hidden="true">room</i>
												<span>Locali</span>
											</a>
											<a href="school_complex.php?vid=<?php echo (int) $v['vid']; ?>&amp;back=libraries.php" class="admin_btn_ghost">
												<i class="material-icons" aria-hidden="true">edit</i>
												<span>Modifica</span>
											</a>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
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