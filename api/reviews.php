<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/review_helpers.php';
require_once __DIR__ . '/../includes/api_helpers.php';

if (!defined('BASE_URL')) define('BASE_URL', '/fp-pweb');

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

$user = apiRequireUser($pdo);
$isAdmin = $user['role'] === 'admin';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

function reviewToArray(array $r): array
{
    return [
        'id'            => (int) $r['id'],
        'user_id'       => (int) $r['user_id'],
        'restaurant_id' => (int) $r['restaurant_id'],
        'rating'        => (int) $r['rating'],
        'comment'       => $r['comment'],
        'created_at'    => $r['created_at'],
        'updated_at'    => $r['updated_at'],
    ];
}

switch ($method) {

    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ?');
            $stmt->execute([$id]);
            $r = $stmt->fetch();
            if (!$r) apiRespond(404, ['error' => 'Review tidak ditemukan.']);
            apiRespond(200, ['data' => reviewToArray($r)]);
        }

        $rid = filter_var($_GET['restaurant_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$rid) apiRespond(400, ['error' => 'Parameter id atau restaurant_id wajib diisi.']);

        $limit  = min(max((int) ($_GET['limit'] ?? 20), 1), 100);
        $offset = max((int) ($_GET['offset'] ?? 0), 0);

        $stmt = $pdo->prepare('SELECT * FROM reviews WHERE restaurant_id = ? ORDER BY id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $rid, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $stmt = $pdo->prepare('SELECT ROUND(AVG(rating), 1) AS average, COUNT(*) AS total FROM reviews WHERE restaurant_id = ?');
        $stmt->execute([$rid]);
        $sum = $stmt->fetch();

        apiRespond(200, [
            'data' => array_map('reviewToArray', $rows),
            'meta' => [
                'limit'   => $limit,
                'offset'  => $offset,
                'average' => $sum['average'] === null ? null : (float) $sum['average'],
                'total'   => (int) $sum['total'],
            ],
        ]);

    case 'POST':
        $body = apiReadJson();
        $rid  = filter_var(apiScalar($body['restaurant_id'] ?? null), FILTER_VALIDATE_INT);
        if (!$rid) apiRespond(400, ['error' => 'restaurant_id wajib diisi.']);

        $rating  = (int) filter_var(apiScalar($body['rating'] ?? 0), FILTER_VALIDATE_INT);
        $comment = trim((string) apiScalar($body['comment'] ?? ''));

        $error = validate_review($rating, $comment);
        if ($error) apiRespond(422, ['error' => $error]);
        $stmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = ?');
        $stmt->execute([$rid]);
        
        if (!$stmt->fetch()) apiRespond(404, ['error' => 'Restoran tidak ditemukan.']);
        $stmt = $pdo->prepare('SELECT id FROM reviews WHERE user_id = ? AND restaurant_id = ?');
        $stmt->execute([$user['id'], $rid]);
        
        if ($stmt->fetch()) apiRespond(409, ['error' => 'Kamu sudah mereview restoran ini.']);

        $stmt = $pdo->prepare('INSERT INTO reviews (user_id, restaurant_id, rating, comment) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $rid, $rating, $comment]);
        $newId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ?');
        $stmt->execute([$newId]);
        apiRespond(201, ['data' => reviewToArray($stmt->fetch())],
                   ['Location: ' . BASE_URL . '/api/reviews.php?id=' . $newId]);

    case 'PUT':
        if (!$id) apiRespond(400, ['error' => 'Parameter id wajib diisi.']);
        $sql = 'SELECT * FROM reviews WHERE id = ?';
        $params = [$id];
        if (!$isAdmin) {
            $sql .= ' AND user_id = ?';
            $params[] = $user['id'];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $review = $stmt->fetch();
        if (!$review) apiRespond(404, ['error' => 'Review tidak ditemukan.']);
        $body    = apiReadJson();
        $rating  = (int) filter_var(apiScalar($body['rating'] ?? $review['rating']), FILTER_VALIDATE_INT);
        $comment = trim((string) apiScalar($body['comment'] ?? $review['comment']));

        $error = validate_review($rating, $comment);
        if ($error) apiRespond(422, ['error' => $error]);

        $stmt = $pdo->prepare('UPDATE reviews SET rating = ?, comment = ? WHERE id = ?');
        $stmt->execute([$rating, $comment, $id]);

        $stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ?');
        $stmt->execute([$id]);
        apiRespond(200, ['data' => reviewToArray($stmt->fetch())]);

    case 'DELETE':
        if (!$id) apiRespond(400, ['error' => 'Parameter id wajib diisi.']);
        $sql = 'DELETE FROM reviews WHERE id = ?';
        $params = [$id];
        if (!$isAdmin) {
            $sql .= ' AND user_id = ?';
            $params[] = $user['id'];
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) apiRespond(404, ['error' => 'Review tidak ditemukan.']);
        apiRespond(204);
}