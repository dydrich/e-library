<?php
$roles = $user->getRoles();
$icon = "person";
if(count($roles) > 0) {
	$icon = "manage_accounts";
}
?>

<header id="header" class="mdc-elevation--z2">
	<div id="sc_firstrow" style="grid-area: head_sx; display: flex; flex-direction: row; align-items: center">
		<i class="material-icons" style="font-size: 1.6em; position: relative; bottom: 2px">school</i>
		<span id="header_software_info" style="position: relative; margin-left: 5px" data-software-name="<?php echo htmlspecialchars((string) ($_SESSION['__config__']['software_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-software-version="<?php echo htmlspecialchars((string) ($_SESSION['__config__']['software_version'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" data-school-name="<?php echo htmlspecialchars((string) ($_SESSION['__config__']['school_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(($_SESSION['__config__']['software_name'] ?? '').' '.($_SESSION['__config__']['software_version'] ?? '').' - '.($_SESSION['__config__']['school_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
	</div>

	<div id="head_drawer" style="grid-area: drawer; display: flex; flex-direction: row; align-items: center">
		<div id="head_label" style="width: 100%; text-align: center">
			<?php
			$currentArea = (string) ($_SESSION['area'] ?? '');
			if ($currentArea === 'class_librarian') {
				$areaLabel = "Biblioteca di classe";
			} else if ($currentArea === 'teacher') {
				$areaLabel = "Docente";
			} else if ($currentArea === 'student') {
				$areaLabel = "Studente";
			} else if ($currentArea === 'admin' || $user->getCurrentRole() == User::$ADMIN) {
				$areaLabel = "Amministrazione";
			} else {
				$areaLabel = "Biblioteca";
			}
			?>
			<p id="drawer_label" style="width: 100%">Area <?php echo $areaLabel; ?> :: <?php echo htmlspecialchars((string) ($drawer_label ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
		</div>
	</div>

	<div id="sc_secondrow" style="grid-area: head_user; display: flex; flex-direction: row; align-content: center; justify-content: center; align-items: center">
		<div id="profile" style="display: flex; flex-direction: row; align-content: center; justify-content: center; align-items: center">
			<i id="person" class="material-icons" style="width: 30px"><?php echo $icon ?></i>
			<span style="margin-right: 50px; margin-left: 5px"><?php echo $user->getInitials(1, 0) ?></span>
		</div>	
		<div style="margin-left: 20px; width: 50px; text-align: left; padding-top: 4px">
            <a href="#" onclick="document.location.href = '../do_logout.php'">
                <i id="off" class="material-icons" style="">cloud_off</i>
            </a>
		</div>
	</div>
</header>
<?php echo csrf_script(); ?>