<?php
// ENGINE 2 — DATA STRUCTURES & RULE LOGIC
// Collect every applicable failure instead of stopping at the first one.
function active_rule_value(PDO $pdo,string $key): ?string {
 $s=$pdo->prepare("SELECT parameter_value FROM rule_parameters WHERE parameter_name=? AND valid_from<=CURDATE() AND (valid_to IS NULL OR valid_to>=CURDATE()) ORDER BY valid_from DESC,id DESC LIMIT 1");
 $s->execute([$key]);$v=$s->fetchColumn();return $v===false?null:(string)$v;
}
function check_application_rules(array $student,PDO $pdo): array {
 $failures=[];
 if(empty($student['category'])) $failures[]='R-02: Please select the student category.';
 $eligible=active_rule_value($pdo,'ELIGIBLE_CATEGORY') ?? 'College Staff Member';
 if(($student['category']??'')!==$eligible) $failures[]='Your category does not match the current rule.';
 return $failures;
}

function submit_application(PDO $pdo,int $sid,string $date,?int $admin): void {
    if (!valid_date($date) || $date>date('Y-m-d')) {
        flash('Choose a valid application date up to today.','danger');return;
    }
    $pdo->beginTransaction();
    try {
        $q=$pdo->prepare('SELECT * FROM students WHERE id=? FOR UPDATE');
        $q->execute([$sid]);
        $student=$q->fetch();
        if(!$student) throw new DomainException('Select a student.');
        $q=$pdo->prepare('SELECT id FROM applications WHERE student_id=?');
        $q->execute([$sid]);
        if($q->fetchColumn()) throw new DomainException('This student already has an application.');
        $errors=check_application_rules($student,$pdo);
        $ref='TFC-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(5)));
        $q=$pdo->prepare('INSERT INTO applications(reference_no,student_id,application_date,applicant_category,status,rule_result,created_by) VALUES(?,?,?,?,?,?,?)');
        $q->execute([$ref,$sid,$date,$student['category'],$errors?'Not Eligible':'Pending Verification',json_encode($errors),$admin]);
        if(!$errors){
            $id=$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO application_documents(application_id,document_type_id) SELECT ?,id FROM document_types WHERE active=1')->execute([$id]);
        }
        $pdo->commit();
        flash($errors?'Category does not meet the eligibility rule.':'Application submitted. Reference: '.$ref,$errors?'danger':'success');
    } catch(Throwable $e) {
        $pdo->rollBack();
        if($e instanceof DomainException) flash($e->getMessage(),'danger');
        else throw $e;
    }
}
