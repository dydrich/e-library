<?php
$currentStudentPage = basename($_SERVER['PHP_SELF'] ?? '');
$studentMenuItems = [
	['file' => 'index.php', 'href' => ROOT_SITE . '/student/index.php', 'icon' => 'home', 'label' => 'Home', 'match' => ['index.php']],
	['file' => 'books.php', 'href' => ROOT_SITE . '/student/books.php', 'icon' => 'local_library', 'label' => 'Catalogo libri', 'match' => ['books.php']],
	['file' => 'loans.php', 'href' => ROOT_SITE . '/student/loans.php', 'icon' => 'menu_book', 'label' => 'I miei prestiti', 'match' => ['loans.php']],
	['file' => 'lists.php', 'href' => ROOT_SITE . '/student/lists.php', 'icon' => 'favorite', 'label' => 'Preferiti e liste', 'match' => ['lists.php']],
	['file' => 'badges.php', 'href' => ROOT_SITE . '/student/badges.php', 'icon' => 'workspace_premium', 'label' => 'I miei badge', 'match' => ['badges.php']],
	['file' => 'book_requests.php', 'href' => ROOT_SITE . '/student/book_requests.php', 'icon' => 'bookmark_add', 'label' => 'Suggerisci un libro', 'match' => ['book_requests.php']],
];
$menuTitle = $studentClassCode !== '' ? ('Studente · ' . $studentClassCode) : 'Area Studente';
?>
<div class="menu admin_menu">
	<div class="admin_menu_title"><?php echo htmlspecialchars($menuTitle, ENT_QUOTES, 'UTF-8'); ?></div>
	<?php foreach ($studentMenuItems as $item):
		$isActive = in_array($currentStudentPage, $item['match'], true);
	?>
	<div class="menu_link<?php echo $isActive ? ' active' : ''; ?>">
		<a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>">
			<i class="material-icons" aria-hidden="true"><?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?></i>
			<span><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
		</a>
	</div>
	<?php endforeach; ?>
</div>
