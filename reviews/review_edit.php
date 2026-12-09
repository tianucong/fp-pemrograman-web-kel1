<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT * FROM reviews WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$review = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$review) {
    http_response_code(404);
    die("Review tidak ditemukan.");
}

if (!can_manage($review['user_id'])) {
    http_response_code(403);
    die("403 - Akses ditolak.");
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim((string)($_POST['comment'] ?? ''));
    $error   = validate_review($rating, $comment);

    if (!$error) {
        $stmt = mysqli_prepare($conn, "UPDATE reviews SET rating = ?, comment = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "isi", $rating, $comment, $id);
        mysqli_stmt_execute($stmt);
        set_flash("Review diubah.");
        header("Location: ../reviews.php?restaurant_id=" . (int)$review['restaurant_id']);
        exit;
    }
}

$title = "Ubah Review";
include __DIR__ . '/../navbar.php';
?>
<form method="POST" class="max-w-md mx-auto mt-10 px-4 space-y-3">
  <h1 class="text-xl font-semibold">Ubah review</h1>
  <?php if ($error): ?>
    <div class="bg-red-50 text-red-700 text-sm p-3 rounded"><?= h($error) ?></div>
  <?php endif; ?>
  <?= csrf_field() ?>
  <select name="rating" class="w-full border border-stone-300 rounded px-3 py-2">
    <?php for ($i = 5; $i >= 1; $i--): ?>
      <option value="<?= $i ?>" <?= (int)$review['rating'] === $i ? 'selected' : '' ?>><?= $i ?> bintang</option>
    <?php endfor; ?>
  </select>
  <textarea name="comment" rows="4" required minlength="3" maxlength="1000" class="w-full border border-stone-300 rounded px-3 py-2"><?= h($review['comment']) ?></textarea>
  <div class="flex gap-2 justify-end">
    <a href="../reviews.php?restaurant_id=<?= (int)$review['restaurant_id'] ?>" class="px-4 py-2 border border-stone-300 rounded">Batal</a>
    <button type="submit" name="update" class="px-4 py-2 bg-stone-800 text-white rounded">Simpan</button>
  </div>
</form>
</body>
</html>