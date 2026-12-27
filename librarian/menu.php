<?php
$currentLibPage = basename($_SERVER['PHP_SELF'] ?? '');
$libMenuItems = [
	['file' => 'index.php', 'href' => ROOT_SITE . '/librarian/index.php', 'icon' => 'home', 'label' => 'Home', 'match' => ['index.php']],
	['file' => 'loans.php', 'href' => ROOT_SITE . '/librarian/loans.php', 'icon' => 'swap_horiz', 'label' => 'Prestiti e prenotazioni', 'match' => ['loans.php']],
	['file' => 'library.php', 'href' => ROOT_SITE . '/librarian/library.php', 'icon' => 'local_library', 'label' => 'Catalogo libri', 'match' => ['library.php', 'book.php']],
	['file' => 'labels.php', 'href' => ROOT_SITE . '/librarian/labels.php', 'icon' => 'qr_code_2', 'label' => 'Etichette QR/Barcode', 'match' => ['labels.php']],
	['file' => 'categories.php', 'href' => ROOT_SITE . '/librarian/categories.php', 'icon' => 'category', 'label' => 'Categorie', 'match' => ['categories.php', 'category.php']],
	['file' => 'tags.php', 'href' => ROOT_SITE . '/librarian/tags.php', 'icon' => 'label', 'label' => 'Tag', 'match' => ['tags.php', 'tag.php']],
	['file' => 'book_requests.php', 'href' => ROOT_SITE . '/librarian/book_requests.php', 'icon' => 'bookmark_add', 'label' => 'Richieste acquisto', 'match' => ['book_requests.php']],
	['file' => 'reviews.php', 'href' => ROOT_SITE . '/librarian/reviews.php', 'icon' => 'rate_review', 'label' => 'Recensioni', 'match' => ['reviews.php']],
	['file' => 'badges.php', 'href' => ROOT_SITE . '/librarian/badges.php', 'icon' => 'workspace_premium', 'label' => 'Badge', 'match' => ['badges.php']],
	['file' => 'notifications.php', 'href' => ROOT_SITE . '/librarian/notifications.php', 'icon' => 'notifications', 'label' => 'Notifiche email', 'match' => ['notifications.php']],
	['file' => 'stats.php', 'href' => ROOT_SITE . '/librarian/stats.php', 'icon' => 'bar_chart', 'label' => 'Statistiche', 'match' => ['stats.php']],
	['file' => 'import_export.php', 'href' => ROOT_SITE . '/librarian/import_export.php', 'icon' => 'import_export', 'label' => 'Import / Export', 'match' => ['import_export.php']],
	['file' => 'classes.php', 'href' => ROOT_SITE . '/librarian/classes.php', 'icon' => 'group', 'label' => 'Classi', 'match' => ['classes.php', 'class_students.php']],
];
?>
<div class="menu admin_menu">
	<div class="admin_menu_title">Menu Biblioteca</div>
	<?php foreach ($libMenuItems as $item):
		$isActive = in_array($currentLibPage, $item['match'], true);
	?>
	<div class="menu_link<?php echo $isActive ? ' active' : ''; ?>">
		<a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>">
			<i class="material-icons" aria-hidden="true"><?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?></i>
			<span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
		</a>
	</div>
	<?php endforeach; ?>
</div>