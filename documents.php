<?php
require_once __DIR__.'/config.php';require_login();verify_csrf();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $app=(int)field('application_id');$doc=(int)field('document_id');$status=field('status')==='Received'?'Received':'Pending';
 $pdo->beginTransaction();
 $cur=$pdo->prepare("SELECT status FROM applications WHERE id=? FOR UPDATE");
 $cur->execute([$app]);
 $state=$cur->fetchColumn();
 $q=$pdo->prepare("SELECT stored_name FROM application_documents WHERE id=? AND application_id=? FOR UPDATE");
 $q->execute([$doc,$app]);$file=$q->fetch();
 if(!$file || !in_array($state,['Pending Verification','Ready for Authorized Review'],true)){
     flash('This record is locked.','danger');
 }elseif($status==='Received' && (!$file['stored_name'] || !is_file(__DIR__.'/uploads/private/'.basename($file['stored_name'])))){
     flash('The student must upload this document first.','danger');
 }elseif(($file['stored_name']??'')!==($_POST['version']??'')){
     flash('The upload changed. Open the latest file before saving.','danger');
 }else{
     $pdo->prepare("UPDATE application_documents SET status=?,remarks=? WHERE id=? AND application_id=?")->execute([$status,trim($_POST['remarks']??''),$doc,$app]);
     $pending=(int)$pdo->query("SELECT COUNT(*) FROM application_documents WHERE application_id=$app AND status='Pending'")->fetchColumn();
     $pdo->prepare("UPDATE applications SET status=? WHERE id=?")->execute([$pending?'Pending Verification':'Ready for Authorized Review',$app]);
     flash($pending?'Document updated.':'All documents verified. Open Decisions.');
 }
 $pdo->commit();
 header('Location: documents.php?id='.$app);exit;
}
$apps=$pdo->query("SELECT a.id,a.reference_no,a.status,s.student_name,s.student_id FROM applications a JOIN students s ON s.id=a.student_id ORDER BY a.id DESC")->fetchAll();
$selected=(int)($_GET['id']??($apps[0]['id']??0));
$current=select_row('SELECT a.*,s.student_name,s.student_id AS code FROM applications a JOIN students s ON a.student_id=s.id WHERE a.id=?',[$selected]);
$q=$pdo->prepare('SELECT d.*,t.document_name FROM application_documents d JOIN document_types t ON t.id=d.document_type_id WHERE d.application_id=? ORDER BY d.id');
$q->execute([$selected]);
$docs=$q->fetchAll();
$received=count(array_filter($docs,fn($d)=>$d['status']==='Received'));
$open=in_array($current['status']??'',['Pending Verification','Ready for Authorized Review'],true);
$pageTitle='Document verification';
require __DIR__.'/includes/header.php';
selector($apps,$selected);
?>
<?php if ($current): ?>
<section class="panel">
    <div class="row">
        <div><h2><?=h($current['student_name'])?> · <?=h($current['code'])?></h2><p class="small"><?=h($current['reference_no'])?> · <?=h($current['applicant_category'])?></p></div>
        <?=badge($current['status'])?>
    </div>
    <?php if ($current['status']==='Not Eligible'): ?>
        <p>Check the <a href="students.php?q=<?=urlencode($current['code'])?>">student category</a> before reviewing documents.</p>
    <?php elseif ($docs): ?>
        <div class="row"><b><?=$received?> of <?=count($docs)?> received</b><a class="btn <?=$received<count($docs)?'outline':''?>" href="decisions.php?id=<?=$selected?>">Open decisions <?=icon('arrow')?></a></div>
        <?php foreach($docs as $d): ?>
        <div class="doc">
            <div class="stack">
                <div class="pair"><h4><?=h($d['document_name'])?></h4><?=badge($d['status'])?></div>
                <?php if($d['stored_name']): ?>
                <div><a href="download_document.php?id=<?=$d['id']?>" target="_blank" rel="noopener"><?=icon('file')?> <?=h($d['original_name'])?></a><small class="block">Uploaded <?=nice_date($d['uploaded_at'])?></small></div>
                <?php else: ?><p class="small">Waiting for the student to upload this document.</p><?php endif; ?>
                <?php if(!$open && $d['remarks']): ?><p><?=h($d['remarks'])?></p><?php endif; ?>
            </div>
            <?php if($open): ?>
            <form method="post" class="stack">
                <?=token()?>
                <input type="hidden" name="application_id" value="<?=$selected?>">
                <input type="hidden" name="document_id" value="<?=$d['id']?>">
                <input type="hidden" name="version" value="<?=h($d['stored_name'])?>">
                <input name="remarks" aria-label="Remarks for <?=h($d['document_name'])?>" maxlength="255" placeholder="Optional remarks for the student" value="<?=h($d['remarks'])?>">
                <div class="pair">
                    <?php if ($d['stored_name']): ?><button class="btn" name="status" value="Received"><?=icon('check')?> <?=$d['status']==='Received'?'Save remarks':'Mark received'?></button><?php endif; ?>
                    <button class="btn outline" name="status" value="Pending"><?=$d['status']==='Received'?'Reopen':($d['stored_name']?'Keep pending':'Send reminder')?></button>
                </div>
            </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if ($open): ?><p class="small">Open each file before marking it received. To request a correction, enter remarks and keep the file pending or reopen it.</p><?php endif; ?>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
