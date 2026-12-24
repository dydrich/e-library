<?php
$headerRoles = (isset($user) && $user instanceof User) ? (array) $user->getRoles() : [];
?>
<header id="header" style="background-image: url('../images/library3.png')">
	<div id="sc_firstrow" style="display: flex; align-items: flex-start;">
		<a href="<?php echo isset($_SESSION['__user__']) ? 'welcome.php' : 'index.php'; ?>" style="display: inline-flex; align-items: center; gap: 8px; color: #FFFFFF;">
			<i class="material-icons" style="font-size: 1.6em; line-height: 1;">local_library</i>
			<span id="header_software_info" style="font-weight: 500; letter-spacing: 0.01em;" data-software-name="<?php echo htmlspecialchars((string) ($_SESSION['__config__']['software_name'] ?? 'E-Library'), ENT_QUOTES, 'UTF-8'); ?>" data-software-version="<?php echo htmlspecialchars((string) ($_SESSION['__config__']['software_version'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(($_SESSION['__config__']['software_name'] ?? 'E-Library').' '.($_SESSION['__config__']['software_version'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
		</a>
		<span style="font-size: 0.9em; margin-left: 8px;" id="soft_desc"></span>
	</div>
	<div id="sc_secondrow" style="display: flex; justify-content: flex-end; align-items: flex-start; gap: 6px;">
	<?php if (isset($_SESSION['__user__'])) { ?>
		<div class="main_menu_item">
			<a href="welcome.php" title="Scelta area">
				<i class="material-icons">person</i>
			</a>
		</div>
		<?php if (in_array(User::$ADMIN, $headerRoles)) { ?>
		<div class="main_menu_item">
			<a href="admin/index.php" title="Area Amministrazione">
				<i class="material-icons">settings</i>
			</a>
		</div>
		<?php } ?>
		<?php if (in_array(User::$LIBRARIAN, $headerRoles)) { ?>
		<div class="main_menu_item">
			<a href="librarian/index.php" title="Area Biblioteca">
				<i class="material-icons">local_library</i>
			</a>
		</div>
		<?php } ?>
		<div class="main_menu_item">
			<a href="do_logout.php" title="Esci (Logout)">
				<i class="material-icons">exit_to_app</i>
			</a>
		</div>
	<?php
	}
	else {
	?>
		<div id="sr_label">Istituto comprensivo Nivola - Iglesias</div>
	<?php
	}
	?>
	</div>
	<?php include_once "nav.php" ?>
</header>
<?php echo csrf_script(); ?>