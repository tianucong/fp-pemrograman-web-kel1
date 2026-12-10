<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers + require_admin()
if (file_exists(__DIR__ . '/../includes/auth.php')) require_once __DIR__ . '/../includes/auth.php';

require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Kategori tidak valid.');
}

$stmt = $pdo->prepare('SELECT id, name, description FROM categories WHERE id = ?');
$stmt->execute([$id]);
$category = $stmt->fetch();
if (!$category) {
    http_response_code(404);
    exit('Kategori tidak ditemukan.');
}

$errors = [];
$old = ['name' => $category['name'], 'description' => $category['description'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('csrf_verify') && !csrf_verify()) {
        http_response_code(419);
        exit('Token CSRF tidak valid.');
    }

    $name = is_string($_POST['name'] ?? null)        ? trim($_POST['name'])        : '';
    $desc = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
    $old = ['name' => $name, 'description' => $desc];

    if ($name === '' || mb_strlen($name) > 80) {
        $errors['name'] = 'Nama kategori wajib diisi (maksimal 80 karakter).';
    }
    if (mb_strlen($desc) > 255) {
        $errors['description'] = 'Deskripsi maksimal 255 karakter.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
            $stmt->execute([$name, $desc ?: null, $category['id']]);
            $_SESSION['flash'] = 'Kategori diperbarui.';
            redirect('/categories/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['name'] = 'Nama kategori sudah ada.';
            } else {
                throw $e;
            }
        }
    }
}

$pageTitle = 'Edit Kategori';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-xl mx-auto">
  <a href="<?= BASE_URL ?>/categories/index.php" class="text-sm text-gray-500 hover:text-orange-600">&larr; Kembali</a>
  <h1 class="mt-2 mb-6 text-2xl font-bold">Edit Kategori</h1>

  <form method="post" class="bg-white border rounded-lg shadow-sm p-6 space-y-5" novalidate>
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="name">Nama</label>
      <input id="name" name="name" maxlength="80" required value="<?= e($old['name']) ?>"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['name'])): ?><p class="mt-1 text-sm text-red-600"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="description">Deskripsi (opsional)</label>
      <input id="description" name="description" maxlength="255" value="<?= e($old['description']) ?>"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['description']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['description'])): ?><p class="mt-1 text-sm text-red-600"><?= e($errors['description']) ?></p><?php endif; ?>
    </div>

    <div class="flex gap-3 pt-2">
      <button class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Simpan Perubahan</button>
      <a href="<?= BASE_URL ?>/categories/index.php" class="px-4 py-2 rounded border hover:bg-gray-50">Batal</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
