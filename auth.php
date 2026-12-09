<?php

if(session_status()===PHP_SESSION_NONE){
    session_start();
}

function is_logged(){
    return isset($_SESSION['user_id']);
}

function current_role(){
    return $_SESSION['role']??'guest';
}

function require_login(){
    if(!is_logged()){
        header("Location: dev_login.php");
        exit;
    }
}

function can_manage($owner_id){
    return is_logged() && ((int)$_SESSION['user_id']===(int)$owner_id || current_role()==='admin');
}


function csrf_token(){
    if(empty($_SESSION['csrf'])){
        $_SESSION['csrf']=bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}


function csrf_field(){
    return '<input type="hidden" name="csrf" value="'.csrf_token().'">';
}


function check_csrf(){
    $token=$_POST['csrf']??'';
    if(!is_string($token) || !hash_equals(csrf_token(),$token)){
        http_response_code(403);
        die("403 - token tidak valid");
    }
}
