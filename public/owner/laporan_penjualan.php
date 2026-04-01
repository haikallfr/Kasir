<?php
include __DIR__ . '/../../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Owner') {
    header('Location: ../login.php');
    exit;
}

// Report-specific logic
$reportType = $_GET['report'] ?? '';
$pageTitle = 'Laporan Penjualan';
$summaryData = null;

// Filtering from form
$customerName = $_GET['customer_name'] ?? null;
$startDate = $_GET['start_date'] ?? null;
$endDate = $_GET['end_date'] ?? null;

// If start and end dates are provided, they take precedence
if ($startDate && $endDate) {
    $period = 'custom';
} else {
    $period = $_GET['period'] ?? 'all';
}

switch ($reportType) {
    case 'pendapatan_harian':
        $pageTitle = 'Detail Pendapatan Hari Ini';
        $period = 'today';
        $summaryData = $OrderRepo->getSalesSummary($period);
        break;
    case 'pesanan_harian':
        $pageTitle = 'Detail Pesanan Hari Ini';
        $period = 'today';
        $summaryData = $OrderRepo->getSalesSummary($period);
        break;
    case 'pendapatan_bulanan':
        $pageTitle = 'Detail Pendapatan 30 Hari';
        $period = '30days';
        $summaryData = $OrderRepo->getSalesSummary($period);
        break;
    case 'pesanan_bulanan':
        $pageTitle = 'Detail Pesanan 30 Hari';
        $period = '30days';
        $summaryData = $OrderRepo->getSalesSummary($period);
        break;
}

$orders = $OrderRepo->getAllOrders($period, $customerName, $startDate, $endDate);

function format_rupiah($number)
{
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function get_status_badge($status)
{
    $status = strtolower((string)$status);
    return match ($status) {
        'confirmed', 'completed' => '<span class="px-2 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">Lunas</span>',
        'pending' => '<span class="px-2 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">Belum Lunas</span>',
        'cancelled' => '<span class="px-2 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">Dibatalkan</span>',
        default => '<span class="px-2 py-1 text-xs font-semibold text-gray-800 bg-gray-100 rounded-full">' . htmlspecialchars($status) . '</span>',
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Admin • <?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="../tema/style.php">
    <style>
        .card {
            background-color: var(--card-bg-color, white);
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            padding: 1.5rem;
        }
        /* Variasi hover mengikuti theme */
        .btn-theme {
            background-color: var(--button-bg-color, #111827);
            color: var(--button-text-color, #ffffff);
        }
        .btn-theme:hover {
            filter: brightness(0.95);
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="ui-layout flex">
        <?php include 'sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48">

            <!-- Tombol Fullscreen di pojok kanan atas -->
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition" aria-label="Toggle Fullscreen">
                <i class="fas fa-expand"></i>
            </button>

            <!-- Judul Halaman -->
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Sales Report</p>
            <h1 class="ui-heading text-3xl font-black mb-4 mt-2"><?= htmlspecialchars($pageTitle) ?></h1>

            <!-- Tombol Kembali (di bawah judul) -->
            <a href="dashboard.php"
               class="ui-btn-ghost mb-6"
               title="Kembali ke Dashboard">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali</span>
            </a>

            <?php if ($summaryData): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="p-6 rounded-2xl shadow" style="background-color: var(--card-bg-color, white);">
                    <h2 class="text-lg font-semibold" style="color: var(--text-color);">Total Pendapatan</h2>
                    <p class="font-bold text-3xl" style="color: var(--text-color);"><?= format_rupiah($summaryData['total_sales']) ?></p>
                </div>
                <div class="p-6 rounded-2xl shadow" style="background-color: var(--card-bg-color, white);">
                    <h2 class="text-lg font-semibold" style="color: var(--text-color);">Total Pesanan</h2>
                    <p class="font-bold text-3xl" style="color: var(--text-color);"><?= $summaryData['order_count'] ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Filter Form -->
            <div class="ui-surface mb-6 p-4">
                <form method="get" class="flex flex-wrap items-center gap-4">
                    <input type="hidden" name="report" value="<?= htmlspecialchars($reportType) ?>">
                    <div>
                        <label for="period" class="text-sm font-medium" style="color: var(--text-color);">Periode:</label>
                        <select name="period" id="period" class="ui-select mt-1 block sm:text-sm">
                            <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>Semua</option>
                            <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Hari Ini</option>
                            <option value="7days" <?= $period === '7days' ? 'selected' : '' ?>>7 Hari Terakhir</option>
                            <option value="30days" <?= $period === '30days' ? 'selected' : '' ?>>30 Hari Terakhir</option>
                        </select>
                    </div>
                    <div>
                        <label for="start_date" class="text-sm font-medium" style="color: var(--text-color);">Tanggal Mulai:</label>
                        <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($startDate ?? '') ?>" class="ui-input mt-1 block sm:text-sm">
                    </div>
                    <div>
                        <label for="end_date" class="text-sm font-medium" style="color: var(--text-color);">Tanggal Selesai:</label>
                        <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($endDate ?? '') ?>" class="ui-input mt-1 block sm:text-sm">
                    </div>
                    <div>
                        <label for="customer_name" class="text-sm font-medium" style="color: var(--text-color);">Nama Pelanggan:</label>
                        <input type="text" name="customer_name" id="customer_name" value="<?= htmlspecialchars($customerName ?? '') ?>" class="ui-input mt-1 block sm:text-sm">
                    </div>
                    <button type="submit" class="ui-btn-primary self-end">Filter</button>
                </form>
            </div>

            <!-- Orders Table -->
            <div class="ui-table-wrap overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="ui-table min-w-full text-sm text-left">
                        <thead class="text-xs uppercase" style="background-color: var(--background-color); color: var(--text-color);">
                            <tr>
                                <th class="px-6 py-3">ID</th>
                                <th class="px-6 py-3">Pelanggan</th>
                                <th class="px-6 py-3">Total</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3">Tanggal</th>
                                <th class="px-6 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody style="color: var(--text-color);">
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="6" class="px-6 py-4 text-center">Tidak ada pesanan yang cocok dengan filter.</td></tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium">#<?= $order['id'] ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></td>
                                        <td class="px-6 py-4"><?= format_rupiah($order['final_amount']) ?></td>
                                        <td class="px-6 py-4"><?= get_status_badge($order['status']) ?></td>
                                        <td class="px-6 py-4"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></td>
                                        <td class="px-6 py-4">
                                            <a href="../order_detail.php?id=<?= $order['id'] ?>" class="hover:underline" style="color: var(--primary-color);">Detail</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
    <script src="../js/fullscreen_toggle.js"></script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
