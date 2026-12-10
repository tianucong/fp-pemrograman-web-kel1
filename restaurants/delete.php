<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers (e, redirect)
require_once __DIR__ . '/../includes/restaurant_helpers.php';
require_once __DIR__ . '/../includes/upload_helpers.php';
if (file_exists(__DIR__ . '/../includes/auth.php')) require_once __DIR__ . '/../includes/auth.php';

// Menghapus HANYA boleh lewat POST (tombol di form), tidak boleh lewat link biasa (GET).
// Kalau lewat GET, link bisa terpicu tanpa sengaja (misal oleh gambar/halaman jahat).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

if (empty($_SESSION['user_id'])) {
    redirect('/auth/login.php');
}

if (function_exists('csrf_verify') && !csrf_verify()) {
    http_response_code(419);
    exit('Token CSRF tidak valid.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Restoran tidak valid.');
}

$stmt = $pdo->prepare('SELECT id, user_id, name, image_path FROM restaurants WHERE id = ?');
$stmt->execute([$id]);
$restaurant = $stmt->fetch();
if (!$restaurant) {
    http_response_code(404);
    exit('Restoran tidak ditemukan.');
}

// CEK PEMILIK di sisi server (anti-IDOR): hanya pemilik atau admin
if (!canEditRestaurant((int) $restaurant['user_id'])) {
    http_response_code(403);
    exit('Kamu tidak punya akses untuk menghapus restoran ini.');
}

// Catat dulu nama file foto menu restoran ini (barisnya akan ikut terhapus oleh CASCADE)
$stmt = $pdo->prepare('SELECT image_path FROM menus WHERE restaurant_id = ? AND image_path IS NOT NULL');
$stmt->execute([$restaurant['id']]);
$menuImages = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Menu, review, dan favorit restoran ini ikut terhapus otomatis (ON DELETE CASCADE di database)
$stmt = $pdo->prepare('DELETE FROM restaurants WHERE id = ?');
$stmt->execute([$restaurant['id']]);

// Baris sudah terhapus -> sekarang hapus file fotonya dari folder uploads/ (supaya tidak jadi sampah)
deleteUploadedImage($restaurant['image_path']);
foreach ($menuImages as $img) {
    deleteUploadedImage($img);
}

$_SESSION['flash'] = 'Restoran "' . $restaurant['name'] . '" dihapus.';
redirect('/restaurants/index.php');
