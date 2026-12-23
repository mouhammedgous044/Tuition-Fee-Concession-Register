<?php
require_once __DIR__.'/config.php';
$_SESSION=[];
session_destroy();
setcookie(session_name(),'',time()-3600,'/');
go('index.php');
