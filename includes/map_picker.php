<?php
// Bagian form untuk memilih lokasi di peta (Leaflet + OpenStreetMap).
// Dipakai di restaurants/create.php dan restaurants/edit.php, harus berada DI DALAM <form>.
// Butuh: $old['latitude'], $old['longitude'] dan input alamat ber-id="address".
// Opsional: $errors['location'].
$mapLat = $old['latitude'] ?? null;
$mapLng = $old['longitude'] ?? null;
?>
<div>
  <label class="block text-sm font-medium mb-1">Lokasi di peta (opsional)</label>

  <div class="flex flex-wrap gap-2 mb-2">
    <button type="button" id="btn-geocode" class="px-3 py-1.5 rounded border text-sm hover:bg-gray-50">
      Cari dari alamat
    </button>
    <button type="button" id="btn-clear-coords" class="px-3 py-1.5 rounded border text-sm hover:bg-gray-50">
      Hapus titik
    </button>
  </div>

  <div id="map-picker" class="h-72 rounded border z-0"
       data-lat="<?= e($mapLat) ?>" data-lng="<?= e($mapLng) ?>"
       data-geocode-url="<?= e(BASE_URL) ?>/services/geocoding.php"></div>
  <p id="map-status" class="mt-1 text-xs text-gray-500">
    Klik peta atau geser penanda untuk memilih lokasi. Kalau dikosongkan, lokasi dicari otomatis dari alamat.
  </p>

  <!-- Nilai yang dikirim ke server -->
  <input type="hidden" id="latitude" name="latitude" value="<?= e($mapLat) ?>">
  <input type="hidden" id="longitude" name="longitude" value="<?= e($mapLng) ?>">

  <?php if (isset($errors['location'])): ?>
    <p class="mt-1 text-sm text-red-600"><?= e($errors['location']) ?></p>
  <?php endif; ?>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="<?= e(BASE_URL) ?>/assets/js/map.js"></script>
<script>FoodieMap.picker(document.getElementById('map-picker'));</script>
