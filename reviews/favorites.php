<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/review_helpers.php';
require_login();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        http_response_code(403);
        die('Token tidak valid.');
    }
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'add') {
        $rid = (int)($_POST['restaurant_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT 1 FROM restaurants WHERE id = ?');
        $stmt->execute([$rid]);
        if (!$stmt->fetchColumn()) {
            $_SESSION['flash'] = 'Restoran tidak ditemukan.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO favorites (user_id, restaurant_id) VALUES (?, ?)');
                $stmt->execute([$user_id, $rid]);
                $_SESSION['flash'] = 'Ditambahkan ke favorit.';
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') throw $e;   // 23000 = UNIQUE (user_id, restaurant_id)
                $_SESSION['flash'] = 'Sudah ada di favorit.';
            }
        }
    } elseif ($action === 'note') {
        $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 255);
        $stmt = $pdo->prepare('UPDATE favorites SET note = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$note, $id, $user_id]);
        $_SESSION['flash'] = 'Catatan disimpan.';
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM favorites WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $user_id]);
        $_SESSION['flash'] = 'Dihapus dari favorit.';
    }

    header('Location: favorites.php');
    exit;
}

$stmt = $pdo->prepare('SELECT f.id, f.note, f.restaurant_id, r.name, r.address
    FROM favorites f JOIN restaurants r ON r.id = f.restaurant_id
    WHERE f.user_id = ? ORDER BY f.id DESC');
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll();

$pageTitle = 'Favorit Saya';
include __DIR__ . '/../includes/header.php';
?>
<div class="max-w-3xl mx-auto space-y-4">
  <h1 class="text-2xl font-bold">Favorit Saya</h1>
  <a href="recommendations.php" class="underline text-sm">Lihat rekomendasi</a>

  <?php if (!empty($_SESSION['flash'])): ?>
    <div class="bg-amber-50 text-sm p-3 rounded"><?= h($_SESSION['flash']) ?></div>
    <?php unset($_SESSION['flash']); ?>
  <?php endif; ?>

  <?php foreach ($favorites as $f): ?>
    <div class="bg-white border rounded p-4 space-y-2 text-sm">
      <a href="reviews.php?restaurant_id=<?= (int)$f['restaurant_id'] ?>" class="font-semibold underline"><?= h($f['name']) ?></a>
      <p class="text-gray-500"><?= h($f['address']) ?></p>
      <form method="POST" class="flex gap-2">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
        <input name="note" value="<?= h($f['note']) ?>" maxlength="255" placeholder="Catatan" class="flex-1 border rounded px-3 py-1.5">
        <button name="action" value="note" class="px-3 py-1.5 border rounded">Simpan</button>
        <button name="action" value="delete" class="px-3 py-1.5 border rounded text-red-600">Hapus</button>
      </form>
    </div>
  <?php endforeach; ?>

  <?php if (!$favorites): ?><p class="text-gray-500 text-sm">Belum ada favorit.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>