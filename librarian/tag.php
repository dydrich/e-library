<?php

require_once "../lib/start.php";
require_once "../lib/TagManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$tid = isset($_GET['tid']) ? (int) $_GET['tid'] : 0;
$tagManager = new \elibrary\TagManager($db);
$tag = $tid > 0 ? $tagManager->getTagById($tid) : null;
if ($tid > 0 && !$tag) {
	$tid = 0;
}

$palette = \elibrary\TagManager::getPalette();
$selectedColor = $tag ? $tag['color'] : \elibrary\TagManager::DEFAULT_COLOR;
$drawer_label = $tag ? "Modifica tag" : "Nuovo tag";

include "tag.html.php";
