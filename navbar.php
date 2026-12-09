<?php
require_once 'auth.php';
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title??'FoodieHub') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-stone-800 min-h-screen">
<nav class="border-b border-stone-200">
  <div class="max-w-3xl mx-auto px-4 h-16 flex items-center justify-between">
    <span class="text-xl font-bold">FoodieHub</span>
    <div class="flex items-center gap-4 text-sm">
      <?php if (is_logged()): ?>
        <span><?= h($_SESSION['name']) ?> (<?= h(current_role()) ?>)</span>
      <?php endif; ?>
      <a href="dev_login.php" class="underline">Ganti akun (tes)</a>
    </div>
  </div>
</nav>
