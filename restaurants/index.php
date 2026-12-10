<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers (e, redirect)

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);

$sql = 'SELECT r.id, r.name, r.address, r.image_path, c.name AS category_name
        FROM restaurants r
        JOIN categories c ON c.id = r.category_id';
$params = [];
if ($categoryId) {
  $sql .= ' WHERE r.category_id = ?';
  $params[] = $categoryId;
}
$sql .= ' ORDER BY r.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$restaurants = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$pageTitle = 'Daftar Restoran';
include __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
  <h1 class="text-2xl font-bold">Restoran</h1>
  <?php if (!empty($_SESSION['user_id'])): ?>
    <a href="<?= BASE_URL ?>/restaurants/create.php"
      class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500 text-sm">+ Tambah Restoran</a>
  <?php endif; ?>
</div>

<?php if ($flash): ?>
  <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800"><?= e($flash) ?></div>
<?php endif; ?>

<!-- Filter kategori (method GET -> hasilnya muncul di URL) -->
<form method="get" class="mb-6 flex items-center gap-2 text-sm">
  <label for="category" class="font-medium">Kategori:</label>
  <select id="category" name="category" class="rounded border px-3 py-2" onchange="this.form.submit()">
    <option value="">Semua</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= $categoryId === (int) $c['id'] ? 'selected' : '' ?>>
        <?= e($c['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <noscript><button class="px-3 py-2 rounded border">Filter</button></noscript>
</form>

<?php if (!$restaurants): ?>
  <p class="text-gray-500">Belum ada restoran.</p>
<?php else: ?>
  <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($restaurants as $r): ?>
      <div class="bg-white border rounded-lg shadow-sm overflow-hidden flex flex-col">
        <?php if ($r['image_path']): ?>
          <img src="<?= BASE_URL ?>/uploads/<?= e($r['image_path']) ?>" alt="<?= e($r['name']) ?>"
            class="h-40 w-full object-cover">
        <?php else: ?>
          <div class="h-40 bg-gray-100 flex items-center justify-center text-gray-400 text-sm">Tidak ada foto</div>
        <?php endif; ?>

        <div class="p-4 flex-1 flex flex-col">
          <span
            class="self-start text-xs px-2 py-0.5 rounded bg-orange-100 text-orange-700"><?= e($r['category_name']) ?></span>
          <h2 class="mt-2 font-semibold text-lg"><?= e($r['name']) ?></h2>
          <p class="text-sm text-gray-500 flex-1"><?= e($r['address']) ?></p>

          <div class="mt-4 flex gap-3 text-sm">
            <a href="<?= BASE_URL ?>/restaurants/detail.php?id=<?= (int) $r['id'] ?>"
              class="text-orange-600 hover:underline">Detail</a>
            <a href="<?= BASE_URL ?>/menus/index.php?restaurant_id=<?= (int) $r['id'] ?>"
              class="text-orange-600 hover:underline">Menu</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>