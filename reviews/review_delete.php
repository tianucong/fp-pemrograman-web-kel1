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

$id = (int)($_POST['id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT user_id, restaurant_id FROM reviews WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$review = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$review) {
    http_response_code(404);
    die("Review tidak ditemukan.");
}

if (!can_manage($review['user_id'])) {
    http_response_code(403);
    die("403 - Akses ditolak.");
}

$stmt = mysqli_prepare($conn, "DELETE FROM reviews WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

set_flash("Review dihapus.");
header("Location: ../reviews.php?restaurant_id=" . (int)$review['restaurant_id']);
exit;