<?php
// Login API: tukar email + password dengan token Bearer untuk memanggil API lain.
//   POST   /api/login.php   body JSON {"email": "...", "password": "..."}  -> {token, expires_at, ...}
//   DELETE /api/login.php   header Authorization: Bearer <token>            -> token dicabut (logout)
// Satu user hanya punya satu token aktif: login baru dari tempat lain mematikan token lama.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/api_helpers.php';
require_once __DIR__ . '/../includes/login_throttle.php';

set_exception_handler(function ($e) {
    error_log((string) $e);
    apiRespond(500, ['error' => 'Terjadi kesalahan pada server.']);
});

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');   // respons berisi token, jangan di-cache

const API_TOKEN_HOURS = 24;

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'DELETE') {
    $user = apiRequireUser($pdo);   // 401 kalau token tidak valid
    $pdo->prepare('UPDATE users SET api_token_hash = NULL, token_expires_at = NULL WHERE id = ?')
        ->execute([$user['id']]);
    apiRespond(204);
}

if ($method !== 'POST') {
    apiRespond(405, ['error' => 'Metode tidak diizinkan.'], ['Allow: POST, DELETE']);
}

$body     = apiReadJson();
$email    = apiScalar($body['email'] ?? '');
$password = apiScalar($body['password'] ?? '');
if (!is_string($email) || !is_string($password) || $email === '' || $password === ''
    || mb_strlen($email) > 150 || strlen($password) > 72) {
    apiRespond(400, ['error' => 'email dan password wajib diisi.']);
}
$email = trim($email);
$ip    = $_SERVER['REMOTE_ADDR'] ?? '';

if (loginThrottleBlocked($pdo, $ip, $email)) {
    apiRespond(
        429,
        ['error' => 'Terlalu banyak percobaan login yang gagal. Coba lagi dalam ' . LOGIN_WINDOW_MINUTES . ' menit.'],
        ['Retry-After: ' . (LOGIN_WINDOW_MINUTES * 60)]
    );
}

$stmt = $pdo->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

// Email tidak ada -> tetap jalankan password_verify ke hash palsu supaya waktu responsnya mirip
$hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt.invalidinvalidinvalidinvalidinv';
if (!$user || !password_verify($password, $hash)) {
    loginThrottleFail($pdo, $ip, $email);
    apiRespond(401, ['error' => 'Email atau password salah.']);
}

loginThrottleClear($pdo, $ip, $email);

// Token acak 64 karakter. Yang disimpan di database hanya SHA-256-nya (seperti password).
$token = bin2hex(random_bytes(32));
$pdo->prepare(
    'UPDATE users SET api_token_hash = ?, token_expires_at = DATE_ADD(NOW(), INTERVAL ' . API_TOKEN_HOURS . ' HOUR)
     WHERE id = ?'
)->execute([hash('sha256', $token), $user['id']]);

$stmt = $pdo->prepare('SELECT token_expires_at FROM users WHERE id = ?');
$stmt->execute([$user['id']]);

apiRespond(200, [
    'token'      => $token,
    'token_type' => 'Bearer',
    'expires_at' => $stmt->fetchColumn(),
    'user'       => ['id' => (int) $user['id'], 'name' => $user['name'], 'role' => $user['role']],
]);
