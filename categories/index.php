<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + helpers + require_admin()
if (file_exists(__DIR__ . '/../includes/auth.php'))
  require_once __DIR__ . '/../includes/auth.php';

// Halaman ini khusus admin 
require_admin();

$errors = [];
$old = ['name' => '', 'description' => ''];

// Tambah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (function_exists('csrf_verify') && !csrf_verify()) {
    http_response_code(419);
    exit('Token CSRF tidak valid.');
  }

  $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
  $desc = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
  $old = ['name' => $name, 'description' => $desc];

  if ($name === '' || mb_strlen($name) > 80) {
    $errors['name'] = 'Nama kategori wajib diisi (maksimal 80 karakter).';
  }
  if (mb_strlen($desc) > 255) {
    $errors['description'] = 'Deskripsi maksimal 255 karakter.';
  }

  if (!$errors) {
    try {
      $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
      $stmt->execute([$name, $desc ?: null]);
      $_SESSION['flash'] = 'Kategori "' . $name . '" ditambahkan.';
      redirect('/categories/index.php');
    } catch (PDOException $e) {
      if ($e->getCode() === '23000') {   // kolom name UNIQUE -> nama kembar
        $errors['name'] = 'Nama kategori sudah ada.';
      } else {
        throw $e;
      }
    }
  }
}

// Daftar kategori + jumlah restoran di tiap kategori
$categories = $pdo->query(
  'SELECT c.id, c.name, c.description, COUNT(r.id) AS total_restaurants
     FROM categories c
     LEFT JOIN restaurants r ON r.category_id = c.id
     GROUP BY c.id, c.name, c.description
     ORDER BY c.name'
)->fetchAll();

$flash = $_SESSION['flash'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash'], $_SESSION['flash_error']);

$pageTitle = 'Kelola Kategori';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
  <h1 class="text-2xl font-bold mb-6">Kelola Kategori</h1>

  <?php if ($flash): ?>
    <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800"><?= e($flash) ?></div>
  <?php endif; ?>

  <?php if ($flashError): ?>
    <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-700"><?= e($flashError) ?></div>
  <?php endif; ?>

  <form method="post" class="bg-white border rounded-lg shadow-sm p-6 space-y-4 mb-8" novalidate>
    <h2 class="font-semibold">Tambah kategori</h2>
    <?php if (function_exists('csrf_field'))
      echo csrf_field(); ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="name">Nama</label>
      <input id="name" name="name" maxlength="80" required value="<?= e($old['name']) ?>"
        class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['name'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="description">Deskripsi (opsional)</label>
      <input id="description" name="description" maxlength="255" value="<?= e($old['description']) ?>"
        class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['description']) ? 'border-red-400' : '' ?>">
      <?php if (isset($errors['description'])): ?>
        <p class="mt-1 text-sm text-red-600"><?= e($errors['description']) ?></p><?php endif; ?>
    </div>

    <button class="px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500 text-sm">Tambah</button>
  </form>

  <!-- Daftar -->
  <div class="bg-white border rounded-lg shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
      <thead class="bg-gray-50 text-gray-600">
        <tr>
          <th class="px-4 py-3">Nama</th>
          <th class="px-4 py-3">Deskripsi</th>
          <th class="px-4 py-3">Jumlah restoran</th>
          <th class="px-4 py-3">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y">
        <?php foreach ($categories as $c): ?>
          <tr>
            <td class="px-4 py-3 font-medium"><?= e($c['name']) ?></td>
            <td class="px-4 py-3 text-gray-500"><?= e($c['description'] ?? '-') ?></td>
            <td class="px-4 py-3"><?= (int) $c['total_restaurants'] ?></td>
            <td class="px-4 py-3">
              <div class="flex items-center gap-3">
                <a href="<?= BASE_URL ?>/categories/edit.php?id=<?= (int) $c['id'] ?>"
                  class="text-orange-600 hover:underline">Edit</a>
                <form method="post" action="<?= BASE_URL ?>/categories/delete.php"
                  onsubmit="return confirm('Hapus kategori ini?');">
                  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <?php if (function_exists('csrf_field'))
                    echo csrf_field(); ?>
                  <button class="text-red-600 hover:underline">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>