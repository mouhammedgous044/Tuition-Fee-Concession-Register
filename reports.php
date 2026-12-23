<?php
require __DIR__.'/config.php';
require __DIR__.'/engine2_data_structures/search.php';
require_login();
$q=trim($_GET['q']??'');
$status=trim($_GET['status']??'');
$rows=search_register(db(),$q,$status);
$pageTitle='Reports & search';
require __DIR__.'/includes/header.php';
?>
<section class="panel">
    <form method="get" class="search-row">
        <label class="grow">Find an application<input name="q" value="<?=h($q)?>" placeholder="Student ID, name or reference"></label>
        <label>Status<select name="status"><option value="">All statuses</option>
        <?php foreach(['Pending Verification','Ready for Authorized Review','Approved','Rejected','Not Eligible'] as $s): ?>
        <option <?=$status===$s?'selected':''?>><?=h($s)?></option><?php endforeach; ?></select></label>
        <button class="btn">Search</button><a class="btn outline" href="reports.php">Reset</a>
    </form>
    <div class="row"><h3><?=count($rows)?> <?=count($rows)===1?'application':'applications'?></h3>
    <div><span class="muted">Approved amount</span> &nbsp; <b><?=rupees(array_sum(array_column($rows,'concession_amount')))?></b></div></div>
    <?php if(!$rows): ?><p class="empty">No matching applications. Try a different search or reset the filters.</p>
    <?php else: ?><div class="table-scroll"><table>
    <thead><tr><th>Student</th><th>Reference / date</th><th>Category</th><th>Status</th><th>Decision date</th><th>Amount</th></tr></thead>
    <tbody><?php foreach($rows as $r): ?>
    <tr><td><b><?=h($r['student_name'])?></b><small class="block"><?=h($r['student_id'])?></small></td>
    <td><a href="decisions.php?id=<?=$r['id']?>"><?=h($r['reference_no'])?></a><small class="block"><?=nice_date($r['application_date'])?></small></td>
    <td><?=h($r['applicant_category'])?></td><td><?=badge($r['status'])?></td>
    <td><?=nice_date($r['decision_date'])?><small class="block"><?=h($r['approving_authority'])?></small></td>
    <td><?=rupees($r['concession_amount'])?><?php if ($r['status']==='Approved'): ?><a class="block small" href="approval.php?id=<?=$r['id']?>">Download approval PDF</a><?php endif; ?>
</td></tr>
    <?php endforeach; ?></tbody></table></div>
    <p class="no-print small">Use Ctrl + P to print this report or save it as a PDF.</p>
    <?php endif; ?>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
