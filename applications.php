<?php
require_once __DIR__.'/config.php'; require_once __DIR__.'/engine2_data_structures/rule_engine.php'; require_login(); verify_csrf();
$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $sid=(int)($_POST['student_id']??0);$date=$_POST['application_date']??date('Y-m-d');
 submit_application($pdo,$sid,$date,(int)$_SESSION['admin_id']);
 header('Location: applications.php');exit;
}
$students=$pdo->query("SELECT id,student_id,student_name,category FROM students WHERE id NOT IN (SELECT student_id FROM applications) ORDER BY student_name")->fetchAll();
$apps=$pdo->query("SELECT a.*,s.student_id,s.student_name FROM applications a JOIN students s ON s.id=a.student_id ORDER BY a.id DESC")->fetchAll();
$pageTitle='Applications';
require __DIR__.'/includes/header.php';
?>
<section class="panel">
    <div class="row"><h2>Application register</h2><a class="btn" href="#new"><?=icon('plus')?>New application</a></div>
    <?php if(!$apps): ?><div class="empty">No applications submitted yet.</div><?php else: ?>
    <div class="table-scroll"><table>
        <thead><tr><th>Student</th><th>Reference</th><th>Category</th><th>Status</th><th>Open</th></tr></thead>
        <tbody><?php foreach($apps as $a): ?>
        <tr><td><b><?=h($a['student_name'])?></b><small class="block"><?=h($a['student_id'])?></small></td>
            <td><?=h($a['reference_no'])?><small class="block"><?=nice_date($a['application_date'])?></small></td>
            <td><?=h($a['applicant_category'])?></td><td><?=badge($a['status'])?></td>
            <td><?php if ($a['status']==='Not Eligible'): ?><a href="students.php?q=<?=urlencode($a['student_id'])?>">Student</a>
            <?php else: ?><a href="documents.php?id=<?=$a['id']?>">Documents</a><a class="block" href="decisions.php?id=<?=$a['id']?>">Decision</a><?php endif; ?></td>
        </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<section class="panel" id="new">
<h2>New application</h2>
<?php if ($students): ?>
<p>Only students without an application appear here. The eligible category is <b><?=h(active_rule_value($pdo,'ELIGIBLE_CATEGORY')??'College Staff Member')?></b>.</p>
<form method="post" class="inline-search"><?=token()?>
    <label class="grow">Student<select name="student_id" required><option value="">Choose a student</option>
    <?php foreach($students as $s): ?><option value="<?=$s['id']?>"><?=h($s['student_id'].' · '.$s['student_name'].' · '.$s['category'])?></option><?php endforeach; ?></select></label>
    <label>Application date<input type="date" name="application_date" value="<?=date('Y-m-d')?>" max="<?=date('Y-m-d')?>" required></label>
    <button class="btn">Create application</button>
</form>
<p class="small">The student must use their portal to upload documents. A student without a login can register with their existing ID and name.</p>
<?php else: ?><p>Every registered student already has an application. <a href="students.php">Add a student</a></p><?php endif; ?>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
