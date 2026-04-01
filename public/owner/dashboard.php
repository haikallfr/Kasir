<?php
include __DIR__ . '/../../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Owner') {
    header('Location: ../login.php');
    exit;
}

// --- Data Fetching ---

// Date range for sales chart
$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-6 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Summary data
$salesToday   = $OrderRepo->getSalesSummary('today');
$sales30Days  = $OrderRepo->getSalesSummary('30days');
$topItems     = $OrderRepo->getTopSellingItems('30days', 5);
$recentOrders = $OrderRepo->getRecentOrders(5);

// Chart data - use the new method
$dailySales   = $OrderRepo->getSalesByDateRange($startDate, $endDate);

// Format data for Chart.js
$chartLabels = array_map(function($sale) {
    return date('d M', strtotime($sale['sale_date']));
}, $dailySales);
$chartData = array_column($dailySales, 'total_sales');

function format_rupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function get_status_badge($status) {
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>Admin • Dashboard</title>
    <link rel="stylesheet" href="../tema/style.php">
    <style>
        .card {
            background-color: var(--card-bg-color, white);
            border-radius: 1rem; /* 16px */
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            padding: 1.5rem; /* 24px */
        }
        html, body { overflow-x: hidden; }
    </style>
</head>
<body class="min-h-screen overflow-x-hidden">
    <div class="ui-layout flex overflow-x-hidden">
        <?php include 'sidebar.php'; ?>

        <div id="main-content" class="ui-page flex-1 min-w-0 transition-all duration-300 ease-in-out ml-48">
            <!-- Tombol Fullscreen di pojok kanan atas -->
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>

            <div class="mb-8 flex flex-col gap-2 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Overview</p>
                    <h1 class="ui-heading text-3xl font-black">Dashboard</h1>
                    <p class="ui-subheading mt-2 text-sm">Pantau pendapatan, volume pesanan, dan performa menu dalam satu tampilan yang lebih bersih.</p>
                </div>
            </div>

            <!-- Stat Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <a href="laporan_penjualan.php?report=pendapatan_harian" class="block transform hover:-translate-y-1 transition-transform duration-300">
                    <div class="card ui-kpi flex items-center h-full">
                        <div class="p-3 rounded-full mr-4" style="background-color: var(--primary-color-light); color: var(--primary-color);">
                            <i class="fas fa-dollar-sign fa-2x"></i>
                        </div>
                        <div>
                            <p class="text-sm" style="color: var(--text-color); opacity: 0.7;">Pendapatan Hari Ini</p>
                            <p class="text-2xl font-bold" style="color: var(--text-color);"><?= format_rupiah($salesToday['total_sales']) ?></p>
                        </div>
                    </div>
                </a>
                <a href="laporan_penjualan.php?report=pesanan_harian" class="block transform hover:-translate-y-1 transition-transform duration-300">
                    <div class="card flex items-center h-full">
                        <div class="p-3 rounded-full mr-4" style="background-color: var(--secondary-color-light); color: var(--secondary-color);">
                            <i class="fas fa-shopping-cart fa-2x"></i>
                        </div>
                        <div>
                            <p class="text-sm" style="color: var(--text-color); opacity: 0.7;">Pesanan Hari Ini</p>
                            <p class="text-2xl font-bold" style="color: var(--text-color);"><?= $salesToday['order_count'] ?></p>
                        </div>
                    </div>
                </a>
                <a href="laporan_penjualan.php?report=pendapatan_bulanan" class="block transform hover:-translate-y-1 transition-transform duration-300">
                    <div class="card flex items-center h-full">
                        <div class="p-3 rounded-full mr-4" style="background-color: var(--primary-color-light); color: var(--primary-color);">
                            <i class="fas fa-chart-line fa-2x"></i>
                        </div>
                        <div>
                            <p class="text-sm" style="color: var(--text-color); opacity: 0.7;">Total Pendapatan (30 Hari)</p>
                            <p class="text-2xl font-bold" style="color: var(--text-color);"><?= format_rupiah($sales30Days['total_sales']) ?></p>
                        </div>
                    </div>
                </a>
                <a href="laporan_penjualan.php?report=pesanan_bulanan" class="block transform hover:-translate-y-1 transition-transform duration-300">
                    <div class="card flex items-center h-full">
                        <div class="p-3 rounded-full mr-4" style="background-color: var(--secondary-color-light); color: var(--secondary-color);">
                            <i class="fas fa-receipt fa-2x"></i>
                        </div>
                        <div>
                            <p class="text-sm" style="color: var(--text-color); opacity: 0.7;">Total Pesanan (30 Hari)</p>
                            <p class="text-2xl font-bold" style="color: var(--text-color);"><?= $sales30Days['order_count'] ?></p>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Sales Chart -->
            <div class="card mb-6">
                <div class="flex flex-wrap justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold" style="color: var(--text-color);">Grafik Penjualan</h2>
                    <form method="get" class="flex flex-wrap items-center gap-2">
                        <div>
                            <label for="start_date" class="text-sm font-medium" style="color: var(--text-color);">Dari:</label>
                            <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($startDate) ?>" class="ui-input mt-1 block sm:text-sm">
                        </div>
                        <div>
                            <label for="end_date" class="text-sm font-medium" style="color: var(--text-color);">Sampai:</label>
                            <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($endDate) ?>" class="ui-input mt-1 block sm:text-sm">
                        </div>
                        <button type="submit" class="ui-btn-primary self-end">Filter</button>
                    </form>
                </div>
                <div class="relative h-80 overflow-hidden">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>

            <!-- Bottom Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Selling Items -->
                <div class="card">
                    <h2 class="text-xl font-semibold mb-4" style="color: var(--text-color);">Item Terlaris (30 Hari)</h2>
                    <div class="ui-table-wrap overflow-x-auto">
                        <table class="ui-table min-w-full text-sm text-left">
                            <thead class="text-xs uppercase" style="color: var(--text-color); background-color: var(--background-color);">
                                <tr>
                                    <th scope="col" class="px-6 py-3">Nama Item</th>
                                    <th scope="col" class="px-6 py-3 text-right">Jumlah Terjual</th>
                                </tr>
                            </thead>
                            <tbody style="color: var(--text-color);">
                                <?php if (empty($topItems)):
 ?>
                                    <tr><td colspan="2" class="px-6 py-4 text-center">Tidak ada data.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($topItems as $item): ?>
                                        <tr class="border-b">
                                            <td class="px-4 py-4 font-medium"><?= htmlspecialchars($item['name']) ?></td>
                                            <td class="px-4 py-4 text-right"><?= $item['total_quantity'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="card">
                    <h2 class="text-xl font-semibold mb-4" style="color: var(--text-color);">Pesanan Terbaru</h2>
                    <div class="ui-table-wrap overflow-x-auto">
                        <table class="ui-table min-w-full text-sm text-left">
                            <thead class="text-xs uppercase" style="color: var(--text-color); background-color: var(--background-color);">
                                <tr>
                                    <th scope="col" class="px-6 py-3">ID Pesanan</th>
                                    <th scope="col" class="px-6 py-3">Pelanggan</th>
                                    <th scope="col" class="px-6 py-3">Total</th>
                                    <th scope="col" class="px-6 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody style="color: var(--text-color);">
                                <?php if (empty($recentOrders)):
 ?>
                                    <tr><td colspan="4" class="px-6 py-4 text-center">Tidak ada pesanan.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr class="border-b">
                                            <td class="px-4 py-4 font-medium">#<?= $order['id'] ?></td>
                                            <td class="px-4 py-4"><?= htmlspecialchars($order['customer_name'] ?? 'N/A') ?></td>
                                            <td class="px-4 py-4"><?= format_rupiah($order['final_amount']) ?></td>
                                            <td class="px-4 py-4"><?= get_status_badge($order['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('salesChart').getContext('2d');
            const salesChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($chartLabels) ?>,
                    datasets: [{
                        label: 'Total Penjualan',
                        data: <?= json_encode($chartData) ?>,
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: 'rgba(59, 130, 246, 1)',
                        pointBorderColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: 'rgba(59, 130, 246, 1)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        });
    </script>
    <script src="../js/fullscreen_toggle.js"></script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
