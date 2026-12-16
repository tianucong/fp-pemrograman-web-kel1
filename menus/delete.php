<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/menu_helpers.php';
require_once __DIR__ . '/../includes/auth.php';           // session + csrf_verify()
require_once __DIR__ . '/../includes/upload_helpers.php'; // deleteUploadedImage()
if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

if (!csrf_verify()) {
    http_response_code(419);
    exit('Token CSRF tidak valid.');
}

$menuId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$menu   = $menuId ? findManageableMenu($pdo, $menuId) : null;
if (!$menu) {
    http_response_code(404);
    exit('Menu tidak ditemukan.');
}

$stmt = $pdo->prepare('DELETE FROM menus WHERE id = ?');
$stmt->execute([$menu['id']]);
deleteUploadedImage($menu['image_path']);   // baris sudah terhapus -> buang file fotonya

$_SESSION['flash'] = 'Menu "' . $menu['name'] . '" dihapus.';
header('Location: ' . BASE_URL . '/menus/index.php?restaurant_id=' . $menu['restaurant_id']);
exit;