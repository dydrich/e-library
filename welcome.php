<?php
/**
 * Created by PhpStorm.
 * User: riccardo
 * Date: 21/11/18
 * Time: 18.19
 */
require_once "lib/start.php";
check_session();

$drawer_label = "Welcome";

$user->setRoles();
$roles = $user->getRoles();
if (!is_array($roles)) {
	$roles = $roles ? [$roles] : [];
}

$colors = array("7b1fa2", "1565c0", "00796b", "ef6c00", "2e7d32", "c62828");
$bgColors = array("f3e5f5", "e3f2fd", "e0f2f1", "fff3e0", "e8f5e9", "ffebee");
$links = array("admin/index.php", "librarian/index.php", "class_librarian/index.php", "student/index.php");
$labels = array("Amministratore", "Bibliotecario", "Bibliotecario di classe", "Studente");
$descriptions = array(
	"Gestione utenti, classi, plessi e impostazioni",
	"Catalogo libri, categorie e gestione biblioteca",
	"Gestione prestiti e libri della classe",
	"Consultazione catalogo e prestiti personali"
);
$icons = array('admin_panel_settings', 'local_library', 'groups', 'school');

include "welcome.html.php";