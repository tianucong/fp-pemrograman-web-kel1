<?php
require_once __DIR__ . '/config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/includes/auth_session.php';  // session + helpers (e, redirect)

// Kategori (jadi tombol pintasan ke daftar restoran yang sudah terfilter)
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

// 6 restoran terbaru + nama kategorinya
$restaurants = $pdo->query(
    'SELECT r.id, r.name, r.address, r.image_path, c.name AS category_name
     FROM restaurants r
     JOIN categories c ON c.id = r.category_id
     ORDER BY r.created_at DESC
     LIMIT 6'
)->fetchAll();

$loggedIn = !empty($_SESSION['user_id']);

$pageTitle = 'Beranda';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="bg-orange-50 border border-orange-100 rounded-lg px-6 py-10 text-center">
  <h1 class="text-3xl font-bold text-orange-600">FoodieHub</h1>
  <p class="mt-2 text-gray-600">Temukan restoran, lihat menu, dan baca review dari pecinta kuliner.</p>
  <div class="mt-6 flex justify-center gap-3 text-sm">
    <a href="<?= BASE_URL ?>/restaurants/index.php"
       class="px-5 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Lihat Semua Restoran</a>
    <?php if (!$loggedIn): ?>
      <a href="<?= BASE_URL ?>/auth/register.php" class="px-5 py-2 rounded border bg-white hover:bg-gray-50">Daftar Gratis</a>
    <?php endif; ?>
  </div>
  <?php if ($loggedIn): ?>
    <p class="mt-4 text-sm text-gray-500">Halo, <?= e($_SESSION['name'] ?? 'User') ?>!</p>
  <?php endif; ?>
</section>

<!-- Kategori -->
<?php if ($categories): ?>
<section class="mt-10">
  <h2 class="text-xl font-semibold mb-3">Kategori</h2>
  <div class="flex flex-wrap gap-2 text-sm">
    <?php foreach ($categories as $c): ?>
      <a href="<?= BASE_URL ?>/restaurants/index.php?category=<?= (int) $c['id'] ?>"
         class="px-3 py-1.5 rounded-full border bg-white hover:bg-orange-50 hover:border-orange-300">
        <?= e($c['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Restoran terbaru -->
<section class="mt-10">
  <div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-semibold">Restoran Terbaru</h2>
    <a href="<?= BASE_URL ?>/restaurants/index.php" class="text-sm text-orange-600 hover:underline">Lihat semua &rarr;</a>
  </div>

  <?php if (!$restaurants): ?>
    <p class="text-gray-500">Belum ada restoran.</p>
  <?php else: ?>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($restaurants as $r): ?>
        <?php include __DIR__ . '/includes/restaurant_card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Bagian "Rekomendasi (rating tertinggi)" milik Anggota C bisa dipasang di sini nanti -->

<?php include __DIR__ . '/includes/footer.php'; ?>
