<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/engine2_data_structures/rule_engine.php';



$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $sid = trim($_POST['student_id'] ?? '');
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $course=trim($_POST['course']??'');
    $year=trim($_POST['year']??'');
    $category=$_POST['category']??'';
    if (!$course || !$year || strlen($email)>190 || !preg_match('/^[a-zA-Z0-9._\/-]{1,40}$/D',$sid) || strtolower($sid)==='admin' || !in_array($category,CATEGORIES,true) || strlen($pass)>72 || str_contains($sid,'@') || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $sid === '' || strlen($pass) < 8) {
        $error = 'Check all fields. Use a student ID with letters, numbers, dots, dashes, underscores or slashes. Passwords must be 8 to 72 bytes.';
    } elseif ($pass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            // Prevent duplicate email before creating or linking a student record.
            $checkEmail = $pdo->prepare("SELECT id FROM student_accounts WHERE email = ?");
            $checkEmail->execute([$email]);
            if ($checkEmail->fetch()) {
                throw new DomainException('An account already exists with this email address. Please log in instead.');
            }

            // If the roll number already exists, link the account to that record.
            // Otherwise, create a student record from the submitted registration details.
            $findStudent = $pdo->prepare("SELECT id, student_name FROM students WHERE student_id = ? FOR UPDATE");
            $findStudent->execute([$sid]);
            $record = $findStudent->fetch();

            if ($record) {
                if (select_row('SELECT id FROM student_accounts WHERE student_record_id=?',[$record['id']])) {
                    throw new DomainException('This student ID already has an account. Use Student login.');
                }
                if (strcasecmp(trim($record['student_name']), $name) !== 0) {
                    throw new DomainException('This Student ID is already registered with a different name. Please contact the college administrator.');
                }
                $studentRecordId = (int)$record['id'];
            } else {
                $createStudent = $pdo->prepare(
                    "INSERT INTO students (student_id, student_name, course, academic_year, category)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $createStudent->execute([$sid,$name,$course,$year,$category]);
                $studentRecordId = (int)$pdo->lastInsertId();
            }

            $createAccount = $pdo->prepare(
                "INSERT INTO student_accounts (student_record_id, email, password_hash)
                 VALUES (?, ?, ?)"
            );
            $createAccount->execute([
                $studentRecordId,
                $email,
                password_hash($pass, PASSWORD_DEFAULT)
            ]);
            $accountId = (int)$pdo->lastInsertId();

            $pdo->commit();

            // Sign the student in immediately after successful registration.
            session_regenerate_id(true);
            $_SESSION=['last_activity'=>time()];
            $_SESSION['student_account_id'] = $accountId;
            $_SESSION['student_record_id'] = $studentRecordId;
            $_SESSION['student_name'] = $name;
            $_SESSION['student_email'] = $email;

            header('Location: student_dashboard.php');
            exit;
        } catch (DomainException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        } catch (PDOException $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode() === '23000') {
                $error = 'This email or Student ID is already registered. Please log in or use different details.';
            } else {
                error_log('Student registration database error: ' . $e->getMessage());
                $error = 'Unable to create your account. Please check that database setup is complete and try again.';
            }
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            error_log('Student registration error: ' . $e->getMessage());
            $error = 'Check your registration details and retry.';
        }
    }
}
public_start('Student registration');
?>
<main class="narrow">
<section class="panel">
    <div class="row"><h1>Student registration</h1><a href="student/login.php">Student login</a></div>
    <p>Use a unique student ID and email. If the admin already entered your details, use the same name and ID to link your account.</p>
    <?php if($error): ?><div class="alert danger"><?=h($error)?></div><?php endif; ?>
    <form method="post" class="fields">
        <?=token()?>
        <label>Full name<input name="full_name" required maxlength="150" autocomplete="name" value="<?=h(field('full_name'))?>"></label>
        <label>Student ID<input name="student_id" required maxlength="40" placeholder="e.g. STU002" value="<?=h(field('student_id'))?>"></label>
        <label>Email<input type="email" name="email" required maxlength="190" autocomplete="email" value="<?=h(field('email'))?>"></label>
        <label>Course<input name="course" maxlength="100" placeholder="e.g. BCA" required value="<?=h(field('course'))?>"></label>
        <label>Academic year<input name="year" maxlength="30" required value="<?=h(field('year','2026-27'))?>"></label>
        <label>Category<select name="category" required><option value="">Select a category</option>
        <?php foreach(CATEGORIES as $c): ?><option <?=field('category')===$c?'selected':''?>><?=h($c)?></option><?php endforeach; ?></select></label>
        <label>Password<input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="At least 8 characters"></label>
        <label>Confirm password<input type="password" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <p class="span small">The current eligible category is <b><?=h(active_rule_value(db(),'ELIGIBLE_CATEGORY')??'College Staff Member')?></b>. Existing college records keep their registered course, year and category.</p>
        <div class="actions span"><button class="btn">Create account <?=icon('arrow')?></button><a href="index.php">Cancel</a></div>
    </form>
</section>
</main>
<?php public_end(); ?>
