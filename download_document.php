<?php
require_once __DIR__.'/config.php';
if (!logged_in() && !student_logged_in()) { header('Location: index.php'); exit; }
$id=(int)($_GET['id']??0);
$pdo=db();
$sql="SELECT ad.original_name,ad.stored_name,ad.mime_type,a.student_id FROM application_documents ad JOIN applications a ON a.id=ad.application_id WHERE ad.id=?";
$params=[$id];
if (student_logged_in()) {
    $sql.=" AND a.student_id=?";
    $params[]=(int)$_SESSION['student_record_id'];
}
$q=$pdo->prepare($sql);
$q->execute($params);
$doc=$q->fetch();
if(!$doc||empty($doc['stored_name'])) { http_response_code(404); exit('Document not found.'); }
$path=__DIR__.'/uploads/private/'.basename($doc['stored_name']);
if(!is_file($path)) { http_response_code(404); exit('Uploaded file is unavailable.'); }
$mime=in_array($doc['mime_type'],['application/pdf','image/jpeg','image/png'],true)?$doc['mime_type']:'application/octet-stream';
header('Content-Type: '.$mime);
header('Content-Length: '.(string)filesize($path));
header('Content-Disposition: inline; filename="'.str_replace(['"',"\r","\n"],'',(string)$doc['original_name']).'"');
header('X-Content-Type-Options: nosniff');
readfile($path);
