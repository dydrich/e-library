<?php
$currentTeacherPage = basename($_SERVER['PHP_SELF'] ?? '');
$teacherMenuItems = [
	['file' => 'index.php', 'href' => ROOT_SITE . '/teacher/index.php', 'icon' => 'home', 'label' => 'Home', 'match' => ['index.php']],
	['file' => 'books.php', 'href' => ROOT_SITE . '/teacher/books.php', 'icon' => 'local_library', 'label' => 'Catalogo libri', 'match' => ['books.php']],
	['file' => 'lists.php', 'href' => ROOT_SITE . '/teacher/lists.php', 'icon' => 'auto_stories', 'label' => 'Liste di lettura', 'match' => ['lists.php']],
	['file' => 'class_loans.php', 'href' => ROOT_SITE . '/teacher/class_loans.php', 'icon' => 'groups', 'label' => 'Prestiti classe', 'match' => ['class_loans.php']],
	['file' => 'book_requests.php', 'href' => ROOT_SITE . '/teacher/book_requests.php', 'icon' => 'bookmark_add', 'label' => 'Richieste acquisto', 'match' => ['book_requests.php']],
];
$menuTitle = 'Area Docente';
?>
<div class="menu admin_menu">
	<div class="admin_menu_title"><?php echo htmlspecialchars($menuTitle, ENT_QUOTES, 'UTF-8'); ?></div>
	<?php foreach ($teacherMenuItems as $item):
		$isActive = in_array($currentTeacherPage, $item['match'], true);
	?>
	<div class="menu_link<?php echo $isActive ? ' active' : ''; ?>">
		<a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>">
			<i class="material-icons" aria-hidden="true"><?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?></i>
			<span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
		</a>
	</div>
	<?php endforeach; ?>
</div>
