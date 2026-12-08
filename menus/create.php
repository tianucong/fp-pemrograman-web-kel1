<?php
require_once __DIR__ . '/../config/database.php';      // menyediakan $pdo
require_once __DIR__ . '/../includes/menu_helpers.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

$restaurantId = filter_var($_GET['restaurant_id'] ?? $_POST['restaurant_id'] ?? null, FILTER_VALIDATE_INT);
    ?: filter_var($_POST['restaurant_id'] ?? null, FILTER_VALIDATE_INT);
$restaurant = $restaurantId ? canManageRestaurant($pdo, $restaurantId) : null;
if (!$restaurant) {
    http_response_code(403);
    exit('Kamu tidak punya akses ke restoran ini.');
}

$errors = [];
$old = ['name' => '', 'description' => '', 'price_idr' => '', 'is_available' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('csrf_verify') && !csrf_verify()) {
        http_response_code(419);
        exit('Token CSRF tidak valid.');
    }

    [$data, $errors] = validateMenuInput($_POST);
    $old = $_POST + ['is_available' => 0];

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO menus (restaurant_id, name, description, price_idr, is_available)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $restaurant['id'], $data['name'], $data['description'],
            $data['price_idr'], $data['is_available'],
        ]);

        $_SESSION['flash'] = 'Menu berhasil ditambahkan.';
        header('Location: ' . BASE_URL . '/menus/index.php?restaurant_id=' . $restaurant['id']);
        exit;
    }
}

$pageTitle = 'Tambah Menu';
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($_SESSION['flash'])): ?>
  <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-700">
    <?= htmlspecialchars($_SESSION['flash']) ?>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="max-w-xl mx-auto">
  <a href="<?= BASE_URL ?>/menus/index.php?restaurant_id=<?= (int) $restaurant['id'] ?>"
     class="text-sm text-gray-500 hover:text-orange-600">&larr; Kembali ke menu</a>
  <h1 class="mt-2 text-2xl font-bold">Tambah Menu</h1>
  <p class="text-sm text-gray-500 mb-6"><?= htmlspecialchars($restaurant['name']) ?></p>

  <form method="post" class="bg-white border rounded-lg shadow-sm p-6 space-y-5" novalidate>
    <input type="hidden" name="restaurant_id" value="<?= (int) $restaurant['id'] ?>">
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

    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" name="is_available" value="1" <?= !empty($old['is_available']) ? 'checked' : '' ?>
             class="rounded border-gray-300 text-orange-600 focus:ring-orange-400">
      Menu tersedia
    </label>

    <div class="flex gap-3 pt-2">
      <button class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Simpan</button>
      <a href="<?= BASE_URL ?>/menus/index.php?restaurant_id=<?= (int) $restaurant['id'] ?>"
         class="px-4 py-2 rounded border hover:bg-gray-50">Batal</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>