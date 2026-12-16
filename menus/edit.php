<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/menu_helpers.php';
require_once __DIR__ . '/../includes/auth.php';           // session + csrf_verify()/csrf_field()
require_once __DIR__ . '/../includes/upload_helpers.php'; // handleImageUpload()
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$menuId = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
$menu   = $menuId ? findManageableMenu($pdo, $menuId) : null;
if (!$menu) {
    http_response_code(404);
    exit('Menu tidak ditemukan.');
}

$errors = [];
$old = $menu;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(419);
        exit('Token CSRF tidak valid.');
    }

    $_POST = array_map(fn($v) => is_scalar($v) ? $v : '', $_POST);
    [$data, $errors] = validateMenuInput($_POST);
    $old = array_merge($menu, $_POST, ['is_available' => $data['is_available']]);

    // Foto baru (opsional): dicek setelah data teks valid
    $uploaded = null;
    if (!$errors) {
        [$uploaded, $imageError] = handleImageUpload($_FILES['image'] ?? []);
        if ($imageError) $errors['image'] = $imageError;
    }

    if (!$errors) {
        // Foto akhir: foto baru > hapus foto > biarkan foto lama
        $newImage = $menu['image_path'];
        if ($uploaded) {
            $newImage = $uploaded;
        } elseif (!empty($_POST['remove_image'])) {
            $newImage = null;
        }

        try {
            // restaurant_id sengaja TIDAK diubah: menu tidak bisa dipindah ke restoran lain
            $stmt = $pdo->prepare(
                'UPDATE menus SET name = ?, description = ?, price_idr = ?, image_path = ?, is_available = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['name'], $data['description'], $data['price_idr'],
                $newImage, $data['is_available'], $menu['id'],
            ]);
        } catch (Throwable $e) {
            deleteUploadedImage($uploaded);   // simpan gagal -> buang foto baru
            throw $e;
        }

        // Simpan berhasil -> baru hapus file foto lama
        if ($newImage !== $menu['image_path']) {
            deleteUploadedImage($menu['image_path']);
        }

        $_SESSION['flash'] = 'Menu berhasil diperbarui.';
        header('Location: ' . BASE_URL . '/menus/index.php?restaurant_id=' . $menu['restaurant_id']);
        exit;
    }
}

$pageTitle = 'Edit Menu';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-xl mx-auto">
  <a href="<?= BASE_URL ?>/menus/index.php?restaurant_id=<?= (int) $menu['restaurant_id'] ?>"
     class="text-sm text-gray-500 hover:text-orange-600">&larr; Kembali ke menu</a>
  <h1 class="mt-2 text-2xl font-bold">Edit Menu</h1>
  <p class="text-sm text-gray-500 mb-6"><?= htmlspecialchars($menu['restaurant_name']) ?></p>

  <form method="post" enctype="multipart/form-data" class="bg-white border rounded-lg shadow-sm p-6 space-y-5" novalidate>
    <input type="hidden" name="id" value="<?= (int) $menu['id'] ?>">
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="name">Nama menu</label>
      <input id="name" name="name" maxlength="150" required
             value="<?= htmlspecialchars($old['name']) ?>"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400
                    <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['name'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= $errors['name'] ?></p>
      <?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="description">Deskripsi</label>
      <textarea id="description" name="description" rows="3" maxlength="255"
                class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400
                       <?= isset($errors['description']) ? 'border-red-400' : '' ?>"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
      <?php if (isset($errors['description'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= $errors['description'] ?></p>
      <?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="price_idr">Harga (Rp)</label>
      <input id="price_idr" name="price_idr" type="number" min="0" step="1" required
             value="<?= htmlspecialchars((string) $old['price_idr']) ?>"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400
                    <?= isset($errors['price_idr']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['price_idr'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= $errors['price_idr'] ?></p>
      <?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="image">Foto</label>
      <?php if ($menu['image_path']): ?>
        <div class="mb-3">
          <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($menu['image_path']) ?>" alt="Foto saat ini"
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
        <?= $menu['image_path'] ? 'Pilih file baru untuk mengganti foto. ' : '' ?>JPG, PNG, atau WebP. Maksimal 2 MB.
      </p>
      <?php if (isset($errors['image'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= htmlspecialchars($errors['image']) ?></p>
      <?php endif; ?>
    </div>

    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" name="is_available" value="1" <?= !empty($old['is_available']) ? 'checked' : '' ?>
             class="rounded border-gray-300 text-orange-600 focus:ring-orange-400">
      Menu tersedia
    </label>

    <div class="flex gap-3 pt-2">
      <button class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Simpan perubahan</button>
      <a href="<?= BASE_URL ?>/menus/index.php?restaurant_id=<?= (int) $menu['restaurant_id'] ?>"
         class="px-4 py-2 rounded border hover:bg-gray-50">Batal</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>