<!DOCTYPE html>
<html lang="it" class="mdc-typography">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Liste di lettura — Area Docente</title>
	<link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
	<link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
	<link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
	<link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
	<link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('teacher') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
	<link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
	<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
	<script type="application/javascript" src="../js/page.js"></script>
	<style>
		.tl_card {
			background: #fff;
			border: 1px solid #e6e8ec;
			border-radius: 12px;
			padding: 14px 16px;
			margin-bottom: 16px;
		}
		.tl_grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
			gap: 10px;
			align-items: end;
		}
		.tl_field label {
			display: block;
			font-size: 11px;
			font-weight: 600;
			color: #546e7a;
			margin-bottom: 3px;
		}
		.tl_field input[type="text"],
		.tl_field select {
			width: 100%;
			box-sizing: border-box;
			padding: 8px 10px;
			border: 1px solid #cfd8dc;
			border-radius: 8px;
			font-size: 13px;
			background: #fff;
		}
		.tl_check {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			font-size: 13px;
			color: #37474f;
			padding: 8px 0;
			cursor: pointer;
		}
		.sl_list_header {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
			margin-bottom: 10px;
		}
		.sl_list_header h2 {
			margin: 0;
			font-size: 18px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 6px;
			flex-wrap: wrap;
		}
		.tl_scope_badge {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			padding: 2px 9px;
			border-radius: 999px;
			font-size: 11px;
			font-weight: 600;
			background: #e0f7fa;
			color: #006064;
		}
		.tl_scope_badge--private {
			background: #eceff1;
			color: #546e7a;
		}
		.tl_target_picker {
			grid-column: 1 / -1;
			border: 1px solid #dce6ea;
			border-radius: 10px;
			padding: 10px 12px;
			background: #fafdfe;
		}
		.tl_target_picker_title {
			font-size: 11px;
			font-weight: 700;
			text-transform: uppercase;
			letter-spacing: 0.04em;
			color: #546e7a;
			margin-bottom: 8px;
		}
		.tl_target_group {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			gap: 6px;
			margin-bottom: 6px;
		}
		.tl_target_group:last-child {
			margin-bottom: 0;
		}
		.tl_target_group_label {
			font-size: 11px;
			font-weight: 600;
			color: #78909c;
			min-width: 68px;
		}
		.tl_target_chip {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			padding: 4px 10px;
			border-radius: 999px;
			border: 1px solid #cfd8dc;
			background: #fff;
			color: #37474f;
			font-size: 12px;
			cursor: pointer;
			user-select: none;
			transition: background 0.15s ease, border-color 0.15s ease;
		}
		.tl_target_chip:has(input:checked) {
			background: #e0f7fa;
			border-color: #00838f;
			color: #006064;
			font-weight: 600;
		}
		.tl_target_chip input {
			margin: 0;
			accent-color: #00838f;
		}
		.tl_collapsible_summary {
			cursor: pointer;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
			font-weight: 600;
			color: #006064;
			font-size: 14px;
			list-style: none;
		}
		.tl_collapsible_summary::-webkit-details-marker {
			display: none;
		}
		.tl_collapsible_summary_left {
			display: inline-flex;
			align-items: center;
			gap: 6px;
		}
		.tl_active_list_card {
			background: #fff;
			border: 1px solid #d7e6ea;
			border-top: 3px solid #00838f;
			border-radius: 12px;
			overflow: hidden;
			box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
			margin-bottom: 20px;
		}
		.tl_active_list_head {
			padding: 16px 18px 12px 18px;
			display: flex;
			flex-wrap: wrap;
			align-items: flex-start;
			justify-content: space-between;
			gap: 12px;
			border-bottom: 1px solid #eef2f5;
		}
		.tl_active_list_head h2 {
			margin: 0;
			font-size: 18px;
			color: #263238;
			display: flex;
			align-items: center;
			gap: 7px;
			flex-wrap: wrap;
		}
		.tl_active_list_desc {
			margin: 4px 0 0 0;
			font-size: 13px;
			color: #546e7a;
		}
		.tl_active_list_toolbar {
			padding: 9px 18px;
			background: #f7fbfc;
			border-bottom: 1px solid #e6eff2;
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
			align-items: center;
		}
		.tl_tool_btn {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			padding: 6px 11px;
			border: 1px solid #cfe3e8;
			border-radius: 8px;
			background: #fff;
			color: #006064;
			font-size: 12px;
			font-weight: 600;
			cursor: pointer;
			transition: background 0.15s ease, border-color 0.15s ease;
		}
		.tl_tool_btn:hover,
		.tl_tool_btn.is_open {
			background: #e0f7fa;
			border-color: #4dd0e1;
		}
		.tl_tool_drawer {
			display: none;
			padding: 14px 18px;
			background: #fafdfe;
			border-bottom: 1px solid #e6eff2;
		}
		.tl_tool_drawer.is_open {
			display: block;
		}
		.tl_active_list_body .lib_recent_card {
			border: none;
			border-radius: 0;
			box-shadow: none;
			margin: 0;
		}
		.tl_active_list_body .lib_recent_item {
			border-radius: 0;
			border-bottom: 1px solid #eef2f5;
		}
		.tl_active_list_body .lib_recent_item:last-child {
			border-bottom: none;
		}
		.tl_active_list_body .admin_empty_state {
			border: none;
			box-shadow: none;
			margin: 0;
			border-radius: 0;
			padding: 28px 18px;
		}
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
					<h1>Liste di lettura e percorsi</h1>
					<p>Crea bibliografie tematiche e condividile con una specifica classe oppure con tutta la scuola.</p>
				</div>
				<a href="books.php" class="admin_btn_primary">
					<i class="material-icons" aria-hidden="true">local_library</i>
					<span>Aggiungi dal catalogo</span>
				</a>
			</div>

			<details class="tl_card" style="padding: 12px 16px;">
				<summary class="tl_collapsible_summary">
					<span class="tl_collapsible_summary_left">
						<i class="material-icons" aria-hidden="true" style="font-size: 19px;">playlist_add</i>
						<span>Nuova lista o percorso tematico</span>
					</span>
					<i class="material-icons" aria-hidden="true" style="font-size: 18px; color: #78909c;">expand_more</i>
				</summary>
				<form id="create_teacher_list_form" class="tl_grid" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #eef2f5;">
					<div class="tl_field">
						<label for="new_list_name">Titolo lista *</label>
						<input type="text" id="new_list_name" maxlength="80" placeholder="es. Letture classi prime" required>
					</div>
					<div class="tl_field">
						<label for="new_list_desc">Descrizione (opzionale)</label>
						<input type="text" id="new_list_desc" maxlength="255" placeholder="Breve nota per gli studenti">
					</div>
					<div>
						<label class="tl_check">
							<input type="checkbox" id="new_list_shared" checked>
							<span>Condividi subito con gli studenti</span>
						</label>
					</div>
					<div class="tl_target_picker" data-picker="new">
						<div class="tl_target_picker_title">Destinatari (puoi scegliere più voci)</div>
						<div class="tl_target_group">
							<span class="tl_target_group_label">Generale</span>
							<label class="tl_target_chip">
								<input type="checkbox" class="js-target-all" checked>
								<span>Tutta la scuola</span>
							</label>
						</div>
						<?php if (!empty($yearsMap)): ?>
							<div class="tl_target_group">
								<span class="tl_target_group_label">Gradi</span>
								<?php foreach ($yearsMap as $yrNum => $yrLabel): ?>
									<label class="tl_target_chip">
										<input type="checkbox" class="js-target-year" value="<?php echo (int) $yrNum; ?>">
										<span><?php echo htmlspecialchars($yrLabel, ENT_QUOTES, 'UTF-8'); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<?php if (!empty($classes)): ?>
							<div class="tl_target_group">
								<span class="tl_target_group_label">Classi</span>
								<?php foreach ($classes as $cl): ?>
									<label class="tl_target_chip">
										<input type="checkbox" class="js-target-class" value="<?php echo (int) $cl['cid']; ?>">
										<span><?php echo htmlspecialchars($cl['code'], ENT_QUOTES, 'UTF-8'); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
					<div style="grid-column: 1 / -1; display: flex; justify-content: flex-end;">
						<button type="submit" class="admin_btn_primary" id="btn_create_list">
							<span>Crea lista</span>
						</button>
					</div>
				</form>
			</details>

			<div class="admin_filter_bar">
				<div class="admin_filter_pills" role="tablist" aria-label="Le tue liste">
					<?php foreach ($lists as $l):
						$lid = (int) $l['id'];
						$isDefault = !empty($l['is_default']);
						$isShared = !empty($l['is_shared']);
						$tSummary = trim((string) ($l['target_summary'] ?? ($l['target_class_code'] ?? '')));
					?>
						<a href="lists.php?list_id=<?php echo $lid; ?>" class="admin_filter_pill<?php echo $selectedListId === $lid ? ' is_active' : ''; ?>">
							<?php if ($isDefault): ?>
								<i class="material-icons" aria-hidden="true" style="font-size: 15px;">favorite</i>
							<?php elseif ($isShared): ?>
								<i class="material-icons" aria-hidden="true" style="font-size: 15px;">public</i>
							<?php endif; ?>
							<span><?php echo htmlspecialchars((string) $l['name'], ENT_QUOTES, 'UTF-8'); ?></span>
							<?php if (!$isDefault && $isShared && $tSummary !== ''): ?>
								<span style="font-size: 11px; opacity: 0.85;">(<?php echo htmlspecialchars($tSummary, ENT_QUOTES, 'UTF-8'); ?>)</span>
							<?php endif; ?>
							<span class="admin_pill_count"><?php echo (int) $l['item_count']; ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if ($selectedList):
				$isSelDefault = !empty($selectedList['is_default']);
				$isSelShared = !empty($selectedList['is_shared']);
				$selYears = array_map('intval', (array) ($selectedList['target_years'] ?? []));
				$selClassIds = array_map('intval', (array) ($selectedList['target_class_ids'] ?? []));
				$selSummary = trim((string) ($selectedList['target_summary'] ?? ($selectedList['target_class_code'] ?? '')));
				$selAllSchool = (empty($selYears) && empty($selClassIds));
				$selDesc = trim((string) ($selectedList['description'] ?? ''));
			?>
				<div class="tl_active_list_card">
					<div class="tl_active_list_head">
						<div>
							<h2>
								<i class="material-icons" aria-hidden="true" style="color: <?php echo $isSelDefault ? '#e53935' : '#00838f'; ?>;">
									<?php echo $isSelDefault ? 'favorite' : 'auto_stories'; ?>
								</i>
								<span><?php echo htmlspecialchars((string) $selectedList['name'], ENT_QUOTES, 'UTF-8'); ?></span>
								<?php if (!$isSelDefault): ?>
									<?php if ($isSelShared): ?>
										<span class="tl_scope_badge">
											<i class="material-icons" aria-hidden="true" style="font-size: 13px;">public</i>
											<span><?php echo $selSummary !== '' ? ('Condivisa · ' . htmlspecialchars($selSummary, ENT_QUOTES, 'UTF-8')) : 'Condivisa · Tutta la scuola'; ?></span>
										</span>
									<?php else: ?>
										<span class="tl_scope_badge tl_scope_badge--private">
											<i class="material-icons" aria-hidden="true" style="font-size: 13px;">lock</i>
											<span>Privata</span>
										</span>
									<?php endif; ?>
								<?php endif; ?>
							</h2>
							<?php if ($selDesc !== ''): ?>
								<p class="tl_active_list_desc"><?php echo htmlspecialchars($selDesc, ENT_QUOTES, 'UTF-8'); ?></p>
							<?php endif; ?>
						</div>
						<?php if (!$isSelDefault): ?>
							<button type="button" class="admin_btn_danger_ghost" style="padding: 5px 10px; font-size: 12px;" onclick="deleteCustomList(<?php echo $selectedListId; ?>, <?php echo htmlspecialchars(json_encode((string) $selectedList['name']), ENT_QUOTES, 'UTF-8'); ?>)">
								<i class="material-icons" aria-hidden="true" style="font-size: 15px;">delete_outline</i>
								<span>Elimina lista</span>
							</button>
						<?php endif; ?>
					</div>

					<div class="tl_active_list_toolbar">
						<?php if (!$isSelDefault): ?>
							<button type="button" class="tl_tool_btn" data-drawer="drawer_edit_list" onclick="toggleTeacherListDrawer(this)">
								<i class="material-icons" aria-hidden="true" style="font-size: 16px;">tune</i>
								<span>Impostazioni e condivisione</span>
							</button>
						<?php endif; ?>
						<button type="button" class="tl_tool_btn" data-drawer="drawer_add_ext" onclick="toggleTeacherListDrawer(this)">
							<i class="material-icons" aria-hidden="true" style="font-size: 16px;">post_add</i>
							<span>Aggiungi libro non in catalogo</span>
						</button>
					</div>

					<?php if (!$isSelDefault): ?>
						<div id="drawer_edit_list" class="tl_tool_drawer">
							<form id="edit_list_form" class="tl_grid">
								<input type="hidden" id="edit_list_id" value="<?php echo $selectedListId; ?>">
								<div class="tl_field">
									<label for="edit_list_name">Titolo *</label>
									<input type="text" id="edit_list_name" maxlength="80" required value="<?php echo htmlspecialchars((string) $selectedList['name'], ENT_QUOTES, 'UTF-8'); ?>">
								</div>
								<div class="tl_field">
									<label for="edit_list_desc">Descrizione</label>
									<input type="text" id="edit_list_desc" maxlength="255" value="<?php echo htmlspecialchars($selDesc, ENT_QUOTES, 'UTF-8'); ?>">
								</div>
								<div>
									<label class="tl_check">
										<input type="checkbox" id="edit_list_shared" <?php echo $isSelShared ? 'checked' : ''; ?>>
										<span>Condivisa con gli studenti</span>
									</label>
								</div>
								<div class="tl_target_picker" data-picker="edit">
									<div class="tl_target_picker_title">Destinatari (puoi scegliere più voci)</div>
									<div class="tl_target_group">
										<span class="tl_target_group_label">Generale</span>
										<label class="tl_target_chip">
											<input type="checkbox" class="js-target-all" <?php echo $selAllSchool ? 'checked' : ''; ?>>
											<span>Tutta la scuola</span>
										</label>
									</div>
									<?php if (!empty($yearsMap)): ?>
										<div class="tl_target_group">
											<span class="tl_target_group_label">Gradi</span>
											<?php foreach ($yearsMap as $yrNum => $yrLabel): ?>
												<label class="tl_target_chip">
													<input type="checkbox" class="js-target-year" value="<?php echo (int) $yrNum; ?>" <?php echo in_array((int) $yrNum, $selYears, true) ? 'checked' : ''; ?>>
													<span><?php echo htmlspecialchars($yrLabel, ENT_QUOTES, 'UTF-8'); ?></span>
												</label>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
									<?php if (!empty($classes)): ?>
										<div class="tl_target_group">
											<span class="tl_target_group_label">Classi</span>
											<?php foreach ($classes as $cl): ?>
												<label class="tl_target_chip">
													<input type="checkbox" class="js-target-class" value="<?php echo (int) $cl['cid']; ?>" <?php echo in_array((int) $cl['cid'], $selClassIds, true) ? 'checked' : ''; ?>>
													<span><?php echo htmlspecialchars($cl['code'], ENT_QUOTES, 'UTF-8'); ?></span>
												</label>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>
								<div style="grid-column: 1 / -1; display: flex; justify-content: flex-end;">
									<button type="submit" class="admin_btn_primary">
										<span>Salva impostazioni</span>
									</button>
								</div>
							</form>
						</div>
					<?php endif; ?>

					<div id="drawer_add_ext" class="tl_tool_drawer">
						<form id="add_external_book_form" class="tl_grid">
							<input type="hidden" id="ext_list_id" value="<?php echo $selectedListId; ?>">
							<div class="tl_field">
								<label for="ext_title">Titolo *</label>
								<input type="text" id="ext_title" maxlength="255" required placeholder="Titolo del libro">
							</div>
							<div class="tl_field">
								<label for="ext_author">Autore</label>
								<input type="text" id="ext_author" maxlength="255" placeholder="Facoltativo">
							</div>
							<div class="tl_field">
								<label for="ext_isbn">ISBN</label>
								<input type="text" id="ext_isbn" maxlength="32" placeholder="Facoltativo">
							</div>
							<div class="tl_field">
								<label for="ext_notes">Note</label>
								<input type="text" id="ext_notes" maxlength="255" placeholder="Es. lettura obbligatoria">
							</div>
							<div>
								<button type="submit" class="admin_btn_primary" style="width: 100%; justify-content: center;">
									<span>Aggiungi</span>
								</button>
							</div>
						</form>
					</div>

					<div class="tl_active_list_body">
						<?php if (empty($books)): ?>
							<div class="admin_empty_state">
								<i class="material-icons" aria-hidden="true">auto_stories</i>
								<h3>Questa lista è ancora vuota</h3>
								<p>Apri il catalogo e aggiungi volumi con il menu "+ Aggiungi a lista...", oppure usa il pulsante qui sopra per inserire un titolo non ancora presente in catalogo.</p>
								<a href="books.php" class="admin_btn_primary">
									<i class="material-icons" aria-hidden="true">search</i>
									<span>Vai al catalogo</span>
								</a>
							</div>
						<?php else: ?>
							<div class="lib_recent_card">
								<?php foreach ($books as $b):
									$itemId = (int) ($b['item_id'] ?? 0);
									$bid = (int) ($b['bid'] ?? 0);
									$isExternal = !empty($b['is_external']);
									$coverFile = basename((string) ($b['cover'] ?? 'blankbook_th.jpg'));
									$loanInfo = (!$isExternal && $bid > 0) ? ($availability[$bid] ?? null) : null;
									$isAvail = (!$isExternal && !$loanInfo);
									$extNotes = trim((string) ($b['ext_notes'] ?? ''));
									$isbnVal = trim((string) ($b['isbn'] ?? ''));
								?>
									<div class="lib_recent_item" style="cursor: default;">
										<img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="lib_recent_cover" loading="lazy">
										<div class="lib_recent_info">
											<span class="lib_recent_title"><?php echo htmlspecialchars((string) $b['title'], ENT_QUOTES, 'UTF-8'); ?></span>
											<span class="lib_recent_meta">
												<?php echo htmlspecialchars((string) ($b['author'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
												<?php if (!empty($b['inventory'])): ?>
													· Cod. <?php echo htmlspecialchars((string) $b['inventory'], ENT_QUOTES, 'UTF-8'); ?>
												<?php elseif ($isbnVal !== ''): ?>
													· ISBN <?php echo htmlspecialchars($isbnVal, ENT_QUOTES, 'UTF-8'); ?>
												<?php endif; ?>
												<?php if ($isExternal && $extNotes !== ''): ?>
													· <em><?php echo htmlspecialchars($extNotes, ENT_QUOTES, 'UTF-8'); ?></em>
												<?php endif; ?>
											</span>
										</div>
										<span class="lib_recent_right" style="display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap;">
											<?php if ($isExternal):
												$match = $isbnMatches[$itemId] ?? null;
											?>
												<?php if ($match): ?>
													<span class="loan_badge loan_badge--available">
														In catalogo<?php echo !empty($match['inventory']) ? (' (' . htmlspecialchars((string) $match['inventory'], ENT_QUOTES, 'UTF-8') . ')') : ''; ?>
													</span>
													<button
														type="button"
														class="admin_btn_primary"
														style="padding: 4px 10px; font-size: 12px;"
														data-list-id="<?php echo $selectedListId; ?>"
														data-item-id="<?php echo $itemId; ?>"
														data-bid="<?php echo (int) $match['bid']; ?>"
														data-title="<?php echo htmlspecialchars((string) $match['title'], ENT_QUOTES, 'UTF-8'); ?>"
														data-inv="<?php echo htmlspecialchars((string) $match['inventory'], ENT_QUOTES, 'UTF-8'); ?>"
														onclick="confirmLinkExternalBook(this)"
													>
														Collega al catalogo
													</button>
												<?php else: ?>
													<span class="loan_badge loan_badge--muted">Non in catalogo</span>
													<button
														type="button"
														class="admin_btn_ghost"
														style="padding: 4px 9px; font-size: 12px;"
														data-title="<?php echo htmlspecialchars((string) $b['title'], ENT_QUOTES, 'UTF-8'); ?>"
														data-author="<?php echo htmlspecialchars((string) ($b['author'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
														data-isbn="<?php echo htmlspecialchars($isbnVal, ENT_QUOTES, 'UTF-8'); ?>"
														data-notes="<?php echo htmlspecialchars($extNotes, ENT_QUOTES, 'UTF-8'); ?>"
														onclick="confirmRequestPurchase(this)"
													>
														Richiedi acquisto
													</button>
												<?php endif; ?>
											<?php elseif ($isAvail): ?>
												<span class="loan_badge loan_badge--available">Disponibile</span>
											<?php else: ?>
												<span class="loan_badge loan_badge--active"><?php echo ($loanInfo['status'] === 'active') ? 'In prestito' : 'Prenotato'; ?></span>
											<?php endif; ?>
											<button type="button" class="admin_btn_danger_ghost" style="padding: 4px 9px; font-size: 12px;" onclick="removeItemFromCurrentList(<?php echo $selectedListId; ?>, <?php echo $itemId; ?>, this)">
												Rimuovi
											</button>
										</span>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<div id="right_col" class="admin_dash_right">
			<?php include_once "menu.php" ?>
		</div>
		<div id="right_space"></div>
	</div>
	<?php include_once "../share/footer.php" ?>
</div>
<script type="application/javascript">
(function () {
	var pendingConfirmFn = null;
	var okBtn = document.getElementById('okbutton');
	var noBtn = document.getElementById('nobutton');

	function escapeHtml(str) {
		return String(str || '').replace(/[&<>"']/g, function (c) {
			return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
		});
	}

	function hideConfirm() {
		if (typeof fade === 'function') {
			fade('confirm', 'out', 100, 0);
			fade('overlay', 'out', 100, 0);
		}
	}

	function openConfirm(msg, onOk) {
		pendingConfirmFn = onOk;
		j_alert('confirm', msg);
	}

	if (okBtn) {
		okBtn.addEventListener('click', function () {
			if (typeof pendingConfirmFn === 'function') {
				var fn = pendingConfirmFn;
				pendingConfirmFn = null;
				hideConfirm();
				fn();
			}
		});
	}
	if (noBtn) {
		noBtn.addEventListener('click', function () {
			pendingConfirmFn = null;
			hideConfirm();
		});
	}

	function postJson(url, data, onDone) {
		var xhr = new XMLHttpRequest();
		xhr.open('POST', url, true);
		xhr.responseType = 'json';
		var fd = new FormData();
		Object.keys(data).forEach(function (k) {
			var val = data[k];
			if (Array.isArray(val)) {
				val.forEach(function (item) { fd.append(k + '[]', item); });
			} else {
				fd.append(k, val);
			}
		});
		xhr.onreadystatechange = function () {
			if (xhr.readyState !== 4) return;
			onDone(xhr.status, xhr.response || {});
		};
		xhr.send(fd);
	}

	function readPickerValues(formEl) {
		var picker = formEl ? formEl.querySelector('.tl_target_picker') : null;
		if (!picker) {
			return { allSchool: 1, years: [], classIds: [] };
		}
		var allCb = picker.querySelector('.js-target-all');
		var years = [];
		var classIds = [];
		picker.querySelectorAll('.js-target-year:checked').forEach(function (cb) { years.push(cb.value); });
		picker.querySelectorAll('.js-target-class:checked').forEach(function (cb) { classIds.push(cb.value); });
		var allSchool = (allCb && allCb.checked) || (years.length === 0 && classIds.length === 0);
		return {
			allSchool: allSchool ? '1' : '0',
			years: allSchool ? [] : years,
			classIds: allSchool ? [] : classIds
		};
	}

	document.querySelectorAll('.tl_target_picker').forEach(function (picker) {
		var allCb = picker.querySelector('.js-target-all');
		var specificCbs = picker.querySelectorAll('.js-target-year, .js-target-class');
		if (allCb) {
			allCb.addEventListener('change', function () {
				if (allCb.checked) {
					specificCbs.forEach(function (cb) { cb.checked = false; });
				} else {
					var anyChecked = false;
					specificCbs.forEach(function (cb) { if (cb.checked) anyChecked = true; });
					if (!anyChecked) allCb.checked = true;
				}
			});
		}
		specificCbs.forEach(function (cb) {
			cb.addEventListener('change', function () {
				if (cb.checked && allCb) {
					allCb.checked = false;
				} else if (allCb) {
					var anyChecked = false;
					specificCbs.forEach(function (other) { if (other.checked) anyChecked = true; });
					if (!anyChecked) allCb.checked = true;
				}
			});
		});
	});

	var createForm = document.getElementById('create_teacher_list_form');
	if (createForm) {
		createForm.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var name = (document.getElementById('new_list_name').value || '').trim();
			if (!name) return;
			var targets = readPickerValues(createForm);
			postJson('list_manager.php', {
				action: 'create_list',
				name: name,
				description: (document.getElementById('new_list_desc').value || '').trim(),
				target_all_school: targets.allSchool,
				target_years: targets.years,
				target_class_ids: targets.classIds,
				is_shared: document.getElementById('new_list_shared').checked ? '1' : '0'
			}, function (status, resp) {
				if (status === 200 && resp.status === 'ok') {
					window.location.href = 'lists.php' + (resp.list_id ? ('?list_id=' + resp.list_id) : '');
				} else {
					j_alert('error', resp.message || 'Errore durante la creazione della lista.');
				}
			});
		});
	}

	var editForm = document.getElementById('edit_list_form');
	if (editForm) {
		editForm.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var listId = document.getElementById('edit_list_id').value;
			var targets = readPickerValues(editForm);
			postJson('list_manager.php', {
				action: 'update_list',
				list_id: listId,
				name: (document.getElementById('edit_list_name').value || '').trim(),
				description: (document.getElementById('edit_list_desc').value || '').trim(),
				target_all_school: targets.allSchool,
				target_years: targets.years,
				target_class_ids: targets.classIds,
				is_shared: document.getElementById('edit_list_shared').checked ? '1' : '0'
			}, function (status, resp) {
				if (status === 200 && resp.status === 'ok') {
					j_alert('alert', resp.message || 'Lista aggiornata.');
					window.setTimeout(function () { window.location.reload(); }, 600);
				} else {
					j_alert('error', resp.message || 'Errore durante il salvataggio.');
				}
			});
		});
	}

	var extForm = document.getElementById('add_external_book_form');
	if (extForm) {
		extForm.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var listId = document.getElementById('ext_list_id').value;
			var title = (document.getElementById('ext_title').value || '').trim();
			if (!title) return;
			postJson('list_manager.php', {
				action: 'add_external_book',
				list_id: listId,
				title: title,
				author: (document.getElementById('ext_author').value || '').trim(),
				isbn: (document.getElementById('ext_isbn').value || '').trim(),
				notes: (document.getElementById('ext_notes').value || '').trim()
			}, function (status, resp) {
				if (status === 200 && resp.status === 'ok') {
					window.location.reload();
				} else {
					j_alert('error', resp.message || 'Impossibile aggiungere il libro esterno.');
				}
			});
		});
	}

	window.toggleTeacherListDrawer = function (btn) {
		var drawerId = btn.getAttribute('data-drawer');
		var target = drawerId ? document.getElementById(drawerId) : null;
		if (!target) return;
		var wasOpen = target.classList.contains('is_open');
		document.querySelectorAll('.tl_tool_drawer.is_open').forEach(function (d) { d.classList.remove('is_open'); });
		document.querySelectorAll('.tl_tool_btn.is_open').forEach(function (b) { b.classList.remove('is_open'); });
		if (!wasOpen) {
			target.classList.add('is_open');
			btn.classList.add('is_open');
		}
	};

	window.deleteCustomList = function (listId, name) {
		openConfirm('Eliminare definitivamente la lista <strong>' + escapeHtml(name) + '</strong>?', function () {
			postJson('list_manager.php', { action: 'delete_list', list_id: listId }, function (status, resp) {
				if (status === 200 && resp.status === 'ok') {
					window.location.href = 'lists.php';
				} else {
					j_alert('error', resp.message || 'Impossibile eliminare la lista.');
				}
			});
		});
	};

	window.removeItemFromCurrentList = function (listId, itemId, btn) {
		if (btn) btn.disabled = true;
		postJson('list_manager.php', { action: 'remove_item', list_id: listId, item_id: itemId }, function (status, resp) {
			if (status === 200 && resp.status === 'ok') {
				window.location.reload();
			} else {
				if (btn) btn.disabled = false;
				j_alert('error', resp.message || 'Impossibile rimuovere il libro.');
			}
		});
	};

	window.confirmLinkExternalBook = function (btn) {
		var listId = btn.getAttribute('data-list-id');
		var itemId = btn.getAttribute('data-item-id');
		var bid = btn.getAttribute('data-bid');
		var title = btn.getAttribute('data-title') || '';
		var inv = btn.getAttribute('data-inv') || '';
		openConfirm('Collegare questa voce a <strong>' + escapeHtml(title) + '</strong>' + (inv ? ' (' + escapeHtml(inv) + ')' : '') + '?', function () {
			btn.disabled = true;
			postJson('list_manager.php', {
				action: 'link_external_book',
				list_id: listId,
				item_id: itemId,
				bid: bid
			}, function (status, resp) {
				if (status === 200 && resp.status === 'ok') {
					j_alert('alert', resp.message || 'Voce collegata al catalogo.');
					window.setTimeout(function () { window.location.reload(); }, 700);
				} else {
					btn.disabled = false;
					j_alert('error', resp.message || 'Impossibile collegare la voce.');
				}
			});
		});
	};

	window.confirmRequestPurchase = function (btn) {
		var title = btn.getAttribute('data-title') || '';
		var author = btn.getAttribute('data-author') || '';
		var isbn = btn.getAttribute('data-isbn') || '';
		var notes = btn.getAttribute('data-notes') || '';
		openConfirm('Inviare una richiesta di acquisto per <strong>' + escapeHtml(title) + '</strong>?', function () {
			btn.disabled = true;
			postJson('book_request_manager.php', {
				action: 'create',
				title: title,
				author: author,
				isbn: isbn,
				notes: notes
			}, function (status, resp) {
				if (status === 200 && resp.status === 'ok') {
					j_alert('alert', resp.message || 'Richiesta inviata.');
					btn.textContent = 'Richiesta inviata';
				} else {
					btn.disabled = false;
					j_alert('error', resp.message || 'Impossibile inviare la richiesta.');
				}
			});
		});
	};
})();
</script>
</body>
</html>
