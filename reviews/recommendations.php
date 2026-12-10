<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/review_helpers.php';

$top = $pdo->query('SELECT r.id, r.name, r.address,
        ROUND(AVG(v.rating), 1) AS average, COUNT(v.id) AS total
    FROM restaurants r JOIN reviews v ON v.restaurant_id = r.id
    GROUP BY r.id, r.name, r.address
    ORDER BY average DESC, total DESC
    LIMIT 5')->fetchAll();

$pageTitle = 'Rekomendasi';
include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto space-y-4">
  <h1 class="text-2xl font-bold">Rekomendasi Rating Tertinggi</h1>
  <?php if (is_logged()): ?><a href="favorites.php" class="underline text-sm">Favorit saya</a><?php endif; ?>

  <?php foreach ($top as $t): ?>
    <a href="reviews.php?restaurant_id=<?= (int)$t['id'] ?>" class="block bg-white border rounded p-4">
      <div class="font-semibold"><?= h($t['name']) ?></div>
      <div class="text-sm text-gray-500"><?= h($t['address']) ?></div>
      <div class="text-sm text-orange-600"><?= $t['average'] ?> / 5 (<?= (int)$t['total'] ?> review)</div>
    </a>
  <?php endforeach; ?>

  <?php if (!$top): ?><p class="text-gray-500 text-sm">Belum ada review.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>