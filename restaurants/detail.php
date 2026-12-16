<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers (e, redirect)
require_once __DIR__ . '/../includes/restaurant_helpers.php';
if (file_exists(__DIR__ . '/../includes/auth.php'))
  require_once __DIR__ . '/../includes/auth.php';

// Ambil id dari URL: detail.php?id=5 (harus angka)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
  http_response_code(400);
  exit('Restoran tidak valid.');
}

// Restoran + nama kategori + nama pemilik (dua JOIN)
$stmt = $pdo->prepare(
  'SELECT r.*, c.name AS category_name, u.name AS owner_name
     FROM restaurants r
     JOIN categories c ON c.id = r.category_id
     JOIN users u      ON u.id = r.user_id
     WHERE r.id = ?'
);
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
  http_response_code(404);
  exit('Restoran tidak ditemukan.');
}

$canEdit = canEditRestaurant((int) $r['user_id']);

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$pageTitle = $r['name'];
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
  <a href="<?= BASE_URL ?>/restaurants/index.php" class="text-sm text-gray-500 hover:text-orange-600">&larr; Kembali ke
    daftar</a>

  <?php if ($flash): ?>
    <div class="mt-4 rounded border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800"><?= e($flash) ?></div>
  <?php endif; ?>

  <div class="mt-4 bg-white border rounded-lg shadow-sm overflow-hidden">
    <?php if ($r['image_path']): ?>
      <img src="<?= BASE_URL ?>/uploads/<?= e($r['image_path']) ?>" alt="<?= e($r['name']) ?>"
        class="h-64 w-full object-cover">
    <?php endif; ?>

    <div class="p-6">
      <span class="text-xs px-2 py-0.5 rounded bg-orange-100 text-orange-700"><?= e($r['category_name']) ?></span>
      <h1 class="mt-2 text-2xl font-bold"><?= e($r['name']) ?></h1>
      <p class="text-sm text-gray-500">Ditambahkan oleh <?= e($r['owner_name']) ?></p>

      <h2 class="mt-6 font-semibold">Alamat</h2>
      <p class="text-gray-700"><?= e($r['address']) ?></p>

      <?php if ($r['description']): ?>
        <h2 class="mt-4 font-semibold">Deskripsi</h2>
        <p class="text-gray-700"><?= nl2br(e($r['description'])) ?></p>
      <?php endif; ?>

      <?php if ($r['latitude'] !== null && $r['longitude'] !== null): ?>
        <h2 class="mt-4 font-semibold">Lokasi</h2>
        <div id="map-view" class="mt-2 h-64 rounded border z-0"
          data-lat="<?= e($r['latitude']) ?>" data-lng="<?= e($r['longitude']) ?>" data-name="<?= e($r['name']) ?>"></div>
        <a href="https://www.openstreetmap.org/?mlat=<?= urlencode($r['latitude']) ?>&amp;mlon=<?= urlencode($r['longitude']) ?>#map=17/<?= urlencode($r['latitude']) ?>/<?= urlencode($r['longitude']) ?>"
          target="_blank" rel="noopener noreferrer" class="mt-1 inline-block text-sm text-orange-600 hover:underline">
          Buka di OpenStreetMap
        </a>

        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
          integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script src="<?= BASE_URL ?>/assets/js/map.js"></script>
        <script>FoodieMap.view(document.getElementById('map-view'));</script>
      <?php endif; ?>

      <div class="mt-6 flex flex-wrap gap-3 text-sm">
        <a href="<?= BASE_URL ?>/menus/index.php?restaurant_id=<?= (int) $r['id'] ?>"
          class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Lihat Menu</a>
        <a href="<?= BASE_URL ?>/reviews/reviews.php?restaurant_id=<?= (int) $r['id'] ?>"
          class="px-4 py-2 rounded border hover:bg-gray-50">Review &amp; Cuaca</a>

        <?php if ($canEdit): ?>
          <a href="<?= BASE_URL ?>/restaurants/edit.php?id=<?= (int) $r['id'] ?>"
            class="px-4 py-2 rounded border hover:bg-gray-50">Edit</a>
          <form method="post" action="<?= BASE_URL ?>/restaurants/delete.php"
            onsubmit="return confirm('Hapus restoran ini beserta menu dan reviewnya?');">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <?php if (function_exists('csrf_field'))
              echo csrf_field(); ?>
            <button class="px-4 py-2 rounded border border-red-300 text-red-600 hover:bg-red-50">Hapus</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>