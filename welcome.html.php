<!DOCTYPE html>
<html class="mdc-typography">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>E-Library</title>
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.css">
	<link rel="stylesheet" href="css/general.css">
	<link rel="stylesheet" href="css/site_themes/light_blue/index.css?v=2">
    <link rel="stylesheet" media="screen and (min-width: 2200px)" href="css/layouts/index/larger.css">
    <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="css/layouts/index/wide.css">
    <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="css/layouts/index/normal.css">
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<script type="application/javascript" src="js/page.js"></script>
</head>
<body style="display: flex; min-height: 100%; flex-direction: column">
<div id="page" class="hp" style="">
	<?php include "header.php" ?>
	<section id="main">
		<div id="content" style="order: 2">
			<div id="login" class="mdc-elevation--z2">
				<div id="login_form" style="width: 75%">
					<div style="width: 100%; height: 70px; display: flex; align-items: center; align-content: center; border-radius: 3px 3px 0 0; margin-top: 15px; margin-bottom: 25px; border-bottom: 1px solid #dddddd">
						<p class="material_label _bold" style="color: var(--mdc-theme-primary); width: 100%; text-align: center">Welcome back, <?php echo htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8') ?></p>
					</div>
					<div style="text-align: center; margin-top: 10px; margin-left: auto; margin-right: auto">
                        <?php
                        foreach ($roles as $role) {
                            ?>
                            <a href='<?php echo $links[$role -1] ?>' style='text-transform: uppercase; color: #<?php echo $colors[$role -1] ?>'>
                                <div class='nowcard'>
                                    <div class='icon_card' style='background-color: #<?php echo $colors[$role -1] ?>; border-radius: 50%'>
                                        <i class='material-icons' style='color: white; font-size: 28px; line-height: 1'><?php echo $icons[$role -1] ?></i>
                                    </div>
                                    <p class='text_card'>Accedi come <?php echo $labels[$role -1] ?></p>
								</div>
							</a>
                            <?php
                        }
                        ?>
                        <a href='do_logout.php' style='text-transform: uppercase; color: #607d8b'>
                            <div class='nowcard logout'>
                                <div class='icon_card' style='background-color: #607d8b; border-radius: 50%'>
                                    <i class='material-icons' style='color: #FFFFFF; font-size: 28px; line-height: 1'>exit_to_app</i>
                                </div>
                                <p class='text_card'>Logout</p>
                            </div>
                        </a>
					</div>
				</div>
			</div>
		</div>
	</section>
	<?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.js"></script>
<script type="application/javascript">
    (function() {

    })();
</script>
</body>
</html>