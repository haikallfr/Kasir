<?php
include __DIR__ . '/../../bootstrap.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Owner') {
    header('Location: ../login.php');
    exit;
}

$themeSettings = $Settings->getAllThemeSettings();
$userId = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;
$status = $_GET['status'] ?? null;
$startDate = $_GET['start_date'] ?? null;
$endDate = $_GET['end_date'] ?? null;
$shifts = $ShiftRepo->getShifts($userId, $status ?: null, $startDate ?: null, $endDate ?: null);
$kasirUsers = $PermissionRepo->getAllUsersWithRole('Kasir');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin • Laporan Shift</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../tema/style.php">
</head>
<body class="min-h-screen">
    <div class="ui-layout flex">
        <?php include 'sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48">
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>
            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Shift Report</p>
                <h1 class="ui-heading text-3xl font-black mt-2">Laporan Shift Kasir</h1>
            </div>
            <form method="get" class="ui-surface mb-5 grid gap-3 p-4 md:grid-cols-4">
                <select name="user_id" class="ui-select">
                    <option value="">Semua Kasir</option>
                    <?php foreach ($kasirUsers as $user): ?>
                        <option value="<?= $user['id'] ?>" <?= $userId === (int)$user['id'] ? 'selected' : '' ?>><?= htmlspecialchars($user['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" class="ui-select">
                    <option value="">Semua Status</option>
                    <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Open</option>
                    <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Closed</option>
                </select>
                <input type="date" name="start_date" value="<?= htmlspecialchars((string)$startDate) ?>" class="ui-input">
                <input type="date" name="end_date" value="<?= htmlspecialchars((string)$endDate) ?>" class="ui-input">
                <button type="submit" class="ui-btn-primary md:col-span-4">Filter</button>
            </form>
            <div class="ui-table-wrap overflow-x-auto">
                <table class="ui-table min-w-full text-sm">
                    <thead>
                        <tr>
                            <th>Kasir</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Kas Awal</th>
                            <th>Ekspektasi Kas</th>
                            <th>Kas Tutup</th>
                            <th>Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$shifts): ?>
                        <tr><td colspan="7" class="text-center text-gray-500">Belum ada data shift.</td></tr>
                    <?php else: foreach ($shifts as $shift): ?>
                        <tr>
                            <td><?= htmlspecialchars($shift['cashier_name'] ?? $shift['username'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($shift['shift_date']) ?></td>
                            <td><?= htmlspecialchars(strtoupper($shift['status'])) ?></td>
                            <td>Rp <?= number_format((float)$shift['opening_cash'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format((float)$shift['expected_cash'], 0, ',', '.') ?></td>
                            <td><?= $shift['closing_cash'] !== null ? 'Rp ' . number_format((float)$shift['closing_cash'], 0, ',', '.') : '-' ?></td>
                            <td><?= $shift['cash_difference'] !== null ? 'Rp ' . number_format((float)$shift['cash_difference'], 0, ',', '.') : '-' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="../js/fullscreen_toggle.js"></script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
