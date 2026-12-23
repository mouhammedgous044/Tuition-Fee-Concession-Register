<?php
// ENGINE 2 — DATA STRUCTURES: filter and sort matching register records.
function search_register(PDO $pdo,string $query='',string $status=''): array {
 $sql="SELECT a.id,a.approving_authority,a.decision_date,a.concession_amount,a.reference_no,a.application_date,a.applicant_category,a.status,s.student_id,s.student_name FROM applications a JOIN students s ON s.id=a.student_id WHERE 1=1";
 $params=[];
 if($query!==''){$sql.=" AND (s.student_id LIKE ? OR s.student_name LIKE ? OR a.reference_no LIKE ?)";$v="%$query%";array_push($params,$v,$v,$v);}
 if($status!==''){$sql.=" AND a.status=?";$params[]=$status;}
 $sql.=" ORDER BY a.application_date DESC,a.id DESC";
 $st=$pdo->prepare($sql);$st->execute($params);return $st->fetchAll();
}
