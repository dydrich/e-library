<!DOCTYPE html>
<html class="mdc-typography" lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>E-Library — Richiesta di accesso</title>
    <link rel="stylesheet" href="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.css">
    <link rel="stylesheet" href="css/general.css">
    <link rel="stylesheet" href="css/site_themes/<?php echo getTheme('base') ?>/theme.css?v=1">
    <link rel="stylesheet" href="css/base/index.css?v=8">
    <link rel="stylesheet" media="screen and (min-width: 2200px)" href="css/layouts/index/larger.css">
    <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="css/layouts/index/wide.css">
    <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="css/layouts/index/normal.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script type="application/javascript" src="js/page.js"></script>
</head>
<body class="welcome_body">
<div id="page" class="hp">
    <?php include "header.php" ?>
    <section id="main" class="welcome_main">
        <div id="content" class="welcome_content">
            <div class="auth_wide_card">
                <div class="auth_header">
                    <span class="auth_step_pill">Passo 1 di 3 &middot; Selezione studente</span>
                    <div>
                        <div class="auth_icon_badge" aria-hidden="true">
                            <i class="material-icons">person_add</i>
                        </div>
                    </div>
                    <h1 class="auth_title">Richiedi l'accesso al sito</h1>
                    <p class="auth_subtitle">Seleziona il tuo nome dall'elenco per ricevere il codice di attivazione via email</p>
                </div>

                <?php if (count($students) > 0): ?>
                    <div class="auth_search_row">
                        <div class="auth_search_box">
                            <i class="material-icons auth_input_icon" aria-hidden="true">search</i>
                            <input type="search" id="student_search" class="auth_input" placeholder="Cerca per cognome, nome o classe..." autocomplete="off" aria-label="Cerca studente">
                        </div>
                        <span class="auth_search_count" id="student_count">
                            <?php
                            $totalStudents = count($students);
                            echo $totalStudents === 1 ? '1 studente disponibile' : $totalStudents . ' studenti disponibili';
                            ?>
                        </span>
                    </div>

                    <div class="student_pick_grid" id="student_grid">
                        <?php foreach ($students as $row):
                            $uid = (int) $row['uid'];
                            $lastname = trim((string) ($row['lastname'] ?? ''));
                            $firstname = trim((string) ($row['firstname'] ?? ''));
                            $fullName = trim($lastname . ' ' . $firstname);
                            $initials = strtoupper(
                                mb_substr($lastname, 0, 1, 'UTF-8') .
                                mb_substr($firstname, 0, 1, 'UTF-8')
                            );
                            if ($initials === '') {
                                $initials = '?';
                            }
                            $classLabel = '';
                            if (!empty($row['class_year']) || !empty($row['class_section'])) {
                                $classLabel = trim((string) ($row['class_year'] ?? '') . (string) ($row['class_section'] ?? ''));
                            }
                            $searchHaystack = mb_strtolower($fullName . ' ' . $firstname . ' ' . $lastname . ' ' . $classLabel, 'UTF-8');
                        ?>
                            <a href="confirm_request.php?sid=<?php echo $uid; ?>"
                               id="item<?php echo $uid; ?>"
                               class="student_pick_card"
                               data-search="<?php echo htmlspecialchars($searchHaystack, ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="student_pick_avatar" aria-hidden="true"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="student_pick_info">
                                    <span class="student_pick_name"><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php if ($classLabel !== ''): ?>
                                        <span class="student_pick_meta">Classe <?php echo htmlspecialchars($classLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php else: ?>
                                        <span class="student_pick_meta">Studente</span>
                                    <?php endif; ?>
                                </span>
                                <i class="material-icons student_pick_arrow" aria-hidden="true">chevron_right</i>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div id="student_search_empty" class="auth_empty_state" hidden>
                        <i class="material-icons" aria-hidden="true">search_off</i>
                        <p>Nessuno studente corrisponde alla ricerca.</p>
                    </div>
                <?php else: ?>
                    <div class="auth_empty_state">
                        <i class="material-icons" aria-hidden="true">check_circle_outline</i>
                        <p>Non ci sono studenti in attesa di attivazione al momento.</p>
                    </div>
                <?php endif; ?>

                <div class="auth_links auth_links--center">
                    <a href="index.php" class="auth_link auth_link--muted">
                        <i class="material-icons" aria-hidden="true">arrow_back</i>
                        <span>Torna al login</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php include "footer.php" ?>
</div>
<script src="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        var searchInput = document.getElementById('student_search');
        var cards = document.querySelectorAll('.student_pick_card');
        var countEl = document.getElementById('student_count');
        var emptyEl = document.getElementById('student_search_empty');
        var total = cards.length;

        if (searchInput && cards.length > 0) {
            searchInput.addEventListener('input', function () {
                var query = this.value.trim().toLowerCase();
                var visible = 0;

                for (var i = 0; i < cards.length; i++) {
                    var haystack = cards[i].getAttribute('data-search') || '';
                    var match = (query === '' || haystack.indexOf(query) !== -1);
                    cards[i].hidden = !match;
                    if (match) visible++;
                }

                if (countEl) {
                    if (query === '') {
                        countEl.textContent = total === 1 ? '1 studente disponibile' : (total + ' studenti disponibili');
                    } else {
                        countEl.textContent = visible + ' di ' + total + ' studenti';
                    }
                }

                if (emptyEl) {
                    emptyEl.hidden = visible > 0;
                }
            });
        }
    });
</script>
</body>
</html>