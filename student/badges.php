<?php
require_once "_bootstrap.php";
require_once "../lib/BadgeManager.php";
require_once "../lib/ReviewManager.php";

$badgeManager = new \elibrary\BadgeManager($db);
$reviewManager = new \elibrary\ReviewManager($db);
$reviewManager->ensureSchema();

$badgeData = $badgeManager->getStudentBadges($studentUid);
$expertAutoApprove = $reviewManager->isExpertAutoApproveEnabled();

$drawer_label = "I miei badge";

include "badges.html.php";
