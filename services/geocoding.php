<?php
// Geocoding: alamat -> koordinat, memakai Nominatim (OpenStreetMap). API eksternal tugas Anggota B.
//
// Dua cara pakai:
//   1. require_once file ini lalu panggil geocodeAddress('Jl. Malioboro, Yogyakarta')
//   2. Endpoint JSON untuk tombol "Cari dari alamat": GET services/geocoding.php?q=...
//
// Aturan Nominatim: wajib User-Agent sendiri dan maksimal 1 request per detik.
// Kalau di XAMPP Windows muncul error SSL, isi curl.cainfo di php.ini (lihat docs/api-restaurants.md).

if (!defined('NOMINATIM_URL')) {
    define('NOMINATIM_URL', 'https://nominatim.openstreetmap.org/search');
}
if (!defined('NOMINATIM_USER_AGENT')) {
    define('NOMINATIM_USER_AGENT', 'FoodieHub-PWEB-Student/1.0 (tugas kuliah Pemrograman Web)');
}

// Mengembalikan ['lat' => float, 'lng' => float, 'label' => string], atau null kalau tidak ketemu / gagal.
function geocodeAddress(string $query): ?array
{
    $query = trim($query);
    if ($query === '' || mb_strlen($query) > 255) {
        return null;
    }
    if (!function_exists('curl_init')) {
        error_log('geocodeAddress: ekstensi curl belum aktif di php.ini');
        return null;
    }

    $url = NOMINATIM_URL . '?' . http_build_query([
        'q'               => $query,
        'format'          => 'jsonv2',
        'limit'           => 1,
        'countrycodes'    => 'id',   // aplikasi ini untuk restoran di Indonesia
        'accept-language' => 'id',
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_USERAGENT      => NOMINATIM_USER_AGENT,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($body === false || $code !== 200) {
        error_log('geocodeAddress gagal (HTTP ' . $code . '): ' . curl_error($ch));
        return null;
    }

    $data = json_decode($body, true);
    if (!is_array($data) || !isset($data[0]['lat'], $data[0]['lon'])
        || !is_numeric($data[0]['lat']) || !is_numeric($data[0]['lon'])) {
        return null;
    }

    $lat = (float) $data[0]['lat'];
    $lng = (float) $data[0]['lon'];
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return null;
    }

    return [
        'lat'   => round($lat, 7),
        'lng'   => round($lng, 7),
        'label' => mb_substr((string) ($data[0]['display_name'] ?? ''), 0, 200),
    ];
}

// ---- Mode endpoint: hanya jalan kalau file ini yang diakses langsung dari browser ----
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    require_once __DIR__ . '/../includes/auth_session.php';

    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');

    $out = function (int $status, array $payload): void {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    };

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        $out(405, ['error' => 'Metode tidak diizinkan.']);
    }
    if (empty($_SESSION['user_id'])) {
        $out(401, ['error' => 'Silakan login dulu.']);
    }

    // Batasi 1 request per detik per sesi (sesuai aturan Nominatim)
    $now = microtime(true);
    if ($now - (float) ($_SESSION['geocode_last'] ?? 0) < 1.0) {
        header('Retry-After: 1');
        $out(429, ['error' => 'Terlalu cepat, coba lagi sebentar.']);
    }
    $_SESSION['geocode_last'] = $now;
    session_write_close(); // lepas kunci sesi sebelum menunggu respons Nominatim

    $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    if (mb_strlen($q) < 3 || mb_strlen($q) > 255) {
        $out(400, ['error' => 'Alamat harus 3 sampai 255 karakter.']);
    }

    $result = geocodeAddress($q);
    if (!$result) {
        $out(404, ['error' => 'Alamat tidak ditemukan (atau layanan peta sedang tidak bisa dihubungi).']);
    }
    $out(200, $result);
}
