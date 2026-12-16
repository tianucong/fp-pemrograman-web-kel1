<?php

// Sesi dimulai lewat auth_session.php (cookie HttpOnly + SameSite=Lax) supaya sama di semua halaman.
require_once __DIR__ . '/auth_session.php';

function is_logged() {
    return !empty($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged()) {
        die('Silakan login dulu.');
    }
}


function can_manage($owner_id) {
    if (!is_logged()) return false;
    return $_SESSION['user_id'] == $owner_id || ($_SESSION['role'] ?? '') === 'admin';
}


function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}


function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}


function csrf_verify() {
    $token = $_POST['csrf'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}