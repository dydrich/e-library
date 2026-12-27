<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Compagni di classe <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?> — E-Library</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('class_librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=13" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js"></script>
</head>
<body class="admin_dash_body">
<div id="page" class="page admin_dash_page">
	<?php include_once "../share/header.php" ?>
	<div id="main" class="admin_dash_main">
		<div id="left_space"></div>
		<div id="left_col">
			<div class="admin_page_header">
				<div class="admin_page_header_text">
					<h1>Compagni di classe · <?php echo htmlspecialchars($managedClassCode, ENT_QUOTES, 'UTF-8'); ?></h1>
					<p>
						<?php
						$totalStudents = count($students);
						$maxLoans = (int) $loanConfig['max_loans_per_student'];
						echo $totalStudents === 1 ? '1 alunno' : $totalStudents . ' alunni';
						echo ' · ';
						echo $maxLoans > 0
							? ('Limite attuale: ' . $maxLoans . ($maxLoans === 1 ? ' libro' : ' libri') . ' per alunno')
							: 'Nessun limite libri per alunno';
						?>
					</p>
				</div>
				<a href="catalog.php" class="admin_btn_primary">
					<i class="material-icons" aria-hidden="true">search</i>
					<span>Cerca nel catalogo</span>
				</a>
			</div>

			<?php if (count($students) === 0): ?>
				<div class="admin_empty_state">
					<i class="material-icons" aria-hidden="true">groups</i>
					<h3>Nessun alunno in elenco</h3>
					<p>Non risultano compagni associati a questa classe al momento.</p>
				</div>
			<?php else: ?>
				<div class="admin_filter_bar">
					<div class="admin_search_box">
						<i class="material-icons" aria-hidden="true">search</i>
						<input type="search" id="student_search" placeholder="Cerca per nome o titolo libro..." aria-label="Cerca compagni">
					</div>
				</div>

				<div class="admin_users_grid" id="students_grid">
					<?php foreach ($students as $st):
						$uid = (int) $st['uid'];
						$fullName = trim((string) ($st['lastname'] ?? '') . ' ' . (string) ($st['firstname'] ?? ''));
						if ($fullName === '') {
							$fullName = (string) ($st['username'] ?? ('Studente #' . $uid));
						}
						$isMe = ($uid === (int) $user->getUid());
						$openCount = (int) $st['total_open'];
						$atLimit = ($maxLoans > 0 && $openCount >= $maxLoans);
						$openBooks = $st['open_books'] ?? [];
						$bookTitles = array_map(function ($b) { return (string) ($b['title'] ?? ''); }, $openBooks);
						$searchBlob = strtolower($fullName . ' ' . implode(' ', $bookTitles));

						if ($openCount > 0) {
							$roleColor = '#1565c0';
							$roleBg = '#e3f2fd';
							$roleIcon = 'menu_book';
						} else {
							$roleColor = '#1b5e20';
							$roleBg = '#e8f5e9';
							$roleIcon = 'school';
						}
					?>
						<div
							class="admin_user_card<?php echo $isMe ? ' is_current' : ''; ?>"
							data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
							style="--role-color: <?php echo $roleColor; ?>; --role-bg: <?php echo $roleBg; ?>;"
						>
							<div class="admin_user_card_top">
								<span class="admin_user_avatar" aria-hidden="true">
									<i class="material-icons"><?php echo $roleIcon; ?></i>
								</span>
								<div class="admin_user_meta">
									<div class="admin_user_name">
										<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>
										<?php if ($isMe): ?>
											<span class="admin_badge_active" style="margin-left: 6px;">Tu</span>
										<?php endif; ?>
									</div>
									<div class="admin_user_badges" style="margin-top: 6px;">
										<?php if ($openCount === 0): ?>
											<span class="loan_badge loan_badge--available">Libero</span>
										<?php else: ?>
											<?php if ((int) $st['reserved_count'] > 0): ?>
												<span class="loan_badge loan_badge--reserved"><?php echo (int) $st['reserved_count']; ?> prenotat<?php echo (int) $st['reserved_count'] === 1 ? 'o' : 'i'; ?></span>
											<?php endif; ?>
											<?php if ((int) $st['active_count'] > 0): ?>
												<span class="loan_badge loan_badge--active"><?php echo (int) $st['active_count']; ?> in prestito</span>
											<?php endif; ?>
										<?php endif; ?>
									</div>
									<?php if (count($openBooks) > 0): ?>
										<div style="margin-top: 8px; display: flex; flex-direction: column; gap: 4px;">
											<?php foreach ($openBooks as $ob):
												$obStatus = (string) ($ob['status'] ?? '');
												$dateLabel = ($obStatus === 'reserved')
													? ('ritiro entro ' . \elibrary\LoanManager::formatDate($ob['expires_at'] ?? null))
													: ('rientro ' . \elibrary\LoanManager::formatDate($ob['due_date'] ?? null));
											?>
												<div class="lib_book_detail_row" title="<?php echo htmlspecialchars((string) $ob['title'], ENT_QUOTES, 'UTF-8'); ?>">
													<i class="material-icons" aria-hidden="true"><?php echo $obStatus === 'reserved' ? 'bookmark_border' : 'menu_book'; ?></i>
													<span><?php echo htmlspecialchars((string) $ob['title'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8'); ?></span>
												</div>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>

							<div class="admin_user_card_actions">
								<?php if (!$atLimit): ?>
									<a href="catalog.php?only=available&amp;student=<?php echo $uid; ?>" class="admin_btn_soft">
										<i class="material-icons" aria-hidden="true">bookmark_add</i>
										<span>Prenota un libro</span>
									</a>
								<?php else: ?>
									<a href="reservations.php" class="admin_btn_ghost">
										<i class="material-icons" aria-hidden="true">visibility</i>
										<span>Limite raggiunto (<?php echo $openCount; ?>/<?php echo $maxLoans; ?>)</span>
									</a>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div id="students_search_empty" class="admin_empty_state" style="display: none;">
					<i class="material-icons" aria-hidden="true">search_off</i>
					<h3>Nessun compagno trovato</h3>
					<p>Nessuno studente corrisponde alla ricerca inserita.</p>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>
	<script>
		(function () {
			document.addEventListener('DOMContentLoaded', function () {
				var searchInput = document.getElementById('student_search');
				var grid = document.getElementById('students_grid');
				var emptySearch = document.getElementById('students_search_empty');
				if (searchInput && grid) {
					searchInput.addEventListener('input', function () {
						var q = this.value.trim().toLowerCase();
						var cards = grid.querySelectorAll('.admin_user_card');
						var visible = 0;
						for (var i = 0; i < cards.length; i++) {
							var hay = cards[i].getAttribute('data-search') || '';
							var match = (q === '' || hay.indexOf(q) !== -1);
							cards[i].style.display = match ? '' : 'none';
							if (match) visible++;
						}
						if (emptySearch) {
							emptySearch.style.display = (visible === 0) ? '' : 'none';
						}
					});
				}
			});
		})();
	</script>
</div>
</body>
</html>
