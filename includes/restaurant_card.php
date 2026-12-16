<?php
// Kartu satu restoran. Dipakai di index.php (beranda) dan restaurants/index.php.
// Butuh variabel $r berisi: id, name, address, image_path, category_name
?>
<div class="bg-white border rounded-lg shadow-sm overflow-hidden flex flex-col">
  <?php if ($r['image_path']): ?>
    <img src="<?= BASE_URL ?>/uploads/<?= e($r['image_path']) ?>" alt="<?= e($r['name']) ?>"
         class="h-40 w-full object-cover">
  <?php else: ?>
    <div class="h-40 bg-gray-100 flex items-center justify-center text-gray-400 text-sm">Tidak ada foto</div>
  <?php endif; ?>

  <div class="p-4 flex-1 flex flex-col">
    <span class="self-start text-xs px-2 py-0.5 rounded bg-orange-100 text-orange-700"><?= e($r['category_name']) ?></span>
    <h2 class="mt-2 font-semibold text-lg"><?= e($r['name']) ?></h2>
    <p class="text-sm text-gray-500 flex-1"><?= e($r['address']) ?></p>

    <div class="mt-4 flex gap-3 text-sm">
      <a href="<?= BASE_URL ?>/restaurants/detail.php?id=<?= (int) $r['id'] ?>" class="text-orange-600 hover:underline">Detail</a>
      <a href="<?= BASE_URL ?>/menus/index.php?restaurant_id=<?= (int) $r['id'] ?>" class="text-orange-600 hover:underline">Menu</a>
      <a href="<?= BASE_URL ?>/reviews/reviews.php?restaurant_id=<?= (int) $r['id'] ?>" class="text-orange-600 hover:underline">Review</a>
    </div>
  </div>
</div>
