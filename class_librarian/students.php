<?php
require_once "_bootstrap.php";

$students = $loanManager->getClassStudentsWithLoanStatus($managedCid);
$drawer_label = "Compagni · Classe " . $managedClassCode;

include "students.html.php";
