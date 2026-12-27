<footer id="hfooter" class="homepage" style="margin-top: auto;">
	<div id="leftFspaceI"></div>
	<div class="footer_info" id="footer_info">
		<a href="https://icnivolaiglesias.edu.it" style="color: white">Istituto comprensivo Nivola </a> <span style="color: white">&nbsp; - Iglesias</span> <span style="padding-left: 5px; padding-right: 5px; color: white">|</span> <span style="color: #909090"> Scuola secondaria di primo grado</span>
	</div>
	<div id="rightFspaceI"></div>
	<div id="leftFspaceC"></div>
	<div class="copyright" id="copyright">
		<p>Copyright <?php echo date("Y") ?> Riccardo Bachis </p>
	</div>
	<div id="rightFspaceC">
<!-- alert window -->
<div id="alert" class="alert_msg modern_modal" role="status" aria-live="polite" style="display: none">
    <div class="modern_modal_header">
        <span class="modern_modal_badge modern_modal_badge--success" aria-hidden="true">
            <i class="material-icons">check_circle</i>
        </span>
        <div class="modern_modal_title">Successo</div>
    </div>
    <p id="alertmessage" class="alertmessage modern_modal_body"></p>
</div>

<!-- error window -->
<div id="error" class="error_msg modern_modal" role="alert" style="display: none">
    <div class="modern_modal_header">
        <span class="modern_modal_badge modern_modal_badge--error" aria-hidden="true">
            <i class="material-icons">error_outline</i>
        </span>
        <div class="modern_modal_title">Errore</div>
    </div>
    <p class="errormessage modern_modal_body" id="errormessage"></p>
</div>

<!-- information window -->
<div id="information" class="confirm_msg modern_modal" role="dialog" aria-modal="true" style="display: none">
    <div class="modern_modal_header">
        <span class="modern_modal_badge modern_modal_badge--info" aria-hidden="true">
            <i class="material-icons">info_outline</i>
        </span>
        <div id="message_title" class="modern_modal_title">Informazione</div>
    </div>
    <p class="confirmmessage modern_modal_body" id="infomessage"></p>
    <div class="confirmbuttons modern_modal_footer">
        <button type="button" id="close_button" class="modern_modal_btn modern_modal_btn--primary">Chiudi</button>
    </div>
</div>

<!-- background working window -->
<div id="background" class="alert_msg modern_modal" role="status" style="display: none">
    <div class="modern_modal_header">
        <span class="modern_modal_badge modern_modal_badge--info" aria-hidden="true">
            <i class="material-icons">hourglass_empty</i>
        </span>
        <div class="modern_modal_title">Attendi...</div>
    </div>
    <p id="background_msg" class="alertmessage modern_modal_body"></p>
</div>

<div class="overlay" id="overlay" style="display:none;"></div>

<!-- confirm -->
<div id="confirm" class="confirm_msg modern_modal" role="dialog" aria-modal="true" style="display: none">
    <div class="modern_modal_header">
        <span class="modern_modal_badge modern_modal_badge--warn" aria-hidden="true">
            <i class="material-icons">help_outline</i>
        </span>
        <div class="modern_modal_title">Conferma</div>
    </div>
    <p class="confirmmessage modern_modal_body" id="confirmmessage"></p>
    <div class="confirmbuttons modern_modal_footer">
        <button type="button" id="nobutton" class="modern_modal_btn modern_modal_btn--ghost">Annulla</button>
        <button type="button" id="okbutton" class="modern_modal_btn modern_modal_btn--primary">Conferma</button>
    </div>
</div>

<div id="context_menu" class="mdc-elevation--z2">
    <div class="item" style="border-bottom: 1px solid rgba(0, 0, 0, .10)">
        <a href="#" id="open_item">
            <i class="material-icons">open_in_browser</i>
            <span>Modifica</span>
        </a>
    </div>
    <div class="item">
        <a href="#" id="remove_item">
            <i class="material-icons">delete</i>
            <span>Rimuovi</span>
        </a>
    </div>
</div>
<div id="yearcontext_menu" class="mdc-elevation--z2">
    <div class="item" style="border-bottom: 1px solid rgba(0, 0, 0, .10)">
        <a href="#" id="open_item">
            <i class="material-icons">open_in_browser</i>
            <span>Modifica</span>
        </a>
    </div>
    <div class="item" style="border-bottom: 1px solid rgba(0, 0, 0, .10)">
        <a href="#" id="default_item">
            <i class="material-icons">done_all</i>
            <span>Imposta come anno in corso</span>
        </a>
    </div>
    <div class="item">
        <a href="#" id="remove_item">
            <i class="material-icons">delete</i>
            <span>Rimuovi</span>
        </a>
    </div>
</div>

<!-- user profiles -->
<div id="profile_menu">
    <div class="profile_item profile_item--head">
        <span>Cambia profilo</span>
    </div>
<?php
$roles = $user->getRoles();
if (!is_array($roles)) {
	$roles = $roles ? [$roles] : [];
}
$roles = array_map('intval', $roles);
$profileItems = [];
if (in_array(User::$ADMIN, $roles, true)) {
	$profileItems[] = ['href' => '../admin/index.php', 'icon' => 'admin_panel_settings', 'label' => 'Amministratore'];
}
if (in_array(User::$LIBRARIAN, $roles, true)) {
	$profileItems[] = ['href' => '../librarian/index.php', 'icon' => 'local_library', 'label' => 'Bibliotecario'];
}
if (isset($db) && $user && $user->getUid() > 0) {
	require_once __DIR__ . '/../lib/LoanManager.php';
	$pmLoanMgr = new \elibrary\LoanManager($db);
	$pmManaged = $pmLoanMgr->getManagedClassForUser((int) $user->getUid());
	if ($pmManaged) {
		$pmCode = trim((string) ($pmManaged['year'] ?? '') . (string) ($pmManaged['section'] ?? ''));
		$profileItems[] = [
			'href' => '../class_librarian/index.php',
			'icon' => 'groups',
			'label' => 'Bibliotecario' . ($pmCode !== '' ? (' ' . $pmCode) : ' di classe'),
		];
	}
}
if (in_array(User::$TEACHER, $roles, true)) {
	$profileItems[] = ['href' => '../teacher/index.php', 'icon' => 'auto_stories', 'label' => 'Area Docente'];
}
if (in_array(User::$STUDENT, $roles, true)) {
	$profileItems[] = ['href' => '../student/index.php', 'icon' => 'menu_book', 'label' => 'Area Studente'];
}
foreach ($profileItems as $pi):
?>
    <div class="profile_item">
        <a href="<?php echo htmlspecialchars($pi['href'], ENT_QUOTES, 'UTF-8'); ?>">
            <i class="material-icons" aria-hidden="true"><?php echo htmlspecialchars($pi['icon'], ENT_QUOTES, 'UTF-8'); ?></i>
            <span><?php echo htmlspecialchars($pi['label'], ENT_QUOTES, 'UTF-8'); ?></span>
        </a>
    </div>
<?php endforeach; ?>
    <div class="profile_item" style="border-top: 1px solid rgba(0, 0, 0, .08);">
        <a href="../account_2fa.php">
            <i class="material-icons" aria-hidden="true">verified_user</i>
            <span>Sicurezza (2FA)</span>
        </a>
    </div>
</div>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var profileBtn = document.getElementById('profile');
    var pm = document.getElementById('profile_menu');

    function hideProfileMenu() {
        if (pm && pm.style.display === 'block') {
            fade('profile_menu', 'out', 150, 0);
        }
    }

    if (profileBtn && pm) {
        profileBtn.addEventListener('click', function (ev) {
            ev.stopPropagation();
            if (pm.style.display === 'block') {
                hideProfileMenu();
            } else {
                show_profile_menu(ev);
            }
        });
    }

    document.addEventListener('click', function (ev) {
        if (!pm || pm.style.display !== 'block') {
            return;
        }
        if (pm.contains(ev.target) || (profileBtn && profileBtn.contains(ev.target))) {
            return;
        }
        hideProfileMenu();
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            hideProfileMenu();
        }
    });
});
</script>

    </div>
</footer>
