<?php
if (!defined('BASE_URL')) define('BASE_URL', '/fp-pweb');

function canManageRestaurant(PDO $pdo, int $restaurantId): ?array
{
    if (empty($_SESSION['user_id'])) return null;

    $stmt = $pdo->prepare('SELECT id, user_id, name FROM restaurants WHERE id = ?');
    $stmt->execute([$restaurantId]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$r) return null;

    $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
    return ($isAdmin || (int) $r['user_id'] === (int) $_SESSION['user_id']) ? $r : null;
}

function validateMenuInput(array $in): array
{
    $errors = [];
    $name  = trim($in['name'] ?? '');
    $desc  = trim($in['description'] ?? '');
    $price = filter_var(trim($in['price_idr'] ?? ''), FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 0, 'max_range' => 100000000]]);

    if ($name === '' || mb_strlen($name) > 150) {
        $errors['name'] = 'Nama menu wajib diisi (maksimal 150 karakter).';
    }
    if (mb_strlen($desc) > 255) {
        $errors['description'] = 'Deskripsi maksimal 255 karakter.';
    }
    if ($price === false) {
        $errors['price_idr'] = 'Harga harus bilangan bulat 0 sampai 100.000.000.';
    }

    $data = [
        'name'         => $name,
        'description'  => $desc === '' ? null : $desc,
        'price_idr'    => $price === false ? 0 : $price,
        'is_available' => isset($in['is_available']) ? 1 : 0,
    ];
    return [$data, $errors];
}

function findManageableMenu(PDO $pdo, int $menuId): ?array
{
    if (empty($_SESSION['user_id'])) return null;

    $sql = 'SELECT m.*, r.name AS restaurant_name
            FROM menus m
            JOIN restaurants r ON r.id = m.restaurant_id
            WHERE m.id = ?';
    $params = [$menuId];

    if (($_SESSION['role'] ?? '') !== 'admin') {
        $sql .= ' AND r.user_id = ?';
        $params[] = (int) $_SESSION['user_id'];
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}