<?php

require_once "../lib/start.php";
require_once "../lib/TagManager.php";

check_session();
$user->setCurrentRole(User::$LIBRARIAN);
check_role($user, User::$LIBRARIAN);

$_SESSION['area'] = 'librarian';

$tagManager = new \elibrary\TagManager($db);
$tags = $tagManager->getAllTagsWithCounts();
$totalAssociations = 0;
foreach ($tags as $t) {
	$totalAssociations += (int) $t['books'];
}

$drawer_label = "Tag libri";

include "tags.html.php";