<!DOCTYPE html>
<html lang="it" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Tag libri — Area Biblioteca</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
        <link rel="stylesheet" href="../css/base/reg.css?v=13" type="text/css" media="screen,projection" />
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link rel="stylesheet" href="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.css">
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
                            <h1>Tag libri</h1>
                            <p>Etichette tematiche e parole chiave per i volumi del catalogo.</p>
                        </div>
                        <a href="library.php" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna al catalogo</span>
                        </a>
                    </div>

                    <div class="admin_empty_state">
                        <i class="material-icons" aria-hidden="true">label_outline</i>
                        <h3>Gestione tag non ancora attiva</h3>
                        <p>Questa funzionalità è in preparazione. Nel frattempo puoi organizzare e filtrare i volumi tramite le categorie.</p>
                        <div class="admin_header_actions" style="justify-content: center;">
                            <a href="categories.php" class="admin_btn_primary">
                                <i class="material-icons" aria-hidden="true">category</i>
                                <span>Vai alle Categorie</span>
                            </a>
                            <a href="library.php" class="admin_btn_ghost">
                                <i class="material-icons" aria-hidden="true">local_library</i>
                                <span>Apri Catalogo</span>
                            </a>
                        </div>
                    </div>
                </div>
                <div id="right_col">
                    <?php include_once "menu_books.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
        </div>
    </body>
</html>