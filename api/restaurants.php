<?php
// Secure API restoran (CRUD). Semua method WAJIB token Bearer dari api/login.php.
//   GET    /api/restaurants.php               daftar (q, category_id, mine=1, limit, offset)
//   GET    /api/restaurants.php?id=5          satu restoran
//   POST   /api/restaurants.php               tambah (pemilik = pemilik token)
//   PUT    /api/restaurants.php?id=5          ubah (hanya pemilik atau admin)
//   DELETE /api/restaurants.php?id=5          hapus (hanya pemilik atau admin)
// Upload foto tidak lewat API (JSON), pakai halaman web.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/restaurant_helpers.php';
require_once __DIR__ . '/../includes/upload_helpers.php';
require_once __DIR__ . '/../includes/api_helpers.php';

set_exception_handler(function ($e) {
    error_log((string) $e);
    apiRespond(500, ['error' => 'Terjadi kesalahan pada server.']);
});

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    apiRespond(405, ['error' => 'Metode tidak diizinkan.'], ['Allow: GET, POST, PUT, DELETE']);
}

$user = apiRequireUser($pdo);   // 401 kalau token tidak ada / salah / kedaluwarsa

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

const API_RESTAURANT_SELECT =
    'SELECT r.*, c.name AS category_name
     FROM restaurants r
     JOIN categories c ON c.id = r.category_id';

function restaurantToArray(array $r): array
{
    return [
        'id'          => (int) $r['id'],
        'name'        => $r['name'],
        'address'     => $r['address'],
        'description' => $r['description'],
        'category'    => ['id' => (int) $r['category_id'], 'name' => $r['category_name']],
        'latitude'    => $r['latitude'] === null ? null : (float) $r['latitude'],
        'longitude'   => $r['longitude'] === null ? null : (float) $r['longitude'],
        'image_url'   => $r['image_path'] ? BASE_URL . '/uploads/' . $r['image_path'] : null,
        'owner_id'    => (int) $r['user_id'],
        'created_at'  => $r['created_at'],
        'updated_at'  => $r['updated_at'],
    ];
}

function findRestaurantRow(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(API_RESTAURANT_SELECT . ' WHERE r.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// Pemilik restoran atau admin.
function userOwnsRestaurant(array $user, array $r): bool
{
    return $user['role'] === 'admin' || (int) $user['id'] === (int) $r['user_id'];
}

// Ambil nilai dari JSON sebagai string aman (array/objek dianggap kosong).
function apiText($v): string
{
    return is_scalar($v) ? (string) $v : '';
}

switch ($method) {

    case 'GET':
        if ($id) {
            $r = findRestaurantRow($pdo, $id);
            if (!$r) apiRespond(404, ['error' => 'Restoran tidak ditemukan.']);
            apiRespond(200, ['data' => restaurantToArray($r)]);
        }

        // Filter opsional
        $where = [];
        $binds = [];   // [nilai, tipe PDO]
        $q = trim(apiText($_GET['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes(mb_substr($q, 0, 100), '\\%_') . '%';
            $where[] = '(r.name LIKE ? OR r.address LIKE ?)';
            $binds[] = [$like, PDO::PARAM_STR];
            $binds[] = [$like, PDO::PARAM_STR];
        }
        $cat = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
        if ($cat) {
            $where[] = 'r.category_id = ?';
            $binds[] = [$cat, PDO::PARAM_INT];
        }
        if (($_GET['mine'] ?? '') === '1') {
            $where[] = 'r.user_id = ?';
            $binds[] = [(int) $user['id'], PDO::PARAM_INT];
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $limit  = min(max((int) ($_GET['limit'] ?? 20), 1), 100);
        $offset = max((int) ($_GET['offset'] ?? 0), 0);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM restaurants r' . $whereSql);
        foreach ($binds as $i => [$val, $type]) $stmt->bindValue($i + 1, $val, $type);
        $stmt->execute();
        $total = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(API_RESTAURANT_SELECT . $whereSql . ' ORDER BY r.id DESC LIMIT ? OFFSET ?');
        foreach ($binds as $i => [$val, $type]) $stmt->bindValue($i + 1, $val, $type);
        $stmt->bindValue(count($binds) + 1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(count($binds) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();

        apiRespond(200, [
            'data' => array_map('restaurantToArray', $stmt->fetchAll()),
            'meta' => ['total' => $total, 'limit' => $limit, 'offset' => $offset],
        ]);

    case 'POST':
        $body = apiReadJson();
        $in = [
            'name'        => apiText($body['name'] ?? ''),
            'address'     => apiText($body['address'] ?? ''),
            'description' => apiText($body['description'] ?? ''),
            'category_id' => apiScalar($body['category_id'] ?? null),
            'latitude'    => apiScalar($body['latitude'] ?? null),
            'longitude'   => apiScalar($body['longitude'] ?? null),
        ];
        [$data, $errors] = validateRestaurantInput($in, $pdo);
        if ($errors) apiRespond(422, ['error' => 'Validasi gagal.', 'details' => $errors]);

        // user_id (pemilik) dari TOKEN, bukan dari body -> tidak bisa dipalsukan
        $stmt = $pdo->prepare(
            'INSERT INTO restaurants (user_id, category_id, name, address, description, latitude, longitude)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $user['id'], $data['category_id'], $data['name'], $data['address'],
            $data['description'] ?: null, $data['latitude'], $data['longitude'],
        ]);
        $newId = (int) $pdo->lastInsertId();

        apiRespond(
            201,
            ['data' => restaurantToArray(findRestaurantRow($pdo, $newId))],
            ['Location: ' . BASE_URL . '/api/restaurants.php?id=' . $newId]
        );

    case 'PUT':
        if (!$id) apiRespond(400, ['error' => 'Parameter id wajib diisi.']);
        $r = findRestaurantRow($pdo, $id);
        if (!$r) apiRespond(404, ['error' => 'Restoran tidak ditemukan.']);
        if (!userOwnsRestaurant($user, $r)) {
            apiRespond(403, ['error' => 'Kamu tidak punya akses ke restoran ini.']);
        }

        // Field yang tidak dikirim dipertahankan dari data lama; latitude/longitude boleh null untuk menghapus titik
        $body = apiReadJson();
        $in = [
            'name'        => apiText(array_key_exists('name', $body) ? $body['name'] : $r['name']),
            'address'     => apiText(array_key_exists('address', $body) ? $body['address'] : $r['address']),
            'description' => apiText(array_key_exists('description', $body) ? $body['description'] : $r['description']),
            'category_id' => apiScalar(array_key_exists('category_id', $body) ? $body['category_id'] : $r['category_id']),
            'latitude'    => apiScalar(array_key_exists('latitude', $body) ? $body['latitude'] : $r['latitude']),
            'longitude'   => apiScalar(array_key_exists('longitude', $body) ? $body['longitude'] : $r['longitude']),
        ];
        [$data, $errors] = validateRestaurantInput($in, $pdo);
        if ($errors) apiRespond(422, ['error' => 'Validasi gagal.', 'details' => $errors]);

        $pdo->prepare(
            'UPDATE restaurants
             SET category_id = ?, name = ?, address = ?, description = ?, latitude = ?, longitude = ?
             WHERE id = ?'
        )->execute([
            $data['category_id'], $data['name'], $data['address'],
            $data['description'] ?: null, $data['latitude'], $data['longitude'], $id,
        ]);

        apiRespond(200, ['data' => restaurantToArray(findRestaurantRow($pdo, $id))]);

    case 'DELETE':
        if (!$id) apiRespond(400, ['error' => 'Parameter id wajib diisi.']);
        $r = findRestaurantRow($pdo, $id);
        if (!$r) apiRespond(404, ['error' => 'Restoran tidak ditemukan.']);
        if (!userOwnsRestaurant($user, $r)) {
            apiRespond(403, ['error' => 'Kamu tidak punya akses ke restoran ini.']);
        }

        // Catat foto menu dulu (barisnya ikut terhapus oleh CASCADE), lalu hapus filenya setelah baris terhapus
        $stmt = $pdo->prepare('SELECT image_path FROM menus WHERE restaurant_id = ? AND image_path IS NOT NULL');
        $stmt->execute([$id]);
        $menuImages = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $pdo->prepare('DELETE FROM restaurants WHERE id = ?')->execute([$id]);
        deleteUploadedImage($r['image_path']);
        foreach ($menuImages as $img) deleteUploadedImage($img);

        apiRespond(204);
}
