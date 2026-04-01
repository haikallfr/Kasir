<?php
include __DIR__ . '/../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = 'Kasir';

    if (empty($name) || empty($username) || empty($email) || empty($password)) {
        $error = 'Semua field harus diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $username)) {
        $error = 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda minus (3-30 karakter).';
    } elseif ($UserRepo->findByUsername($username)) {
        $error = 'Username sudah terdaftar.';
    } else {
        try {
            if ($UserRepo->register(trim($name), trim($username), trim($email), $password, $role)) {
                $registeredUser = $UserRepo->findByUsername(trim($username));
                if ($registeredUser) {
                    $AuditLogRepo->log((int)$registeredUser['id'], 'register', 'user', (int)$registeredUser['id'], 'Akun kasir baru didaftarkan', [
                        'username' => trim($username),
                        'email' => trim($email),
                    ]);
                }
                $success = 'Registrasi berhasil. Silakan login sebagai kasir.';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="tema/style.php">
</head>
<body class="ui-auth-shell flex items-center justify-center min-h-screen px-4">
    <div class="ui-auth-card w-full max-w-md p-8 md:p-10">
        <div class="mb-8 text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Kasir Management</p>
            <h1 class="ui-auth-title mt-3">Buat Akun Kasir</h1>
            <p class="mt-3 text-sm text-slate-500">Tambahkan akun kasir baru dengan data yang rapi, aman, dan siap dipakai operasional.</p>
        </div>
        <?php if ($error): ?>
            <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <form method="post" class="space-y-5">
            <div class="mb-4">
                <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Nama</label>
                <input type="text" id="name" name="name" required class="ui-input">
            </div>
            <div class="mb-4">
                <label for="username" class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                <input type="text" id="username" name="username" required class="ui-input">
            </div>
            <div class="mb-4">
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email Aktif</label>
                <input type="email" id="email" name="email" required class="ui-input">
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                <input type="password" id="password" name="password" required class="ui-input">
            </div>
            <button type="submit" class="ui-btn-primary w-full">Daftarkan Akun</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">
            Sudah punya akun? <a href="login.php" class="font-semibold text-slate-900 hover:underline">Login di sini</a>
        </p>
    </div>
</body>
</html>
