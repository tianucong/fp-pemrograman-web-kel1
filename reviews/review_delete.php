<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    http_response_code(403);
    die('Akses ditolak.');
}

$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT user_id, restaurant_id FROM reviews WHERE id = ?');
$stmt->execute([$id]);
$review = $stmt->fetch();
if (!$review) die('Review tidak ditemukan.');

if (!can_manage($review['user_id'])) {
    http_response_code(403);
    die('Akses ditolak.');
}

$stmt = $pdo->prepare('DELETE FROM reviews WHERE id = ?');
$stmt->execute([$id]);

$_SESSION['flash'] = 'Review dihapus.';
header('Location: reviews.php?restaurant_id=' . $review['restaurant_id']);
exit;