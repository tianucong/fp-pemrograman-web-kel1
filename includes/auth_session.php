<?php

require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,   // cookie sesi tak bisa dibaca JavaScript
        'samesite' => 'Lax',  // bantu cegah CSRF
    ]);
    session_start();
}

// Dipanggil setelah email & password terbukti benar.
function login_user(array $user): void
{
    session_regenerate_id(true); // ID sesi baru -> cegah session fixation
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
}

// Dipanggil oleh auth/logout.php
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Halaman khusus admin.
function require_admin(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('/auth/login.php');
    }
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}