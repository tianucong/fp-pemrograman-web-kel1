<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';
require_login();

if($_SERVER['REQUEST_METHOD']!=='POST'){
    header("Location: dev_login.php");
    exit;
}
check_csrf();

$restaurant_id=(int)($_POST['restaurant_id']??0);
$rating=(int)($_POST['rating']??0);
$comment=trim((string)($_POST['comment']??''));
$user_id=(int)$_SESSION['user_id']; 

$error=validate_review($rating,$comment);
if($error){
    set_flash($error);
}
else{
    try{
        $stmt=mysqli_prepare($conn,"INSERT INTO reviews (user_id,restaurant_id,rating,comment) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($stmt,"iiis",$user_id,$restaurant_id,$rating,$comment);
        mysqli_stmt_execute($stmt);
        set_flash("Review ditambahkan.");
    }
    catch(mysqli_sql_exception $e){
        set_flash($e->getCode()===1062 ? "Kamu sudah mereview restoran ini." : "Gagal menyimpan review.");
    }
}
header("Location: reviews.php?restaurant_id=".$restaurant_id);
exit;
