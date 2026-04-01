<?php
// parent sudah include bootstrap.php
$themeSettings = $Settings->getAllThemeSettings();

$current_page = basename($_SERVER['PHP_SELF']);

// Session user
$user_id   = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? 'Guest';
$user_role = $_SESSION['user_role'] ?? null;

// User detail (foto)
$currentUser = null;
if ($user_id) {
    $currentUser = $UserRepo->findById($user_id);
    if ($currentUser) {
        $user_name = $currentUser['name'] ?: $user_name;
    }
}

// Permissions user (jika bukan Owner)
$userPermissions = [];
if ($user_id && $user_role !== 'Owner') {
    $userPermissions = $PermissionRepo->getUserPermissions($user_id);
}

$companyLogo = $Settings->get('company_logo');
$store_name = $Settings->get('store_name', 'Hiforative');

// Link navigasi
$navLinks = [
    'dashboard.php'     => ['label' => 'Dashboard',               'icon' => 'fa-tachometer-alt'],
    'menu.php'          => ['label' => 'Kelola Menu',             'icon' => 'fa-utensils'],
    'settings.php'      => ['label' => 'Pembayaran & Channel',    'icon' => 'fa-percent'],
    'kelola_akses.php'  => ['label' => 'Kelola Akses',            'icon' => 'fa-user-shield'],
    'shift_report.php'  => ['label' => 'Laporan Shift',           'icon' => 'fa-user-clock'],
    'audit_log.php'     => ['label' => 'Audit Log',               'icon' => 'fa-clipboard-list'],
    'theme_settings.php'=> ['label' => 'Pengaturan Tema',         'icon' => 'fa-paint-brush'],
];
?>
<style>
  #sidebar .nav-link{
    color: var(--sidebar-text-color);
  }
  #sidebar .nav-link:hover{
    background: var(--sidebar-item-hover-bg-color, rgba(0,0,0,.08));
    color: var(--sidebar-text-color);
  }
  #sidebar .nav-link.active{
    background: var(--sidebar-item-active-bg-color, rgba(0,0,0,.16));
    color: var(--sidebar-item-active-text-color, #fff);
  }

  #sidebar .btn-sidebar{
    display:block; width:100%;
    background: var(--sidebar-button-bg-color, #374151);
    color: var(--sidebar-button-text-color, var(--button-text-color, #fff));
    transition: background .2s ease;
  }
  #sidebar .btn-sidebar:hover{
    background: var(--sidebar-item-active-bg-color, rgba(0,0,0,.16));
    color: var(--sidebar-item-active-text-color, #fff);
  }
</style>

<div id="sidebar"
     class="ui-sidebar w-48 min-h-screen overflow-y-auto overflow-x-hidden p-4 transition-all duration-300 ease-in-out fixed left-0 top-0 bottom-0 z-40 flex flex-col"
     style="color: var(--sidebar-text-color);">
    <button id="sidebar-close-btn"
            class="absolute top-4 right-4 p-2 rounded-full z-50 bg-white/10 hover:bg-white/20 transition"
            style="color: var(--sidebar-text-color);">
        <i class="fas fa-times"></i>
    </button>

    <!-- Brand -->
    <div class="ui-sidebar-panel flex items-center justify-start gap-3 mb-6 px-3 py-3">
        <?php if ($companyLogo): ?>
            <img src="../<?= htmlspecialchars($companyLogo) ?>" alt="Logo Perusahaan" class="w-10 h-10 object-contain rounded-2xl bg-white/70 p-1">
        <?php else: ?>
            <div class="w-10 h-10 rounded-2xl bg-slate-900/80 flex items-center justify-center">
                <i class="fas fa-store text-white"></i>
            </div>
        <?php endif; ?>
        <div class="min-w-0">
            <p class="text-[11px] uppercase tracking-[0.24em] opacity-70">Admin Panel</p>
            <h2 class="text-sm font-bold truncate"><?= htmlspecialchars($store_name) ?></h2>
        </div>
    </div>

    <div class="flex-grow">
        <!-- User -->
        <div class="ui-sidebar-panel mb-6 text-center px-4 py-4">
            <?php if ($currentUser && !empty($currentUser['profile_picture'])): ?>
                <img src="../<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="Foto Profil" class="w-16 h-16 rounded-2xl object-cover mx-auto mb-3 ring-4 ring-white/20">
            <?php else: ?>
                <div class="w-16 h-16 rounded-2xl bg-slate-900/70 mx-auto flex items-center justify-center mb-3">
                    <i class="far fa-user fa-lg text-slate-300"></i>
                </div>
            <?php endif; ?>
            <h3 class="font-semibold text-sm"><?= htmlspecialchars($user_name) ?></h3>
            <span class="inline-flex items-center mt-2 rounded-full px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.2em] bg-white/10"><?= htmlspecialchars($user_role) ?></span>
        </div>

        <!-- Nav -->
        <nav class="space-y-2">
            <?php
            // Jika user adalah Owner, tampilkan semua link admin.
            // Jika bukan (misal: Kasir), filter link berdasarkan hak akses.
            foreach ($navLinks as $file => $link):
                $showLink = true; // Default untuk Owner
                if ($user_role !== 'Owner') {
                    // Untuk Kasir, cek apakah halaman ini ada di dalam permission_page mereka.
                    // Kita asumsikan 'permission_page' sama dengan nama file.
                    $permissionPage = basename($file);
                    $showLink = in_array($permissionPage, $userPermissions, true);
                }

                if ($showLink):
                    $isActive = (basename($file) === $current_page);
            ?>
                <a href="<?= $file ?>"
                   class="nav-link flex items-center py-2.5 px-4 transition duration-200 <?= $isActive ? 'active shadow-lg shadow-slate-900/10' : 'bg-white/5' ?>">
                    <i class="fas <?= $link['icon'] ?> w-4 mr-3"></i><span class="text-sm"><?= $link['label'] ?></span>
                </a>
            <?php endif; endforeach; ?>
        </nav>

        <!-- Aksi utama -->
        <div class="mt-6 pt-4 border-t border-white/10 space-y-2">
            <a href="../kasir/kasir.php" class="btn-sidebar">
                <i class="fas fa-cash-register mr-2"></i>Kasir
            </a>
            <a href="../kasir/set_availability.php" class="btn-sidebar">
                <i class="fas fa-clipboard-list mr-2"></i>Atur Stok Harian
            </a>
        </div>
    </div>

    <!-- Profil & Logout (layout mengikut kasir: lebih lega + space-y) -->
    <div class="mt-4 space-y-2">
        <a href="profile.php" class="btn-sidebar">
            <i class="fas fa-user-cog mr-2"></i>Profil Saya
        </a>
        <a href="../logout.php" class="btn-sidebar">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
        </a>
    </div>
</div>

<!-- Toggle button -->
<button id="sidebar-open-btn" class="ui-floating-button fixed top-4 left-4 z-50 hidden">
    <i class="fas fa-bars"></i>
</button>
