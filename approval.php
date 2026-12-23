<?php
require __DIR__.'/config.php';
if (!logged_in() && !student_logged_in()) go('index.php');
require __DIR__.'/includes/letters.php';
db()->beginTransaction();
$letter=letter_for((int)($_GET['id']??0));
db()->commit();
if (!$letter) problem('Approval letter unavailable.',404);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$letter['filename'].'"');
header('Content-Length: '.strlen($letter['document_pdf']));
echo $letter['document_pdf'];
