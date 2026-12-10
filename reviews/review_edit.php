<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/review_helpers.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ?');
$stmt->execute([$id]);
$review = $stmt->fetch();
if (!$review) die('Review tidak ditemukan.');

if (!can_manage($review['user_id'])) {
    http_response_code(403);
    die('Akses ditolak.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(403);
        die('Token tidak valid.');
    }
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim((string)($_POST['comment'] ?? ''));
    $error   = validate_review($rating, $comment);

    if (!$error) {
        $stmt = $pdo->prepare('UPDATE reviews SET rating = ?, comment = ? WHERE id = ?');
        $stmt->execute([$rating, $comment, $id]);
        $_SESSION['flash'] = 'Review diubah.';
        header('Location: reviews.php?restaurant_id=' . $review['restaurant_id']);
        exit;
    }
}

$pageTitle = 'Ubah Review';
include __DIR__ . '/../includes/header.php';
?>
<form method="POST" class="max-w-md mx-auto space-y-3">
  <h1 class="text-xl font-bold">Ubah review</h1>
  <?php if ($error): ?><div class="bg-red-50 text-red-700 text-sm p-3 rounded"><?= h($error) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <select name="rating" class="w-full border rounded px-3 py-2">
    <?php for ($i = 5; $i >= 1; $i--): ?>
      <option value="<?= $i ?>" <?= $review['rating'] == $i ? 'selected' : '' ?>><?= $i ?> bintang</option>
    <?php endfor; ?>
  </select>
  <textarea name="comment" rows="4" required minlength="3" maxlength="1000" class="w-full border rounded px-3 py-2"><?= h($review['comment']) ?></textarea>
  <div class="flex gap-2 justify-end">
    <a href="reviews.php?restaurant_id=<?= (int)$review['restaurant_id'] ?>" class="px-4 py-2 border rounded">Batal</a>
    <button class="px-4 py-2 bg-orange-600 text-white rounded">Simpan</button>
  </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>