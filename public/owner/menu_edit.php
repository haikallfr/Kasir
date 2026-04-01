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
} else {
    // Peran lain ditolak aksesnya
    die('Akses ditolak');
}

// CSRF
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$item = $id ? $MenuRepo->findItem($id) : null;

$cats  = $MenuRepo->categories();
$flash = null;
$error = null;



// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] === 'save')) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(400); exit('Bad CSRF'); }
    try {
        $data = [
            'sku'           => trim($_POST['sku'] ?? ''),
            'name'          => trim($_POST['name'] ?? ''),
            'description'   => trim($_POST['description'] ?? ''),
            'category_id'   => $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null,
            'price'         => (float)($_POST['price'] ?? 0),
            'price_mode'    => in_array($_POST['price_mode'] ?? 'EXCLUSIVE', ['INCLUSIVE','EXCLUSIVE']) ? $_POST['price_mode'] : 'EXCLUSIVE',
            'apply_tax'     => isset($_POST['apply_tax']) ? 1 : 0,
            'apply_service' => isset($_POST['apply_service']) ? 1 : 0,
            'active'        => isset($_POST['active']) ? 1 : 0,
            'image_path'    => $item['image_path'] ?? null,
        ];

        // Upload image if provided
        if (!empty($_FILES['image']['name'])) {
            $img = Upload::image('image', __DIR__ . '/../uploads');
            if ($img) $data['image_path'] = $img;
        }

        if ($data['name'] === '') { throw new RuntimeException('Nama harus diisi'); }

        $savedId = $MenuRepo->saveItem($data, $id);
        $AuditLogRepo->log((int)$_SESSION['user_id'], $id ? 'menu_updated' : 'menu_created', 'menu_item', $savedId, $id ? 'Item menu diperbarui' : 'Item menu dibuat', [
            'name' => $data['name'],
            'price' => $data['price'],
            'active' => $data['active'],
        ]);
        header('Location: menu_edit.php?id=' . $savedId . '&saved=1');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['saved'])) {
    $flash = 'Berhasil disimpan';
    if ($id) { $item = $MenuRepo->findItem($id); }
}

$defaultMode = $Settings->get('price_mode_default', 'INCLUSIVE');
$taxPct = (float)($Settings->get('tax_percent', '3'));
$svcPct = (float)($Settings->get('service_percent', '4'));
$selectedCat = isset($_GET['cat']) ? (int)$_GET['cat'] : ($item['category_id'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <title><?= $id ? 'Ubah' : 'Buat' ?> Item Menu</title>
  <!-- Ikuti tema kustom -->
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
    <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48 relative z-30">
      <!-- Tombol Fullscreen di pojok kanan atas -->
      <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
          <i class="fas fa-expand"></i>
      </button>

      <div class="mb-8">
        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Menu Editor</p>
        <h1 class="ui-heading text-3xl font-black mt-2"><?= $id ? 'Ubah' : 'Buat' ?> Item Menu</h1>
        <p class="ui-subheading mt-2 text-sm">Atur detail produk, harga, pajak, layanan, dan gambar dengan form yang lebih rapi dan enak dipakai.</p>
      </div>

    <?php if ($flash): ?>
      <div class="mb-4 px-4 py-3 rounded-xl bg-green-100 text-green-800"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="mb-4 px-4 py-3 rounded-xl bg-red-100 text-red-800"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="ui-surface grid gap-5 p-6">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <div class="grid md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm mb-1">Nama *</label>
          <input type="text" name="name" required value="<?= htmlspecialchars($item['name'] ?? '') ?>" class="ui-input">
        </div>
        <div>
          <label class="block text-sm mb-1">SKU</label>
          <input type="text" name="sku" value="<?= htmlspecialchars($item['sku'] ?? '') ?>" class="ui-input">
        </div>
      </div>

      <div>
        <label class="block text-sm mb-1">Deskripsi</label>
        <textarea name="description" rows="3" class="ui-textarea"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
      </div>

      <div class="grid md:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm mb-1">Kategori</label>
          <select name="category_id" class="ui-select">
            <option value="">—</option>
            <?php foreach ($cats as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (string)$selectedCat === (string)$c['id'] ? 'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
          
        </div>
        <div>
          <label class="block text-sm mb-1">Harga (IDR)</label>
          <input type="number" name="price" step="0.01" min="0" value="<?= htmlspecialchars($item['price'] ?? '0') ?>" class="ui-input">
        </div>
        <div>
          <label class="block text-sm mb-1">Mode Harga</label>
          <?php $mode = $item['price_mode'] ?? $defaultMode; ?>
          <select name="price_mode" class="ui-select">
            <option value="INCLUSIVE" <?= $mode==='INCLUSIVE'?'selected':'' ?>>INCLUSIVE (termasuk pajak/layanan)</option>
            <option value="EXCLUSIVE" <?= $mode==='EXCLUSIVE'?'selected':'' ?>>EXCLUSIVE (tambah pajak/layanan)</option>
          </select>
        </div>
      </div>

      <div class="grid md:grid-cols-3 gap-4">
        <label class="flex items-center gap-2">
          <input type="checkbox" name="apply_tax" <?= ($item['apply_tax'] ?? 1) ? 'checked':'' ?> class="size-4">
          <span>Terapkan Pajak (<?= (float)$taxPct ?>%)</span>
        </label>
        <label class="flex items-center gap-2">
          <input type="checkbox" name="apply_service" <?= ($item['apply_service'] ?? 1) ? 'checked':'' ?> class="size-4">
          <span>Terapkan Layanan (<?= (float)$svcPct ?>%)</span>
        </label>
        <label class="flex items-center gap-2">
          <input type="checkbox" name="active" <?= ($item['active'] ?? 1) ? 'checked':'' ?> class="size-4">
          <span>Aktif</span>
        </label>
      </div>

      <div class="grid md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm mb-1">Gambar</label>
          <input type="file" name="image" accept="image/*" class="ui-input bg-white">
          <p class="text-xs text-gray-500 mt-1">Maks 3MB. JPG/PNG/WEBP</p>
        </div>
        <div class="flex items-center gap-3">
          <?php if (!empty($item['image_path'])): ?>
            <img src="../<?= htmlspecialchars($item['image_path']) ?>" class="w-24 h-24 object-cover rounded-xl border" alt="">
          <?php else: ?>
            <div class="w-24 h-24 rounded-xl bg-gray-200 grid place-content-center text-gray-500">Tidak ada gambar</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="flex justify-end gap-2">
        <?php if ($id): ?>
          <a href="menu_edit.php" class="ui-btn-secondary">Baru</a>
        <?php endif; ?>
        <button class="ui-btn-primary">Simpan</button>
      </div>
      <input type="hidden" name="action" value="save">
    </form>

    

    <div class="ui-surface mt-8 p-5 text-sm" style="color: var(--text-color, #333);">
      <p><strong>Catatan</strong></p>
      <ul class="list-disc ml-5">
        <li>Pajak: <?= (float)$taxPct ?>% | Layanan: <?= (float)$svcPct ?>% (default global ditampilkan di sini)</li>
        <li>Mode harga: INCLUSIVE berarti harga sudah termasuk pajak & layanan; EXCLUSIVE berarti akan ditambahkan saat checkout.</li>
      </ul>
    </div>
  </div>
  <script src="../js/fullscreen_toggle.js"></script>
  <script src="../js/global_sidebar_toggle.js"></script>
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
    });
  </script>
</body>
</html>
