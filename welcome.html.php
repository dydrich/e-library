<!DOCTYPE html>
<html class="mdc-typography" lang="<?php echo site_language(); ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?php echo te('welcome.page_title'); ?></title>
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<link rel="stylesheet" href="css/general.css">
	<link rel="stylesheet" href="css/site_themes/<?php echo getTheme('base') ?>/theme.css?v=1">
	<link rel="stylesheet" href="css/base/index.css?v=8">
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
					<h1 class="welcome_title"><?php echo te('welcome.title', ['name' => htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8')]); ?></h1>
					<p class="welcome_subtitle"><?php echo te('welcome.subtitle'); ?></p>
				</div>

				<div class="welcome_roles">
					<?php if (count($areaCards) > 0): ?>
						<?php foreach ($areaCards as $card): ?>
							<a href="<?php echo htmlspecialchars($card['link'], ENT_QUOTES, 'UTF-8') ?>" class="welcome_role_card" style="--role-color: #<?php echo $card['color'] ?>; --role-bg: #<?php echo $card['bg'] ?>;">
								<span class="welcome_role_icon" aria-hidden="true">
									<i class="material-icons"><?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?></i>
								</span>
								<span class="welcome_role_text">
									<span class="welcome_role_name"><?php echo te('welcome.access_as', ['role' => htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8')]); ?></span>
									<?php if ($card['desc'] !== ''): ?>
										<span class="welcome_role_desc"><?php echo htmlspecialchars($card['desc'], ENT_QUOTES, 'UTF-8') ?></span>
									<?php endif; ?>
								</span>
								<i class="material-icons welcome_role_arrow" aria-hidden="true">chevron_right</i>
							</a>
						<?php endforeach; ?>
					<?php else: ?>
						<div style="padding: 18px 20px; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 0.94rem; line-height: 1.55;">
							<strong style="display: block; color: #0f172a; margin-bottom: 4px;"><?php echo te('welcome.student_only_note'); ?></strong>
							<?php echo te('welcome.student_only_desc'); ?>
						</div>
					<?php endif; ?>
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
<script src="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.js"></script>
</body>
</html>