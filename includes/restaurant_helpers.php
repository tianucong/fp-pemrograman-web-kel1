<?php
// Fungsi bantu khusus modul restoran (dipakai create.php dan edit.php).

// Validasi input form restoran. Mengembalikan [data_bersih, daftar_error].
function validateRestaurantInput(array $in, PDO $pdo): array
{
    $errors = [];
    $name = is_string($in['name'] ?? null) ? trim($in['name']) : '';
    $address = is_string($in['address'] ?? null) ? trim($in['address']) : '';
    $desc = is_string($in['description'] ?? null) ? trim($in['description']) : '';
    $catId = filter_var($in['category_id'] ?? null, FILTER_VALIDATE_INT);

    if ($name === '' || mb_strlen($name) > 150) {
        $errors['name'] = 'Nama restoran wajib diisi (maksimal 150 karakter).';
    }
    if ($address === '' || mb_strlen($address) > 255) {
        $errors['address'] = 'Alamat wajib diisi (maksimal 255 karakter).';
    }
    if (mb_strlen($desc) > 2000) {
        $errors['description'] = 'Deskripsi maksimal 2000 karakter.';
    }

    // Kategori harus benar-benar ada di database (jangan percaya nilai dari form)
    $valid = false;
    if ($catId) {
        $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE id = ?');
        $stmt->execute([$catId]);
        $valid = (bool) $stmt->fetchColumn();
    }
    if (!$valid) {
        $errors['category_id'] = 'Pilih kategori yang valid.';
    }

    return [
        ['name' => $name, 'address' => $address, 'description' => $desc, 'category_id' => (int) $catId],
        $errors,
    ];
}

// Apakah user yang sedang login boleh mengubah/menghapus restoran milik $ownerId?
// Boleh kalau dia pemiliknya atau admin.
function canEditRestaurant(int $ownerId): bool
{
    if (empty($_SESSION['user_id']))
        return false;
    return ($_SESSION['role'] ?? '') === 'admin' || (int) $_SESSION['user_id'] === $ownerId;
}