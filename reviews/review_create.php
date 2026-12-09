<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../dev_login.php");
    exit;
}
check_csrf();

$restaurant_id = (int)($_POST['restaurant_id'] ?? 0);
$rating        = (int)($_POST['rating'] ?? 0);
$comment       = trim((string)($_POST['comment'] ?? ''));
$user_id       = (int)$_SESSION['user_id'];

if ($restaurant_id <= 0) {
    set_flash("Restoran tidak valid.");
    header("Location: ../reviews.php");
    exit;
}

$error = validate_review($rating, $comment);
if ($error) {
    set_flash($error);
} else {
    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO reviews (user_id, restaurant_id, rating, comment) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiis", $user_id, $restaurant_id, $rating, $comment);
        mysqli_stmt_execute($stmt);
        set_flash("Review ditambahkan.");
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            set_flash("Kamu sudah mereview restoran ini.");
        } elseif ($e->getCode() === 1452) {
            set_flash("Restoran tidak ditemukan.");
        } else {
            set_flash("Gagal menyimpan review.");
        }
    }
}

header("Location: ../reviews.php?restaurant_id=" . $restaurant_id);
exit;