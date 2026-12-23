<?php
function icon(string $key): string {
    static $paths=[
        'building'=>'M2 9h20L12 3 2 9Zm3 3v6m5-6v6m4-6v6m5-6v6M2 21h20',
        'cap'=>'M2 9l10-5 10 5-10 5L2 9Zm4 3v5q6 5 12 0v-5m4-3v7',
        'shield'=>'M12 2l8 3v6c0 5-3 8-8 11-5-3-8-6-8-11V5l8-3Zm-4 9 3 3 5-5',
        'arrow'=>'M4 12h16m-6-6 6 6-6 6',
        'home'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'users'=>'M13 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M17 4a4 4 0 0 1 0 8m1 3q4 1 4 6',
        'file'=>'M5 2h9l5 5v15H5V2Zm8 0v6h6M9 12h6m-6 5h5',
        'folder'=>'M2 6q0-2 2-2h5l3 3h8q2 0 2 2v9q0 2-2 2H4q-2 0-2-2V6ZM2 10h20',
        'check'=>'M4 12l5 5L20 6',
        'done'=>'M22 12a10 10 0 1 1-10-10 10 10 0 0 1 10 10Zm-14 0 3 3 5-6',
        'rules'=>'M4 6h5m4 0h7M4 12h10m4 0h2M4 18h2m4 0h10M9 4h4v4H9zM14 10h4v4h-4zM6 16h4v4H6z',
        'report'=>'M3 3v18h18M8 16V9m5 7V5m5 11v-4',
        'exit'=>'M10 3H4v18h6m-1-9h12m-5-5 5 5-5 5',
        'upload'=>'M12 16V3m-5 5 5-5 5 5M3 15v5h18v-5',
        'time'=>'M22 12a10 10 0 1 1-10-10 10 10 0 0 1 10 10ZM12 6v6l4 2',
        'switch'=>'M2 7h19l-4-4m5 14H3l4 4',
        'plus'=>'M4 12h16M12 4v16'
    ];
    return '<svg class="ico" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="'.$paths[$key].'"/></svg>';
}
function page_head(string $title,string $class): void { ?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?> | Tuition Fee Concession Register</title>
<link rel="stylesheet" href="<?=ROOT_LINK?>assets/style.css">
</head><body class="<?=$class?>">
<?php }
function brand(): void { ?>
<a class="brand" href="<?=ROOT_LINK?>index.php"><span><?=icon('building')?></span><b>KLE Technology<small>Fee Concession Register</small></b></a>
<?php }
function public_start(string $title): void {
    page_head($title,'public');
    $base=ROOT_LINK; ?>
    <header class="mast"><div class="container row"><?php brand(); ?>
    <div class="pair">
    <?php if(logged_in()||student_logged_in()): ?>
    <a class="small" href="<?=$base.(logged_in()?'dashboard.php':'student_dashboard.php')?>">My dashboard</a>
    <a class="quiet small" href="<?=$base?>logout.php">Log out</a>
    <?php else: ?><span class="local">Local demo</span><?php endif; ?>
    </div></div></header>
    <?php
}
function public_end(): void { ?>
    <footer class="container bottom">Tuition Fee Concession Register &nbsp; · &nbsp; Use sample records only</footer></body></html>
<?php }
function demo_form(string $role): string {
    return '<form method="post" action="'.ROOT_LINK.$role.'/login.php">'.token().'<button class="btn outline full" name="demo" value="1">Use '.$role.' demo</button></form>';
}
function badge(string $status): string {
    $style=['Approved'=>'ok','Received'=>'ok','Ready for Authorized Review'=>'ready','Rejected'=>'bad','Not Eligible'=>'bad','Missing'=>'neutral','Submitted'=>'ready','Pending Verification'=>'pending','Pending'=>'pending'];
    return '<span class="badge '.($style[$status]??'neutral').'">'.h($status).'</span>';
}
function rupees($amount): string {
    return ($amount===null || $amount==='')?'—':'₹'.number_format((float)$amount,2);
}
function nice_date($date): string {
    return $date?date('d M Y',strtotime($date)):'—';
}
function show_flash(): void {
    if ($f=$_SESSION['flash']??null) {
        unset($_SESSION['flash']);
        echo '<div role="status" class="alert '.h($f['type']).'">'.h($f['message']).'</div>';
    }
}
function portal_header(string $title,bool $admin): void {
    $nav=$admin?[
        'dashboard'=>['home','Dashboard'],
        'students'=>['users','Students'],
        'applications'=>['file','Applications'],
        'documents'=>['folder','Document verification'],
        'decisions'=>['done','Decisions'],
        'reports'=>['report','Reports & search'],
        'rules'=>['rules','Eligibility rules']
    ]:['student_dashboard'=>['file','My application'],'student_profile'=>['users','My profile']];
    page_head($title,'inside');
    $role=$admin?'Admin':'Student';
    $current=basename($_SERVER['SCRIPT_NAME'],'.php');
    ?>
    <aside class="sidebar">
        <?php brand() ?>
        <div class="nav-label"><?=$role?> portal</div>
        <nav><?php foreach($nav as $slug=>[$symbol,$label]): ?>
            <a href="<?=$slug?>.php" <?=$current===$slug?'aria-current="page"':''?>><?=icon($symbol)?><?=h($label)?></a>
        <?php endforeach; ?></nav>
        <div class="sidefoot"><span class="local">Local demo</span></div>
    </aside>
    <div class="workspace">
        <header class="toolbar row">
            <span class="username"><span class="avatar"><?=icon($admin?'shield':'cap')?></span><?=h($admin?$_SESSION['admin_name']:$_SESSION['student_name'])?></span>
            <div class="pair"><a class="quiet" href="index.php"><?=icon('switch')?>Switch portal</a>
            <a href="logout.php" class="quiet"><?=icon('exit')?>Log out</a></div>
        </header>
        <main class="content stack">
            <div><div class="kicker"><?=$role?> portal</div><h1><?=h($title)?></h1></div>
            <?php show_flash();
}
function selector(array $apps,int $selected): void { ?>
    <section class="panel">
    <?php if(!$apps): ?><div class="row"><p>No applications yet. Apply from the student portal or add an application.</p><a href="applications.php">Applications →</a></div>
    <?php else: ?>
    <form method="get" class="inline-search">
    <label class="grow">Application<select name="id"><?php foreach($apps as $a): ?>
        <option value="<?=(int)$a['id']?>" <?=$selected===(int)$a['id']?'selected':''?>><?=h($a['student_name'].' · '.$a['student_id'].' · '.$a['reference_no'].' · '.$a['status'])?></option>
    <?php endforeach; ?></select></label><button class="btn outline">Open</button></form>
    <?php endif; ?></section>
<?php }
