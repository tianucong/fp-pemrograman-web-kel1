<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/menu_helpers.php';
require_once __DIR__ . '/../includes/api_helpers.php';
require_once __DIR__ . '/../includes/upload_helpers.php';

set_exception_handler(function ($e) {
    error_log((string) $e);
    apiRespond(500, ['error' => 'Terjadi kesalahan pada server.']);
});

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    apiRespond(405, ['error' => 'Metode tidak diizinkan.'], ['Allow: GET, POST, PUT, DELETE']);
}

$user = apiRequireUser($pdo);

$_SESSION = ['user_id' => (int) $user['id'], 'role' => $user['role']];

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

function menuToArray(array $m): array
{
    return [
        'id'            => (int) $m['id'],
        'restaurant_id' => (int) $m['restaurant_id'],
        'name'          => $m['name'],
        'description'   => $m['description'],
        'price_idr'     => (int) $m['price_idr'],
        'image_url'     => $m['image_path'] ? BASE_URL . '/uploads/' . $m['image_path'] : null,
        'is_available'  => (bool) $m['is_available'],
        'created_at'    => $m['created_at'],
    ];
}

switch ($method) {

    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM menus WHERE id = ?');
            $stmt->execute([$id]);
            $m = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$m) apiRespond(404, ['error' => 'Menu tidak ditemukan.']);
            apiRespond(200, ['data' => menuToArray($m)]);
        }

        $rid = filter_var($_GET['restaurant_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$rid) apiRespond(400, ['error' => 'Parameter id atau restaurant_id wajib diisi.']);

        $limit  = min(max((int) ($_GET['limit'] ?? 20), 1), 100);
        $offset = max((int) ($_GET['offset'] ?? 0), 0);

        $stmt = $pdo->prepare(
            'SELECT * FROM menus WHERE restaurant_id = ? ORDER BY id DESC LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $rid, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        apiRespond(200, [
            'data' => array_map('menuToArray', $stmt->fetchAll(PDO::FETCH_ASSOC)),
            'meta' => ['limit' => $limit, 'offset' => $offset],
        ]);

    case 'POST':
        $body = apiReadJson();
        $rid  = filter_var(apiScalar($body['restaurant_id'] ?? null), FILTER_VALIDATE_INT);
        if (!$rid) apiRespond(400, ['error' => 'restaurant_id wajib diisi.']);

        if (!canManageRestaurant($pdo, $rid)) {
            apiRespond(403, ['error' => 'Kamu tidak punya akses ke restoran ini.']);
        }

        $in = [
            'name'        => apiScalar($body['name'] ?? ''),
            'description' => apiScalar($body['description'] ?? ''),
            'price_idr'   => apiScalar($body['price_idr'] ?? ''),
        ];
        if (!array_key_exists('is_available', $body) || $body['is_available']) {
            $in['is_available'] = 1;                       // default: tersedia
        }

        [$data, $errors] = validateMenuInput($in);
        if ($errors) apiRespond(422, ['error' => 'Validasi gagal.', 'details' => $errors]);

        $stmt = $pdo->prepare(
            'INSERT INTO menus (restaurant_id, name, description, price_idr, is_available)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$rid, $data['name'], $data['description'], $data['price_idr'], $data['is_available']]);
        $newId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('SELECT * FROM menus WHERE id = ?');
        $stmt->execute([$newId]);
        apiRespond(201, ['data' => menuToArray($stmt->fetch(PDO::FETCH_ASSOC))],
                   ['Location: ' . BASE_URL . '/api/menus.php?id=' . $newId]);

    case 'PUT':
        if (!$id) apiRespond(400, ['error' => 'Parameter id wajib diisi.']);
        $menu = findManageableMenu($pdo, $id);             // JOIN pemilik; null jika bukan miliknya
        if (!$menu) apiRespond(404, ['error' => 'Menu tidak ditemukan.']);

        $body = apiReadJson();
        $in = [
            'name'        => apiScalar($body['name']        ?? $menu['name']),
            'description' => apiScalar($body['description'] ?? $menu['description']),
            'price_idr'   => apiScalar($body['price_idr']   ?? $menu['price_idr']),
        ];
        $avail = array_key_exists('is_available', $body) ? (bool) $body['is_available'] : (bool) $menu['is_available'];
        if ($avail) $in['is_available'] = 1;

        [$data, $errors] = validateMenuInput($in);
        if ($errors) apiRespond(422, ['error' => 'Validasi gagal.', 'details' => $errors]);

        $stmt = $pdo->prepare(
            'UPDATE menus SET name = ?, description = ?, price_idr = ?, is_available = ? WHERE id = ?'
        );
        $stmt->execute([$data['name'], $data['description'], $data['price_idr'], $data['is_available'], $id]);

        $stmt = $pdo->prepare('SELECT * FROM menus WHERE id = ?');
        $stmt->execute([$id]);
        apiRespond(200, ['data' => menuToArray($stmt->fetch(PDO::FETCH_ASSOC))]);

    case 'DELETE':
        if (!$id) apiRespond(400, ['error' => 'Parameter id wajib diisi.']);
        $menu = findManageableMenu($pdo, $id);
        if (!$menu) apiRespond(404, ['error' => 'Menu tidak ditemukan.']);

        $pdo->prepare('DELETE FROM menus WHERE id = ?')->execute([$id]);
        deleteUploadedImage($menu['image_path']);
        apiRespond(204);
}