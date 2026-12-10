<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/review_helpers.php';
require_login();

// hanya boleh lewat form (POST) dan tokennya harus cocok
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    http_response_code(403);
    die('Akses ditolak.');
}

$restaurant_id = (int)($_POST['restaurant_id'] ?? 0);
$rating        = (int)($_POST['rating'] ?? 0);
$comment       = trim((string)($_POST['comment'] ?? ''));
$user_id       = $_SESSION['user_id']; // dari session, bukan dari form

$error = validate_review($rating, $comment);
if ($error) {
    $_SESSION['flash'] = $error;
} else {
    try {
        $stmt = $pdo->prepare('INSERT INTO reviews (user_id, restaurant_id, rating, comment) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user_id, $restaurant_id, $rating, $comment]);
        $_SESSION['flash'] = 'Review ditambahkan.';
    } catch (PDOException $e) {
        // gagal kalau sudah pernah review, atau restorannya tidak ada
        $_SESSION['flash'] = 'Gagal. Mungkin kamu sudah mereview restoran ini.';
    }
}

header('Location: reviews.php?restaurant_id=' . $restaurant_id);
exit;