<?php
require_once __DIR__.'/config.php';require_login();verify_csrf();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $name=trim($_POST['parameter_name']??'');$value=trim($_POST['parameter_value']??'');$start=$_POST['valid_from']??date('Y-m-d');$end=field('valid_to')?:null;$desc=trim($_POST['description']??'');
 if($name!=='ELIGIBLE_CATEGORY'||!in_array($value,CATEGORIES,true)||!valid_date($start)||($end!==null && (!valid_date($end)||$end<$start)))flash('Select a category and a valid date range.','danger');
 else{$pdo->prepare("INSERT INTO rule_parameters(parameter_name,parameter_value,valid_from,valid_to,description,updated_by) VALUES(?,?,?,?,?,?)")->execute([$name,$value,$start,$end,$desc,$_SESSION['admin_id']]);flash('New rule version saved.');}
 header('Location: rules.php');exit;
}
$rows=$pdo->query("SELECT * FROM rule_parameters ORDER BY parameter_name,valid_from DESC,id DESC")->fetchAll();
$pageTitle='Eligibility rules';
require __DIR__.'/includes/header.php';
?>
<div class="parallel">
<section class="panel"><h2>Add a rule</h2>
<form method="post" class="fields">
    <?=token()?><input type="hidden" name="parameter_name" value="ELIGIBLE_CATEGORY">
    <label class="span">Eligible category<select name="parameter_value" required><?php foreach(CATEGORIES as $c): ?><option><?=h($c)?></option><?php endforeach; ?></select></label>
    <label>Valid from<input type="date" name="valid_from" value="<?=date('Y-m-d')?>" required></label>
    <label>Valid to (optional)<input type="date" name="valid_to"></label>
    <label class="span">Description<textarea name="description" rows="2" maxlength="300"></textarea></label>
    <div class="span"><button class="btn">Save rule</button></div>
</form></section>
<section class="panel rule"><div class="kicker">Eligible today</div><h2><?=h(active_rule_value($pdo,'ELIGIBLE_CATEGORY')??'College Staff Member')?></h2><p>The most recent active start date takes priority. For matching dates, the last saved rule applies.</p><p>To check an open application again, edit and save its <a href="students.php">student record</a>.</p></section>
</div>
<section class="panel"><h3>Rule history</h3><div class="table-scroll"><table>
<thead><tr><th>Category</th><th>Valid from</th><th>Valid to</th><th>Description</th></tr></thead>
<tbody><?php foreach($rows as $r): ?><tr><td><?=h($r['parameter_value'])?></td><td><?=nice_date($r['valid_from'])?></td><td><?=nice_date($r['valid_to'])?></td><td><?=h($r['description'])?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
