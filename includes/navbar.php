<?php
require_once __DIR__ . '/auth.php'; // csrf_field() untuk tombol logout
$loggedIn = !empty($_SESSION['user_id']);
$role     = $_SESSION['role'] ?? 'user';
?>
<nav class="bg-white border-b shadow-sm">
  <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between">
    <a href="<?= BASE_URL ?>/index.php" class="text-xl font-bold text-orange-600">FoodieHub</a>
    <div class="flex items-center gap-4 text-sm">
      <a href="<?= BASE_URL ?>/restaurants/index.php" class="hover:text-orange-600">Restoran</a>
      <a href="<?= BASE_URL ?>/reviews/recommendations.php" class="hover:text-orange-600">Rekomendasi</a>
      <?php if ($loggedIn): ?>
        <a href="<?= BASE_URL ?>/reviews/favorites.php" class="hover:text-orange-600">Favorit</a>
        <?php if ($role === 'admin'): ?>
          <a href="<?= BASE_URL ?>/categories/index.php" class="hover:text-orange-600">Kategori</a>
          <span class="px-2 py-0.5 rounded bg-orange-100 text-orange-700 text-xs">Admin</span>
        <?php endif; ?>
        <span class="text-gray-500"><?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></span>
        <form method="post" action="<?= BASE_URL ?>/auth/logout.php" class="inline">
          <?= csrf_field() ?>
          <button class="px-3 py-1.5 rounded bg-gray-800 text-white hover:bg-gray-700">Logout</button>
        </form>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/auth/login.php" class="hover:text-orange-600">Login</a>
        <a href="<?= BASE_URL ?>/auth/register.php"
           class="px-3 py-1.5 rounded bg-orange-600 text-white hover:bg-orange-500">Daftar</a>
      <?php endif; ?>
    </div>
  </div>
</nav>