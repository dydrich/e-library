<?php
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? '');
$adminMenuItems = [
	['file' => 'index.php', 'href' => ROOT_SITE . '/admin/index.php', 'icon' => 'home', 'label' => 'Home', 'match' => ['index.php']],
	['file' => 'users.php', 'href' => ROOT_SITE . '/admin/users.php?active=1', 'icon' => 'person', 'label' => 'Utenti', 'match' => ['users.php', 'user.php']],
	['file' => 'classes.php', 'href' => ROOT_SITE . '/admin/classes.php', 'icon' => 'group', 'label' => 'Classi', 'match' => ['classes.php', 'class.php', 'class_students.php']],
	['file' => 'years.php', 'href' => ROOT_SITE . '/admin/years.php', 'icon' => 'calendar_today', 'label' => 'Anni scolastici', 'match' => ['years.php', 'year.php']],
	['file' => 'year_rollover.php', 'href' => ROOT_SITE . '/admin/year_rollover.php', 'icon' => 'fast_forward', 'label' => 'Passaggio anno', 'match' => ['year_rollover.php']],
	['file' => 'libraries.php', 'href' => ROOT_SITE . '/admin/libraries.php', 'icon' => 'local_library', 'label' => 'Librerie', 'match' => ['libraries.php', 'school_complexes.php', 'school_complex.php', 'rooms.php', 'room.php', 'bookcases.php', 'bookcase.php']],
	['file' => 'utilities.php', 'href' => ROOT_SITE . '/admin/utilities.php', 'icon' => 'build', 'label' => 'Utility', 'match' => ['utilities.php', 'insert_users.php', 'backup.php']],
	['file' => 'settings.php', 'href' => ROOT_SITE . '/admin/settings.php', 'icon' => 'settings', 'label' => 'Impostazioni', 'match' => ['settings.php', 'setting.php']],
	['file' => 'api_clients.php', 'href' => ROOT_SITE . '/admin/api_clients.php', 'icon' => 'vpn_key', 'label' => 'API esterne', 'match' => ['api_clients.php', 'api_logs.php']],
	['file' => 'login_logs.php', 'href' => ROOT_SITE . '/admin/login_logs.php', 'icon' => 'security', 'label' => 'Log accessi', 'match' => ['login_logs.php']],
];
?>
<div class="menu admin_menu">
	<div class="admin_menu_title">Menu Amministrazione</div>
	<?php foreach ($adminMenuItems as $item):
		$isActive = in_array($currentAdminPage, $item['match'], true);
	?>
	<div class="menu_link<?php echo $isActive ? ' active' : ''; ?>">
		<a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>">
			<i class="material-icons" aria-hidden="true"><?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?></i>
			<span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
		</a>
	</div>
	<?php endforeach; ?>
</div>