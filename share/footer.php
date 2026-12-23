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
$links = array("admin/index.php", "librarian/index.php", "student/index.php");
$labels = array("Amministratore", "Bibliotecario", "Studente");
$icons = array('admin_panel_settings', 'local_library', 'school');
$roles = $user->getRoles();
if (count($roles) > 0) {
	foreach ($roles as $role) {
?>
    <div class="profile_item">
        <a href="../<?php echo $links[$role - 1] ?>">
            <i class="material-icons" aria-hidden="true"><?php echo $icons[$role - 1] ?></i>
            <span><?php echo $labels[$role - 1] ?></span>
        </a>
    </div>
<?php
    }
}
?>
</div>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var profileBtn = document.getElementById('profile');
    if (profileBtn) {
        profileBtn.addEventListener('click', function (ev) {
            show_profile_menu(ev);
        });
    }
    var leftCol = document.getElementById('left_col');
    if (leftCol) {
        leftCol.addEventListener('click', function (ev) {
            var pm = document.getElementById('profile_menu');
            if (pm && pm.style.display === 'block') {
                clear_context_menu(ev, "profile_menu");
            }
        });
    }
});
</script>

    </div>
</footer>
