<?php
if(!isset($role)) exit;
require_once __DIR__.'/../config.php';
$admin=$role==='admin';
$login=$admin ? ADMIN_LOGIN : STUDENT_LOGIN;
$demoPassword=$admin ? ADMIN_PASSWORD : STUDENT_PASSWORD;
$portal=$admin?'Admin':'Student';
$error='';
$input=$admin?'username':'identity';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $demo=field('demo')==='1';
    $identity=$demo ? $login : field($input);
    $password=$demo ? $demoPassword : ($_POST['password']??'');
    // The shortcut and the form both use the same password verification.
    if ($admin) {
        $account=select_row("SELECT * FROM admins WHERE username=? AND active=1",[$identity]);
    } else {
        $account=select_row("SELECT sa.*,s.student_name FROM student_accounts sa JOIN students s ON s.id=sa.student_record_id
            WHERE (sa.email=? OR s.student_id=?) AND sa.active=1",[$identity,$identity]);
    }
    if ($account && is_string($password) && strlen($password)<=72 && password_verify($password,$account['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION=['last_activity'=>time()];
        if ($admin) {
            $_SESSION['admin_id']=$account['id'];
            $_SESSION['admin_name']=$account['full_name'];
            go('../dashboard.php');
        }
        $_SESSION['student_account_id']=$account['id'];
        $_SESSION['student_record_id']=$account['student_record_id'];
        $_SESSION['student_name']=$account['student_name'];
        $_SESSION['student_email']=$account['email'];
        go('../student_dashboard.php');
    }
    $error=$admin?'Check your admin username and password, or use the demo below.':'Check your student ID or email and password, or use the demo below.';
}
public_start($portal.' login');
?>
<main class="auth <?=$role?>">
    <section class="scene">
        <div class="kicker">KLE Technology</div>
        <h2>Tuition Fee<br>Concession Register</h2>
        <p><?=$admin?'Review student documents and record decisions.':'Apply, upload documents and check your status.'?></p>
    </section>
    <section class="loginform stack">
        <div class="pair"><span class="tile"><?=icon($admin?'shield':'cap')?></span><h1><?=$portal?> login</h1></div>
        <?php if($error): ?><div class="alert danger" role="alert"><?=h($error)?></div><?php endif; ?>
        <form method="post" class="stack">
            <?=token()?>
            <label><?=$admin?'Username':'Student ID or email'?><input name="<?=$input?>" required autocomplete="username" value="<?=h(field($input))?>" placeholder="<?=h($login)?>"></label>
            <label>Password<input name="password" type="password" required autocomplete="current-password" placeholder="Enter your password"></label>
            <button class="btn">Sign in <?=icon('arrow')?></button>
        </form>
        <div class="demo">
            <p>Demo login &nbsp; <b><?=h($login)?></b> &nbsp; / &nbsp; <b><?=h($demoPassword)?></b></p>
            <?=demo_form($role)?>
        </div>
        <div class="row small">
            <a href="../<?=$admin?'student':'admin'?>/login.php"><?=$admin?'Student':'Admin'?> login</a>
            <?php if(!$admin): ?><a href="../student_register.php">Create account</a><?php else: ?><a href="../index.php">Home</a><?php endif; ?>
        </div>
    </section>
</main>
<?php public_end(); ?>
