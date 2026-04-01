<?php
include __DIR__ . '/../../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
enforceCashierFlow(basename(__FILE__), $ShiftRepo);

$period = $_GET['period'] ?? 'today';
$customerName = $_GET['customer_name'] ?? null; // New

$orders = $OrderRepo->getAllOrders($period, $customerName); // Modified call
$orderTypeSummary = $OrderRepo->getOrderTypeSummary($period); // New

function format_rupiah($number)
{
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function status_color(string $status): string
{
    return match ($status) {
        'confirmed' => 'text-green-600',
        'cancelled' => 'text-red-600',
        default => 'text-orange-600',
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
    <title>Kasir • Riwayat Pesanan</title>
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
        <?php include 'kasir_sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48 relative z-30">
            <!-- Tombol Fullscreen di pojok kanan atas -->
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>

            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Transactions</p>
                <h1 class="ui-heading text-3xl font-black mt-2">Riwayat Pesanan</h1>
                <p class="ui-subheading mt-2 text-sm">Lihat pesanan, status pembayaran, dan ringkasan kanal order dengan tampilan yang lebih profesional.</p>
            </div>

            <div class="ui-surface mb-5 flex flex-col gap-4 p-4 xl:flex-row xl:items-center xl:justify-between">
                <form id="searchForm" method="get" class="flex items-center gap-2">
                    <input type="hidden" name="period" value="<?= htmlspecialchars($period) ?>">
                    <input type="text" id="customerNameSearch" name="customer_name" value="<?= htmlspecialchars($customerName ?? '') ?>" placeholder="Cari Nama Pelanggan" class="ui-input w-64">
                    <button type="button" id="resetSearchBtn" class="ui-btn-secondary">Reset</button>
                </form>
                <div class="flex flex-wrap gap-2">
                    <a href="?period=today" class="ui-chip <?= $period === 'today' ? 'ui-chip--active' : '' ?>">Hari Ini</a>
                    <a href="?period=7days" class="ui-chip <?= $period === '7days' ? 'ui-chip--active' : '' ?>">7 Hari Terakhir</a>
                    <a href="?period=30days" class="ui-chip <?= $period === '30days' ? 'ui-chip--active' : '' ?>">30 Hari Terakhir</a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="p-4 rounded-2xl shadow" style="background-color: var(--card-bg-color, white);">
                    <p class="text-gray-600">Makan di Tempat:</p>
                    <p class="font-bold text-xl"><?= $orderTypeSummary['dine_in'] ?> Pesanan</p>
                </div>
                <div class="p-4 rounded-2xl shadow" style="background-color: var(--card-bg-color, white);">
                    <p class="text-gray-600">Bawa Pulang:</p>
                    <p class="font-bold text-xl"><?= $orderTypeSummary['takeaway'] ?> Pesanan</p>
                </div>
                <div class="p-4 rounded-2xl shadow" style="background-color: var(--card-bg-color, white);">
                    <p class="text-gray-600">Aplikasi Online:</p>
                    <p class="font-bold text-xl"><?= $orderTypeSummary['delivery_app'] ?> Pesanan</p>
                </div>
            </div>

            <div class="ui-table-wrap overflow-x-auto">
                <table class="ui-table min-w-full text-sm">
                    <thead style="background-color: var(--background-color, #F5F5F5);">
                        <tr>
                            <th class="text-left px-4 py-3">No. Invoice</th>
                            <th class="text-left px-4 py-3">ID Pesanan</th>
                            <th class="text-left px-4 py-3">Nama</th> <!-- New -->
                            <th class="text-left px-4 py-3">Tanggal</th>
                            <th class="text-left px-4 py-3">Total</th>
                            <th class="text-left px-4 py-3">Metode</th>
                            <th class="text-left px-4 py-3">Dibayar</th>
                            <th class="text-left px-4 py-3">Kembalian</th>
                            <th class="text-left px-4 py-3">Status</th>
                            <th class="text-right px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)):
 ?>
                            <tr><td colspan="10" class="px-4 py-6 text-center text-gray-500">Tidak ada pesanan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr class="border-t">
                                    <td class="px-4 py-2"><?= htmlspecialchars($order['order_number'] ?? '-') ?></td>
                                    <td class="px-4 py-2"><?= htmlspecialchars($order['id']) ?></td>
                                    <td class="px-4 py-2"><?= htmlspecialchars($order['customer_name'] ?? '-') ?></td> <!-- New -->
                                    <td class="px-4 py-2"><?= htmlspecialchars($order['created_at']) ?></td>
                                    <td class="px-4 py-2"><?= format_rupiah($order['final_amount']) ?></td>
                                    <td class="px-4 py-2"><?= htmlspecialchars($PaymentChannelRepo->getLabel($order['payment_method'] ?? 'cash')) ?></td>
                                    <td class="px-4 py-2"><?= format_rupiah($order['amount_paid']) ?></td>
                                    <td class="px-4 py-2"><?= format_rupiah($order['change_amount']) ?></td>
                                    <td class="px-4 py-2">
                                        <?php $normalizedStatus = $OrderRepo->normalizeStatus($order['status']); ?>
                                        <span class="font-semibold <?= status_color($normalizedStatus) ?>"><?= htmlspecialchars($OrderRepo->getStatusLabel($normalizedStatus)) ?></span>
                                    </td>
                                    <td class="px-4 py-2 text-right">
                                        <div class="inline-flex gap-2">
                                            <?php if ($normalizedStatus === 'pending'): ?>
                                                <button class="px-3 py-1 rounded-lg text-white text-xs update-status-btn" data-order-id="<?= $order['id'] ?>" data-new-status="confirmed" style="background-color: var(--primary-color);">Konfirmasi</button>
                                            <?php endif; ?>
                                            <?php if ($normalizedStatus !== 'cancelled'): ?>
                                                <button class="px-3 py-1 rounded-lg text-white text-xs cancel-order-btn" data-order-id="<?= $order['id'] ?>" style="background-color: #ef4444;">Batalkan</button>
                                            <?php endif; ?>
                                            <a href="../order_detail.php?id=<?= htmlspecialchars($order['id']) ?>" class="px-3 py-1 rounded-lg text-white text-xs" style="background-color: var(--secondary-color);">Lihat Detail</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const openBtn = document.getElementById('sidebar-open-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');

            function showSidebar() {
                sidebar.classList.remove('-ml-48');
                mainContent.classList.add('ml-48');
                openBtn.classList.add('hidden');
                localStorage.setItem('sidebarHidden', 'false');
            }

            function hideSidebar() {
                sidebar.classList.add('-ml-48');
                mainContent.classList.remove('ml-48');
                openBtn.classList.remove('hidden');
                localStorage.setItem('sidebarHidden', 'true');
            }

            // Load sidebar state from localStorage
            if (localStorage.getItem('sidebarHidden') === 'true') {
                hideSidebar();
            } else {
                showSidebar();
            }

            openBtn.addEventListener('click', showSidebar);
            closeBtn.addEventListener('click', hideSidebar);

            // Script for updating order status
            document.querySelectorAll('.update-status-btn').forEach(button => {
                button.addEventListener('click', async function() {
                    const orderId = this.dataset.orderId;
                    const newStatus = this.dataset.newStatus;
                    const statusLabel = newStatus === 'confirmed' ? 'lunas' : newStatus;
                    const row = this.closest('tr');
                    const totalText = row?.children?.[4]?.textContent?.trim() || 'Rp 0';
                    const totalValue = Number(totalText.replace(/[^\d]/g, '')) || 0;
                    const paymentMethod = row?.children?.[5]?.textContent?.trim() || '';
                    let amountPaid = totalValue;

                    if (confirm(`Apakah Anda yakin ingin mengubah status pesanan #${orderId} menjadi ${statusLabel}?`)) {
                        if (newStatus === 'confirmed' && paymentMethod === 'Tunai') {
                            const paidInput = prompt(`Masukkan jumlah bayar untuk pesanan #${orderId}:`, String(totalValue));
                            if (paidInput === null) return;
                            amountPaid = Number(String(paidInput).replace(/[^\d]/g, ''));
                            if (!Number.isFinite(amountPaid) || amountPaid < totalValue) {
                                alert('Jumlah bayar tidak valid atau kurang dari total tagihan.');
                                return;
                            }
                        }

                        try {
                            const response = await fetch('../ajax_update_order_status.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({ order_id: orderId, status: newStatus, amount_paid: amountPaid })
                            });

                            const result = await response.json();

                            if (result.success) {
                                alert('Status pesanan berhasil diperbarui!');
                                location.reload(); // Reload the page to reflect changes
                            } else {
                                alert('Gagal memperbarui status pesanan: ' + (result.error || 'Unknown error'));
                            }
                        } catch (error) {
                            console.error('Error updating order status:', error);
                            alert('Terjadi kesalahan saat memperbarui status pesanan.');
                        }
                    }
                });
            });

            document.querySelectorAll('.cancel-order-btn').forEach(button => {
                button.addEventListener('click', async function() {
                    const orderId = this.dataset.orderId;
                    const reason = prompt(`Masukkan alasan pembatalan untuk pesanan #${orderId}:`);
                    if (!reason) return;
                    try {
                        const response = await fetch('../ajax_update_order_status.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ order_id: orderId, status: 'cancelled', reason })
                        });
                        const result = await response.json();
                        if (result.success) {
                            alert('Pesanan berhasil dibatalkan.');
                            location.reload();
                        } else {
                            alert('Gagal membatalkan pesanan: ' + (result.error || 'Unknown error'));
                        }
                    } catch (error) {
                        alert('Terjadi kesalahan saat membatalkan pesanan.');
                    }
                });
            });

            // Live search and reset functionality
            const searchForm = document.getElementById('searchForm');
            const customerNameSearchInput = document.getElementById('customerNameSearch');
            const resetSearchBtn = document.getElementById('resetSearchBtn');

            let searchTimeout;

            customerNameSearchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    searchForm.submit();
                }, 500); // Submit form after 500ms of inactivity
            });

            resetSearchBtn.addEventListener('click', function() {
                customerNameSearchInput.value = '';
                searchForm.submit();
            });
        });
    </script>
    <script src="../js/fullscreen_toggle.js"></script>
</body>
</html>
