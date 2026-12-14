<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/database.php';
function csrf_token():string{if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));return $_SESSION['csrf_token'];}
function verify_csrf():void{$t=$_POST['csrf_token']??'';if(!$t||!hash_equals($_SESSION['csrf_token']??'',$t)){http_response_code(419);exit('Session expired. Please try again.');}}
function current_user():?array{
    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
        return $_SESSION['user'];
    }

    if (!empty($_SESSION['user_id'])) {
        $_SESSION['user'] = [
            'id' => (int) $_SESSION['user_id'],
            'full_name' => $_SESSION['full_name'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? 'customer'
        ];
        return $_SESSION['user'];
    }

    return null;
}
function require_login():array{$u=current_user();if(!$u){header('Location: ../pages/login.php');exit;}return $u;}
function require_admin():array{$u=require_login();if(($u['role']??'')!=='admin'){http_response_code(403);exit('Access denied.');}return $u;}
function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
