<?php
require_once __DIR__.'/config.php';require_login();verify_csrf();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=(int)field('application_id');$decision=$_POST['decision']??'';$amount=trim($_POST['amount']??'');$authority=trim($_POST['authority']??'');$confirmed=isset($_POST['amount_confirmed'])?1:0;
 $pdo->beginTransaction();
 $st=$pdo->prepare("SELECT * FROM applications WHERE id=? FOR UPDATE");$st->execute([$id]);$a=$st->fetch();
 $pending=$pdo->prepare("SELECT stored_name,status FROM application_documents WHERE application_id=? FOR UPDATE");
 $pending->execute([$id]); $rows=$pending->fetchAll();
 $pending=!$rows || array_filter($rows,fn($d)=>$d['status']!=='Received' || !$d['stored_name'] || !is_file(__DIR__.'/uploads/private/'.basename($d['stored_name'])));
 if(!$a) flash('Application not found.','danger');
 elseif(!in_array($a['status'],['Pending Verification','Ready for Authorized Review'],true)) flash('This application is locked.','danger');
 elseif($decision==='Approved' && check_application_rules(['category'=>$a['applicant_category']],$pdo)) flash('The category no longer meets the current rule.','danger');
 elseif($decision==='Rejected' && $amount!=='') flash('Leave the amount blank for rejection.','danger');
 elseif(!in_array($decision,['Approved','Rejected'],true)) flash('Choose an official decision.','danger');
 elseif($decision==='Approved' && ($pending || $a['status']!=='Ready for Authorized Review')) flash('Approval blocked: one or more required documents are still pending.','danger');
 elseif(!$authority) flash('Enter the authorized approving authority.','danger');
 elseif($amount!=='' && (!preg_match('/^[0-9]{1,8}(?:[.][0-9]{1,2})?$/D',$amount) || (float)$amount<0 || !$confirmed)) flash('Confirm a valid amount up to 99,999,999.99.','danger');
 else {
  if($amount==='') $confirmed=0;
  $val=$amount===''?null:(float)$amount;
  $pdo->prepare("UPDATE applications SET status=?,decision_date=CURDATE(),approving_authority=?,concession_amount=?,amount_confirmed=?,decided_by=? WHERE id=?")->execute([$decision,$authority,$val,$confirmed,$_SESSION['admin_id'],$id]);
  if ($decision==='Approved') {
      require_once __DIR__.'/includes/letters.php';
      if (!letter_for($id)) throw new RuntimeException('Unable to create approval letter');
      flash('Authorized decision saved. The approval PDF is ready.');
  } else flash('Authorized decision saved.');
 }
 $pdo->commit();
 header('Location: decisions.php?id='.$id);exit;
}
$apps=$pdo->query("SELECT a.*,s.student_name,s.student_id,(SELECT COUNT(*) FROM application_documents d WHERE d.application_id=a.id AND d.status='Pending') pending_docs FROM applications a JOIN students s ON s.id=a.student_id ORDER BY a.id DESC")->fetchAll();
$selected=(int)($_GET['id']??($apps[0]['id']??0));
$current=null;
foreach($apps as $a) if ((int)$a['id']===$selected) $current=$a;
$pageTitle='Decisions';
require __DIR__.'/includes/header.php';
selector($apps,$selected);
?>
<?php if ($current): ?>
<section class="panel">
    <div class="row"><h2><?=h($current['student_name'])?> · <?=h($current['student_id'])?></h2><?=badge($current['status'])?></div>
    <div class="row"><p><?=h($current['reference_no'])?> · <?=h($current['applicant_category'])?></p><a href="documents.php?id=<?=$selected?>">View documents</a></div>
    <?php if (in_array($current['status'],['Pending Verification','Ready for Authorized Review'],true)):
        $ready=$current['status']==='Ready for Authorized Review' && !$current['pending_docs'];
        $eligible=!check_application_rules(['category'=>$current['applicant_category']],$pdo); ?>
        <?php if (!$eligible): ?><p class="alert danger">This category no longer meets the active eligibility rule.</p>
        <?php elseif (!$ready): ?><p class="notice">Verify all documents before approval. <?=$current['pending_docs']?> pending.</p><?php endif; ?>
        <form method="post" class="fields">
            <?=token()?><input type="hidden" name="application_id" value="<?=$current['id']?>">
            <label>Decision<select name="decision" required><option value="">Choose a decision</option><option <?=$ready&&$eligible?'':'disabled'?>>Approved</option><option>Rejected</option></select></label>
            <label>Approving authority<input name="authority" maxlength="150" required placeholder="e.g. Principal"></label>
            <label>Concession amount (₹, optional)<input type="number" min="0" max="99999999.99" step="0.01" name="amount" placeholder="Leave blank for rejection"></label>
            <label class="check"><input type="checkbox" name="amount_confirmed" value="1">I confirm the amount entered.</label>
            <div class="actions span"><button class="btn">Save decision</button><small>Check your entries. A saved decision is final.</small></div>
        </form>
    <?php elseif ($current['status']==='Not Eligible'): ?><p>This application does not meet the eligibility rule. <a href="students.php?q=<?=urlencode($current['student_id'])?>">Check the student record</a>.</p>
    <?php else: ?>
        <dl class="details"><div><dt>Decision date</dt><dd><?=nice_date($current['decision_date'])?></dd></div><div><dt>Authority</dt><dd><?=h($current['approving_authority'])?></dd></div><div><dt>Concession amount</dt><dd><?=rupees($current['concession_amount'])?></dd></div></dl>
    <?php endif; ?>
<?php if ($current['status']==='Approved'): ?><a class="btn" href="approval.php?id=<?=$current['id']?>">Download approval PDF</a><?php endif; ?>
    <a href="reports.php?q=<?=h($current['reference_no'])?>">View report →</a>
</section>
<?php endif; ?>
<section class="panel">
<h3>Decision history</h3>
<?php $history=array_filter($apps,fn($a)=>$a['decision_date']!==null);
if (!$history): ?><p>No final decisions yet.</p>
<?php else: ?><div class="table-scroll"><table>
<thead><tr><th>Reference</th><th>Student</th><th>Status</th><th>Authority</th><th>Decision date</th><th>Amount</th></tr></thead>
<tbody><?php foreach ($history as $a): ?>
<tr><td><a href="decisions.php?id=<?=$a['id']?>"><?=h($a['reference_no'])?></a></td><td><?=h($a['student_name'])?></td><td><?=badge($a['status'])?></td><td><?=h($a['approving_authority'])?></td><td><?=nice_date($a['decision_date'])?></td><td><?=rupees($a['concession_amount'])?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
