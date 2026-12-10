<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers (e, redirect)
require_once __DIR__ . '/../includes/restaurant_helpers.php';
require_once __DIR__ . '/../includes/upload_helpers.php';
require_once __DIR__ . '/../services/geocoding.php';     // geocodeAddress() (Nominatim)

if (file_exists(__DIR__ . '/../includes/auth.php'))
  require_once __DIR__ . '/../includes/auth.php';

// Wajib login
if (empty($_SESSION['user_id'])) {
  redirect('/auth/login.php');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$errors = [];
$old = ['name' => '', 'address' => '', 'description' => '', 'category_id' => '', 'latitude' => null, 'longitude' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (function_exists('csrf_verify') && !csrf_verify()) {
    http_response_code(419);
    exit('Token CSRF tidak valid.');
  }

  [$data, $errors] = validateRestaurantInput($_POST, $pdo);
  $old = $data;

  // Validasi + simpan foto (opsional). Dilakukan setelah data teks valid.
  $imageName = null;
  if (!$errors) {
    [$imageName, $imageError] = handleImageUpload($_FILES['image'] ?? []);
    if ($imageError) {
      $errors['image'] = $imageError;
    }
  }

  if (!$errors) {
    // Titik peta kosong? Coba cari otomatis dari alamat (Nominatim). Kalau gagal, biarkan kosong.
    if ($data['latitude'] === null) {
      $geo = geocodeAddress($data['address']);
      if ($geo) {
        $data['latitude'] = $geo['lat'];
        $data['longitude'] = $geo['lng'];
      }
    }

    try {
      $stmt = $pdo->prepare(
        'INSERT INTO restaurants (user_id, category_id, name, address, description, image_path, latitude, longitude)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
      );
      // user_id (pemilik) diambil dari SESI, bukan dari form -> tidak bisa dipalsukan
      $stmt->execute([
        $_SESSION['user_id'],
        $data['category_id'],
        $data['name'],
        $data['address'],
        $data['description'] ?: null,
        $imageName,
        $data['latitude'],
        $data['longitude'],
      ]);
    } catch (Throwable $e) {
      deleteUploadedImage($imageName);   // simpan gagal -> jangan tinggalkan file foto yatim
      throw $e;
    }

    $_SESSION['flash'] = 'Restoran berhasil ditambahkan.';
    redirect('/restaurants/index.php');
  }
}

$pageTitle = 'Tambah Restoran';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-xl mx-auto">
  <a href="<?= BASE_URL ?>/restaurants/index.php" class="text-sm text-gray-500 hover:text-orange-600">&larr; Kembali</a>
  <h1 class="mt-2 mb-6 text-2xl font-bold">Tambah Restoran</h1>

  <form method="post" enctype="multipart/form-data" class="bg-white border rounded-lg shadow-sm p-6 space-y-5"
    novalidate>
    <?php if (function_exists('csrf_field'))
      echo csrf_field(); ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="name">Nama restoran</label>
      <input id="name" name="name" maxlength="150" required value="<?= e($old['name']) ?>"
        class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['name'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="category_id">Kategori</label>
      <select id="category_id" name="category_id" required
        class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['category_id']) ? 'border-red-400' : '' ?>">
        <option value="">-- Pilih kategori --</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (int) $old['category_id'] === (int) $c['id'] ? 'selected' : '' ?>>

            <?= e($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['category_id'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= e($errors['category_id']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="address">Alamat</label>
      <input id="address" name="address" maxlength="255" required value="<?= e($old['address']) ?>"
        class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['address']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['address'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= e($errors['address']) ?></p><?php endif; ?>
    </div>

    <?php include __DIR__ . '/../includes/map_picker.php'; ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="description">Deskripsi (opsional)</label>
      <textarea id="description" name="description" rows="4" maxlength="2000"
        class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['description']) ? 'border-red-400' : '' ?>"><?= e($old['description']) ?></textarea>
      <?php if (isset($errors['description'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= e($errors['description']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="image">Foto (opsional)</label>
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
        class="w-full text-sm <?= isset($errors['image']) ? 'text-red-600' : '' ?>">
      <p class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
      <?php if (isset($errors['image'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= e($errors['image']) ?></p><?php endif; ?>
    </div>

    <div class="flex gap-3 pt-2">
      <button class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Simpan</button>
      <a href="<?= BASE_URL ?>/restaurants/index.php" class="px-4 py-2 rounded border hover:bg-gray-50">Batal</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
