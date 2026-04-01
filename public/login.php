<?php
include __DIR__ . '/../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = $UserRepo->login($username, $password);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['username'] = $user['username'];

        $AuditLogRepo->log((int)$user['id'], 'login', 'session', null, 'User berhasil login', [
            'role' => $user['role'],
            'username' => $user['username'],
        ]);

        if ($user['role'] === 'Owner') {
            header('Location: owner/dashboard.php');
        } else {
            header('Location: kasir/shift.php');
        }
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="tema/style.php">
</head>
<body class="ui-auth-shell flex items-center justify-center min-h-screen px-4">
    <div class="ui-auth-card w-full max-w-md p-8 md:p-10">
        <div class="mb-8 text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Kasir Management</p>
            <h1 class="ui-auth-title mt-3">Masuk ke Dashboard</h1>
            <p class="mt-3 text-sm text-slate-500">Kelola transaksi, stok, dan operasional dengan tampilan yang lebih rapi dan profesional.</p>
        </div>
        <?php if ($error): ?>
            <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" class="space-y-5">
            <div class="mb-4">
                <label for="username" class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                <input type="text" id="username" name="username" required class="ui-input">
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                <input type="password" id="password" name="password" required class="ui-input">
            </div>
            <button type="submit" class="ui-btn-primary w-full">Masuk</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-500">
            Belum punya akun? <a href="register.php" class="font-semibold text-slate-900 hover:underline">Daftar di sini</a>
        </p>
    </div>
</body>
</html>
