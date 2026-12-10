<?php
require_once __DIR__ . '/../config/database.php';        // menyediakan $pdo
require_once __DIR__ . '/../includes/auth_session.php';  // session + login_user() + helpers (e, redirect)
// csrf_* ada di includes/auth.php milik Anggota C (dimuat kalau sudah ada)
if (file_exists(__DIR__ . '/../includes/auth.php')) require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/login_throttle.php';

// Sudah login? Tidak perlu login lagi.
if (!empty($_SESSION['user_id'])) {
    redirect('/index.php');
}

$error = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('csrf_verify') && !csrf_verify()) {
        http_response_code(419);
        exit('Token CSRF tidak valid.');
    }

    $email    = is_string($_POST['email'] ?? null)    ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password']    : '';
    $oldEmail = $email;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    // Terlalu banyak percobaan gagal? Tolak sebelum memeriksa password sama sekali.
    if (loginThrottleBlocked($pdo, $ip, $email)) {
        http_response_code(429);
        $error = 'Terlalu banyak percobaan login yang gagal. Coba lagi dalam ' . LOGIN_WINDOW_MINUTES . ' menit.';
    }

    $user = null;
    if (!$error) {
        $stmt = $pdo->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    }

    // Kalau email tidak ditemukan, tetap jalankan password_verify ke hash palsu
    // supaya waktu responsnya mirip (penyerang tak bisa menebak email mana yang terdaftar).
    $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt.invalidinvalidinvalidinvalidinv';

    if (!$error && $user && password_verify($password, $hash)) {
        // Hash lama (cost rendah) diperbarui otomatis saat login
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        loginThrottleClear($pdo, $ip, $email);
        login_user($user);
        redirect('/index.php');
    }

    // Pesan sengaja sama untuk email salah maupun password salah
    if (!$error) {
        loginThrottleFail($pdo, $ip, $email);
        $error = 'Email atau password salah.';
    }
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-md mx-auto">
  <h1 class="text-2xl font-bold mb-6">Login</h1>

  <?php if ($flash): ?>
    <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800">
      <?= e($flash) ?>
    </div>
  <?php endif; ?>

  <form method="post" class="bg-white border rounded-lg shadow-sm p-6 space-y-5" novalidate>
    <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

    <?php if ($error): ?>
      <div class="rounded border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-700"><?= e($error) ?></div>
    <?php endif; ?>

    <div>
      <label class="block text-sm font-medium mb-1" for="email">Email</label>
      <input id="email" name="email" type="email" required autocomplete="email" value="<?= e($oldEmail) ?>"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400">
    </div>

    <div>
      <label class="block text-sm font-medium mb-1" for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password"
             class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400">
    </div>

    <button class="w-full px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Login</button>
    <p class="text-sm text-center text-gray-500">
      Belum punya akun? <a href="<?= BASE_URL ?>/auth/register.php" class="text-orange-600 hover:underline">Daftar</a>
    </p>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
