<!DOCTYPE html>
<html class="mdc-typography" lang="it">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>E-Library — Benvenuto</title>
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.css">
	<link rel="stylesheet" href="css/general.css">
	<link rel="stylesheet" href="css/site_themes/light_blue/index.css?v=7">
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="css/layouts/index/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="css/layouts/index/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="css/layouts/index/normal.css">
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<script type="application/javascript" src="js/page.js"></script>
</head>
<body class="welcome_body">
<div id="page" class="hp">
	<?php include "header.php" ?>
	<section id="main" class="welcome_main">
		<div id="content" class="welcome_content">
			<div id="login" class="welcome_card">
				<div class="welcome_header">
					<h1 class="welcome_title">Bentornato, <?php echo htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8') ?></h1>
					<p class="welcome_subtitle">Seleziona l'area a cui vuoi accedere</p>
				</div>

				<div class="welcome_roles">
					<?php
					foreach ($roles as $role) {
						$idx = (int) $role - 1;
						$link = $links[$idx] ?? '#';
						$color = $colors[$idx] ?? '0288d1';
						$bgColor = $bgColors[$idx] ?? 'e1f5fe';
						$label = $labels[$idx] ?? 'Utente';
						$desc = $descriptions[$idx] ?? '';
						$icon = $icons[$idx] ?? 'person';
						?>
						<a href="<?php echo htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" class="welcome_role_card" style="--role-color: #<?php echo $color ?>; --role-bg: #<?php echo $bgColor ?>;">
							<span class="welcome_role_icon" aria-hidden="true">
								<i class="material-icons"><?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?></i>
							</span>
							<span class="welcome_role_text">
								<span class="welcome_role_name">Accedi come <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
								<?php if ($desc !== ''): ?>
									<span class="welcome_role_desc"><?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') ?></span>
								<?php endif; ?>
							</span>
							<i class="material-icons welcome_role_arrow" aria-hidden="true">chevron_right</i>
						</a>
						<?php
					}
					?>
				</div>

				<div class="welcome_footer_actions">
					<a href="do_logout.php" class="welcome_logout_btn">
						<i class="material-icons" aria-hidden="true">exit_to_app</i>
						<span>Esci dall'account</span>
					</a>
				</div>
			</div>
		</div>
	</section>
	<?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.js"></script>
</body>
</html>