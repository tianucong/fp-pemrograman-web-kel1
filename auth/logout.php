<?php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/auth.php';   // csrf_verify()

// Logout HANYA lewat POST + token CSRF (tombol di navbar). Kalau lewat link biasa (GET),
// halaman/situs lain bisa memaksa user logout tanpa sadar.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

if (!csrf_verify()) {
    http_response_code(419);
    exit('Token CSRF tidak valid.');
}

logout_user();
redirect('/auth/login.php');
