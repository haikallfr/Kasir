<?php
include __DIR__ . '/../../bootstrap.php';

// Auth check for Owner and Kasir
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Owner', 'Kasir'])) {
    header('Location: ../login.php');
    exit;
}

$openShift = enforceCashierFlow(basename(__FILE__), $ShiftRepo);

// Get theme settings for styling
$themeSettings = $Settings->getAllThemeSettings();

$flash = null;
$error = null;
$today = date('Y-m-d');

// Handle form submission to update stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $item_stocks = $_POST['item_stock'] ?? [];
    $unlimited_stocks = $_POST['unlimited_stock'] ?? [];
    $updated_count = 0;

    // FIX: proses SEMUA item yang muncul baik dari stok maupun checkbox unlimited
    $all_ids = array_unique(array_merge(array_keys($item_stocks), array_keys($unlimited_stocks)));

    foreach ($all_ids as $item_id) {
        $item_id = (int)$item_id;

        if (isset($unlimited_stocks[$item_id])) {
            if ($MenuRepo->setUnlimitedStock($item_id)) {
                $updated_count++;
            }
        } else {
            $stock_value = $item_stocks[$item_id] ?? 0;
            $stock = max(0, (int)$stock_value);
            if ($MenuRepo->setStock($item_id, $stock)) {
                $updated_count++;
            }
        }
    }

    if ($updated_count > 0) {
        if ($_SESSION['user_role'] === 'Kasir' && $openShift) {
            $ShiftRepo->markStockPrepared((int)$openShift['id']);
        }
        $AuditLogRepo->log((int)$_SESSION['user_id'], 'stock_updated', 'daily_stock', null, 'Stok harian diperbarui', [
            'updated_count' => $updated_count,
            'stock_date' => $today,
        ]);
        $_SESSION['flash_message'] = 'Stok menu berhasil diperbarui.';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = 'Tidak ada perubahan stok menu.';
        $_SESSION['flash_type'] = 'info';
    }

    // Redirect based on user role
    $redirect_url = ($_SESSION['user_role'] === 'Owner') ? '../owner/dashboard.php' : 'kasir.php';
    header('Location: ' . $redirect_url);
    exit;
}

// Fetch menu items with today's stock
$menuItems = $MenuRepo->listItems(null, null, null, true); // Pass true to include daily stock

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Ketersediaan Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Include theme stylesheet -->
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
<body class="min-h-screen py-10">
    <div class="ui-page w-full max-w-4xl mx-auto">
        <?php if ($_SESSION['user_role'] === 'Owner'): ?>
        <div class="mb-4">
            <a href="../owner/dashboard.php" class="ui-btn-ghost text-sm">
                <i class="fas fa-arrow-left mr-2"></i>
                Kembali ke Admin
            </a>
        </div>
        <?php elseif ($openShift): ?>
        <div class="mb-4 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
            Shift aktif sudah dibuka. Selesaikan pengaturan stok harian ini sebelum lanjut ke halaman kasir.
        </div>
        <?php endif; ?>

        <div class="ui-surface p-6">
            <div class="mb-6 text-center">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Daily Stock</p>
                <h1 class="ui-heading text-3xl font-black mt-2">Atur Stok Menu Hari Ini</h1>
                <p class="ui-subheading mt-2 text-sm">Siapkan stok harian sebelum operasional berjalan agar kasir selalu melihat ketersediaan yang akurat.</p>
            </div>

            <?php 
                if (isset($_SESSION['flash_message'])) {
                    $flash = $_SESSION['flash_message'];
                    $flash_type = $_SESSION['flash_type'] ?? 'info';
                    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
                }
                if ($flash): ?>
                <div class="mb-4 px-4 py-3 rounded-xl <?= $flash_type === 'success' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' ?>"><?= htmlspecialchars($flash) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="mb-4 px-4 py-3 rounded-xl bg-red-100 text-red-800"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="post">
                <input type="hidden" name="update_stock" value="1">
                <div class="ui-table-wrap overflow-x-auto mb-6">
                    <table class="ui-table min-w-full text-sm text-left text-gray-500">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                            <tr>
                                <th scope="col" class="px-4 py-3">Nama Item</th>
                                <th scope="col" class="px-4 py-3 text-center">Stok Awal Hari Ini</th>
                                <th scope="col" class="px-4 py-3 text-center">Stok Saat Ini</th>
                                <th scope="col" class="px-4 py-3 text-center">Tak Terbatas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($menuItems)): ?>
                                <tr><td colspan="4" class="px-4 py-4 text-center">Tidak ada item menu.</td></tr>
                            <?php else: ?>
                                <?php foreach ($menuItems as $item):
                                    $is_unlimited = ((isset($item['initial_stock']) && (int)$item['initial_stock'] === -1));
                                    $current_stock_display = $item['current_stock'];
                                    if ($is_unlimited) {
                                        $current_stock_display = '<i class="fas fa-infinity text-gray-600"></i>';
                                    } elseif ($current_stock_display === null) {
                                        $current_stock_display = '-';
                                    }
                                ?>
                                    <tr class="bg-white border-b">
                                        <td class="px-4 py-4 font-medium text-gray-900"><?= htmlspecialchars($item['name']) ?></td>
                                        <td class="px-4 py-4 text-center">
                                            <input type="number" name="item_stock[<?= $item['id'] ?>]" id="stock_<?= $item['id'] ?>" 
                                                value="<?= $is_unlimited ? '0' : ($item['initial_stock'] ?? 0) ?>" min="0"
                                                class="ui-input w-24 px-2 py-1 text-center"
                                                <?= $is_unlimited ? 'disabled' : '' ?>>
                                        </td>
                                        <td class="px-4 py-4 text-center font-semibold text-lg">
                                            <?= $current_stock_display ?>
                                        </td>
                                        <td class="px-4 py-4 text-center">
                                            <input type="checkbox" name="unlimited_stock[<?= $item['id'] ?>]" onchange="toggleStockInput(<?= $item['id'] ?>, this.checked)"
                                                class="h-5 w-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                                                <?= $is_unlimited ? 'checked' : '' ?>>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-center items-center">
                    <button type="submit" class="ui-btn-primary text-lg">Simpan & Lanjutkan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleStockInput(itemId, isChecked) {
            const stockInput = document.getElementById('stock_' + itemId);
            stockInput.disabled = isChecked;
            if (isChecked) {
                stockInput.value = 0; // Reset to 0 when disabled
            }
        }
    </script>
</body>
</html>
