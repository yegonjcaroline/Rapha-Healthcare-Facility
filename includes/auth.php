<?php
declare(strict_types=1);
if(session_status()!==PHP_SESSION_ACTIVE){session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax']);session_start();}
function csrfToken():string{if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));return $_SESSION['csrf_token'];}
function requireLogin():void{if(empty($_SESSION['user_id'])){header('Location: ../login.php');exit;}}
function dashboardForRole(string $r):string{return match($r){'patient'=>'dashboards/patient.php','doctor'=>'dashboards/doctor.php','admin'=>'dashboards/admin.php',default=>'login.php'};}
function requireRole(string $r):void{requireLogin();if(($_SESSION['role']??'')!==$r){header('Location: ../'.dashboardForRole($_SESSION['role']??''));exit;}}
function escape(?string $s):string{return htmlspecialchars($s??'',ENT_QUOTES,'UTF-8');}