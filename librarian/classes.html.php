<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Classi — Area Biblioteca</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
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
                <div id="left_col">
                    <div class="admin_page_header">
                        <div class="admin_page_header_text">
                            <h1>Classi</h1>
                            <p>
                                <strong><?php echo $countActive; ?></strong> <?php echo $countActive === 1 ? 'classe attiva' : 'classi attive'; ?>
                                · Consulta gli alunni e imposta il responsabile di biblioteca per ciascuna sezione.
                            </p>
                        </div>
                    </div>

                    <div class="admin_filter_bar">
                        <div class="admin_filter_pills" role="tablist" aria-label="Filtra classi per stato">
                            <a href="classes.php" class="admin_filter_pill<?php echo $activeFilter === 'active' ? ' is_active' : ''; ?>">
                                <span>Attive</span>
                                <span class="admin_pill_count"><?php echo $countActive; ?></span>
                            </a>
                            <a href="classes.php?active=all" class="admin_filter_pill<?php echo $activeFilter === 'all' ? ' is_active' : ''; ?>">
                                <span>Tutte</span>
                                <span class="admin_pill_count"><?php echo $countAll; ?></span>
                            </a>
                            <?php if ($countInactive > 0): ?>
                                <a href="classes.php?active=0" class="admin_filter_pill<?php echo $activeFilter === 'inactive' ? ' is_active' : ''; ?>">
                                    <span>Non attive</span>
                                    <span class="admin_pill_count"><?php echo $countInactive; ?></span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="admin_search_box">
                            <i class="material-icons" aria-hidden="true">search</i>
                            <input type="search" id="class_search" placeholder="Cerca per classe o responsabile..." aria-label="Cerca classi">
                        </div>
                    </div>

                    <?php if (count($classes) === 0): ?>
                        <div class="admin_empty_state">
                            <i class="material-icons" aria-hidden="true">group_off</i>
                            <h3>Nessuna classe in questa vista</h3>
                            <p>Non ci sono classi corrispondenti al filtro selezionato.</p>
                        </div>
                    <?php else: ?>
                        <div class="admin_users_grid" id="classes_grid">
                            <?php foreach ($classes as $row):
                                $cid = (int) $row['cid'];
                                $isActive = ((int) ($row['active'] ?? 0) === 1);
                                $code = trim((string) ($row['year'] ?? '') . (string) ($row['section'] ?? ''));
                                $studentCount = (int) ($row['student_count'] ?? 0);
                                $startYearLabel = trim((string) ($row['start_year_label'] ?? ''));
                                $chargedName = trim((string) ($row['charged_last'] ?? '') . ' ' . (string) ($row['charged_first'] ?? ''));
                                $searchBlob = strtolower('classe ' . $code . ' ' . $startYearLabel . ' ' . $chargedName);
                            ?>
                            <div
                                class="admin_user_card<?php echo $isActive ? '' : ' is_inactive'; ?>"
                                id="item<?php echo $cid; ?>"
                                data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                                style="--cls-bg: #f3e5f5; --cls-color: #7b1fa2;"
                            >
                                <div class="admin_user_card_top">
                                    <span class="admin_class_emblem" aria-hidden="true">
                                        <?php echo htmlspecialchars($code !== '' ? $code : '?', ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <div class="admin_user_meta">
                                        <div class="admin_user_name">Classe <?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="admin_class_meta_row">
                                            <span class="admin_class_meta_item">
                                                <i class="material-icons" aria-hidden="true">people</i>
                                                <?php echo $studentCount === 1 ? '1 alunno' : $studentCount . ' alunni'; ?>
                                            </span>
                                            <?php if ($startYearLabel !== ''): ?>
                                                <span class="admin_class_meta_item">
                                                    <i class="material-icons" aria-hidden="true">calendar_today</i>
                                                    Avvio <?php echo htmlspecialchars($startYearLabel, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="admin_user_badges">
                                            <?php if ($chargedName !== ''): ?>
                                                <span class="admin_badge_active" title="Responsabile di classe">
                                                    <i class="material-icons" aria-hidden="true">how_to_reg</i>
                                                    <?php echo htmlspecialchars($chargedName, ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="admin_badge_muted">Nessun responsabile</span>
                                            <?php endif; ?>
                                            <?php if (!$isActive): ?>
                                                <span class="admin_badge_muted">Non attiva</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="admin_user_card_actions">
                                    <a href="class_students.php?cid=<?php echo $cid; ?>" class="admin_btn_soft">
                                        <i class="material-icons" aria-hidden="true">people</i>
                                        <span>Alunni e responsabile</span>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="classes_search_empty" class="admin_empty_state" style="display: none;">
                            <i class="material-icons" aria-hidden="true">search_off</i>
                            <h3>Nessuna classe trovata</h3>
                            <p>Nessuna classe corrisponde alla ricerca inserita.</p>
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
                document.addEventListener("DOMContentLoaded", function () {
                    var searchInput = document.getElementById('class_search');
                    var grid = document.getElementById('classes_grid');
                    var emptySearch = document.getElementById('classes_search_empty');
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
            </script>
        </div>
    </body>
</html>