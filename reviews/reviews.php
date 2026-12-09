<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/services/weather.php';

$restaurant_id = (int)($_GET['restaurant_id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM restaurants WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
mysqli_stmt_execute($stmt);
$restaurant = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$restaurant) {
    http_response_code(404);
    die("Restoran tidak ditemukan.");
}

// READ: review + nama penulisnya (relasi ke users)
$stmt = mysqli_prepare($conn, "SELECT r.*, u.name AS user_name
    FROM reviews r JOIN users u ON u.id = r.user_id
    WHERE r.restaurant_id = ? ORDER BY r.id DESC");
mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
mysqli_stmt_execute($stmt);
$reviews = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$average = $reviews ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 0;
$already = is_logged() && in_array((int)$_SESSION['user_id'], array_map('intval', array_column($reviews, 'user_id')), true);
$weather = get_weather($restaurant['latitude'], $restaurant['longitude']);
$msg     = get_flash();

$title = $restaurant['name'];
include __DIR__ . '/navbar.php';
?>
<div class="max-w-3xl mx-auto px-4 py-8 space-y-6">
  <div>
    <h1 class="text-2xl font-semibold"><?= h($restaurant['name']) ?></h1>
    <p class="text-stone-500 text-sm"><?= h($restaurant['address']) ?></p>
    <p class="text-sm mt-1">Rating: <?= $average ?> / 5 (<?= count($reviews) ?> review)</p>
    <p class="text-sm">
      <?php if ($weather): ?>
        Cuaca: <?= h($weather['kondisi']) ?>, <?= h($weather['suhu']) ?> &deg;C
        (<a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer" class="underline">Open-Meteo</a>)
      <?php else: ?>
        Cuaca tidak tersedia.
      <?php endif; ?>
    </p>
  </div>

  <?php if ($msg): ?>
    <div class="bg-amber-50 text-sm p-3 rounded"><?= h($msg) ?></div>
  <?php endif; ?>

  <?php if (!is_logged()): ?>
    <p class="text-sm">Masuk dulu untuk menulis review.</p>
  <?php elseif (!$already): ?>
    <form method="POST" action="reviews/create.php" class="space-y-3 border border-stone-200 rounded p-4">
      <?= csrf_field() ?>
      <input type="hidden" name="restaurant_id" value="<?= $restaurant_id ?>">
      <select name="rating" required class="border border-stone-300 rounded px-3 py-2 text-sm">
        <?php for ($i = 5; $i >= 1; $i--): ?>
          <option value="<?= $i ?>"><?= $i ?> bintang</option>
        <?php endfor; ?>
      </select>
      <textarea name="comment" rows="3" required minlength="3" maxlength="1000" placeholder="Tulis ulasanmu" class="w-full border border-stone-300 rounded px-3 py-2 text-sm"></textarea>
      <button type="submit" class="bg-stone-800 text-white px-4 py-2 rounded text-sm">Kirim</button>
    </form>
  <?php endif; ?>

  <?php foreach ($reviews as $r): ?>
    <div class="border-b border-stone-200 pb-3 text-sm">
      <div class="font-medium"><?= h($r['user_name']) ?> · <?= (int)$r['rating'] ?>/5</div>
      <p><?= nl2br(h($r['comment'])) ?></p>
      <?php if (can_manage($r['user_id'])): ?>
        <div class="flex gap-3 mt-1">
          <a href="reviews/edit.php?id=<?= (int)$r['id'] ?>" class="underline">Ubah</a>
          <form method="POST" action="reviews/delete.php" onsubmit="return confirm('Hapus review ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button type="submit" class="text-red-600 underline">Hapus</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php if (!$reviews): ?>
    <p class="text-stone-500 text-sm">Belum ada review.</p>
  <?php endif; ?>
</div>
</body>
</html>