<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>I miei badge — Area Studente</title>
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
		.sb_summary_bar {
			display: flex;
			flex-wrap: wrap;
			gap: 12px;
			margin-bottom: 18px;
		}
		.sb_summary_pill {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 10px;
			padding: 10px 14px;
			font-size: 13px;
			color: #37474f;
			display: inline-flex;
			align-items: center;
			gap: 8px;
		}
		.sb_grid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
			gap: 14px;
		}
		.sb_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 14px;
			padding: 16px;
			display: flex;
			flex-direction: column;
			gap: 10px;
			opacity: 0.62;
			transition: transform 0.15s ease, opacity 0.15s ease;
		}
		.sb_card.is_earned {
			opacity: 1;
			border-color: var(--badge-color, #26a69a);
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
		}
		.sb_card.is_special.is_earned {
			background: linear-gradient(180deg, #fffbeb 0%, #ffffff 100%);
			border-color: #d97706;
		}
		.sb_icon_wrap {
			width: 48px;
			height: 48px;
			border-radius: 12px;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			background: #eceff1;
			color: #78909c;
		}
		.sb_card.is_earned .sb_icon_wrap {
			background: var(--badge-color, #26a69a);
			color: #fff;
		}
		.sb_title {
			font-size: 15px;
			font-weight: 700;
			color: #263238;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
		}
		.sb_desc {
			font-size: 13px;
			color: #607d8b;
			margin: 0;
			line-height: 1.4;
		}
		.sb_progress_track {
			height: 7px;
			background: #eceff1;
			border-radius: 999px;
			overflow: hidden;
		}
		.sb_progress_fill {
			height: 100%;
			border-radius: 999px;
			background: var(--badge-color, #26a69a);
		}
		.sb_meta {
			font-size: 12px;
			color: #546e7a;
			font-weight: 600;
		}
		.sb_status_tag {
			font-size: 11px;
			padding: 2px 8px;
			border-radius: 999px;
			font-weight: 600;
			white-space: nowrap;
		}
		.sb_status_tag--earned { background: #e8f5e9; color: #2e7d32; }
		.sb_status_tag--locked { background: #eceff1; color: #607d8b; }
		.sb_status_tag--special { background: #fef3c7; color: #b45309; }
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
					<h1>I miei badge</h1>
					<p>Traguardi di lettura sbloccati automaticamente e riconoscimenti speciali assegnati dal bibliotecario.</p>
				</div>
				<a href="loans.php" class="admin_btn_ghost">
					<i class="material-icons" aria-hidden="true">menu_book</i>
					<span>I miei prestiti</span>
				</a>
			</div>

			<div class="sb_summary_bar">
				<div class="sb_summary_pill">
					<i class="material-icons" aria-hidden="true" style="color: #d97706;">emoji_events</i>
					<span><strong><?php echo (int) $badgeData['earned_count']; ?> / <?php echo (int) $badgeData['total_count']; ?></strong> badge ottenuti</span>
				</div>
				<div class="sb_summary_pill">
					<i class="material-icons" aria-hidden="true" style="color: #1e88e5;">menu_book</i>
					<span><strong><?php echo (int) $badgeData['metrics']['loans']; ?></strong> prestiti</span>
				</div>
				<div class="sb_summary_pill">
					<i class="material-icons" aria-hidden="true" style="color: #00897b;">explore</i>
					<span><strong><?php echo (int) $badgeData['metrics']['categories']; ?></strong> categorie</span>
				</div>
				<div class="sb_summary_pill">
					<i class="material-icons" aria-hidden="true" style="color: #ec407a;">rate_review</i>
					<span><strong><?php echo (int) $badgeData['metrics']['reviews']; ?></strong> recensioni pubblicate</span>
				</div>
			</div>

			<div class="sb_grid">
				<?php foreach ($badgeData['badges'] as $b):
					$earned = !empty($b['earned']);
					$isSpecial = ($b['type'] === 'special');
					$goal = max(1, (int) $b['goal']);
					$prog = (int) $b['progress'];
					$pct = (int) round(($prog / $goal) * 100);
					$extraNote = '';
					if ($isSpecial && $b['code'] === 'expert_reviewer' && $earned) {
						$extraNote = $expertAutoApprove
							? 'Recensioni fino a 3000 caratteri · pubblicazione immediata attiva.'
							: 'Recensioni fino a 3000 caratteri (soggette a moderazione).';
					}
				?>
				<div class="sb_card<?php echo $earned ? ' is_earned' : ''; ?><?php echo $isSpecial ? ' is_special' : ''; ?>" style="--badge-color: <?php echo htmlspecialchars((string) $b['color'], ENT_QUOTES, 'UTF-8'); ?>;">
					<div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
						<span class="sb_icon_wrap">
							<i class="material-icons" aria-hidden="true"><?php echo htmlspecialchars((string) $b['icon'], ENT_QUOTES, 'UTF-8'); ?></i>
						</span>
						<?php if ($earned && $isSpecial): ?>
							<span class="sb_status_tag sb_status_tag--special">Speciale</span>
						<?php elseif ($earned): ?>
							<span class="sb_status_tag sb_status_tag--earned">Ottenuto</span>
						<?php else: ?>
							<span class="sb_status_tag sb_status_tag--locked"><?php echo $isSpecial ? 'Su assegnazione' : 'In corso'; ?></span>
						<?php endif; ?>
					</div>
					<div class="sb_title"><?php echo htmlspecialchars((string) $b['name'], ENT_QUOTES, 'UTF-8'); ?></div>
					<p class="sb_desc"><?php echo htmlspecialchars((string) $b['description'], ENT_QUOTES, 'UTF-8'); ?></p>
					<?php if (!$isSpecial): ?>
						<div class="sb_progress_track">
							<div class="sb_progress_fill" style="width: <?php echo $pct; ?>%;"></div>
						</div>
						<div class="sb_meta"><?php echo $prog; ?> / <?php echo $goal; ?></div>
					<?php elseif ($earned && $extraNote !== ''): ?>
						<div class="sb_meta" style="color: #b45309;"><?php echo htmlspecialchars($extraNote, ENT_QUOTES, 'UTF-8'); ?></div>
					<?php endif; ?>
				</div>
				<?php endforeach; ?>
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
