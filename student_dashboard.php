<?php
require_once __DIR__.'/config.php';
require_student();
require_once __DIR__.'/includes/uploads.php';
$pdo=db();
$sid=(int)$_SESSION['student_record_id'];
$student=select_row('SELECT * FROM students WHERE id=?',[$sid]);
if (!$student) go('logout.php');
$demo=$student['student_id']===STUDENT_LOGIN;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if (isset($_POST['create_application'])) submit_application($pdo,$sid,date('Y-m-d'),null);
    elseif (isset($_POST['samples']) || isset($_POST['upload_document'])) attach_files($pdo,$sid,isset($_POST['samples']));
    go('student_dashboard.php');
}
$app=select_row('SELECT * FROM applications WHERE student_id=?',[$sid]);
$status=$app['status']??'';
$closed=in_array($status,['Approved','Rejected'],true);
$docs=[];
if ($app && $status!=='Not Eligible') {
    $q=$pdo->prepare('SELECT d.*,t.document_name FROM application_documents d JOIN document_types t ON d.document_type_id=t.id WHERE d.application_id=? ORDER BY d.id');
    $q->execute([$app['id']]);
    $docs=$q->fetchAll();
}
$total=count($docs);
$uploaded=count(array_filter(array_column($docs,'stored_name')));
$received=count(array_filter($docs,fn($d)=>$d['status']==='Received'));
$working=$status==='Pending Verification';
$step=!$app?1:($closed?5:($uploaded<$total?2:($received<$total?3:4)));
$pageTitle='My application';
require __DIR__.'/includes/student_header.php';
?>
<?php if($status!=='Not Eligible'): ?>
<section class="panel steps" aria-label="Application progress">
    <?php foreach([1=>'Apply',2=>'Documents',3=>'Verification',4=>'Decision'] as $i=>$label): ?>
    <span class="<?=$i<$step?'past':($step===$i?'now':'')?>"><i><?=$i<$step?icon('check'):$i?></i><?=$label?></span>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<section class="panel">
    <div class="row"><h2><?=h($student['student_name'])?></h2><?=badge($status?:'Not submitted')?></div>
    <dl class="details">
    <?php foreach(['Student ID'=>'student_id','Course'=>'course','Academic year'=>'academic_year','Category'=>'category'] as $label=>$key): ?>
        <div><dt><?=$label?></dt><dd><?=h($student[$key]?:'—')?></dd></div>
    <?php endforeach; ?>
    </dl>
    <?php if (!$app): ?>
        <div class="notice">The eligible category is <b><?=h(active_rule_value($pdo,'ELIGIBLE_CATEGORY')??'College Staff Member')?></b>. Check your details before applying.</div>
        <form method="post"><?=token()?><button class="btn" name="create_application" value="1">Apply for fee concession <?=icon('arrow')?></button></form>
    <?php else: ?>
        <dl class="details">
            <div><dt>Reference</dt><dd><?=h($app['reference_no'])?></dd></div>
            <div><dt>Submitted</dt><dd><?=nice_date($app['application_date'])?></dd></div>
            <?php if($closed): ?>
                <div><dt>Decision date</dt><dd><?=nice_date($app['decision_date'])?></dd></div>
                <div><dt>Concession amount</dt><dd><?=rupees($app['concession_amount'])?></dd></div>
            <?php endif; ?>
        </dl>
<?php if ($app['status']==='Approved'): ?><a class="btn" href="approval.php?id=<?=$app['id']?>">Download approval PDF</a><?php endif; ?>
        <?php if ($status==='Not Eligible'): ?><div class="alert danger">Your category did not match the eligibility rule. Ask the administrator to check your student record.</div>
        <?php elseif ($closed): ?><p>Final decision recorded by <b><?=h($app['approving_authority'])?></b>. Your documents are now read-only.</p>
        <?php elseif ($received===$total): ?><p>All documents have been verified. Your application is awaiting a decision.</p>
        <?php elseif ($uploaded===$total): ?><p>All documents are attached. Check below for remarks from the administrator.</p>
        <?php else: ?><p>Attach a file for each missing document below.</p><?php endif; ?>
    <?php endif; ?>
</section>
<?php if ($docs): ?>
<section class="panel">
    <div class="row"><h2>Required documents</h2><b><?=$uploaded?> of <?=$total?> attached</b></div>
    <?php if ($working): ?>
        <?php if ($demo && $uploaded<$total): ?>
        <form class="row notice" method="post"><?=token()?><span>Fill the missing entries with the included STU001 files.</span>
        <button class="btn" name="samples" value="1"><?=icon('upload')?> Attach sample PDFs</button></form>
        <?php endif; ?>
        <p class="muted">PDF, JPG or PNG · Up to 5 MB per file, subject to your PHP upload limit (<?=h(ini_get('upload_max_filesize'))?>).</p>
    <?php endif; ?>
    <?php foreach ($docs as $d): ?>
    <div class="doc">
        <div><div class="pair"><h4><?=h($d['document_name'])?></h4><?=badge($d['status']==='Received'?'Received':($d['stored_name']?'Submitted':'Missing'))?></div>
            <?php if ($d['stored_name']): ?><a class="block" target="_blank" rel="noopener" href="download_document.php?id=<?=$d['id']?>"><?=h($d['original_name'])?></a><?php endif; ?>
            <?php if ($d['remarks']): ?><p class="small"><b>Admin remarks</b> · <?=h($d['remarks'])?></p><?php endif; ?>
        </div>
        <?php if($d['status']==='Pending' && $working): ?>
        <form method="post" enctype="multipart/form-data" class="pair">
            <?=token()?><input type="hidden" name="document_id" value="<?=$d['id']?>">
            <input type="file" name="document" aria-label="<?=h($d['document_name'])?>" accept=".pdf,.jpg,.jpeg,.png" required>
            <button class="btn outline" name="upload_document" value="1"><?=$d['stored_name']?'Replace':'Upload'?></button>
        </form>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
