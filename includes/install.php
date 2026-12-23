<?php
if (!isset($pdo)) exit;
$server=$pdo;
    $sql = file_get_contents(__DIR__.'/../engine1_dbms/schema.sql');
    if (!$sql) throw new RuntimeException('Missing schema');
    // Execute SQL statements while respecting MySQL DELIMITER directives used for the trigger.
    $delimiter = ';';
    $buffer = '';
    foreach (preg_split('/\r?\n/', $sql) as $line) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
            $delimiter = $m[1];
            continue;
        }
        $buffer .= $line . "\n";
        $trimmed = rtrim($buffer);
        if ($trimmed !== '' && str_ends_with($trimmed, $delimiter)) {
            $statement = trim(substr($trimmed, 0, -strlen($delimiter)));
            if ($statement !== '') $server->exec($statement);
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') $server->exec(trim($buffer));

// Create the two local demonstration accounts once, during installation.
$pdo->beginTransaction();
try {
    if (!$pdo->query('SELECT id FROM admins LIMIT 1')->fetchColumn()) {
        $pdo->prepare("INSERT INTO admins(username,password_hash,full_name) VALUES(?,?,'Administrator')")
            ->execute([ADMIN_LOGIN,password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT)]);
        $pdo->prepare("INSERT INTO students(student_id,student_name,course,academic_year,category)
            VALUES(?,'Demo Student','BCA','2026-27','College Staff Member')")->execute([STUDENT_LOGIN]);
        $studentId=$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO student_accounts(student_record_id,email,password_hash) VALUES(?,?,?)")
            ->execute([$studentId,STUDENT_EMAIL,password_hash(STUDENT_PASSWORD, PASSWORD_DEFAULT)]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
$pdo->exec('CREATE TABLE IF NOT EXISTS installation (version INT PRIMARY KEY)');
