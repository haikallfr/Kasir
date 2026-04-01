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

/* -------------------------------
   Handle Add Category
-------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die('Invalid CSRF token');
    }

    $categoryName = $_POST['category_name'] ?? '';
    if (!empty($categoryName)) {
        $MenuRepo->createCategory($categoryName);
        $_SESSION['flash_message'] = 'Kategori berhasil ditambahkan.';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = 'Nama kategori tidak boleh kosong.';
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: menu.php');
    exit;
}

/* -------------------------------
   Handle Delete Category (tanpa Repo, fallback ke SQL)
-------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        die('Invalid CSRF token');
    }

    $categoryId = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;

    if ($categoryId <= 0) {
        $_SESSION['flash_message'] = 'Kategori tidak valid.';
        $_SESSION['flash_type'] = 'error';
        header('Location: menu.php');
        exit;
    }

    // Ambil koneksi PDO yang tersedia dari bootstrap
    $pdo = $pdo ?? ($DB ?? ($db ?? ($conn ?? null)));

    try {
        if (!($pdo instanceof PDO)) {
            throw new RuntimeException('Koneksi database tidak ditemukan.');
        }

        // Cek apakah masih ada item yang memakai kategori ini
        $check = $pdo->prepare("SELECT COUNT(*) FROM menu_items WHERE category_id = :id");
        $check->execute([':id' => $categoryId]);
        if ((int)$check->fetchColumn() > 0) {
            $_SESSION['flash_message'] = 'Kategori masih memiliki item. Pindahkan atau hapus item terlebih dahulu.';
            $_SESSION['flash_type'] = 'error';
            header('Location: menu.php');
            exit;
        }

        // Hapus kategori
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
        $ok = $stmt->execute([':id' => $categoryId]);

        if ($ok && $stmt->rowCount() >= 1) {
            $_SESSION['flash_message'] = 'Kategori berhasil dihapus.';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = 'Gagal menghapus kategori.';
            $_SESSION['flash_type'] = 'error';
        }
    } catch (Throwable $e) {
        $_SESSION['flash_message'] = 'Gagal menghapus kategori: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'error';
    }

    header('Location: menu.php');
    exit;
}

$flash_message = null;
$flash_type = null;
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    $flash_type = $_SESSION['flash_type'] ?? 'info'; // Default to info if type not set
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
}

$q = $_GET['q'] ?? null;
$cat = isset($_GET['cat']) && $_GET['cat'] !== '' ? (int)$_GET['cat'] : null;
$active = isset($_GET['active']) && $_GET['active'] !== '' ? (int)$_GET['active'] : null;

$items = $MenuRepo->listItems($q, $cat, $active);
$cats  = $MenuRepo->categories();

/**
 * Helper untuk membangun URL gambar yang aman & konsisten.
 * - Jika sudah URL penuh (http/https), kembalikan apa adanya.
 * - Jika relatif (contoh: "uploads/menus/abc.jpg"), prefiks dengan "../" karena file ini berada di folder /admin.
 * - Hilangkan leading slash untuk mencegah double slash.
 */
function asset_url($path) {
    if (!$path) return '';
    if (preg_match('~^https?://~i', $path)) return $path; // sudah absolut URL
    $path = ltrim($path, '/');
    return '../' . $path; // naik 1 level dari /admin
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <title>Admin • Menu</title>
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
    <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out relative z-30">
      <!-- Tombol Fullscreen di pojok kanan atas -->
      <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
          <i class="fas fa-expand"></i>
      </button>

      <div class="mb-8 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Catalog</p>
            <h1 class="ui-heading text-3xl font-black mt-2">Daftar Menu</h1>
            <p class="ui-subheading mt-2 text-sm">Kelola item, kategori, harga, dan status menu dalam satu workspace yang lebih profesional.</p>
        </div>
        <div class="flex gap-2">
            <button id="add-category-btn" class="ui-btn-ghost">+ Tambah Kategori</button>
            <a href="menu_edit.php" class="ui-btn-primary">+ Tambah Item</a>
        </div>
      </div>

    <?php if ($flash_message): ?>
      <div class="mb-4 px-4 py-3 rounded-xl <?= $flash_type === 'success' ? 'bg-green-100 text-green-800' : ($flash_type === 'error' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800') ?>">
        <?= htmlspecialchars($flash_message) ?>
      </div>
    <?php endif; ?>

    <form id="filter-form" method="get" class="ui-surface mb-5 grid gap-3 p-4 md:grid-cols-4">
      <input type="text" name="q" value="<?= htmlspecialchars($q ?? '') ?>" placeholder="Cari nama / SKU" class="ui-input">
      <select name="cat" class="ui-select">
        <option value="">Semua Kategori</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="active" class="ui-select">
        <option value="">Semua Status</option>
        <option value="1" <?= $active === 1 ? 'selected':'' ?>>Aktif</option>
        <option value="0" <?= $active === 0 ? 'selected':'' ?>>Nonaktif</option>
      </select>
      <a href="menu.php" class="ui-btn-secondary text-center">Reset</a>
    </form>

    <div class="ui-table-wrap overflow-x-auto">
      <table class="ui-table min-w-full text-sm">
        <thead class="bg-gray-100">
          <tr>
            <th class="text-left px-4 py-3">Foto</th>
            <th class="text-left px-4 py-3">Nama</th>
            <th class="text-left px-4 py-3">Kategori</th>
            <th class="text-left px-4 py-3">Harga</th>
            <th class="text-left px-4 py-3">Pajak/Layanan</th>
            <th class="text-left px-4 py-3">Mode</th>
            <th class="text-left px-4 py-3">Status</th>
            <th class="text-right px-4 py-3">Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr class="border-t">
            <td class="px-4 py-2">
              <?php if (!empty($it['image_path'])): ?>
                <img src="<?= htmlspecialchars(asset_url($it['image_path'])) ?>" class="w-12 h-12 object-cover rounded-xl" alt="<?= htmlspecialchars($it['name']) ?>">
              <?php else: ?>
                <div class="w-12 h-12 rounded-xl bg-gray-200 grid place-content-center text-gray-500">—</div>
              <?php endif; ?>
            </td>
            <td class="px-4 py-2">
              <div class="font-medium"><?= htmlspecialchars($it['name']) ?></div>
              <div class="text-gray-500"><?= htmlspecialchars($it['sku'] ?? '') ?></div>
            </td>
            <td class="px-4 py-2"><?= htmlspecialchars($it['category_name'] ?? '-') ?></td>
            <td class="px-4 py-2">Rp <?= number_format((float)$it['price'], 0, ',', '.') ?></td>
            <td class="px-4 py-2">
              <span class="inline-block text-xs px-2 py-1 rounded-full <?= $it['apply_tax'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>">Pajak</span>
              <span class="inline-block text-xs px-2 py-1 rounded-full <?= $it['apply_service'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>">Layanan</span>
            </td>
            <td class="px-4 py-2"><span class="text-xs px-2 py-1 rounded-full bg-gray-100"><?= htmlspecialchars($it['price_mode']) ?></span></td>
            <td class="px-4 py-2"><?= $it['active'] ? '<span class="text-green-700">Aktif</span>' : '<span class="text-gray-500">Nonaktif</span>' ?></td>
            <td class="px-4 py-2 text-right">
              <div class="inline-flex gap-2">
                <a href="menu_edit.php?id=<?= $it['id'] ?>" class="px-3 py-1 rounded-lg" style="background-color: var(--primary-color); color: var(--button-text-color);">Ubah</a>
                <form action="menu_delete.php" method="post" onsubmit="return confirm('Apakah Anda yakin ingin menghapus item ini?');">
                  <input type="hidden" name="csrf" value="<?= $csrf ?>">
                  <input type="hidden" name="id" value="<?= $it['id'] ?>">
                  <button type="submit" class="px-3 py-1 rounded-lg" style="background-color: var(--secondary-color); color: var(--button-text-color);">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (count($items) === 0): ?>
          <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Tidak ada item</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add / Manage Category Modal -->
  <div id="add-category-modal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center z-50 hidden">
    <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-md">
      <h2 class="text-xl font-bold mb-4">Kelola Kategori</h2>

        <!-- Daftar kategori + tombol hapus -->
        <div class="mb-4 border rounded-xl p-3 bg-gray-50 max-h-56 overflow-y-auto">
            <h3 class="font-semibold mb-2">Kategori yang sudah ada:</h3>
            <ul class="space-y-2 text-sm text-gray-700">
                <?php foreach ($cats as $c): ?>
                    <li class="flex items-center justify-between gap-3">
                        <span class="truncate"><?= htmlspecialchars($c['name']) ?></span>
                        <form action="menu.php" method="post" onsubmit="return confirm('Hapus kategori &quot;<?= htmlspecialchars($c['name']) ?>&quot;? Kategori tanpa item saja yang bisa dihapus.');">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
                            <button type="submit" name="delete_category" class="px-2 py-1 rounded-md text-xs" style="background-color: var(--secondary-color); color: var(--button-text-color);">Hapus</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="mt-2 text-xs text-gray-500">Catatan: Kategori yang masih memiliki item tidak dapat dihapus.</p>
        </div>

      <!-- Form tambah kategori -->
      <form action="menu.php" method="post" class="mt-2">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <div class="mb-4">
          <label for="category_name" class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori Baru</label>
          <input type="text" id="category_name" name="category_name" class="ui-input" required>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" id="cancel-add-category" class="ui-btn-ghost">Tutup</button>
          <button type="submit" name="add_category" class="ui-btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../js/global_sidebar_toggle.js"></script>
  <script src="../js/fullscreen_toggle.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal logic
        const addCategoryBtn = document.getElementById('add-category-btn');
        const addCategoryModal = document.getElementById('add-category-modal');
        const cancelAddCategoryBtn = document.getElementById('cancel-add-category');

        addCategoryBtn.addEventListener('click', () => {
            addCategoryModal.classList.remove('hidden');
        });

        cancelAddCategoryBtn.addEventListener('click', () => {
            addCategoryModal.classList.add('hidden');
        });

        // Close modal on escape key press
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !addCategoryModal.classList.contains('hidden')) {
                addCategoryModal.classList.add('hidden');
            }
        });

        // Auto-submit filter form
        const filterForm = document.getElementById('filter-form');
        const filterElements = filterForm.querySelectorAll('input[name=q], select[name=cat], select[name=active]');
        filterElements.forEach(el => {
            el.addEventListener('change', () => {
                filterForm.submit();
            });
        });
    });
  </script>
</body>
</html>
