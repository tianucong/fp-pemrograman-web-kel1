<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/currency.php';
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
$cur = strtoupper($_GET['cur'] ?? 'IDR');
if (!in_array($cur, SUPPORTED_CURRENCIES, true)) $cur = 'IDR';
$rates = $cur !== 'IDR' ? getExchangeRates($pdo) : [];

$isOwner = !empty($_SESSION['user_id']) && (
    ($_SESSION['role'] ?? '') === 'admin' ||
    (int) $restaurant['user_id'] === (int) $_SESSION['user_id']
);

$pageTitle = 'Menu ' . $restaurant['name'];
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($_SESSION['flash'])): ?>
  <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-700">
    <?= htmlspecialchars($_SESSION['flash']) ?>
  </div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-2xl font-bold">Menu <?= htmlspecialchars($restaurant['name']) ?></h1>
    <p class="text-sm text-gray-500"><?= count($menus) ?> menu</p>
  </div>
  <form method="get" class="flex items-center gap-2 text-sm">
    <input type="hidden" name="restaurant_id" value="<?= $restaurantId ?>">
    <label for="cur" class="text-gray-500">Tampilkan harga dalam</label>
    <select id="cur" name="cur" onchange="this.form.submit()"
            class="rounded border px-2 py-1 focus:outline-none focus:ring-2 focus:ring-orange-400">
        <option value="IDR">IDR (Rupiah)</option>
        <?php foreach (SUPPORTED_CURRENCIES as $c): ?>
        <option value="<?= $c ?>" <?= $c === $cur ? 'selected' : '' ?>><?= $c ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($cur !== 'IDR' && !$rates): ?>
        <span class="text-red-600">Kurs sedang tidak tersedia.</span>
    <?php endif; ?>
  </form>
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
          <?php if ($cur !== 'IDR'): ?>
            <?php $conv = convertFromIdr((int) $m['price_idr'], $cur, $rates); ?>
            <p class="text-sm text-gray-500">
                ≈ <?= $conv !== null ? htmlspecialchars(formatForeign($conv, $cur)) : 'kurs tidak tersedia' ?>
            </p>
          <?php endif; ?>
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