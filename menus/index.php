<?php
require_once __DIR__ . '/../config/database.php';   // harus menyediakan $pdo (objek PDO)
if (session_status() === PHP_SESSION_NONE) session_start();

$restaurantId = filter_input(INPUT_GET, 'restaurant_id', FILTER_VALIDATE_INT);
if (!$restaurantId) {
    http_response_code(400);
    exit('Restoran tidak valid.');
}

$stmt = $pdo->prepare('SELECT id, user_id, name FROM restaurants WHERE id = ?');
$stmt->execute([$restaurantId]);
$restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$restaurant) {
    http_response_code(404);
    exit('Restoran tidak ditemukan.');
}

$stmt = $pdo->prepare('SELECT * FROM menus WHERE restaurant_id = ? ORDER BY created_at DESC');
$stmt->execute([$restaurantId]);
$menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

$isOwner = !empty($_SESSION['user_id']) && (
    ($_SESSION['role'] ?? '') === 'admin' ||
    (int) $restaurant['user_id'] === (int) $_SESSION['user_id']
);

$pageTitle = 'Menu ' . $restaurant['name'];
include __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-2xl font-bold">Menu <?= htmlspecialchars($restaurant['name']) ?></h1>
    <p class="text-sm text-gray-500"><?= count($menus) ?> menu</p>
  </div>
  <?php if ($isOwner): ?>
    <a href="<?= BASE_URL ?>/menus/create.php?restaurant_id=<?= $restaurantId ?>"
       class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">+ Tambah Menu</a>
  <?php endif; ?>
</div>

<?php if (!$menus): ?>
  <div class="rounded border border-dashed bg-white p-10 text-center text-gray-500">
    Belum ada menu untuk restoran ini.
  </div>
<?php else: ?>
  <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($menus as $m): ?>
      <div class="bg-white rounded-lg shadow-sm border overflow-hidden flex flex-col">
        <?php if ($m['image_path']): ?>
          <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($m['image_path']) ?>"
               alt="<?= htmlspecialchars($m['name']) ?>" class="h-40 w-full object-cover">
        <?php else: ?>
          <div class="h-40 w-full bg-gray-100 flex items-center justify-center text-gray-400 text-sm">Tanpa foto</div>
        <?php endif; ?>

        <div class="p-4 flex-1 flex flex-col">
          <div class="flex items-start justify-between gap-2">
            <h2 class="font-semibold"><?= htmlspecialchars($m['name']) ?></h2>
            <?php if (!$m['is_available']): ?>
              <span class="shrink-0 px-2 py-0.5 rounded bg-red-100 text-red-700 text-xs">Habis</span>
            <?php endif; ?>
          </div>
          <p class="mt-1 text-sm text-gray-500 flex-1"><?= htmlspecialchars($m['description'] ?? '') ?></p>
          <p class="mt-3 text-lg font-bold text-orange-600">
            Rp <?= number_format((int) $m['price_idr'], 0, ',', '.') ?>
          </p>
          <!-- TODO issue kurs: tampilkan konversi mata uang di sini -->

          <?php if ($isOwner): ?>
            <div class="mt-4 flex gap-2 text-sm">
              <a href="<?= BASE_URL ?>/menus/edit.php?id=<?= (int) $m['id'] ?>"
                 class="px-3 py-1.5 rounded border hover:bg-gray-50">Edit</a>
              <form action="<?= BASE_URL ?>/menus/delete.php" method="post"
                    onsubmit="return confirm('Hapus menu ini?')">
                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                <?php if (function_exists('csrf_field')) echo csrf_field(); ?>
                <button class="px-3 py-1.5 rounded border border-red-300 text-red-600 hover:bg-red-50">Hapus</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>