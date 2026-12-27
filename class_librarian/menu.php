<?php
$currentClPage = basename($_SERVER['PHP_SELF'] ?? '');
$clMenuItems = [
	['file' => 'index.php', 'href' => ROOT_SITE . '/class_librarian/index.php', 'icon' => 'home', 'label' => 'Home', 'match' => ['index.php']],
	['file' => 'catalog.php', 'href' => ROOT_SITE . '/class_librarian/catalog.php', 'icon' => 'search', 'label' => 'Cerca e prenota', 'match' => ['catalog.php']],
	['file' => 'reservations.php', 'href' => ROOT_SITE . '/class_librarian/reservations.php', 'icon' => 'bookmark_border', 'label' => 'Prenotazioni classe', 'match' => ['reservations.php']],
	['file' => 'book_requests.php', 'href' => ROOT_SITE . '/class_librarian/book_requests.php', 'icon' => 'bookmark_add', 'label' => 'Richieste acquisto', 'match' => ['book_requests.php']],
	['file' => 'students.php', 'href' => ROOT_SITE . '/class_librarian/students.php', 'icon' => 'groups', 'label' => 'Compagni di classe', 'match' => ['students.php']],
	['file' => 'report.php', 'href' => ROOT_SITE . '/class_librarian/report.php', 'icon' => 'assessment', 'label' => 'Report classe', 'match' => ['report.php']],
];
$menuTitle = 'Classe ' . ($managedClassCode ?? '');
?>
<div class="menu admin_menu">
	<div class="admin_menu_title"><?php echo htmlspecialchars(trim($menuTitle), ENT_QUOTES, 'UTF-8'); ?></div>
	<?php foreach ($clMenuItems as $item):
		$isActive = in_array($currentClPage, $item['match'], true);
	?>
	<div class="menu_link<?php echo $isActive ? ' active' : ''; ?>">
		<a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>">
			<i class="material-icons" aria-hidden="true"><?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?></i>
			<span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
		</a>
	</div>
	<?php endforeach; ?>
</div>
