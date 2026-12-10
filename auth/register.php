<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_session.php';

if (file_exists(__DIR__ . '/../includes/auth.php'))
    require_once __DIR__ . '/../includes/auth.php';

// Kalau sudah login, tidak perlu daftar lagi
if (!empty($_SESSION['user_id'])) {
    redirect('/index.php');
}

$errors = [];
$old = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('csrf_verify') && !csrf_verify()) {
        http_response_code(419);
        exit('Token CSRF tidak valid.');
    }

    // Ambil input (abaikan kalau bukan string biasa, misal array)
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
    $old = ['name' => $name, 'email' => $email];

    if ($name === '' || mb_strlen($name) > 100) {
        $errors['name'] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors['email'] = 'Format email tidak valid.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password minimal 8 karakter.';
    } elseif (strlen($password) > 72) {            // batas aman bcrypt
        $errors['password'] = 'Password maksimal 72 karakter.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Konfirmasi password tidak sama.';
    }

    // Email sudah dipakai?
    if (!isset($errors['email'])) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Email sudah terdaftar.';
        }
    }

    // --- Simpan ---
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
            );
            // Role SELALU 'user'. Jangan pernah ambil dari form (cegah orang mendaftar jadi admin).
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'user']);

            $_SESSION['flash'] = 'Pendaftaran berhasil, silakan login.';
            redirect('/auth/login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {        // email duplikat (balapan dua request)
                $errors['email'] = 'Email sudah terdaftar.';
            } else {
                throw $e;
            }
        }
    }
}

$pageTitle = 'Daftar';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-md mx-auto">
    <h1 class="text-2xl font-bold mb-6">Daftar Akun</h1>

    <form method="post" class="bg-white border rounded-lg shadow-sm p-6 space-y-5" novalidate>
        <?php if (function_exists('csrf_field'))
            echo csrf_field(); ?>

        <div>
            <label class="block text-sm font-medium mb-1" for="name">Nama</label>
            <input id="name" name="name" maxlength="100" required value="<?= e($old['name']) ?>"
                class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
            <?php if (isset($errors['name'])): ?>
                <p class="mt-1 text-sm text-red-600">
                    <?= e($errors['name']) ?>
                </p>
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1" for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="150" required value="<?= e($old['email']) ?>"
                class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['email']) ? 'border-red-400' : '' ?>">
            <?php if (isset($errors['email'])): ?>
                <p class="mt-1 text-sm text-red-600">
                    <?= e($errors['email']) ?>
                </p>
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1" for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['password']) ? 'border-red-400' : '' ?>">
            <?php if (isset($errors['password'])): ?>
                <p class="mt-1 text-sm text-red-600">
                    <?= e($errors['password']) ?>
                </p>
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1" for="password_confirm">Ulangi password</label>
            <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password"
                class="w-full rounded border px-3 py-2 focus:outline-none focus:ring-2 focus:ring-orange-400 <?= isset($errors['password_confirm']) ? 'border-red-400' : '' ?>">
            <?php if (isset($errors['password_confirm'])): ?>
                <p class="mt-1 text-sm text-red-600">
                    <?= e($errors['password_confirm']) ?>
                </p>
            <?php endif; ?>
        </div>

        <button class="w-full px-4 py-2 rounded bg-orange-600 text-white hover:bg-orange-500">Daftar</button>
        <p class="text-sm text-center text-gray-500">
            Sudah punya akun? <a href="<?= BASE_URL ?>/auth/login.php" class="text-orange-600 hover:underline">Login</a>
        </p>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>