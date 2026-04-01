<?php
include __DIR__ . '/../../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$currentPage = basename(__FILE__);
$allowedForKasir = ['kasir.php', 'order_history.php']; // Halaman yang selalu diizinkan untuk Kasir

if ($_SESSION['user_role'] === 'Owner') {
    // Owner selalu memiliki akses
} elseif ($_SESSION['user_role'] === 'Kasir') {
    if (in_array($currentPage, $allowedForKasir)) {
        // Kasir selalu memiliki akses ke halaman mereka sendiri
    } elseif (!$PermissionRepo->hasUserPermission($_SESSION['user_id'], $currentPage)) {
        // Kasir membutuhkan izin pengguna spesifik untuk halaman lain
        die('Akses ditolak');
    }
}

// CSRF
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];

$flash = null;
$error = null;
$paymentChannels = $PaymentChannelRepo->all();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(400); exit('Bad CSRF'); }

    try {
        // Handle QRIS image deletion
        if (isset($_POST['delete_qris_image'])) {
            $oldPath = $Settings->get('qris_image_path');
            if ($oldPath && file_exists(__DIR__ . '/../' . $oldPath)) {
                unlink(__DIR__ . '/../' . $oldPath);
            }
            $Settings->set('qris_image_path', null);
            $flash = 'Gambar QRIS berhasil dihapus.';
        } else { // Only process other fields if not deleting
            // Handle QRIS image upload
            if (isset($_FILES['qris_image']) && $_FILES['qris_image']['error'] === UPLOAD_ERR_OK) {
                $qrisPath = Upload::image('qris_image', __DIR__ . '/../uploads');
                if ($qrisPath) {
                    // Optionally, delete the old QRIS image if it exists
                    $oldPath = $Settings->get('qris_image_path');
                    if ($oldPath && file_exists(__DIR__ . '/../' . $oldPath)) {
                        unlink(__DIR__ . '/../' . $oldPath);
                    }
                    $Settings->set('qris_image_path', $qrisPath);
                }
            }

            // Handle general settings
            $tax = max(0, (float)($_POST['tax_percent'] ?? 0));
            $svc = max(0, (float)($_POST['service_percent'] ?? 0));
            $mode = in_array($_POST['price_mode_default'] ?? 'INCLUSIVE', ['INCLUSIVE','EXCLUSIVE']) ? $_POST['price_mode_default'] : 'INCLUSIVE';
            $rounding = (int)($_POST['rounding'] ?? 0);

            $Settings->set('tax_percent', (string)$tax);
            $Settings->set('service_percent', (string)$svc);
            $Settings->set('price_mode_default', $mode);
            $Settings->set('rounding', (string)$rounding);
            $channels = $PaymentChannelRepo->sanitizeChannelsFromPost(
                $_POST['channel_code'] ?? [],
                $_POST['channel_label'] ?? [],
                $_POST['channel_type'] ?? [],
                $_POST['channel_enabled'] ?? []
            );
            $hasCashChannel = false;
            foreach ($channels as $channel) {
                if ($channel['type'] === 'cash' && $channel['enabled']) {
                    $hasCashChannel = true;
                    break;
                }
            }
            if (!$hasCashChannel) {
                throw new RuntimeException('Minimal harus ada satu channel tunai yang aktif.');
            }
            $PaymentChannelRepo->setChannels($channels);
            $AuditLogRepo->log((int)$_SESSION['user_id'], 'settings_updated', 'settings', null, 'Pengaturan kasir diperbarui', [
                'tax_percent' => $tax,
                'service_percent' => $svc,
                'price_mode_default' => $mode,
                'rounding' => $rounding,
                'payment_channels' => $channels,
            ]);

            $flash = 'Pengaturan berhasil disimpan.';
            $paymentChannels = $PaymentChannelRepo->all();
        }

    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

$tax = (float)$Settings->get('tax_percent', '3');
$svc = (float)$Settings->get('service_percent', '4');
$mode = $Settings->get('price_mode_default', 'INCLUSIVE');
$rounding = (int)$Settings->get('rounding', '0');
$qrisImagePath = $Settings->get('qris_image_path');

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <title>Admin • Pengaturan</title>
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
        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Finance Setup</p>
        <h1 class="ui-heading text-3xl font-black mt-2">Kelola Pajak, Layanan, dan Channel</h1>
        <p class="ui-subheading mt-2 text-sm">Owner mengatur channel pembayaran yang boleh dipakai kasir agar kas awal dan kontrol shift lebih fleksibel dan aman.</p>
      </div>

    <?php if ($flash): ?>
      <div class="mb-4 px-4 py-3 rounded-xl bg-green-100 text-green-800"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="mb-4 px-4 py-3 rounded-xl bg-red-100 text-red-800"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="ui-surface p-6 grid gap-6">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">

      <h2 class="text-xl font-semibold mb-4">Kelola Pajak & Layanan</h2>
      <div class="grid md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm mb-1">Persen Pajak (%)</label>
          <input type="number" step="0.01" min="0" name="tax_percent" value="<?= htmlspecialchars((string)$tax) ?>" class="ui-input">
        </div>
        <div>
          <label class="block text-sm mb-1">Persen Layanan (%)</label>
          <input type="number" step="0.01" min="0" name="service_percent" value="<?= htmlspecialchars((string)$svc) ?>" class="ui-input">
        </div>
      </div>

      <div class="grid md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm mb-1">Mode Harga Default</label>
          <select name="price_mode_default" class="ui-select">
            <option value="INCLUSIVE" <?= $mode==='INCLUSIVE'?'selected':'' ?>>INCLUSIVE</option>
            <option value="EXCLUSIVE" <?= $mode==='EXCLUSIVE'?'selected':'' ?>>EXCLUSIVE</option>
          </select>
        </div>
        <div>
          <label class="block text-sm mb-1">Pembulatan (IDR)</label>
          <select name="rounding" class="ui-select">
            <?php foreach ([0, 100, 500, 1000] as $r): ?>
              <option value="<?= $r ?>" <?= $rounding===$r?'selected':'' ?>><?= $r === 0 ? 'Tanpa pembulatan' : 'Bulatkan ke ' . number_format($r,0,',','.') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <h2 class="text-xl font-semibold mt-6 mb-4">Channel Pembayaran</h2>
      <div class="ui-muted-card p-4">
        <div class="flex items-center justify-between mb-4">
          <div>
            <p class="font-semibold">Daftar channel operasional</p>
            <p class="text-sm text-slate-500">Channel bertipe tunai akan meminta kas awal saat buka shift. Channel non-tunai hanya diaktifkan per shift.</p>
          </div>
          <button type="button" id="add-channel-btn" class="ui-btn-secondary">Tambah Channel</button>
        </div>
        <div id="payment-channel-list" class="space-y-3">
          <?php foreach ($paymentChannels as $index => $channel): ?>
            <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-[1.2fr_1.6fr_1fr_auto_auto] channel-row">
              <input type="text" name="channel_code[]" value="<?= htmlspecialchars($channel['code']) ?>" class="ui-input" placeholder="Kode">
              <input type="text" name="channel_label[]" value="<?= htmlspecialchars($channel['label']) ?>" class="ui-input" placeholder="Label">
              <select name="channel_type[]" class="ui-select">
                <option value="cash" <?= $channel['type'] === 'cash' ? 'selected' : '' ?>>Tunai</option>
                <option value="non_cash" <?= $channel['type'] === 'non_cash' ? 'selected' : '' ?>>Non Tunai</option>
              </select>
              <label class="inline-flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="channel_enabled[<?= $index ?>]" value="1" <?= !empty($channel['enabled']) ? 'checked' : '' ?>>
                Aktif
              </label>
              <button type="button" class="text-sm font-semibold text-red-500 remove-channel-btn">Hapus</button>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <h2 class="text-xl font-semibold mt-6 mb-4">QRIS Manual Cadangan</h2>
      <div>
          <label class="block text-sm mb-1">Gambar QRIS</label>
          <?php if ($qrisImagePath): ?>
            <div class="ui-muted-card mb-2 inline-flex flex-col p-3">
                <img src="../<?= htmlspecialchars($qrisImagePath) ?>" alt="QRIS Preview" class="w-48 h-48 object-contain rounded-2xl bg-white p-2">
                <button type="submit" name="delete_qris_image" value="1" class="mt-3 text-sm font-semibold text-red-500 hover:underline">Hapus Gambar</button>
            </div>
          <?php endif; ?>
          <input type="file" name="qris_image" accept="image/*" class="ui-input">
          <p class="text-xs text-gray-500 mt-1">Upload gambar QRIS baru untuk mengganti yang lama. (Max 3MB: JPG, PNG, WEBP)</p>
      </div>

      <div class="flex justify-end mt-4">
        <button type="submit" class="ui-btn-primary">Simpan Pengaturan</button>
      </div>
    </form>

    <div class="ui-surface mt-8 p-5 text-sm" style="color: var(--text-color);">
      <p><strong>Catatan</strong></p>
      <ul class="list-disc ml-5">
        <li>Default ini dapat diganti untuk setiap item di editor item.</li>
        <li>Pembulatan di sini hanya untuk informasi; terapkan logika pembulatan saat checkout.</li>
        <li>QRIS otomatis sedang memakai mode sandbox internal, jadi nanti tinggal disambungkan ke provider resmi.</li>
      </ul>
    </div>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const list = document.getElementById('payment-channel-list');
      const addBtn = document.getElementById('add-channel-btn');

      addBtn.addEventListener('click', () => {
        const index = list.querySelectorAll('.channel-row').length;
        const row = document.createElement('div');
        row.className = 'grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-[1.2fr_1.6fr_1fr_auto_auto] channel-row';
        row.innerHTML = `
          <input type="text" name="channel_code[]" class="ui-input" placeholder="Kode">
          <input type="text" name="channel_label[]" class="ui-input" placeholder="Label">
          <select name="channel_type[]" class="ui-select">
            <option value="cash">Tunai</option>
            <option value="non_cash" selected>Non Tunai</option>
          </select>
          <label class="inline-flex items-center gap-2 text-sm font-medium">
            <input type="checkbox" name="channel_enabled[${index}]" value="1" checked>
            Aktif
          </label>
          <button type="button" class="text-sm font-semibold text-red-500 remove-channel-btn">Hapus</button>
        `;
        list.appendChild(row);
      });

      list.addEventListener('click', (event) => {
        const target = event.target;
        if (target instanceof HTMLElement && target.classList.contains('remove-channel-btn')) {
          const rows = list.querySelectorAll('.channel-row');
          if (rows.length <= 1) {
            alert('Minimal sisakan satu channel pembayaran.');
            return;
          }
          target.closest('.channel-row')?.remove();
        }
      });
    });
  </script>
  <script src="../js/fullscreen_toggle.js"></script>
  <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
