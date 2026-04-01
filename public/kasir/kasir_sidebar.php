<?php
// biasanya file ini di-include dari kasir.php / order_history.php (yang sudah include bootstrap.php)

$current_page = basename($_SERVER['PHP_SELF']);

// Session user
$user_id   = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? 'Guest';
$user_role = $_SESSION['user_role'] ?? null;

// Detail user (foto)
$currentUser = null;
if ($user_id) {
    $currentUser = $UserRepo->findById($user_id);
    if ($currentUser) {
        $user_name = $currentUser['name'] ?: $user_name;
    }
}

// Permissions user
$userPermissions = [];
if ($user_id) {
    $userPermissions = $PermissionRepo->getUserPermissions($user_id);
}
$cashierOpenShift = null;
if ($user_role === 'Kasir' && $user_id) {
    $cashierOpenShift = $ShiftRepo->getOpenShiftForUser((int)$user_id);
}
$incomingOrdersSeed = [];
if ($user_role === 'Kasir' && $cashierOpenShift && !empty($cashierOpenShift['stock_prepared_at'])) {
    $incomingOrdersSeed = $OrderRepo->getIncomingCustomerOrders();
}
$incomingOrdersUnseenCount = count(array_filter($incomingOrdersSeed, static function (array $order): bool {
    return empty($order['cashier_seen_at']) && (($order['status'] ?? null) !== 'cancelled');
}));

$companyLogo = $Settings->get('company_logo');
$store_name = $Settings->get('store_name', 'Hiforative');

// Semua link navigasi yang mungkin ditampilkan
$allNavLinks = [
    'shift.php'                 => ['label' => 'Shift Kasir',      'icon' => 'fa-user-clock',    'permission_page' => 'shift.php'],
    'kasir.php'                 => ['label' => 'Kasir',            'icon' => 'fa-cash-register', 'permission_page' => 'kasir.php'],
    'website_orders.php'        => ['label' => 'Pesanan Website',  'icon' => 'fa-bell-concierge', 'permission_page' => 'website_orders.php'],
    'order_history.php'         => ['label' => 'Riwayat Pesanan',  'icon' => 'fa-history',       'permission_page' => 'order_history.php'],

    // Owner pages (bisa diberikan ke kasir via permission)
    '../owner/dashboard.php'    => ['label' => 'Dashboard Owner',  'icon' => 'fa-chart-line',    'permission_page' => 'dashboard.php'],
    '../owner/menu.php'         => ['label' => 'Kelola Menu',      'icon' => 'fa-utensils',      'permission_page' => 'menu.php'],
    '../owner/settings.php'     => ['label' => 'Kelola Pajak & Layanan', 'icon' => 'fa-percent', 'permission_page' => 'settings.php'],
    '../owner/kelola_akses.php' => ['label' => 'Kelola Akses',     'icon' => 'fa-users-cog',     'permission_page' => 'kelola_akses.php'],
];
?>
<style>
  #sidebar .nav-link{
    color: var(--sidebar-text-color) !important;
  }
  #sidebar nav a:hover{
    background: var(--sidebar-item-hover-bg-color, rgba(0,0,0,.08)) !important;
    color: var(--sidebar-text-color) !important;
  }
  #sidebar .nav-link.active{
    background: var(--sidebar-item-active-bg-color, rgba(0,0,0,.16)) !important;
    color: var(--sidebar-item-active-text-color, #fff) !important;
  }

  #sidebar .btn-sidebar{
    display:block; width:100%;
    background: var(--sidebar-button-bg-color, #374151) !important;
    color: var(--sidebar-button-text-color, var(--button-text-color, #fff)) !important;
    transition: background .2s ease, color .2s ease;
  }
  #sidebar .btn-sidebar:hover{
    background: var(--sidebar-item-active-bg-color, rgba(0,0,0,.16)) !important;
    color: var(--sidebar-item-active-text-color, #fff) !important;
  }
  #sidebar .nav-badge{
    margin-left:auto;
    min-width: 1.5rem;
    height: 1.5rem;
    padding: 0 .38rem;
    border-radius: 999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:#ef4444;
    color:#fff !important;
    font-size:.75rem;
    font-weight:700;
    line-height:1;
    box-shadow: 0 4px 10px rgba(239,68,68,.22);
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
            <p class="text-[11px] uppercase tracking-[0.24em] opacity-70">Kasir Panel</p>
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
            <?php if ($user_role === 'Owner'): ?>
                <?php
                $ownerLinks = [
                    'shift.php'        => ['label' => 'Shift Kasir', 'icon' => 'fa-user-clock'],
                    'kasir.php'        => ['label' => 'Kasir', 'icon' => 'fa-cash-register'],
                    'website_orders.php'=> ['label' => 'Pesanan Website', 'icon' => 'fa-bell-concierge'],
                    'order_history.php'=> ['label' => 'Riwayat Pesanan', 'icon' => 'fa-history'],
                ];
                foreach ($ownerLinks as $path => $link):
                    $isActive = (basename($path) === $current_page);
                ?>
                  <a href="<?= $path ?>" class="nav-link flex items-center py-2.5 px-4 transition duration-200 <?= $isActive ? 'active shadow-lg shadow-slate-900/10' : 'bg-white/5' ?>">
                    <i class="fas <?= $link['icon'] ?> w-4 mr-3"></i><span class="text-sm"><?= $link['label'] ?></span>
                    <?php if ($path === 'website_orders.php'): ?>
                    <span id="sidebar-website-orders-badge" class="nav-badge <?= $incomingOrdersUnseenCount > 0 ? '' : 'hidden' ?>"><?= $incomingOrdersUnseenCount ?></span>
                    <?php endif; ?>
                  </a>
                <?php endforeach; ?>
                <a href="../owner/dashboard.php" class="nav-link flex items-center py-2.5 px-4 transition duration-200 mt-2 bg-white/5">
                    <i class="fas fa-arrow-left w-4 mr-3"></i><span class="text-sm">Kembali ke Admin</span>
                </a>
            <?php else: ?>
                <?php foreach ($allNavLinks as $path => $link):
                    $coreKasirPages = ['shift.php', 'kasir.php', 'website_orders.php', 'order_history.php'];
                    $showLink = in_array($link['permission_page'], $userPermissions, true)
                        || in_array($link['permission_page'], $coreKasirPages, true);
                    if ($cashierOpenShift === null && $link['permission_page'] !== 'shift.php') {
                        $showLink = false;
                    }
                    if ($cashierOpenShift !== null && empty($cashierOpenShift['stock_prepared_at']) && !in_array($link['permission_page'], ['shift.php'], true)) {
                        $showLink = false;
                    }
                    if (!$showLink) continue;
                    $isActive = (basename($path) === $current_page);
                ?>
                  <a href="<?= $path ?>" class="nav-link flex items-center py-2.5 px-4 transition duration-200 <?= $isActive ? 'active shadow-lg shadow-slate-900/10' : 'bg-white/5' ?>">
                    <i class="fas <?= $link['icon'] ?> w-4 mr-3"></i><span class="text-sm"><?= $link['label'] ?></span>
                    <?php if ($path === 'website_orders.php'): ?>
                    <span id="sidebar-website-orders-badge" class="nav-badge <?= $incomingOrdersUnseenCount > 0 ? '' : 'hidden' ?>"><?= $incomingOrdersUnseenCount ?></span>
                    <?php endif; ?>
                  </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Profil & Logout -->
    <div class="mt-4 space-y-2">
        <?php if ($cashierOpenShift && !empty($cashierOpenShift['stock_prepared_at'])): ?>
        <a href="theme_settings.php" class="btn-sidebar">
            <i class="fas fa-palette mr-2"></i>Tema
        </a>
        <a href="profile.php" class="btn-sidebar">
            <i class="fas fa-user-cog mr-2"></i>Profil Saya
        </a>
        <?php endif; ?>
        <a href="../logout.php" class="btn-sidebar">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
        </a>
    </div>
</div>

<!-- Toggle -->
<button id="sidebar-open-btn" class="ui-floating-button fixed top-4 left-4 z-50 hidden">
    <i class="fas fa-bars"></i>
</button>

<script>
    window.setWebsiteOrdersBadgeCount = function (count) {
        const badge = document.getElementById('sidebar-website-orders-badge');
        if (!badge) return;
        const nextCount = Math.max(0, Number(count || 0));
        badge.textContent = String(nextCount);
        badge.classList.toggle('hidden', nextCount <= 0);
    };
    window.setWebsiteOrdersBadgeCount(<?= (int)$incomingOrdersUnseenCount ?>);
</script>

<?php if ($user_role === 'Kasir' && $cashierOpenShift && !empty($cashierOpenShift['stock_prepared_at']) && !in_array($current_page, ['kasir.php', 'website_orders.php'], true)): ?>
<script>
    window.cashierBackgroundNotifier = {
        latestIncomingOrderId: <?= json_encode(array_reduce($incomingOrdersSeed, static function ($maxId, array $order) {
            return max($maxId, (int)($order['id'] ?? 0));
        }, 0)) ?>,
        unseenCount: <?= (int)$incomingOrdersUnseenCount ?>,
        audioUrl: <?= json_encode('../uploads/notifications/pesanan-masuk.mp3?v=' . app_asset_version()) ?>
    };

    (function () {
        let latestIncomingOrderId = Number(window.cashierBackgroundNotifier.latestIncomingOrderId || 0);
        let unseenCount = Number(window.cashierBackgroundNotifier.unseenCount || 0);
        let audioContext = null;
        let notificationAudioUnlocked = false;
        let pollInFlight = false;
        let pollTimer = null;

        function ensureAudioContext() {
            if (!audioContext) {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return null;
                audioContext = new Ctx();
            }
            if (audioContext.state === 'suspended') {
                audioContext.resume().catch(() => {});
            }
            return audioContext;
        }

        async function unlockAudio() {
            const ctx = ensureAudioContext();
            if (!ctx || notificationAudioUnlocked) return;
            try {
                const oscillator = ctx.createOscillator();
                const gain = ctx.createGain();
                gain.gain.setValueAtTime(0.0001, ctx.currentTime);
                oscillator.connect(gain);
                gain.connect(ctx.destination);
                oscillator.start(ctx.currentTime);
                oscillator.stop(ctx.currentTime + 0.01);
                notificationAudioUnlocked = true;
            } catch (error) {
                console.warn('Cashier background notifier audio unlock skipped.', error);
            }
        }

        function playBeep() {
            const ctx = ensureAudioContext();
            if (!ctx) return;
            [0, 0.16].forEach((offset, index) => {
                const oscillator = ctx.createOscillator();
                const gain = ctx.createGain();
                oscillator.type = 'sine';
                oscillator.frequency.value = index === 0 ? 880 : 1046;
                gain.gain.setValueAtTime(0.0001, ctx.currentTime + offset);
                gain.gain.exponentialRampToValueAtTime(0.15, ctx.currentTime + offset + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + offset + 0.24);
                oscillator.connect(gain);
                gain.connect(ctx.destination);
                oscillator.start(ctx.currentTime + offset);
                oscillator.stop(ctx.currentTime + offset + 0.26);
            });
        }

        async function pollIncomingOrders() {
            if (pollInFlight) return;
            pollInFlight = true;
            try {
                const response = await fetch(`../ajax_incoming_orders.php?last_order_id=${encodeURIComponent(latestIncomingOrderId)}&t=${Date.now()}`, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success || !Array.isArray(result.orders)) {
                    return;
                }
                if (result.orders.length > 0) {
                    latestIncomingOrderId = result.orders.reduce((maxId, order) => Math.max(maxId, Number(order.id || 0)), latestIncomingOrderId);
                    unseenCount += result.orders.filter((order) => !order.cashier_seen_at && order.status !== 'cancelled').length;
                    window.setWebsiteOrdersBadgeCount(unseenCount);
                    await unlockAudio();
                    playBeep();
                }
            } catch (error) {
                console.error('Cashier background notifier polling error:', error);
            } finally {
                pollInFlight = false;
            }
        }

        function schedulePolling(baseDelay = 2500) {
            window.clearTimeout(pollTimer);
            pollTimer = window.setTimeout(async () => {
                await pollIncomingOrders();
                schedulePolling(baseDelay);
            }, baseDelay + Math.floor(Math.random() * 250));
        }

        document.addEventListener('click', unlockAudio, { once: true });
        document.addEventListener('keydown', unlockAudio, { once: true });
        document.addEventListener('touchstart', unlockAudio, { once: true, passive: true });
        document.addEventListener('pointerdown', unlockAudio, { once: true });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                pollIncomingOrders();
            }
        });
        window.addEventListener('focus', pollIncomingOrders);
        window.setWebsiteOrdersBadgeCount(unseenCount);
        pollIncomingOrders();
        schedulePolling(2500);
    })();
</script>
<?php endif; ?>
