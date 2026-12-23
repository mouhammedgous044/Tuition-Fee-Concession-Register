<?php
require_once __DIR__.'/config.php';
public_start('Choose a portal');
?>
<main class="container landing">
    <section class="hero">
        <div class="kicker">Student services</div>
        <h1>Tuition Fee<br>Concession Register</h1>
        <p>Apply for a fee concession or review applications.</p>
    </section>
    <?php show_flash(); ?>
    <div class="twocol choices">
    <?php foreach(['student','admin'] as $role):
        $student=$role==='student';
        $active=$student?student_logged_in():logged_in(); ?>
        <section class="panel choice <?=$role?>">
            <div class="pair"><span class="tile"><?=icon($student?'cap':'shield')?></span>
            <div><h2><?=ucfirst($role)?> portal</h2>
            <p><?=$student?'Apply, upload documents and track your status.':'Verify documents, record decisions and search reports.'?></p></div></div>
            <div class="actions">
            <a class="btn" href="<?=$role?>/login.php"><?=ucfirst($role)?> login <?=icon('arrow')?></a>
            <?=demo_form($role)?>
            </div>
            <?php if($active): ?>
                <a class="small" href="<?=$student?'student_dashboard':'dashboard'?>.php">Return to dashboard →</a>
            <?php elseif($student): ?><div class="small">New student? <a href="student_register.php">Create account</a></div>
            <?php else: ?><div class="small">Demo username <b><?=ADMIN_LOGIN?></b> &nbsp; · &nbsp; Password <b><?=ADMIN_PASSWORD?></b></div><?php endif; ?>
        </section>
    <?php endforeach; ?>
    </div>
    <details class="guide"><summary>How to try the complete workflow</summary>
        <ol>
        <li>Select <b>Use student demo</b> to sign in as STU001. For manual login, use <b>STU001</b> and <b>Student@2026</b>.</li>
        <li>Click <b>Apply for fee concession</b>, then <b>Attach sample PDFs</b>.</li>
        <li>Select <b>Switch portal</b>, then <b>Use admin demo</b>. Choose <b>Review</b> for STU001.</li>
        <li>Open each file, mark it received, then choose <b>Open decisions</b>. Save a decision and select <b>View report</b>.</li>
        <li>Switch back to the student demo to see the result. To try another case, create a new student account.</li>
        </ol>
    </details>
</main>
<?php public_end(); ?>
