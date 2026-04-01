<?php
include __DIR__ . '/../../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Owner') {
    // Redirect to login if not logged in or not an Owner
    header('Location: ../login.php');
    exit;
}

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];

$allPages = [
    'dashboard.php' => 'Dashboard',
    'menu.php' => 'Kelola Menu',
    'settings.php' => 'Kelola Pajak & Layanan',
    'kelola_akses.php' => 'Kelola Akses',
    'shift_report.php' => 'Laporan Shift',
    'audit_log.php' => 'Audit Log',
    'shift.php' => 'Shift Kasir',
    'kasir.php' => 'Kasir',
    'order_history.php' => 'Riwayat Pesanan',
];

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        $flash = 'Permintaan tidak valid. Silakan muat ulang halaman lalu coba lagi.';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
        $userIdToDelete = (int)$_POST['user_id'];
        // Prevent owner from deleting themselves
        if ($userIdToDelete === $_SESSION['user_id']) {
            $flash = 'Anda tidak bisa menghapus akun Anda sendiri.';
        } else {
            if ($UserRepo->deleteUser($userIdToDelete)) {
                $flash = 'Pengguna berhasil dihapus.';
            } else {
                $flash = 'Gagal menghapus pengguna.';
            }
        }
    } elseif (isset($_POST['user_id'])) {
        $userId = (int)$_POST['user_id'];
        $selectedPages = $_POST['pages'] ?? [];
        $PermissionRepo->setUserPermissions($userId, $selectedPages);
        $AuditLogRepo->log((int)$_SESSION['user_id'], 'permissions_updated', 'user', $userId, 'Hak akses kasir diperbarui', [
            'pages' => array_values($selectedPages),
        ]);
        $flash = 'Hak akses untuk pengguna berhasil diperbarui.';
    }
}

// Re-fetch users after any changes
$kasirUsers = $PermissionRepo->getAllUsersWithRole('Kasir');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin • Kelola Akses</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../tema/style.php">
    <style>
        .card {
            background-color: var(--card-bg-color, white);
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            padding: 1.5rem;
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="ui-layout flex">
        <?php include 'sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out relative z-30 ml-48">
            <!-- Tombol Fullscreen di pojok kanan atas -->
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>

            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Access Control</p>
                <h1 class="ui-heading text-3xl font-black mt-2">Kelola Akses untuk Kasir</h1>
                <p class="ui-subheading mt-2 text-sm">Atur hak akses tiap kasir dengan tampilan yang lebih jelas dan alur yang lebih aman.</p>
            </div>

            <?php if ($flash): ?>
              <div class="mb-4 px-4 py-3 rounded-xl <?= strpos($flash, 'berhasil') !== false ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>"><?= htmlspecialchars($flash) ?></div>
            <?php endif; ?>

            <?php if (empty($kasirUsers)): ?>
                <p class="text-gray-600">Tidak ada pengguna dengan role Kasir.</p>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($kasirUsers as $user): ?>
                        <div class="ui-surface p-6">
                            <div class="flex justify-between items-center mb-4">
                                <h2 class="text-lg font-semibold"><?= htmlspecialchars($user['name']) ?> (<?= htmlspecialchars($user['email']) ?>)</h2>
                                <div class="flex gap-2">
                                    <button type="button" class="ui-btn-primary" onclick="toggleDetails(<?= $user['id'] ?>)">
                                        Lihat Detail
                                    </button>
                                    <form method="post" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">
                                        <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <button type="submit" class="ui-btn-danger">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <form method="post" id="form-<?= $user['id'] ?>" class="hidden">
                                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                    <?php
                                    $userPermissions = $PermissionRepo->getUserPermissions($user['id']);
                                    foreach ($allPages as $pageFile => $pageName):
                                    ?>
                                        <label class="flex items-center gap-3 p-4 border rounded-xl hover:bg-gray-50">
                                            <input type="checkbox" name="pages[]" value="<?= $pageFile ?>"
                                                   class="size-5" <?= in_array($pageFile, $userPermissions) ? 'checked' : '' ?>>
                                            <span><?= htmlspecialchars($pageName) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <div class="flex justify-end mt-6">
                                    <button type="submit" class="ui-btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
    function toggleDetails(userId) {
        const form = document.getElementById('form-' + userId);
        if (form.classList.contains('hidden')) {
            form.classList.remove('hidden');
        } else {
            form.classList.add('hidden');
        }
    }
  </script>
    <script src="../js/fullscreen_toggle.js"></script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
