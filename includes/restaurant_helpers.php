<?php
// Fungsi bantu khusus modul restoran (dipakai create.php, edit.php, dan api/restaurants.php).

// Validasi input restoran. Mengembalikan [data_bersih, daftar_error].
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

    // Koordinat peta: opsional, tapi kalau diisi harus lengkap (latitude DAN longitude)
    $lat = restaurantCoordinate($in['latitude'] ?? null, -90, 90);
    $lng = restaurantCoordinate($in['longitude'] ?? null, -180, 180);
    if ($lat === false || $lng === false) {
        $errors['location'] = 'Koordinat lokasi tidak valid.';
        $lat = $lng = null;
    } elseif (($lat === null) !== ($lng === null)) {
        $errors['location'] = 'Latitude dan longitude harus diisi berpasangan.';
        $lat = $lng = null;
    }

    return [
        [
            'name' => $name,
            'address' => $address,
            'description' => $desc,
            'category_id' => (int) $catId,
            'latitude' => $lat,
            'longitude' => $lng,
        ],
        $errors,
    ];
}

// Ubah input koordinat jadi angka. Hasil: null = kosong, false = tidak valid, selain itu float.
function restaurantCoordinate($value, float $min, float $max)
{
    if (is_string($value)) {
        $value = trim($value);
    }
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
        return false;
    }
    $f = (float) $value;
    if (!is_finite($f) || $f < $min || $f > $max) {
        return false;
    }
    return round($f, 7);
}

// Apakah user yang sedang login boleh mengubah/menghapus restoran milik $ownerId?
// Boleh kalau dia pemiliknya atau admin.
function canEditRestaurant(int $ownerId): bool
{
    if (empty($_SESSION['user_id']))
        return false;
    return ($_SESSION['role'] ?? '') === 'admin' || (int) $_SESSION['user_id'] === $ownerId;
}
