<?php
require __DIR__.'/config.php';
require_student();
verify_csrf();
$pdo=db();
$id=(int)$_SESSION['student_record_id'];
$s=select_row('SELECT s.*,a.email,a.password_hash FROM students s JOIN student_accounts a ON s.id=a.student_record_id WHERE s.id=?',[$id]);
if (!$s) go('logout.php');
$demo=$s['student_id']===STUDENT_LOGIN;
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST' && !$demo) {
    $name=field('full_name');
    $email=strtolower(field('email'));
    $new=$_POST['new_password']??'';
    if (!$name || strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter a valid name and email address.';
    elseif ($new!=='' && (strlen($new)<8 || strlen($new)>72)) $error='Choose a password between 8 and 72 bytes.';
    elseif ($new!=='' && !password_verify($_POST['current_password']??'',$s['password_hash'])) $error='Enter your current password to change it.';
    else try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE students SET student_name=? WHERE id=?')->execute([$name,$id]);
        $pdo->prepare('UPDATE student_accounts SET email=?,password_hash=? WHERE student_record_id=?')
            ->execute([$email,$new!==''?password_hash($new,PASSWORD_DEFAULT):$s['password_hash'],$id]);
        $pdo->commit();
        $_SESSION['student_name']=$name;
        $_SESSION['student_email']=$email;
        flash('Profile updated successfully.');
        go('student_profile.php');
    } catch(PDOException $e) {
        if($pdo->inTransaction()) $pdo->rollBack();
        $error=$e->getCode()==='23000'?'That email is already registered.':'Unable to update the profile.';
    }
}
$pageTitle='My profile';
require __DIR__.'/includes/student_header.php';
?>
<section class="panel">
<?php if ($error): ?><div class="alert danger"><?=h($error)?></div><?php endif; ?>
<?php if ($demo): ?><p class="notice">The demo login stays the same for every session. <a href="student_register.php">Create a separate account</a> to use your own details.</p><?php endif; ?>
<form class="fields" method="post"><?=token()?>
<label>Full name<input name="full_name" maxlength="150" required value="<?=h($s['student_name'])?>" <?=$demo?'readonly':''?>></label>
<label>Email<input type="email" maxlength="190" name="email" required value="<?=h($s['email'])?>" <?=$demo?'readonly':''?>></label>
<label>Student ID<input value="<?=h($s['student_id'])?>" readonly></label>
<label>Course<input value="<?=h($s['course'])?>" readonly></label>
<?php if(!$demo): ?>
<label>Current password<input type="password" name="current_password" autocomplete="current-password" placeholder="Only for password changes"></label>
<label>New password<input type="password" name="new_password" minlength="8" maxlength="72" placeholder="Leave blank to keep your password" autocomplete="new-password"></label>
<div class="span"><button class="btn">Save profile</button></div>
<?php endif; ?>
</form></section>
<?php require __DIR__.'/includes/footer.php'; ?>
