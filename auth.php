<?php
if(session_status()===PHP_SESSION_NONE) session_start();
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function require_login(){if(empty($_SESSION['user'])){header('Location: login.php');exit;}}
function current_user(){return $_SESSION['user']??null;}
function require_role($role){require_login();if(($_SESSION['user']['role']??'')!==$role){header('Location: dashboard.php');exit;}}
function refresh_user($pdo){if(!empty($_SESSION['user']['id'])){$q=$pdo->prepare("SELECT id,full_name,email,role,phone,address,created_at FROM users WHERE id=?");$q->execute([$_SESSION['user']['id']]);$_SESSION['user']=$q->fetch();}}
function money($n){return '₱'.number_format((float)$n,2);}
function status_class($s){return strtolower(str_replace(' ','-',(string)$s));}
