<!DOCTYPE html>
<html lang="<?php echo site_language(); ?>" class="mdc-typography">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?> — Catalogo</title>
        <link rel="stylesheet" href="../css/general.css" type="text/css" media="screen,projection" />
        <link rel="stylesheet" media="screen and (min-width: 2200px)" href="../css/layouts/larger.css">
        <link rel="stylesheet" media="screen and (max-width: 2199px) and (min-width: 1600px)" href="../css/layouts/wide.css">
        <link rel="stylesheet" media="screen and (max-width: 1599px) and (min-width: 1024px)" href="../css/layouts/normal.css">
        <link rel="stylesheet" href="../css/site_themes/<?php echo getTheme('librarian') ?>/theme.css?v=1" type="text/css" media="screen,projection" />
        <link rel="stylesheet" href="../css/base/reg.css?v=14" type="text/css" media="screen,projection" />
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link rel="stylesheet" href="https://unpkg.com/material-components-web@14.0.0/dist/material-components-web.min.css">
        <script type="application/javascript" src="../js/page.js?v=2"></script>
    </head>
    <body class="admin_dash_body">
        <div id="page" class="page admin_dash_page">
            <?php include_once "../share/header.php" ?>
            <div id="main" class="admin_dash_main">
                <div id="left_space"></div>
                <div id="left_col">
                    <div class="admin_page_header">
                        <div class="admin_page_header_text">
                            <div class="admin_breadcrumb">
                                <a href="library.php">Catalogo libri</a>
                                <i class="material-icons" aria-hidden="true">chevron_right</i>
                                <span><?php echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <h1>
                                <?php
                                if ($current_doc && trim((string) $book->getTitle()) !== '') {
                                    echo htmlspecialchars((string) $book->getTitle(), ENT_QUOTES, 'UTF-8');
                                } else {
                                    echo htmlspecialchars($drawer_label, ENT_QUOTES, 'UTF-8');
                                }
                                ?>
                            </h1>
                            <p>
                                <?php echo $current_doc ? "Aggiorna la collocazione, i dati bibliografici o la copertina del volume." : "Compila i dati di archiviazione e le informazioni del nuovo libro."; ?>
                            </p>
                        </div>
                        <a href="library.php" class="admin_btn_ghost">
                            <i class="material-icons" aria-hidden="true">arrow_back</i>
                            <span>Torna al catalogo</span>
                        </a>
                    </div>

                    <div class="admin_form_card">
                        <?php if (!empty($sourceRequest)): ?>
                            <div style="margin-bottom: 18px; padding: 12px 14px; border-radius: 10px; background: #ede7f6; border-left: 4px solid var(--main-600, #5e35b1); color: #311b92; font-size: 13.5px;">
                                <div style="font-weight: 600; margin-bottom: 2px;">
                                    Conversione dalla richiesta di acquisto #<?php echo (int) $sourceRequest['id']; ?>
                                </div>
                                <div>
                                    Titolo e autore sono stati precompilati. Al salvataggio del libro, la richiesta verrà contrassegnata automaticamente come <strong>Acquisita</strong>.
                                    <?php if (!empty($sourceRequest['isbn'])): ?>
                                        · ISBN: <strong><?php echo htmlspecialchars((string) $sourceRequest['isbn'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <?php endif; ?>
                                    <?php if (!empty($sourceRequest['requester_name'])): ?>
                                        · Richiedente: <?php echo htmlspecialchars((string) $sourceRequest['requester_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <form method="post" id="bookform" class="admin_form">
                            <?php if (!empty($sourceRequest)): ?>
                                <input type="hidden" name="request_id" id="request_id" value="<?php echo (int) $sourceRequest['id']; ?>" />
                            <?php endif; ?>
                            <h2 class="admin_form_section_title">
                                <i class="material-icons" aria-hidden="true">inventory_2</i>
                                <span>Dati di archiviazione</span>
                            </h2>

                            <div class="admin_form_row_2col">
                                <div class="admin_field">
                                    <label for="room">Locale *</label>
                                    <select name="room" id="room" required>
                                        <option value="0">Seleziona un locale...</option>
                                        <?php foreach ($rooms as $row):
                                            $rid = (int) $row['rid'];
                                            $isSelected = ($current_doc && (int) $location['room'] === $rid)
                                                || (!$current_doc && $preselectRid > 0 && $preselectRid === $rid);
                                        ?>
                                            <option value="<?php echo $rid; ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
                                                <?php echo htmlspecialchars($row['name'] . ' (' . $row['venue'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="admin_field">
                                    <label for="bookcase">Libreria / Armadio *</label>
                                    <select name="bookcase" id="bookcase" required>
                                        <option value="0">Seleziona un armadio...</option>
                                        <?php foreach ($bookcases as $row):
                                            $bcId = (int) $row['bid'];
                                            $isSelected = ($current_doc && (int) $location['bookcase'] === $bcId);
                                        ?>
                                            <option value="<?php echo $bcId; ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
                                                <?php echo htmlspecialchars($row['description'] . ' (' . $row['shelves'] . ' scaffali)', ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="admin_form_row_3col">
                                <div class="admin_field">
                                    <label for="shelf">Scaffale *</label>
                                    <input
                                        type="number"
                                        min="1"
                                        max="99"
                                        required
                                        id="shelf"
                                        name="shelf"
                                        placeholder="es. 1"
                                        value="<?php echo ($current_doc && $location['shelf'] !== '') ? htmlspecialchars((string) $location['shelf'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    />
                                </div>

                                <div class="admin_field">
                                    <label for="category">Categoria *</label>
                                    <select name="category" id="category" required>
                                        <option value="0">Seleziona una categoria...</option>
                                        <?php foreach ($categories as $cat):
                                            $cid = (int) $cat['cid'];
                                            $isSelected = ($current_doc && (int) $book->getCategory() === $cid);
                                        ?>
                                            <option value="<?php echo $cid; ?>"<?php echo $isSelected ? ' selected' : ''; ?>>
                                                <?php echo htmlspecialchars((string) $cat['category'], ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="admin_field">
                                    <label for="code">Codice inventario</label>
                                    <input
                                        type="text"
                                        readonly
                                        id="code"
                                        name="code"
                                        placeholder="Generato automaticamente (es. LIB-00001)"
                                        value="<?php echo $current_doc ? htmlspecialchars((string) $book->getCode(), ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    />
                                    <span class="admin_field_hint">
                                        <?php if ($current_doc && $shelfmark !== ''): ?>
                                            Collocazione attuale: <strong><?php echo htmlspecialchars($shelfmark, ENT_QUOTES, 'UTF-8'); ?></strong>.
                                        <?php elseif ($current_doc): ?>
                                            Codice inventario fisso e non modificabile.
                                        <?php else: ?>
                                            Assegnato automaticamente al salvataggio nel formato <strong>LIB-NNNNN</strong>.
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <h2 class="admin_form_section_title" style="margin-top: 12px;">
                                <i class="material-icons" aria-hidden="true">menu_book</i>
                                <span>Dati del libro</span>
                            </h2>

                            <div class="admin_field">
                                <label for="isbn">ISBN (con ricerca automatica)</label>
                                <div class="lib_tag_quick_add" style="margin-top: 0;">
                                    <input
                                        type="text"
                                        id="isbn"
                                        name="isbn"
                                        maxlength="32"
                                        placeholder="es. 9788804668237"
                                        value="<?php echo $current_doc ? htmlspecialchars((string) ($book->getIsbn() ?? ''), ENT_QUOTES, 'UTF-8') : (!empty($sourceRequest['isbn']) ? htmlspecialchars((string) $sourceRequest['isbn'], ENT_QUOTES, 'UTF-8') : ''); ?>"
                                    />
                                    <button type="button" id="isbn_lookup_btn" class="admin_btn_soft">
                                        <i class="material-icons" aria-hidden="true">search</i>
                                        <span>Cerca da ISBN</span>
                                    </button>
                                </div>
                                <span id="isbn_lookup_hint" class="admin_field_hint">Inserisci un ISBN-10 o ISBN-13 e premi <strong>Cerca da ISBN</strong> per precompilare automaticamente i metadati da Open Library.</span>
                            </div>

                            <div class="admin_form_row_2col">
                                <div class="admin_field">
                                    <label for="title">Titolo *</label>
                                    <input
                                        type="text"
                                        required
                                        id="title"
                                        name="title"
                                        placeholder="Titolo del volume"
                                        value="<?php echo $current_doc ? htmlspecialchars((string) $book->getTitle(), ENT_QUOTES, 'UTF-8') : (!empty($sourceRequest['title']) ? htmlspecialchars((string) $sourceRequest['title'], ENT_QUOTES, 'UTF-8') : ''); ?>"
                                    />
                                </div>

                                <div class="admin_field">
                                    <label for="author">Autore *</label>
                                    <input
                                        type="text"
                                        required
                                        id="author"
                                        name="author"
                                        placeholder="Nome e cognome autore"
                                        value="<?php echo $current_doc ? htmlspecialchars((string) $book->getAuthor(), ENT_QUOTES, 'UTF-8') : (!empty($sourceRequest['author']) ? htmlspecialchars((string) $sourceRequest['author'], ENT_QUOTES, 'UTF-8') : ''); ?>"
                                    />
                                </div>
                            </div>

                            <div class="admin_form_row_2col">
                                <div class="admin_field">
                                    <label for="publisher">Casa editrice</label>
                                    <input
                                        type="text"
                                        id="publisher"
                                        name="publisher"
                                        placeholder="es. Einaudi"
                                        value="<?php echo $current_doc ? htmlspecialchars((string) $book->getPublisher(), ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    />
                                </div>

                                <div class="admin_field">
                                    <label for="pages">Pagine</label>
                                    <input
                                        type="number"
                                        min="0"
                                        id="pages"
                                        name="pages"
                                        placeholder="es. 240"
                                        value="<?php echo ($current_doc && $book->getPages() !== null) ? htmlspecialchars((string) $book->getPages(), ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    />
                                </div>
                            </div>

                            <div class="admin_form_row_3col">
                                <div class="admin_field">
                                    <label for="publication_year">Anno di edizione</label>
                                    <input
                                        type="number"
                                        min="1000"
                                        max="2100"
                                        id="publication_year"
                                        name="publication_year"
                                        placeholder="es. 2016"
                                        value="<?php echo ($current_doc && $book->getPublicationYear() !== null) ? (int) $book->getPublicationYear() : ''; ?>"
                                    />
                                </div>

                                <div class="admin_field">
                                    <label for="language">Lingua</label>
                                    <input
                                        type="text"
                                        maxlength="32"
                                        id="language"
                                        name="language"
                                        placeholder="es. Italiano"
                                        value="<?php echo $current_doc ? htmlspecialchars((string) ($book->getLanguage() ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?>"
                                    />
                                </div>

                                <div class="admin_field">
                                    <label for="book_condition">Stato di conservazione</label>
                                    <select id="book_condition" name="book_condition">
                                        <?php
                                        $currentCond = $current_doc ? $book->getCondition() : 'good';
                                        foreach (($bookConditions ?? \elibrary\Book::getConditions()) as $condKey => $condLabel):
                                        ?>
                                            <option value="<?php echo htmlspecialchars($condKey, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $currentCond === $condKey ? ' selected' : ''; ?>>
                                                <?php echo htmlspecialchars($condLabel, ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="admin_field">
                                <label for="synopsis">Sinossi / descrizione</label>
                                <textarea
                                    id="synopsis"
                                    name="synopsis"
                                    rows="3"
                                    placeholder="Breve trama o note bibliografiche del volume..."
                                ><?php echo $current_doc ? htmlspecialchars((string) ($book->getSynopsis() ?? ''), ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                            </div>

                            <div class="admin_field">
                                <label>Tag tematici</label>
                                <div id="book_tags_picker" class="lib_tag_picker">
                                    <?php if (count($allTags) === 0): ?>
                                        <span id="book_tags_empty_hint" class="admin_field_hint">Nessun tag ancora disponibile. Creane uno qui sotto.</span>
                                    <?php endif; ?>
                                    <?php foreach ($allTags as $tagItem):
                                        $tId = (int) $tagItem['tid'];
                                        $tName = (string) $tagItem['name'];
                                        $tColor = (string) $tagItem['color'];
                                        $isChecked = in_array($tId, $bookTagIds, true);
                                    ?>
                                        <label class="lib_tag_option" style="--tag-color: <?php echo htmlspecialchars($tColor, ENT_QUOTES, 'UTF-8'); ?>;">
                                            <input
                                                type="checkbox"
                                                name="tags[]"
                                                value="<?php echo $tId; ?>"
                                                <?php echo $isChecked ? 'checked' : ''; ?>
                                            />
                                            <span class="lib_tag_option_chip">
                                                <i class="material-icons" aria-hidden="true">label</i>
                                                <span><?php echo htmlspecialchars($tName, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <div class="lib_tag_quick_add">
                                    <input
                                        type="text"
                                        id="quick_tag_name"
                                        maxlength="60"
                                        placeholder="Nuovo tag rapido (es. Avventura)..."
                                        aria-label="Nome nuovo tag rapido"
                                    />
                                    <button type="button" id="quick_tag_add_btn" class="admin_btn_soft">
                                        <i class="material-icons" aria-hidden="true">add</i>
                                        <span>Aggiungi tag</span>
                                    </button>
                                </div>
                                <span class="admin_field_hint">Puoi assegnare più tag allo stesso libro oppure gestirli dalla sezione <a href="tags.php">Tag</a>.</span>
                            </div>

                            <div class="admin_field">
                                <label>Copertina</label>
                                <?php
                                $coverVal = $current_doc ? trim((string) $book->getCover()) : '';
                                $coverDisplay = $coverVal !== '' ? basename($coverVal) : 'blankbook_th.jpg';
                                ?>
                                <?php if ($current_doc && $coverVal !== ''): ?>
                                    <div id="if_container" class="lib_cover_preview_box">
                                        <img src="<?php echo htmlspecialchars($covers_home . $coverDisplay, ENT_QUOTES, 'UTF-8'); ?>" alt="Copertina attuale" class="lib_cover_preview_img" />
                                        <div class="lib_cover_preview_meta">
                                            <span class="lib_cover_filename"><?php echo htmlspecialchars($coverDisplay, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <span class="admin_field_hint">Copertina attuale del volume.</span>
                                        </div>
                                        <button type="button" id="change_cover_btn" class="admin_btn_ghost">
                                            <i class="material-icons" aria-hidden="true">image</i>
                                            <span>Cambia copertina</span>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div id="if_container" class="admin_upload_frame_wrap">
                                        <iframe src="../admin/upload_manager.php" id="aframe" title="Carica immagine copertina"></iframe>
                                        <button type="button" onclick="del_file(event)" id="del_upl" class="admin_btn_danger_ghost">
                                            <i class="material-icons" aria-hidden="true">delete_outline</i>
                                            <span>Rimuovi</span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                                <span class="admin_field_hint">Formati supportati: JPG, PNG, GIF.</span>
                            </div>

                            <div class="admin_form_actions">
                                <button type="submit" id="submit_btn" class="admin_btn_primary">
                                    <i class="material-icons" aria-hidden="true">save</i>
                                    <span><?php echo $current_doc ? 'Salva modifiche' : 'Registra libro'; ?></span>
                                </button>
                                <a href="library.php" class="admin_btn_ghost">Annulla</a>
                            </div>

                            <input type="hidden" id="server_file" name="server_file" value="<?php echo $current_doc ? htmlspecialchars($coverVal, ENT_QUOTES, 'UTF-8') : ''; ?>" />
                        </form>
                    </div>

                    <?php if ($current_doc && $bookId > 0):
                        $copiesList = isset($bookCopies) && is_array($bookCopies) ? $bookCopies : [];
                        $copiesCount = count($copiesList);
                        $condLabels = $bookConditions ?? \elibrary\Book::getConditions();
                    ?>
                    <div class="admin_form_card" style="margin-top: 20px;">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px;">
                            <h2 class="admin_form_section_title" style="margin: 0;">
                                <i class="material-icons" aria-hidden="true">content_copy</i>
                                <span>Copie di questo titolo (<?php echo $copiesCount; ?>)</span>
                            </h2>
                            <button type="button" id="open_dup_copy_btn" class="admin_btn_soft">
                                <i class="material-icons" aria-hidden="true">add</i>
                                <span>Aggiungi copia</span>
                            </button>
                        </div>
                        <p style="margin: 0 0 12px 0; font-size: 13px; color: #475569;">
                            Ogni copia fisica condivide i dati bibliografici dell'opera ma ha un codice inventario <strong>LIB-NNNNN</strong>, una collocazione e uno stato prestito indipendenti.
                        </p>
                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <?php foreach ($copiesList as $cp):
                                $cpBid = (int) $cp['bid'];
                                $cpInv = (string) ($cp['inventory'] ?? '');
                                $cpSm = trim((string) ($cp['shelfmark'] ?? ''));
                                $cpCond = $condLabels[$cp['book_condition'] ?? 'good'] ?? 'Buono';
                                $cpLoan = (string) ($cp['loan_status'] ?? 'available');
                                $isCurrentCopy = ($cpBid === $bookId);
                                if ($cpLoan === 'active') {
                                    $loanBadge = '<span class="loan_badge loan_badge--overdue">In prestito</span>';
                                } elseif ($cpLoan === 'reserved') {
                                    $loanBadge = '<span class="loan_badge loan_badge--class">Prenotato</span>';
                                } else {
                                    $loanBadge = '<span class="loan_badge loan_badge--available">Disponibile</span>';
                                }
                            ?>
                            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border: 1px solid <?php echo $isCurrentCopy ? 'var(--main-300, #9575cd)' : '#e2e8f0'; ?>; background: <?php echo $isCurrentCopy ? 'var(--main-50, #f3e5f5)' : '#fff'; ?>; border-radius: 8px;">
                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 13px;">
                                    <span class="admin_code_pill"><?php echo htmlspecialchars($cpInv !== '' ? $cpInv : ('#' . $cpBid), ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php if ($cpSm !== ''): ?>
                                        <span style="color: #334155; font-weight: 600;"><?php echo htmlspecialchars($cpSm, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                    <span class="loan_badge loan_badge--muted"><?php echo htmlspecialchars($cpCond, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php echo $loanBadge; ?>
                                    <?php if ($isCurrentCopy): ?>
                                        <span style="font-size: 12px; color: var(--main-700, #4a148c); font-weight: 600;">(scheda aperta)</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$isCurrentCopy): ?>
                                    <a href="book.php?book_id=<?php echo $cpBid; ?>" class="admin_btn_ghost">
                                        <i class="material-icons" aria-hidden="true">edit</i>
                                        <span>Apri</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div id="dup_copy_backdrop" class="cl_modal_backdrop" style="display: none;"></div>
                    <div id="dup_copy_modal" class="cl_booking_modal" role="dialog" aria-modal="true" aria-labelledby="dup_modal_title" style="display: none; max-width: 460px;">
                        <div class="cl_modal_header">
                            <div class="cl_modal_title_wrap">
                                <span class="cl_modal_icon"><i class="material-icons" aria-hidden="true">content_copy</i></span>
                                <div>
                                    <h2 id="dup_modal_title">Aggiungi nuove copie</h2>
                                    <p>Duplica metadati, copertina, categoria e tag</p>
                                </div>
                            </div>
                            <button type="button" class="cl_modal_close" id="dup_close_btn" aria-label="Chiudi">
                                <i class="material-icons" aria-hidden="true">close</i>
                            </button>
                        </div>
                        <form id="dup_copy_form" class="cl_modal_body" style="padding: 16px;">
                            <div class="admin_field" style="margin-bottom: 12px;">
                                <label for="dup_count">Numero di copie da creare *</label>
                                <input type="number" id="dup_count" name="copies_count" min="1" max="20" value="1" required>
                            </div>
                            <div class="admin_field" style="margin-bottom: 12px;">
                                <label for="dup_condition">Stato di conservazione</label>
                                <select id="dup_condition" name="book_condition">
                                    <?php foreach ($condLabels as $ck => $cl): ?>
                                        <option value="<?php echo htmlspecialchars($ck, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $ck === 'good' ? ' selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cl, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="admin_field" style="margin-bottom: 12px;">
                                <label for="dup_shelf">Scaffale (lascia uguale o cambia)</label>
                                <input type="number" id="dup_shelf" name="shelf" min="1" max="99" value="<?php echo htmlspecialchars((string) ($location['shelf'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <p style="font-size: 12px; color: #64748b; margin: 0 0 14px 0;">
                                Locale e armadio vengono ereditati da questa copia; potrai modificarli in seguito dalla scheda della nuova copia.
                            </p>
                            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                                <button type="button" class="admin_btn_ghost" id="dup_cancel_btn">Annulla</button>
                                <button type="submit" class="admin_btn_primary" id="dup_submit_btn">
                                    <i class="material-icons" aria-hidden="true">add</i>
                                    <span>Crea copie</span>
                                </button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <div id="right_col">
                    <?php include_once "menu_books.php" ?>
                </div>
                <div id="right_space"></div>
            </div>
            <?php include_once "../share/footer.php" ?>
            <script>
                var book_id = <?php echo (int) $bookId; ?>;
                var book_action = <?php echo ($bookId > 0) ? (int) ACTION_UPDATE : (int) ACTION_INSERT; ?>;

                var get_bookcases = function (room) {
                    var bcSelect = document.getElementById('bookcase');
                    if (!bcSelect) return;
                    if (!room || room === '0') {
                        bcSelect.innerHTML = '<option value="0">Seleziona un armadio...</option>';
                        return;
                    }

                    var xhr = new XMLHttpRequest();
                    var formData = new FormData();
                    xhr.open('post', '../share/get_bookcases.php');
                    formData.append('room', room);
                    xhr.responseType = 'json';
                    xhr.onreadystatechange = function () {
                        if (xhr.readyState === 4 && xhr.status === 200 && xhr.response && xhr.response.bookcases) {
                            var selData = xhr.response.bookcases;
                            bcSelect.innerHTML = '<option value="0">Seleziona un armadio...</option>';
                            for (var key in selData) {
                                if (!Object.prototype.hasOwnProperty.call(selData, key)) continue;
                                var opt = selData[key];
                                var nOpt = new Option(opt.description + ' (' + opt.shelves + ' scaffali)', opt.bid);
                                bcSelect.appendChild(nOpt);
                            }
                        }
                    };
                    xhr.send(formData);
                };

                var validate_form = function () {
                    var errors = [];
                    if (document.getElementById('room').value === '0') {
                        errors.push("Seleziona il locale.");
                    }
                    if (document.getElementById('bookcase').value === '0') {
                        errors.push("Seleziona l'armadio.");
                    }
                    if (document.getElementById('shelf').value.trim() === '') {
                        errors.push("Indica lo scaffale.");
                    }
                    if (document.getElementById('category').value === '0') {
                        errors.push("Seleziona la categoria.");
                    }
                    if (document.getElementById('title').value.trim() === '') {
                        errors.push("Inserisci il titolo del libro.");
                    }
                    if (document.getElementById('author').value.trim() === '') {
                        errors.push("Inserisci l'autore del libro.");
                    }
                    if (errors.length > 0) {
                        j_alert("error", errors.join("<br />"));
                        return false;
                    }
                    return true;
                };

                var del_file = function (event) {
                    if (event && typeof event.preventDefault === 'function') {
                        event.preventDefault();
                    }
                    var fileVal = document.getElementById('server_file').value.trim();
                    if (fileVal === '') {
                        j_alert("error", "Non hai ancora caricato alcun file.");
                        return false;
                    }

                    var xhr = new XMLHttpRequest();
                    var formData = new FormData();
                    xhr.open('post', 'book_manager.php');
                    formData.append('action', <?php echo (int) ACTION_UNLOAD_FILE; ?>);
                    formData.append('server_file', fileVal);
                    xhr.responseType = 'json';
                    xhr.onerror = function () {
                        j_alert("error", "Errore di rete durante la rimozione del file.");
                    };
                    xhr.onreadystatechange = function () {
                        if (xhr.readyState === 4) {
                            if (xhr.status === 200 && xhr.response) {
                                if (xhr.response.status === 'ok') {
                                    document.getElementById('server_file').value = '';
                                    reload_iframe("alert;Il file è stato rimosso dal server");
                                } else {
                                    j_alert("error", xhr.response.message || "Impossibile rimuovere il file");
                                }
                            } else {
                                j_alert("error", "Errore durante la rimozione (" + xhr.status + ")");
                            }
                        }
                    };
                    xhr.send(formData);
                };

                var reload_iframe = function (msg) {
                    var frame = document.getElementById('aframe');
                    if (frame) {
                        frame.setAttribute('src', '../admin/upload_manager.php');
                    }
                    if (typeof msg === 'string' && msg !== '') {
                        var data = msg.split(";");
                        if (data.length > 1) {
                            j_alert(data[0], data.slice(1).join(";"));
                        } else {
                            j_alert("alert", msg);
                        }
                    }
                };

                var load_iframe = function () {
                    var container = document.getElementById("if_container");
                    if (!container) return;
                    container.className = 'admin_upload_frame_wrap';
                    container.innerHTML = '<iframe src="../admin/upload_manager.php" id="aframe" title="Carica immagine copertina"></iframe>' +
                        '<button type="button" onclick="del_file(event)" id="del_upl" class="admin_btn_danger_ghost">' +
                        '<i class="material-icons" aria-hidden="true">delete_outline</i><span>Rimuovi</span></button>';
                };

                document.addEventListener("DOMContentLoaded", function () {
                    var roomSel = document.getElementById('room');
                    if (roomSel) {
                        roomSel.addEventListener('change', function () {
                            get_bookcases(this.value);
                        });
                    }

                    var changeCoverBtn = document.getElementById('change_cover_btn');
                    if (changeCoverBtn) {
                        changeCoverBtn.addEventListener('click', function () {
                            load_iframe();
                        });
                    }

                    var quickTagInput = document.getElementById('quick_tag_name');
                    var quickTagBtn = document.getElementById('quick_tag_add_btn');
                    var tagsPicker = document.getElementById('book_tags_picker');
                    var addQuickTag = function () {
                        if (!quickTagInput || !tagsPicker) return;
                        var tagName = quickTagInput.value.trim();
                        if (tagName === '') {
                            j_alert("error", "Inserisci il nome del tag da aggiungere.");
                            return;
                        }
                        if (quickTagBtn) quickTagBtn.disabled = true;
                        var xhr = new XMLHttpRequest();
                        var formData = new FormData();
                        xhr.open('post', 'tag_manager.php');
                        formData.append('action', <?php echo (int) ACTION_INSERT; ?>);
                        formData.append('name', tagName);
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            if (quickTagBtn) quickTagBtn.disabled = false;
                            j_alert("error", "Errore di rete durante la creazione del tag.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                if (quickTagBtn) quickTagBtn.disabled = false;
                                if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok' && xhr.response.tag) {
                                    var t = xhr.response.tag;
                                    var emptyHint = document.getElementById('book_tags_empty_hint');
                                    if (emptyHint && emptyHint.parentNode) {
                                        emptyHint.parentNode.removeChild(emptyHint);
                                    }
                                    var label = document.createElement('label');
                                    label.className = 'lib_tag_option';
                                    label.style.setProperty('--tag-color', t.color || '#5e35b1');

                                    var cb = document.createElement('input');
                                    cb.type = 'checkbox';
                                    cb.name = 'tags[]';
                                    cb.value = String(t.tid);
                                    cb.checked = true;

                                    var chip = document.createElement('span');
                                    chip.className = 'lib_tag_option_chip';

                                    var icon = document.createElement('i');
                                    icon.className = 'material-icons';
                                    icon.setAttribute('aria-hidden', 'true');
                                    icon.textContent = 'label';

                                    var text = document.createElement('span');
                                    text.textContent = t.name;

                                    chip.appendChild(icon);
                                    chip.appendChild(text);
                                    label.appendChild(cb);
                                    label.appendChild(chip);
                                    tagsPicker.appendChild(label);

                                    quickTagInput.value = '';
                                    quickTagInput.focus();
                                } else {
                                    var msg = (xhr.response && xhr.response.message)
                                        ? xhr.response.message
                                        : ("Impossibile creare il tag (" + xhr.status + ")");
                                    j_alert("error", msg);
                                }
                            }
                        };
                        xhr.send(formData);
                    };
                    if (quickTagBtn) {
                        quickTagBtn.addEventListener('click', addQuickTag);
                    }
                    if (quickTagInput) {
                        quickTagInput.addEventListener('keydown', function (ev) {
                            if (ev.key === 'Enter') {
                                ev.preventDefault();
                                addQuickTag();
                            }
                        });
                    }

                    var isbnInput = document.getElementById('isbn');
                    var isbnBtn = document.getElementById('isbn_lookup_btn');
                    var isbnHint = document.getElementById('isbn_lookup_hint');
                    var runIsbnLookup = function () {
                        if (!isbnInput || !isbnBtn) {
                            return;
                        }
                        var rawVal = (isbnInput.value || '').trim();
                        if (rawVal === '') {
                            j_alert("error", "Inserisci un codice ISBN prima di avviare la ricerca.");
                            isbnInput.focus();
                            return;
                        }

                        var span = isbnBtn.querySelector('span');
                        var origText = span ? span.textContent : 'Cerca da ISBN';
                        isbnBtn.disabled = true;
                        if (span) span.textContent = 'Ricerca...';
                        if (isbnHint) isbnHint.textContent = 'Ricerca metadati su Open Library in corso...';

                        var xhr = new XMLHttpRequest();
                        xhr.open('get', 'isbn_lookup.php?isbn=' + encodeURIComponent(rawVal));
                        xhr.responseType = 'json';
                        xhr.onerror = function () {
                            isbnBtn.disabled = false;
                            if (span) span.textContent = origText;
                            if (isbnHint) isbnHint.textContent = 'Errore di rete durante la ricerca ISBN.';
                            j_alert("error", "Errore di rete durante la ricerca ISBN.");
                        };
                        xhr.onreadystatechange = function () {
                            if (xhr.readyState === 4) {
                                isbnBtn.disabled = false;
                                if (span) span.textContent = origText;
                                var res = xhr.response;
                                if (xhr.status === 200 && res && res.status === 'ok' && res.data) {
                                    var d = res.data;
                                    var setIfPresent = function (elId, val) {
                                        var el = document.getElementById(elId);
                                        if (el && val !== null && val !== undefined && String(val).trim() !== '') {
                                            el.value = String(val);
                                        }
                                    };
                                    setIfPresent('isbn', d.isbn);
                                    setIfPresent('title', d.title);
                                    setIfPresent('author', d.author);
                                    setIfPresent('publisher', d.publisher);
                                    setIfPresent('pages', d.pages);
                                    setIfPresent('publication_year', d.publication_year);
                                    setIfPresent('language', d.language);
                                    setIfPresent('synopsis', d.synopsis);
                                    if (isbnHint) {
                                        isbnHint.textContent = 'Dati precompilati da Open Library. Verifica i campi prima di salvare.';
                                    }
                                    j_alert("alert", res.message || "Dati recuperati da Open Library.");
                                } else {
                                    var msg = (res && res.message)
                                        ? res.message
                                        : ("Impossibile recuperare i dati ISBN (" + xhr.status + ").");
                                    if (isbnHint) isbnHint.textContent = msg;
                                    j_alert("error", msg);
                                }
                            }
                        };
                        xhr.send();
                    };
                    if (isbnBtn) {
                        isbnBtn.addEventListener('click', runIsbnLookup);
                    }
                    if (isbnInput) {
                        isbnInput.addEventListener('keydown', function (ev) {
                            if (ev.key === 'Enter') {
                                ev.preventDefault();
                                runIsbnLookup();
                            }
                        });
                    }

                    var form = document.getElementById('bookform');
                    if (form) {
                        form.addEventListener('submit', function (event) {
                            event.preventDefault();
                            if (!validate_form()) {
                                return;
                            }

                            var btn = document.getElementById('submit_btn');
                            var btnSpan = btn ? btn.querySelector('span') : null;
                            var originalLabel = btnSpan ? btnSpan.textContent : 'Salva';
                            var resetBtn = function () {
                                if (btn) btn.disabled = false;
                                if (btnSpan) btnSpan.textContent = originalLabel;
                            };

                            if (btn) btn.disabled = true;
                            if (btnSpan) btnSpan.textContent = 'Salvataggio...';

                            var xhr = new XMLHttpRequest();
                            var formData = new FormData(form);
                            xhr.open('post', 'book_manager.php');
                            formData.append('book_id', book_id);
                            formData.append('action', book_action);
                            xhr.responseType = 'json';
                            xhr.onerror = function () {
                                resetBtn();
                                j_alert("error", "Errore di rete durante il salvataggio.");
                            };
                            xhr.onreadystatechange = function () {
                                if (xhr.readyState === 4) {
                                    if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                        j_alert("alert", xhr.response.message || "Libro salvato");
                                        window.setTimeout(function () {
                                            window.location = 'library.php';
                                        }, 1400);
                                    } else {
                                        resetBtn();
                                        var msg = (xhr.response && xhr.response.message)
                                            ? xhr.response.message
                                            : ("Operazione non completata (" + xhr.status + ")");
                                        j_alert("error", msg);
                                    }
                                }
                            };
                            xhr.send(formData);
                        });
                    }

                    // Duplicate copy modal
                    var dupOpenBtn = document.getElementById('open_dup_copy_btn');
                    var dupCloseBtn = document.getElementById('dup_close_btn');
                    var dupCancelBtn = document.getElementById('dup_cancel_btn');
                    var dupBackdrop = document.getElementById('dup_copy_backdrop');
                    var dupModal = document.getElementById('dup_copy_modal');
                    var dupForm = document.getElementById('dup_copy_form');
                    var dupSubmit = document.getElementById('dup_submit_btn');

                    var openDup = function () {
                        if (dupBackdrop) dupBackdrop.style.display = 'block';
                        if (dupModal) dupModal.style.display = 'block';
                    };
                    var closeDup = function () {
                        if (dupBackdrop) dupBackdrop.style.display = 'none';
                        if (dupModal) dupModal.style.display = 'none';
                    };

                    if (dupOpenBtn) dupOpenBtn.addEventListener('click', openDup);
                    if (dupCloseBtn) dupCloseBtn.addEventListener('click', closeDup);
                    if (dupCancelBtn) dupCancelBtn.addEventListener('click', closeDup);
                    if (dupBackdrop) dupBackdrop.addEventListener('click', closeDup);
                    document.addEventListener('keydown', function (ev) {
                        if (ev.key === 'Escape' && dupModal && dupModal.style.display === 'block') {
                            closeDup();
                        }
                    });

                    if (dupForm) {
                        dupForm.addEventListener('submit', function (ev) {
                            ev.preventDefault();
                            if (dupSubmit) dupSubmit.disabled = true;
                            var fd = new FormData(dupForm);
                            fd.append('action', 'duplicate_copy');
                            fd.append('book_id', book_id);
                            var xhr = new XMLHttpRequest();
                            xhr.open('post', 'book_manager.php');
                            xhr.responseType = 'json';
                            xhr.onerror = function () {
                                if (dupSubmit) dupSubmit.disabled = false;
                                j_alert("error", "Errore di rete durante la creazione delle copie.");
                            };
                            xhr.onreadystatechange = function () {
                                if (xhr.readyState === 4) {
                                    if (xhr.status === 200 && xhr.response && xhr.response.status === 'ok') {
                                        closeDup();
                                        j_alert("alert", xhr.response.message || "Copie create.");
                                        window.setTimeout(function () {
                                            window.location.reload();
                                        }, 1100);
                                    } else {
                                        if (dupSubmit) dupSubmit.disabled = false;
                                        var msg = (xhr.response && xhr.response.message)
                                            ? xhr.response.message
                                            : ("Operazione non completata (" + xhr.status + ")");
                                        j_alert("error", msg);
                                    }
                                }
                            };
                            xhr.send(fd);
                        });
                    }
                });
            </script>
        </div>
    </body>
</html>
