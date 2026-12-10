<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers (e, redirect)
require_once __DIR__ . '/../includes/restaurant_helpers.php';
require_once __DIR__ . '/../includes/upload_helpers.php';
if (file_exists(__DIR__ . '/../includes/auth.php')) require_once __DIR__ . '/../includes/auth.php';

// 1. Wajib login
if (empty($_SESSION['user_id'])) {
    redirect('/auth/login.php');
}

// 2. id restoran dari URL: edit.php?id=5
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Restoran tidak valid.');
}

// 3. Ambil restoran yang mau diedit
$stmt = $pdo->prepare('SELECT * FROM restaurants WHERE id = ?');
$stmt->execute([$id]);
$restaurant = $stmt->fetch();
if (!$restaurant) {
    http_response_code(404);
    exit('Restoran tidak ditemukan.');
}

// 4. CEK PEMILIK di sisi server (anti-IDOR): hanya pemilik atau admin
if (!canEditRestaurant((int) $restaurant['user_id'])) {
    http_response_code(403);
    exit('Kamu tidak punya akses untuk mengedit restoran ini.');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$errors = [];
// Isian awal form = data restoran yang tersimpan sekarang
$old = [
    'name'        => $restaurant['name'],
    'address'     => $restaurant['address'],
    'description' => $restaurant['description'] ?? '',
    'category_id' => $restaurant['category_id'],
    'latitude'    => $restaurant['latitude'],
    'longitude'   => $restaurant['longitude'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('csrf_verify') && !csrf_verify()) {
        http_response_code(419);
        exit('Token CSRF tidak valid.');
    }

    [$data, $errors] = validateRestaurantInput($_POST, $pdo);
    $old = $data;

    // Foto baru (opsional). Dicek setelah data teks valid.
    $uploaded = null;
    if (!$errors) {
        [$uploaded, $imageError] = handleImageUpload($_FILES['image'] ?? []);
        if ($imageError) {
            $errors['image'] = $imageError;
        }
    }

    if (!$errors) {
        // Tentukan foto akhir: foto baru > hapus foto > biarkan foto lama
        $newImage = $restaurant['image_path'];
        if ($uploaded) {
            $newImage = $uploaded;
        } elseif (!empty($_POST['remove_image'])) {
            $newImage = null;
        }

        try {
            // user_id TIDAK ikut diubah: pemilik tetap pemilik asli
            $stmt = $pdo->prepare(
                'UPDATE restaurants
                 SET category_id = ?, name = ?, address = ?, description = ?, image_path = ?, latitude = ?, longitude = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['category_id'], $data['name'], $data['address'],
                $data['description'] ?: null, $newImage, $data['latitude'], $data['longitude'],
                $restaurant['id'],
            ]);
        } catch (Throwable $e) {
            deleteUploadedImage($uploaded);   // simpan gagal -> buang foto baru yang sudah terlanjur diupload
            throw $e;
        }

        // Simpan berhasil -> baru hapus file foto lama dari folder uploads/
        if ($newImage !== $restaurant['image_path']) {
            deleteUploadedImage($restaurant['image_path']);
        }

        $_SESSION['flash'] = 'Restoran berhasil diperbarui.';
        redirect('/restaurants/detail.php?id=' . (int) $restaurant['id']);
    }
}

$pageTitle = 'Edit Restoran';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-xl mx-auto">
  <a href="<?= BASE_URL ?>/restaurants/detail.php?id=<?= (int) $restaurant['id'] ?>" class="text-sm text-gray-500 hover:text-orange-600">&larr; Kembali</a>
  <h1 class="mt-2 mb-6 text-2xl font-bold">Edit Restoran</h1>

  <form method="post" enctype="multipart/form-data" class="bg-white border rounded-lg shadow-sm p-6 space-y-5" novalidate>
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="name">Nama restoran</label>
      <input id="name" name="name" maxlength="150" required value="<?= e($old['name']) ?>"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['name'])): ?><p class="mt-1 text-sm text-red-600"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="category_id">Kategori</label>
      <select id="category_id" name="category_id" required
              class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['category_id']) ? 'border-red-400' : '' ?>">
        <option value="">-- Pilih kategori --</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (int) $old['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['category_id'])): ?><p class="mt-1 text-sm text-red-600"><?= e($errors['category_id']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="address">Alamat</label>
      <input id="address" name="address" maxlength="255" required value="<?= e($old['address']) ?>"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['address']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['address'])): ?><p class="mt-1 text-sm text-red-600"><?= e($errors['address']) ?></p><?php endif; ?>
    </div>

    <?php include __DIR__ . '/../includes/map_picker.php'; ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="description">Deskripsi (opsional)</label>
      <textarea id="description" name="description" rows="4" maxlength="2000"
                class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['description']) ? 'border-red-400' : '' ?>"><?= e($old['description']) ?></textarea>
      <?php if (isset($errors['description'])): ?><p class="mt-1 text-sm text-red-600"><?= e($errors['description']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="image">Foto</label>

      <?php if ($restaurant['image_path']): ?>
        <div class="mb-3">
          <img src="<?= BASE_URL ?>/uploads/<?= e($restaurant['image_path']) ?>" alt="Foto saat ini"
               class="h-32 w-auto rounded border object-cover">
          <label class="mt-2 flex items-center gap-2 text-sm">
            <input type="checkbox" name="remove_image" value="1">
            Hapus foto ini
          </label>
        </div>
      <?php endif; ?>

      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
             class="w-full text-sm <?= isset($errors['image']) ? 'text-red-600' : '' ?>">
      <p class="mt-1 text-xs text-gray-500">
        <?= $restaurant['image_path'] ? 'Pilih file baru untuk mengganti foto. ' : '' ?>JPG, PNG, atau WebP. Maksimal 2 MB.
      </p>
      <?php if (isset($errors['image'])): ?><p class="mt-1 text-sm text-red-600"><?= e($errors['image']) ?></p><?php endif; ?>
    </div>

    <div class="flex gap-3 pt-2">
      <button class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Simpan Perubahan</button>
      <a href="<?= BASE_URL ?>/restaurants/detail.php?id=<?= (int) $restaurant['id'] ?>" class="px-4 py-2 rounded border hover:bg-gray-50">Batal</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
