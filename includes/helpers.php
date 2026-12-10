<?php
// Fungsi bantu umum. Dibungkus function_exists supaya tidak bentrok dengan file anggota lain.

if (!defined('BASE_URL'))
    define('BASE_URL', '/fp-pweb'); // sama dengan header.php milik Anggota A

if (!function_exists('e')) {
    // Escape output HTML -> cegah XSS. Pakai tiap menampilkan data user/DB.
    function e($text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    // Pindah halaman. Contoh: redirect('/auth/login.php') -> /fp-pweb/auth/login.php
    function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}