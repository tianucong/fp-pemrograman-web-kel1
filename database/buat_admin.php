<?php
// Membuat (atau menaikkan jadi admin) satu akun admin. Jalankan SEKALI lewat terminal:
//   php database/buat_admin.php "Nama Admin" admin@contoh.com PasswordKuat123
// Hanya bisa dijalankan dari terminal, tidak dari browser.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Hanya bisa dijalankan dari terminal.');
}

require_once __DIR__ . '/../config/database.php'; // menyediakan $pdo

if ($argc !== 4) {
    fwrite(STDERR, "Pemakaian: php database/buat_admin.php \"Nama\" email password\n");
    exit(1);
}

[, $name, $email, $password] = $argv;
$name  = trim($name);
$email = trim($email);

if ($name === '' || mb_strlen($name) > 100) {
    fwrite(STDERR, "Nama wajib diisi (maksimal 100 karakter).\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    fwrite(STDERR, "Format email tidak valid.\n");
    exit(1);
}
if (strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Password harus 8 sampai 72 karakter.\n");
    exit(1);
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
$id = $stmt->fetchColumn();

if ($id) {
    // Email sudah terdaftar: cukup naikkan role, password lama tidak diubah.
    $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$id]);
    echo "Akun $email sudah ada, role diubah menjadi admin.\n";
} else {
    $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
        ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
    echo "Admin $email berhasil dibuat.\n";
}
