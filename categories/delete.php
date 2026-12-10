<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers + require_admin()
if (file_exists(__DIR__ . '/../includes/auth.php'))
    require_once __DIR__ . '/../includes/auth.php';

// Hanya POST (tombol di form), tidak boleh lewat link biasa
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

require_admin();

if (function_exists('csrf_verify') && !csrf_verify()) {
    http_response_code(419);
    exit('Token CSRF tidak valid.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Kategori tidak valid.');
}

$stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = ?');
$stmt->execute([$id]);
$category = $stmt->fetch();
if (!$category) {
    http_response_code(404);
    exit('Kategori tidak ditemukan.');
}

// Kategori yang masih dipakai restoran tidak boleh dihapus
$stmt = $pdo->prepare('SELECT COUNT(*) FROM restaurants WHERE category_id = ?');
$stmt->execute([$category['id']]);
$used = (int) $stmt->fetchColumn();

if ($used > 0) {
    $_SESSION['flash_error'] = 'Kategori "' . $category['name'] . '" masih dipakai ' . $used . ' restoran, jadi tidak bisa dihapus.';
    redirect('/categories/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$category['id']]);
    $_SESSION['flash'] = 'Kategori "' . $category['name'] . '" dihapus.';
} catch (PDOException $e) {
    // Jaga-jaga kalau ada restoran baru yang memakai kategori ini tepat saat dihapus (foreign key RESTRICT)
    if ($e->getCode() === '23000') {
        $_SESSION['flash_error'] = 'Kategori tidak bisa dihapus karena masih dipakai.';
    } else {
        throw $e;
    }
}

redirect('/categories/index.php');
