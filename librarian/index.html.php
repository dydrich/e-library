<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Area Biblioteca — Dashboard</title>
    <link rel="stylesheet" href="../css/general.css">
    <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
    <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
    <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
    <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
        <div id="left_col" class="admin_dash_left">
            <div class="admin_dash_welcome">
                <div class="admin_dash_welcome_text">
                    <h1>Ciao, <?php echo htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p>Panoramica del catalogo, prenotazioni di classe e accesso rapido agli strumenti della biblioteca.</p>
                </div>
                <div class="admin_header_actions">
                    <span class="admin_dash_year_pill">
                        <i class="material-icons" aria-hidden="true">calendar_today</i>
                        <span>Anno scolastico: <strong><?php echo htmlspecialchars($stats['current_year'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                    </span>
                    <a href="book.php?book_id=0" class="admin_btn_primary">
                        <i class="material-icons" aria-hidden="true">add</i>
                        <span>Nuovo libro</span>
                    </a>
                </div>
            </div>

            <div class="admin_dash_kpis">
                <a href="loans.php?status=reserved" class="admin_kpi_card" style="--kpi-color: #d97706; --kpi-bg: #fffbeb;">
                    <div class="admin_kpi_top">
                        <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">swap_horiz</i></span>
                        <span class="admin_kpi_label">Prestiti e prenotazioni</span>
                    </div>
                    <div class="admin_kpi_value"><?php echo $stats['reserved_loans'] + $stats['active_loans']; ?></div>
                    <div class="admin_kpi_meta">
                        <?php echo $stats['reserved_loans']; ?> prenotat<?php echo $stats['reserved_loans'] === 1 ? 'o' : 'i'; ?> · <?php echo $stats['active_loans']; ?> in corso<?php if ($stats['overdue_loans'] > 0): ?> · <strong style="color:#dc2626;"><?php echo $stats['overdue_loans']; ?> scad.</strong><?php endif; ?>
                    </div>
                </a>

                <a href="library.php" class="admin_kpi_card" style="--kpi-color: #1565c0; --kpi-bg: #e3f2fd;">
                    <div class="admin_kpi_top">
                        <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">menu_book</i></span>
                        <span class="admin_kpi_label">Libri in catalogo</span>
                    </div>
                    <div class="admin_kpi_value"><?php echo $stats['books']; ?></div>
                    <div class="admin_kpi_meta"><?php echo $stats['categories']; ?> <?php echo $stats['categories'] === 1 ? 'categoria' : 'categorie'; ?></div>
                </a>

                <a href="classes.php" class="admin_kpi_card" style="--kpi-color: #7b1fa2; --kpi-bg: #f3e5f5;">
                    <div class="admin_kpi_top">
                        <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">groups</i></span>
                        <span class="admin_kpi_label">Classi attive</span>
                    </div>
                    <div class="admin_kpi_value"><?php echo $stats['classes']; ?></div>
                    <div class="admin_kpi_meta">
                        <?php echo $stats['students']; ?> <?php echo $stats['students'] === 1 ? 'alunno attivo' : 'alunni attivi'; ?>
                    </div>
                </a>

                <a href="library.php" class="admin_kpi_card" style="--kpi-color: #00796b; --kpi-bg: #e0f2f1;">
                    <div class="admin_kpi_top">
                        <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">dashboard</i></span>
                        <span class="admin_kpi_label">Armadi</span>
                    </div>
                    <div class="admin_kpi_value"><?php echo $stats['bookcases']; ?></div>
                    <div class="admin_kpi_meta">
                        <?php echo $stats['venues']; ?> <?php echo $stats['venues'] === 1 ? 'sede' : 'sedi'; ?> · <?php echo $stats['rooms']; ?> <?php echo $stats['rooms'] === 1 ? 'locale' : 'locali'; ?>
                    </div>
                </a>
            </div>

            <div class="admin_dash_section_head">
                <h2>Accesso rapido</h2>
            </div>

            <div class="admin_dash_actions">
                <a href="loans.php" class="admin_action_card" style="--act-color: #d97706; --act-bg: #fffbeb;">
                    <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">swap_horiz</i></span>
                    <span class="admin_action_body">
                        <span class="admin_action_title">Prestiti e prenotazioni</span>
                        <span class="admin_action_desc">Conferma consegne prenotate, registra restituzioni e nuovi prestiti</span>
                    </span>
                    <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                </a>

                <a href="library.php" class="admin_action_card" style="--act-color: #1565c0; --act-bg: #e3f2fd;">
                    <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">local_library</i></span>
                    <span class="admin_action_body">
                        <span class="admin_action_title">Catalogo libri</span>
                        <span class="admin_action_desc">Consulta, cerca e modifica i volumi presenti in biblioteca</span>
                    </span>
                    <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                </a>

                <a href="book.php?book_id=0" class="admin_action_card" style="--act-color: #0277bd; --act-bg: #e1f5fe;">
                    <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">library_add</i></span>
                    <span class="admin_action_body">
                        <span class="admin_action_title">Inserisci nuovo libro</span>
                        <span class="admin_action_desc">Registra un nuovo volume con collocazione e copertina</span>
                    </span>
                    <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                </a>

                <a href="classes.php" class="admin_action_card" style="--act-color: #7b1fa2; --act-bg: #f3e5f5;">
                    <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">group</i></span>
                    <span class="admin_action_body">
                        <span class="admin_action_title">Classi e alunni</span>
                        <span class="admin_action_desc">Consulta le sezioni attive e imposta i referenti di classe</span>
                    </span>
                    <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                </a>
            </div>

            <?php if (count($recentBooks) > 0): ?>
                <div class="admin_dash_section_head" style="margin-top: 26px; display: flex; align-items: center; justify-content: space-between;">
                    <h2>Ultimi volumi inseriti</h2>
                    <a href="library.php" class="admin_btn_ghost">
                        <span>Vedi catalogo</span>
                    </a>
                </div>

                <div class="lib_recent_card">
                    <?php foreach ($recentBooks as $bk):
                        $bid = (int) $bk['bid'];
                        $title = (string) ($bk['title'] ?? 'Senza titolo');
                        $author = trim((string) ($bk['author'] ?? ''));
                        $publisher = trim((string) ($bk['publisher'] ?? ''));
                        $inventory = trim((string) ($bk['inventory'] ?? ''));
                        $coverFile = basename((string) ($bk['cover'] ?? 'blankbook_th.jpg'));
                        $metaParts = array_filter([$author, $publisher]);
                    ?>
                        <a href="book.php?book_id=<?php echo $bid; ?>" class="lib_recent_item">
                            <img src="<?php echo htmlspecialchars($covers_home . $coverFile, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="lib_recent_cover" loading="lazy">
                            <div class="lib_recent_info">
                                <span class="lib_recent_title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if (count($metaParts) > 0): ?>
                                    <span class="lib_recent_meta"><?php echo htmlspecialchars(implode(' · ', $metaParts), ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="lib_recent_right">
                                <?php if ($inventory !== ''): ?>
                                    <span class="admin_code_pill"><?php echo htmlspecialchars($inventory, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                            </span>
                        </a>
                    <?php endforeach; ?>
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
</body>
</html>