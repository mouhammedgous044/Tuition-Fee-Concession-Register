<?php
require_once __DIR__.'/config.php'; require_login(); verify_csrf();
$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=$_POST['action']??'create';
 $id=trim($_POST['student_id']??''); $name=trim($_POST['student_name']??''); $course=trim($_POST['course']??''); $year=trim($_POST['academic_year']??''); $category=trim($_POST['category']??'');
 if($action==='delete' && isset($_POST['confirm_delete'])){
  $recordId=(int)($_POST['record_id']??0);
  try {
   $check=$pdo->prepare("SELECT (SELECT COUNT(*) FROM applications WHERE student_id=?)+(SELECT COUNT(*) FROM student_accounts WHERE student_record_id=?)");
   $check->execute([$recordId,$recordId]);
   if((int)$check->fetchColumn()>0) flash('Student cannot be deleted because linked applications or student portal records exist.','danger');
   else {
    $delete=$pdo->prepare("DELETE FROM students WHERE id=?");
    $delete->execute([$recordId]);
    flash('Student record deleted.');
   }
  } catch(PDOException $e){flash('Unable to delete student record.','danger');}
  header('Location: students.php');exit;
 }
 if(strtolower($id)==='admin'||!preg_match('/^[a-zA-Z0-9._\/-]{1,40}$/D',$id)||!in_array($category,CATEGORIES,true)||!$id||!$name||!$course||!$category) flash('Check your ID, name, course and category. Use letters, numbers, slashes, dots, underscores or dashes in the ID.','danger');
 elseif($action==='update'){
  $recordId=(int)($_POST['record_id']??0);
  try{
  $pdo->beginTransaction();
  $original=select_row('SELECT * FROM students WHERE id=? FOR UPDATE',[$recordId]);
  if(!$original || ($original['student_id']===STUDENT_LOGIN && ($id!==STUDENT_LOGIN || $name!==$original['student_name']))) {
      $pdo->rollBack();flash('The demo account ID and name are fixed.','danger');go('students.php');
  }
  $s=$pdo->prepare("UPDATE students SET student_id=?,student_name=?,course=?,academic_year=?,category=? WHERE id=?");$s->execute([$id,$name,$course,$year?:null,$category,$recordId]);
  $q=$pdo->prepare("SELECT id,status FROM applications WHERE student_id=? AND status NOT IN ('Approved','Rejected') FOR UPDATE");
  $q->execute([$recordId]);
  if($app=$q->fetch()){
      $errors=check_application_rules(['category'=>$category],$pdo);
      $appId=$app['id'];
      if(!$errors){
          $pdo->prepare("INSERT IGNORE INTO application_documents(application_id,document_type_id) SELECT ?,id FROM document_types WHERE active=1")->execute([$appId]);
      }
      if($app['status']!=='Not Eligible'){
          $pdo->prepare("UPDATE application_documents d JOIN applications a ON a.id=d.application_id SET d.status='Pending' WHERE a.id=? AND a.applicant_category<>?")->execute([$appId,$category]);
      }
      $q=$pdo->prepare("SELECT COUNT(*) FROM application_documents WHERE application_id=? AND status='Pending'");
      $q->execute([$appId]);
      $status=$errors?'Not Eligible':($q->fetchColumn()?'Pending Verification':'Ready for Authorized Review');
      $pdo->prepare("UPDATE applications SET applicant_category=?,status=?,rule_result=? WHERE id=?")->execute([$category,$status,json_encode($errors),$appId]);
  }
  $pdo->commit();
  flash('Student record updated.');}catch(PDOException $e){if($pdo->inTransaction())$pdo->rollBack();flash($e->getCode()==='23000'?'Student ID already exists. Enter a unique student ID.':'Unable to update student record.','danger');}
 }
 else { try{$s=$pdo->prepare("INSERT INTO students(student_id,student_name,course,academic_year,category) VALUES(?,?,?,?,?)");$s->execute([$id,$name,$course,$year?:null,$category]);flash('Student record saved.');}catch(PDOException $e){flash($e->getCode()==='23000'?'Student ID already exists. Enter a unique student ID.':'Unable to save student record.','danger');}}
 header('Location: students.php');exit;
}
$q=trim($_GET['q']??''); $stmt=$pdo->prepare("SELECT students.*, EXISTS(SELECT 1 FROM student_accounts sa WHERE sa.student_record_id=students.id) AS registered, EXISTS(SELECT 1 FROM applications a WHERE a.student_id=students.id) AS applied FROM students WHERE student_id LIKE ? OR student_name LIKE ? ORDER BY id DESC");$like="%$q%";$stmt->execute([$like,$like]);$rows=$stmt->fetchAll();
$edit=null;$editId=(int)($_GET['edit']??0);
if($editId){foreach($rows as $r){if((int)$r['id']===$editId){$edit=$r;break;}}}
$pageTitle='Students';
require __DIR__.'/includes/header.php';
$demo=($edit['student_id']??'')===STUDENT_LOGIN;
?>
<?php if (!$edit): ?>
<section class="panel">
    <div class="row"><h2>Student register</h2><a class="btn" href="#entry"><?=icon('plus')?>Add student</a></div>
    <form class="inline-search">
        <input class="grow" name="q" aria-label="Student ID or name" value="<?=h($q)?>" placeholder="Search by student ID or name">
        <button class="btn outline">Search</button>
        <?php if($q!==''): ?><a class="btn outline" href="students.php">Reset</a><?php endif; ?>
    </form>
    <div class="table-scroll"><table>
        <thead><tr><th>Student</th><th>Course</th><th>Category</th><th>Portal account</th><th>Actions</th></tr></thead>
        <tbody><?php foreach($rows as $r): ?>
        <tr><td><b><?=h($r['student_name'])?></b><small class="block"><?=h($r['student_id'])?></small></td>
        <td><?=h($r['course'])?><small class="block"><?=h($r['academic_year']?:'—')?></small></td>
        <td><?=h($r['category'])?></td><td><?=$r['registered']?'Registered':'Registration needed'?></td>
        <td><a href="students.php?edit=<?=$r['id']?>">Edit</a>
        <?php if(!$r['applied'] && !$r['registered']): ?>
        <form method="post"><?=token()?><input type="hidden" name="action" value="delete"><input type="hidden" name="record_id" value="<?=$r['id']?>">
        <details><summary>Delete</summary><button class="link-danger" name="confirm_delete" value="1">Confirm deletion</button></details></form>
        <?php endif; ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php if(!$rows): ?><p class="empty">No matching student records.</p><?php endif; ?>
</section>
<?php endif; ?>
<div class="parallel">
<section class="panel" id="entry">
<h2><?=$edit?'Edit student':'Add student'?></h2>
<form method="post" class="fields">
    <?=token()?><input type="hidden" name="action" value="<?=$edit?'update':'create'?>"><input type="hidden" name="record_id" value="<?=$edit['id']??0?>">
    <label>Student ID<input name="student_id" maxlength="40" required value="<?=h($edit['student_id']??'')?>" <?=$demo?'readonly':''?>></label>
    <label>Full name<input name="student_name" maxlength="150" required value="<?=h($edit['student_name']??'')?>" <?=$demo?'readonly':''?>></label>
    <label>Course<input name="course" maxlength="100" required placeholder="e.g. BCA" value="<?=h($edit['course']??'')?>"></label>
    <label>Academic year<input name="academic_year" maxlength="30" placeholder="2026-27" value="<?=h($edit['academic_year']??'')?>"></label>
    <label class="span">Category<select name="category" required><option value="">Select a category</option>
    <?php foreach(CATEGORIES as $c): ?><option <?=($edit['category']??'')===$c?'selected':''?>><?=h($c)?></option><?php endforeach; ?></select></label>
    <div class="actions span"><button class="btn">Save student</button><?php if($edit): ?><a href="students.php">Cancel</a><?php endif; ?></div>
</form></section>
<section class="panel rule">
    <div class="kicker">Current eligibility</div><h3><?=h(active_rule_value($pdo,'ELIGIBLE_CATEGORY')??'College Staff Member')?></h3>
    <p><?=$edit?'Saving a record checks an open application again. Changing the category requires a new review.':'After you add a record, the student can create their login using the same name and ID on the registration page.'?></p>
    <?php if($demo): ?><p>The demo name and ID are fixed so the sample files continue to match.</p><?php endif; ?>
</section></div>
<?php require __DIR__.'/includes/footer.php'; ?>
