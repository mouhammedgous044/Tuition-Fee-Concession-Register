<?php
require_once __DIR__.'/config.php';
require_login();
$pdo=db();
$stats=[
    ['Students','users','students.php','SELECT COUNT(*) FROM students'],
    ['Applications','file','applications.php','SELECT COUNT(*) FROM applications'],
    ['Pending','time','documents.php',"SELECT COUNT(*) FROM applications WHERE status IN ('Pending Verification','Ready for Authorized Review')"],
    ['Approved','done','reports.php?status=Approved',"SELECT COUNT(*) FROM applications WHERE status='Approved'"]
];
$recent=$pdo->query("SELECT a.id,a.reference_no,a.application_date,a.status,s.student_name,s.student_id,
    (SELECT COUNT(stored_name) FROM application_documents WHERE application_id=a.id) AS attached
    FROM applications a JOIN students s ON s.id=a.student_id ORDER BY a.id DESC LIMIT 8")->fetchAll();
$pageTitle='Dashboard';
require __DIR__.'/includes/header.php';
?>
<div class="stats">
<?php foreach ($stats as [$label,$symbol,$link,$sql]): ?>
<a href="<?=$link?>" class="panel stat"><?=$label?><b><?=number_format($pdo->query($sql)->fetchColumn())?></b><span class="tile"><?=icon($symbol)?></span></a>
<?php endforeach; ?>
</div>
<section class="panel">
    <div class="row"><h2>Recent applications</h2><a href="applications.php">All applications →</a></div>
    <?php if(!$recent): ?><div class="empty">No applications yet. <a href="index.php">Switch to the student demo</a> to submit the first one.</div>
    <?php else: ?>
    <div class="table-scroll"><table>
        <thead><tr><th>Student</th><th>Application</th><th>Files</th><th>Status</th><th>Next step</th></tr></thead>
        <tbody><?php foreach($recent as $r): ?>
        <tr>
            <td><b><?=h($r['student_name'])?></b><small class="block"><?=h($r['student_id'])?></small></td>
            <td><?=h($r['reference_no'])?><small class="block"><?=nice_date($r['application_date'])?></small></td>
            <td><?=$r['attached']?></td><td><?=badge($r['status'])?></td>
            <td><?php if($r['status']==='Pending Verification'): ?>
                <a class="btn small" href="documents.php?id=<?=$r['id']?>">Review</a>
            <?php elseif($r['status']==='Ready for Authorized Review'): ?>
                <a class="btn small" href="decisions.php?id=<?=$r['id']?>">Decide</a>
            <?php else: ?><a href="reports.php?q=<?=h($r['reference_no'])?>">Report</a><?php endif; ?></td>
        </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<div class="twocol">
    <section class="panel"><h3>Document verification</h3><p>Open the uploaded files. Mark each one as received or leave a correction for the student.</p><a href="documents.php">Review documents →</a></section>
    <section class="panel"><h3>Reports &amp; search</h3><p>Find a decision by student ID, name or application reference. Filter by status to narrow the results.</p><a href="reports.php">Search the register →</a></section>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
