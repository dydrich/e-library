<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Area Amministrazione — Dashboard</title>
        <link rel="stylesheet" href="../css/general.css">
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('admin') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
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
                            <p>Panoramica del sistema e accesso rapido alle sezioni di amministrazione.</p>
                        </div>
                        <a href="years.php" class="admin_dash_year_pill" title="Gestisci anni scolastici">
                            <i class="material-icons" aria-hidden="true">calendar_today</i>
                            <span>Anno scolastico: <strong><?php echo htmlspecialchars($stats['current_year'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        </a>
                    </div>

                    <div class="admin_dash_kpis">
                        <a href="users.php?active=1" class="admin_kpi_card" style="--kpi-color: #1565c0; --kpi-bg: #e3f2fd;">
                            <div class="admin_kpi_top">
                                <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">people</i></span>
                                <span class="admin_kpi_label">Utenti attivi</span>
                            </div>
                            <div class="admin_kpi_value"><?php echo $stats['active_users']; ?></div>
                            <div class="admin_kpi_meta">
                                <?php echo $stats['inactive_users']; ?> <?php echo $stats['inactive_users'] === 1 ? 'utente inattivo' : 'utenti inattivi'; ?>
                            </div>
                        </a>

                        <a href="classes.php" class="admin_kpi_card" style="--kpi-color: #7b1fa2; --kpi-bg: #f3e5f5;">
                            <div class="admin_kpi_top">
                                <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">groups</i></span>
                                <span class="admin_kpi_label">Classi</span>
                            </div>
                            <div class="admin_kpi_value"><?php echo $stats['classes']; ?></div>
                            <div class="admin_kpi_meta">Sezioni e studenti</div>
                        </a>

                        <a href="libraries.php" class="admin_kpi_card" style="--kpi-color: #00796b; --kpi-bg: #e0f2f1;">
                            <div class="admin_kpi_top">
                                <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">local_library</i></span>
                                <span class="admin_kpi_label">Librerie</span>
                            </div>
                            <div class="admin_kpi_value"><?php echo $stats['bookcases']; ?></div>
                            <div class="admin_kpi_meta">
                                <?php echo $stats['venues']; ?> <?php echo $stats['venues'] === 1 ? 'sede' : 'sedi'; ?> · <?php echo $stats['rooms']; ?> <?php echo $stats['rooms'] === 1 ? 'locale' : 'locali'; ?>
                            </div>
                        </a>

                        <a href="libraries.php" class="admin_kpi_card" style="--kpi-color: #ef6c00; --kpi-bg: #fff3e0;">
                            <div class="admin_kpi_top">
                                <span class="admin_kpi_icon"><i class="material-icons" aria-hidden="true">menu_book</i></span>
                                <span class="admin_kpi_label">Libri</span>
                            </div>
                            <div class="admin_kpi_value"><?php echo $stats['books']; ?></div>
                            <div class="admin_kpi_meta">
                                <?php echo $stats['categories']; ?> <?php echo $stats['categories'] === 1 ? 'categoria' : 'categorie'; ?>
                            </div>
                        </a>
                    </div>

                    <div class="admin_dash_section_head">
                        <h2>Gestione rapida</h2>
                    </div>

                    <div class="admin_dash_actions">
                        <a href="users.php?active=1" class="admin_action_card" style="--act-color: #1565c0; --act-bg: #e3f2fd;">
                            <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">person</i></span>
                            <span class="admin_action_body">
                                <span class="admin_action_title">Utenti</span>
                                <span class="admin_action_desc">Account, ruoli, attivazioni e inserimento</span>
                            </span>
                            <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                        </a>

                        <a href="classes.php" class="admin_action_card" style="--act-color: #7b1fa2; --act-bg: #f3e5f5;">
                            <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">group</i></span>
                            <span class="admin_action_body">
                                <span class="admin_action_title">Classi</span>
                                <span class="admin_action_desc">Sezioni, anni di corso ed elenchi alunni</span>
                            </span>
                            <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                        </a>

                        <a href="years.php" class="admin_action_card" style="--act-color: #0277bd; --act-bg: #e1f5fe;">
                            <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">calendar_today</i></span>
                            <span class="admin_action_body">
                                <span class="admin_action_title">Anni scolastici</span>
                                <span class="admin_action_desc">Configura gli anni e imposta quello corrente</span>
                            </span>
                            <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                        </a>

                        <a href="libraries.php" class="admin_action_card" style="--act-color: #00796b; --act-bg: #e0f2f1;">
                            <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">local_library</i></span>
                            <span class="admin_action_body">
                                <span class="admin_action_title">Librerie e sedi</span>
                                <span class="admin_action_desc">Plessi scolastici, locali biblioteca e armadi</span>
                            </span>
                            <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                        </a>

                        <a href="utilities.php" class="admin_action_card" style="--act-color: #ef6c00; --act-bg: #fff3e0;">
                            <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">build</i></span>
                            <span class="admin_action_body">
                                <span class="admin_action_title">Utility</span>
                                <span class="admin_action_desc">Importazione studenti da file e strumenti</span>
                            </span>
                            <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                        </a>

                        <a href="settings.php" class="admin_action_card" style="--act-color: #455a64; --act-bg: #eceff1;">
                            <span class="admin_action_icon"><i class="material-icons" aria-hidden="true">settings</i></span>
                            <span class="admin_action_body">
                                <span class="admin_action_title">Impostazioni</span>
                                <span class="admin_action_desc">Variabili di sistema e configurazione sito</span>
                            </span>
                            <i class="material-icons admin_action_arrow" aria-hidden="true">chevron_right</i>
                        </a>
                    </div>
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