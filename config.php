<?php
// Standard XAMPP settings. Only change these for a customized local installation.
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'tfc_coursework_v3';

const ADMIN_LOGIN = 'admin';
const ADMIN_PASSWORD = 'Admin@2026';
const STUDENT_LOGIN = 'STU001';
const STUDENT_EMAIL = 'student@example.com';
const STUDENT_PASSWORD = 'Student@2026';
const CATEGORIES = ['College Staff Member','Regular Student','Other'];

date_default_timezone_set('Asia/Kolkata');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'none'; form-action 'self'; frame-ancestors 'self'; base-uri 'none'");

// The built-in accounts are intended only for a local demonstration.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1','::ffff:127.0.0.1'], true)) {
    http_response_code(403);
    exit('This classroom project opens only on localhost.');
}

const ROOT_DIR = __DIR__;
define('ROOT_LINK', in_array(basename(dirname($_SERVER['SCRIPT_NAME'])), ['student','admin'], true) ? '../' : '');
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function field(string $key, string $fallback=''): string {
    $v = $_POST[$key] ?? $fallback;
    return is_string($v) ? trim($v) : '';
}
function go(string $url): void {
    header('Location: '.$url, true, 303);
    exit;
}
function problem(string $message, int $code=400): void {
    http_response_code($code);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fee register</title><link rel="stylesheet" href="'.ROOT_LINK.'assets/style.css"><main class="narrow"><section class="panel stack"><strong>Tuition Fee Concession Register</strong><p>'.h($message).'</p><a class="btn" href="'.ROOT_LINK.'index.php">Return home</a></section></main></html>';
    exit;
}
set_exception_handler(function(Throwable $e){
    error_log('Fee register: '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
    problem('We could not save this request. Reopen the register and check the latest status. If this continues, see the Apache error log in XAMPP.',500);
});
ini_set('session.use_strict_mode','1');
session_name('KLEFEESV3');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
if (!session_start()) problem('Check that PHP can write to the XAMPP temporary folder.',503);
if (time() - ($_SESSION['last_activity'] ?? time()) > 1800) {
    $_SESSION=[];
    session_regenerate_id(true);
}
$_SESSION['last_activity']=time();

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $dsn='mysql:host='.DB_HOST.';port='.DB_PORT.';charset=utf8mb4';
        $pdo = new PDO($dsn,DB_USER,DB_PASS,[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,
            PDO::ATTR_TIMEOUT=>4
        ]);
        $pdo->exec("SET time_zone='+05:30'");
        try {
            $pdo->exec('USE '.DB_NAME);
        } catch(PDOException $e) {
            if (($e->errorInfo[1]??0)!==1049) throw $e;
            $pdo->exec('CREATE DATABASE IF NOT EXISTS '.DB_NAME.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE '.DB_NAME);
        }
        if (!$pdo->query("SHOW TABLES LIKE 'installation'")->fetchColumn()) {
            $lock=$pdo->query("SELECT GET_LOCK('tfc_coursework_v3_install',12)")->fetchColumn();
            if (!$lock) throw new RuntimeException('Installation busy');
            try {
                if (!$pdo->query("SHOW TABLES LIKE 'installation'")->fetchColumn()) require ROOT_DIR.'/includes/install.php';
            } finally {
                $pdo->query("SELECT RELEASE_LOCK('tfc_coursework_v3_install')")->fetchColumn();
            }
        }
    }
    return $pdo;
}
function select_row(string $sql,array $params=[]): array {
    $stmt=db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: [];
}
function logged_in(): bool { return isset($_SESSION['admin_id']); }
function student_logged_in(): bool { return isset($_SESSION['student_account_id']); }
function require_login(): void {
    if (!logged_in()) go('admin/login.php');
}
function require_student(): void {
    if (!student_logged_in()) go('student/login.php');
}
function flash(string $text,string $type='success'): void {
    $_SESSION['flash']=['message'=>$text,'type'=>$type];
}
function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function token(): string {
    return '<input type="hidden" name="csrf" value="'.csrf_token().'">';
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD']!=='POST') return;
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH']??0)>0) problem('This upload exceeds the PHP limit. Try a smaller file.');
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],field('csrf'))) {
        problem('This form expired or the active account changed. Open a fresh page and try again.',403);
    }
}
function valid_date(string $date): bool {
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$date)) return false;
    $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    return $parsed && $parsed->format('Y-m-d')===$date && $date>='1000-01-01';
}
require_once ROOT_DIR.'/engine2_data_structures/rule_engine.php';
require_once ROOT_DIR.'/includes/views.php';
if (!in_array('mysql',PDO::getAvailableDrivers(),true)) problem('Enable pdo_mysql in XAMPP PHP and restart Apache.',503);
try {
    db();
} catch(Throwable $e) {
    error_log('Fee register setup: '.$e->getMessage());
    $reason=$e instanceof PDOException ? ($e->errorInfo[1]??0) : 0;
    if ($reason===1045 || $reason===1044) problem('MySQL did not accept the database account. Match DB_USER and DB_PASS in config.php to your local MySQL settings.',503);
    if (in_array($reason,[2002,2003])) problem('Start MySQL in XAMPP and try again. If MySQL uses another port, change DB_PORT in config.php.',503);
    problem('Database setup could not finish. Check that you copied the complete fees folder and that MySQL can create tables and triggers. See the Apache error log for details.',503);
}

// A separate table also upgrades existing installations without replacing records.
if (!db()->query("SHOW TABLES LIKE 'approval_letters'")->fetchColumn()) {
    db()->exec("CREATE TABLE IF NOT EXISTS approval_letters (
        application_id INT PRIMARY KEY,
        filename VARCHAR(160) NOT NULL,
        document_pdf MEDIUMBLOB NOT NULL,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (application_id) REFERENCES applications(id)
    ) ENGINE=InnoDB");
}
