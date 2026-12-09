<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/review_helpers.php';
require_once __DIR__ . '/../services/weather.php';

$restaurant_id = (int)($_GET['restaurant_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM restaurants WHERE id = ?');
$stmt->execute([$restaurant_id]);
$restaurant = $stmt->fetch();
if (!$restaurant) die('Restoran tidak ditemukan.');

$stmt = $pdo->prepare('SELECT r.*, u.name AS user_name
    FROM reviews r JOIN users u ON u.id = r.user_id
    WHERE r.restaurant_id = ? ORDER BY r.id DESC');
$stmt->execute([$restaurant_id]);
$reviews = $stmt->fetchAll();

$total = 0;
$already = false;
foreach ($reviews as $r) {
    $total += $r['rating'];
    if (is_logged() && $r['user_id'] == $_SESSION['user_id']) $already = true;
}
$average = $reviews ? round($total / count($reviews), 1) : 0;
$weather = get_weather($restaurant['latitude'], $restaurant['longitude']);

$pageTitle = $restaurant['name'];
include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto space-y-6">
  <?php if (!empty($_SESSION['flash'])): ?>
    <div class="bg-amber-50 text-sm p-3 rounded"><?= h($_SESSION['flash']) ?></div>
    <?php unset($_SESSION['flash']); ?>
  <?php endif; ?>

  <div>
    <h1 class="text-2xl font-bold"><?= h($restaurant['name']) ?></h1>
    <p class="text-gray-500 text-sm"><?= h($restaurant['address']) ?></p>
    <p class="text-sm">Rating: <?= $average ?> / 5 (<?= count($reviews) ?> review)</p>
    <p class="text-sm">
      <?php if ($weather): ?>
        Cuaca: <?= h($weather['kondisi']) ?>, <?= $weather['suhu'] ?> &deg;C
        (<a href="https://open-meteo.com/" class="underline">Open-Meteo</a>)
      <?php else: ?>
        Cuaca tidak tersedia.
      <?php endif; ?>
    </p>
    <?php if (is_logged()): ?>
      <form method="POST" action="favorites.php" class="mt-2">
        <?= csrf_field() ?>
        <input type="hidden" name="restaurant_id" value="<?= $restaurant_id ?>">
        <button name="action" value="add" class="px-3 py-1.5 rounded border text-sm">Simpan ke favorit</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (is_logged() && !$already): ?>
    <form method="POST" action="review_create.php" class="space-y-3 bg-white border rounded p-4">
      <?= csrf_field() ?>
      <input type="hidden" name="restaurant_id" value="<?= $restaurant_id ?>">
      <select name="rating" class="border rounded px-3 py-2 text-sm">
        <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> bintang</option><?php endfor; ?>
      </select>
      <textarea name="comment" rows="3" required minlength="3" maxlength="1000" placeholder="Tulis ulasanmu" class="w-full border rounded px-3 py-2 text-sm"></textarea>
      <button class="bg-orange-600 text-white px-4 py-2 rounded text-sm">Kirim</button>
    </form>
  <?php endif; ?>

  <?php foreach ($reviews as $r): ?>
    <div class="border-b pb-3 text-sm">
      <div class="font-medium"><?= h($r['user_name']) ?> · <?= (int)$r['rating'] ?>/5</div>
      <p><?= h($r['comment']) ?></p>
      <?php if (can_manage($r['user_id'])): ?>
        <div class="flex gap-3 mt-1">
          <a href="review_edit.php?id=<?= (int)$r['id'] ?>" class="underline">Ubah</a>
          <form method="POST" action="review_delete.php" onsubmit="return confirm('Hapus review ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="text-red-600 underline">Hapus</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php if (!$reviews): ?><p class="text-gray-500 text-sm">Belum ada review.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>