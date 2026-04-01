<?php
include __DIR__ . '/../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

$currentPage = basename(__FILE__);
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'Kasir') {
    enforceCashierFlow('order_detail.php', $ShiftRepo);
}

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order = $OrderRepo->getOrderDetails($orderId);

if (!$order) {
    // Handle order not found, redirect or show error
    header('Location: kasir/order_history.php'); // Corrected path
    exit;
}

function format_rupiah($number)
{
    return 'Rp ' . number_format($number, 0, ',', '.');
}

$statusLabel = $OrderRepo->getStatusLabel($order['status']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Kasir • Detail Pesanan #<?= htmlspecialchars($order['id']) ?></title>
    <link rel="stylesheet" href="tema/style.php">
</head>
<body class="min-h-screen">
    <div id="main-content" class="ui-page flex-1 relative z-30">
        <!-- Tombol Fullscreen di pojok kanan atas -->
        <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
            <i class="fas fa-expand"></i>
        </button>

        <div class="mb-6">
            <a href="kasir/order_history.php" class="ui-btn-ghost">
                <i class="fas fa-arrow-left mr-2"></i>Kembali
            </a>
        </div>

        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Order Detail</p>
        <h1 class="ui-heading text-3xl font-black mb-6 mt-2">Detail Pesanan #<?= htmlspecialchars($order['id']) ?></h1>

        <div class="ui-surface p-6 mb-6">
            <h2 class="text-lg font-semibold mb-4">Informasi Pesanan</h2>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-gray-600">No. Invoice:</p>
                    <p class="font-semibold"><?= htmlspecialchars($order['order_number'] ?? '-') ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Tanggal:</p>
                    <p class="font-semibold"><?= htmlspecialchars($order['created_at']) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Status:</p>
                    <p class="font-semibold"><?= htmlspecialchars($statusLabel) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Atas Nama:</p>
                    <p class="font-semibold"><?= htmlspecialchars($order['customer_name'] ?? '-') ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Tipe Pesanan:</p>
                    <p class="font-semibold"><?= htmlspecialchars(str_replace('_', ' ', ucfirst($order['order_type'] ?? '-'))) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Metode Pembayaran:</p>
                    <p class="font-semibold"><?= htmlspecialchars($PaymentChannelRepo->getLabel($order['payment_method'] ?? 'cash')) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Sumber Pesanan:</p>
                    <p class="font-semibold"><?= htmlspecialchars(($order['order_source'] ?? 'cashier') === 'customer_web' ? 'Website Customer' : 'Kasir') ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Kasir:</p>
                    <p class="font-semibold"><?= htmlspecialchars($order['cashier_name'] ?? '-') ?></p>
                </div>
                <div>
                    <p class="text-gray-600">No. HP Customer:</p>
                    <p class="font-semibold"><?= htmlspecialchars($order['customer_phone'] ?? '-') ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Total Subtotal:</p>
                    <p class="font-semibold"><?= format_rupiah($order['total_amount']) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Pajak:</p>
                    <p class="font-semibold"><?= format_rupiah($order['tax_amount']) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Layanan:</p>
                    <p class="font-semibold"><?= format_rupiah($order['service_amount']) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Total Akhir:</p>
                    <p class="font-semibold text-xl"><?= format_rupiah($order['final_amount']) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Jumlah Dibayar:</p>
                    <p class="font-semibold"><?= format_rupiah($order['amount_paid']) ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Kembalian:</p>
                    <p class="font-semibold"><?= format_rupiah($order['change_amount']) ?></p>
                </div>
                <?php if (!empty($order['cancelled_reason'])): ?>
                <div class="col-span-2">
                    <p class="text-gray-600">Alasan Pembatalan:</p>
                    <p class="font-semibold text-red-600"><?= htmlspecialchars($order['cancelled_reason']) ?></p>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['customer_note'])): ?>
                <div class="col-span-2">
                    <p class="text-gray-600">Catatan Customer:</p>
                    <p class="font-semibold"><?= nl2br(htmlspecialchars($order['customer_note'])) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="ui-surface p-6">
            <h2 class="text-lg font-semibold mb-4">Item Pesanan</h2>
            <div class="overflow-x-auto">
                <table class="ui-table min-w-full text-sm">
                    <thead style="background-color: var(--background-color, #F5F5F5);">
                        <tr>
                            <th class="text-left px-4 py-3">Item</th>
                            <th class="text-left px-4 py-3">Harga Satuan</th>
                            <th class="text-left px-4 py-3">Jumlah</th>
                            <th class="text-right px-4 py-3">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($order['items'])): ?>
                            <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Tidak ada item dalam pesanan ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($order['items'] as $item): ?>
                                <tr class="border-t">
                                    <td class="px-4 py-2">
                                        <div class="font-medium"><?= htmlspecialchars($item['menu_item_name']) ?></div>
                                        <div class="text-gray-500 text-xs"><?= htmlspecialchars($item['menu_item_sku']) ?></div>
                                    </td>
                                    <td class="px-4 py-2"><?= format_rupiah($item['price_per_item']) ?></td>
                                    <td class="px-4 py-2"><?= htmlspecialchars($item['quantity']) ?></td>
                                    <td class="px-4 py-2 text-right"><?= format_rupiah($item['total_price']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="js/fullscreen_toggle.js"></script>
</body>
</html>
