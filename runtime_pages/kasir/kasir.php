<?php
include __DIR__ . '/../../bootstrap.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
enforceCashierFlow(basename(__FILE__), $ShiftRepo);

$catId      = isset($_GET['cat']) ? (int)$_GET['cat'] : null;
$menuItems  = $MenuRepo->listItems(null, $catId, null, true);
$categories = $MenuRepo->categories();
$settings   = $Settings->all();
$openShift = $ShiftRepo->getOpenShiftForUser((int)$_SESSION['user_id']);
$incomingOrders = $OrderRepo->getIncomingCustomerOrders();
$enabledChannels = $PaymentChannelRepo->getEnabled();
$activeNonCashChannels = $openShift['active_payment_channels'] ?? [];
$availablePaymentChannels = array_values(array_filter($enabledChannels, static function (array $channel) use ($activeNonCashChannels): bool {
    if ($channel['type'] === 'cash') {
        return true;
    }
    return in_array($channel['code'], $activeNonCashChannels, true);
}));

function format_rupiah($number) {
    return 'Rp ' . number_format($number, 0, ",", ".");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Kasir</title>

    <!-- CSS vars dari tema -->
    <link rel="stylesheet" href="../tema/style.php?v=<?= urlencode(app_asset_version()) ?>">

    <script>
        // Pass settings to JavaScript
        window.appSettings = {
            paymentChannels: <?= json_encode($availablePaymentChannels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
            incomingOrders: <?= json_encode($incomingOrders, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
            incomingNotificationAudio: <?= json_encode('../uploads/notifications/pesanan-masuk.mp3?v=' . app_asset_version()) ?>
        };
    </script>

    <style>
        body{
            background-color: var(--page-background-color, #f4f6f9);
            color: var(--text-color, #111827);
        }
        #sidebar,
        #sidebar-close-btn,
        #sidebar-open-btn{
            background-color: var(--sidebar-bg-color) !important;
            color: var(--sidebar-text-color) !important;
        }
        #sidebar nav a{ color: var(--sidebar-text-color) !important; }
        .chip{
            display:inline-block;
            padding:.5rem 1rem;
            border-radius:.75rem;
            background:#fff;
            color: var(--text-color);
            border: 1px solid rgba(0,0,0,.06);
            transition: .2s ease;
        }
        .chip:hover{ background: var(--background-color, #f5f5f5); }
        .chip--active{
            background: var(--primary-color, #2563EB);
            color:#fff;
            border-color: transparent;
        }
        .btn-primary{
            background: var(--button-bg-color, var(--primary-color, #2563EB));
            color: var(--button-text-color, #fff);
            border-radius:.5rem;
        }
        .btn-primary:hover{ filter: brightness(.95); }
        .btn-secondary{
            background: var(--secondary-color, #10B981);
            color:#fff; border-radius:.5rem;
        }
        .btn-secondary:hover{ filter: brightness(.95); }
        .btn-danger{
            background:#ef4444; color:#fff; border-radius:.5rem;
        }
        .btn-danger:hover{ filter: brightness(.95); }
        .product-card{
            background: var(--card-bg-color, #fff);
            border-radius:.75rem;
            box-shadow: 0 1px 2px rgba(0,0,0,.06);
            transition:.2s ease;
        }
        .product-card:hover{ filter: brightness(.95); }
        #cart-container{
            background: var(--card-bg-color, #fff);
            color: var(--text-color);
            box-shadow: 0 1px 2px rgba(0,0,0,.06);
            min-height: 0;
        }
        .page-title{ color: var(--text-color); }
        .cart-scroll{
            flex: 1 1 auto;
            min-height: 14rem;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: .25rem;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }
        .cart-scroll::-webkit-scrollbar{
            width: 8px;
        }
        .cart-scroll::-webkit-scrollbar-thumb{
            background: rgba(148, 163, 184, .6);
            border-radius: 999px;
        }
        .incoming-scroll{
            max-height: min(28rem, 52vh);
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }
    </style>
</head>

<body>
    <div id="main-content" class="ui-page transition-all duration-300 ease-in-out lg:ml-44">
        <!-- Sidebar -->
        <?php include 'kasir_sidebar.php'; ?>

        <!-- Tombol Fullscreen di pojok kanan atas -->
        <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
            <i class="fas fa-expand"></i>
        </button>

        <div class="mx-auto grid w-full max-w-[1600px] grid-cols-1 gap-6 px-4 py-4 xl:grid-cols-[minmax(0,1fr)_360px] xl:items-start 2xl:grid-cols-[minmax(0,1fr)_390px]">
            <!-- Menu Items -->
            <div class="min-w-0 flex-1">
                <div class="mb-6">
                    <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Point Of Sale</p>
                    <h1 class="ui-heading text-3xl font-black mt-2 page-title">Menu</h1>
                    <p class="ui-subheading mt-2 text-sm">Pilih item dengan tampilan katalog yang lebih bersih dan alur checkout yang lebih nyaman dipakai saat operasional ramai.</p>
                </div>

                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <a href="kasir.php" class="ui-chip <?= $catId === null ? 'ui-chip--active' : '' ?>">Semua</a>
                    <?php foreach ($categories as $category): ?>
                        <a href="?cat=<?= $category['id'] ?>"
                           class="ui-chip <?= $catId === (int)$category['id'] ? 'ui-chip--active' : '' ?>">
                            <?= htmlspecialchars($category['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-3 2xl:grid-cols-4">
                    <?php foreach ($menuItems as $item): ?>
                        <?php
                            $isUnlimited = (
                                (isset($item['initial_stock']) && (int)$item['initial_stock'] === -1) ||
                                (isset($item['current_stock']) && (int)$item['current_stock'] === -1) ||
                                (isset($item['is_available']) && (int)$item['is_available'] === -1)
                            );

                            $isSoldOut = !$isUnlimited && ($item['current_stock'] !== null && $item['current_stock'] <= 0);

                            $stockDisplay = 'Tidak Tersedia';
                            if ($isUnlimited) {
                                $stockDisplay = 'Tak Terbatas';
                            } elseif ($item['current_stock'] !== null) {
                                $stockDisplay = $item['current_stock'];
                            }

                            $onclick = $isSoldOut ? '' : "addToCart(" . htmlspecialchars(json_encode($item), ENT_QUOTES, 'UTF-8') . ")";
                            $cardClasses = 'product-card p-4';
                            $cardClasses .= $isSoldOut ? ' opacity-50 cursor-not-allowed' : ' cursor-pointer';
                        ?>
                        <div class="<?= $cardClasses ?>" <?= $onclick ? "onclick='{$onclick}'" : "" ?>>
                            <img src="<?= $item['image_path'] ? '../' . htmlspecialchars($item['image_path']) : 'https://via.placeholder.com/150' ?>"
                                 alt="<?= htmlspecialchars($item['name']) ?>"
                                 class="mb-4 h-32 w-full rounded-md object-cover">
                            <h2 class="text-lg font-semibold"><?= htmlspecialchars($item['name']) ?></h2>
                            <p class="text-gray-600"><?= format_rupiah($item['price']) ?></p>
                            <p class="text-sm text-gray-500">Stok: <?= $stockDisplay ?></p>
                            <?php if ($isSoldOut): ?>
                                <span class="text-red-500 font-bold">SOLD OUT</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Cart -->
            <div id="cart-container" class="ui-surface flex w-full flex-col p-5 xl:sticky xl:top-4 xl:h-[calc(100vh-2rem)]">
                <h1 class="text-2xl font-bold mb-4 page-title shrink-0">Pesanan</h1>
                <div id="cart-items" class="cart-scroll divide-y divide-gray-200"></div>

                <div class="mt-4 mb-4 shrink-0">
                    <label for="customer_name" class="block text-sm font-semibold">Atas Nama</label>
                    <input type="text" id="customer_name"
                           class="ui-input mt-1 block w-full"
                           placeholder="Nama Pelanggan">
                </div>

                <div class="mb-4 shrink-0">
                    <label for="order_type" class="block text-sm font-semibold">Tipe Pesanan</label>
                    <select id="order_type"
                            class="ui-select mt-1 block w-full">
                        <option value="dine_in">Makan di Tempat</option>
                        <option value="takeaway">Bawa Pulang</option>
                        <option value="delivery_app">Aplikasi Online (Ojol)</option>
                    </select>
                </div>

                <div class="mb-4 shrink-0">
                    <label for="payment_status_initial" class="block text-sm font-semibold">Status Pembayaran Awal</label>
                    <select id="payment_status_initial"
                            class="ui-select mt-1 block w-full">
                        <option value="confirmed">Lunas</option>
                        <option value="pending">Belum Lunas</option>
                    </select>
                </div>

                <div class="mb-4 shrink-0">
                    <label for="table_number" class="block text-sm font-semibold">Nomor Meja</label>
                    <input type="text" id="table_number"
                           class="ui-input mt-1 block w-full"
                           placeholder="Contoh: Meja 5, Takeaway, Online">
                </div>

                <div class="mt-4 border-t pt-4 shrink-0">
                    <div class="flex justify-between">
                        <span class="font-semibold">Subtotal</span>
                        <span id="subtotal">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-semibold">Pajak (<?= (float)$settings['tax_percent']; ?>%)</span>
                        <span id="tax">Rp 0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="font-semibold">Service (<?= (float)$settings['service_percent']; ?>%)</span>
                        <span id="service">Rp 0</span>
                    </div>
                    <div class="mt-2 flex justify-between text-xl font-bold">
                        <span>Total</span>
                        <span id="total">Rp 0</span>
                    </div>

                    <button class="w-full btn-secondary text-white py-2 mt-4" onclick="checkout()">Proses Pembayaran</button>
                    <button class="w-full btn-danger text-white py-2 mt-2" onclick="clearCart()">Batalkan</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar     = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const openBtn     = document.getElementById('sidebar-open-btn');
            const closeBtn    = document.getElementById('sidebar-close-btn');

            function showSidebar() {
                sidebar.classList.remove('-ml-48');
                mainContent.classList.add('ml-48');
                openBtn && openBtn.classList.add('hidden');
                localStorage.setItem('sidebarHidden', 'false');
            }
            function hideSidebar() {
                sidebar.classList.add('-ml-48');
                mainContent.classList.remove('ml-48');
                openBtn && openBtn.classList.remove('hidden');
                localStorage.setItem('sidebarHidden', 'true');
            }

            if (localStorage.getItem('sidebarHidden') === 'true') { hideSidebar(); } else { showSidebar(); }
            openBtn && openBtn.addEventListener('click', showSidebar);
            closeBtn && closeBtn.addEventListener('click', hideSidebar);

            renderCart();
            renderIncomingOrders();
            document.addEventListener('click', unlockNotificationAudio, { once: true });
            document.addEventListener('keydown', unlockNotificationAudio, { once: true });
            document.addEventListener('touchstart', unlockNotificationAudio, { once: true, passive: true });
            document.addEventListener('pointerdown', unlockNotificationAudio, { once: true });
            document.addEventListener('visibilitychange', function(){
                if (document.visibilityState === 'visible') {
                    pollIncomingOrders();
                }
            });
            window.addEventListener('focus', pollIncomingOrders);
            pollIncomingOrders();
            scheduleIncomingOrdersPolling(3000);
        });

        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        let incomingOrders = Array.isArray(window.appSettings.incomingOrders) ? window.appSettings.incomingOrders : [];
        let currentTotals = { subtotal:0, tax:0, service:0, total:0 };
        let selectedPaymentMethod = 'cash';
        let latestIncomingOrderId = incomingOrders.reduce((maxId, order) => Math.max(maxId, Number(order.id || 0)), 0);
        let incomingOrdersPollInFlight = false;
        let incomingOrdersPollTimer = null;
        let audioContext = null;
        let notificationAudio = null;
        let notificationAudioUnlocked = false;
        let notificationBuffer = null;
        let notificationBufferPromise = null;
        const taxRate     = parseFloat(<?= json_encode((float)$settings['tax_percent']) ?>) / 100;
        const serviceRate = parseFloat(<?= json_encode((float)$settings['service_percent']) ?>) / 100;

        function formatRupiah(number){ return 'Rp ' + parseFloat(number).toLocaleString('id-ID'); }
        function escapeHtml(value){
            return String(value ?? '').replace(/[&<>"']/g, function(match){
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[match];
            });
        }
        function formatIncomingTime(value){
            if (!value) return '-';
            const date = new Date(String(value).replace(' ', 'T'));
            if (Number.isNaN(date.getTime())) return value;
            return date.toLocaleString('id-ID', {
                day: '2-digit',
                month: 'short',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        function paymentMethodLabel(code){
            const channels = Array.isArray(window.appSettings.paymentChannels) ? window.appSettings.paymentChannels : [];
            const channel = channels.find((item) => item.code === code);
            return channel ? channel.label : (code === 'cash' ? 'Tunai' : String(code || '').toUpperCase());
        }
        function orderStatusLabel(code){
            switch (code) {
                case 'confirmed': return 'Lunas';
                case 'cancelled': return 'Dibatalkan';
                default: return 'Belum Lunas';
            }
        }
        function orderTypeLabel(code){
            switch (code) {
                case 'takeaway': return 'Ambil Sendiri';
                case 'delivery_app': return 'Aplikasi Online';
                default: return 'Makan di Tempat';
            }
        }
        function mergeIncomingOrders(newOrders){
            const orderMap = new Map(incomingOrders.map((order) => [Number(order.id), order]));
            newOrders.forEach((order) => {
                orderMap.set(Number(order.id), order);
                latestIncomingOrderId = Math.max(latestIncomingOrderId, Number(order.id || 0));
            });
            incomingOrders = Array.from(orderMap.values()).sort((a, b) => {
                const aUnseen = a.cashier_seen_at ? 0 : 1;
                const bUnseen = b.cashier_seen_at ? 0 : 1;
                if (aUnseen !== bUnseen) return bUnseen - aUnseen;
                return Number(b.id || 0) - Number(a.id || 0);
            });
        }
        function ensureAudioContext(){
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
        function ensureNotificationAudio(){
            if (!notificationAudio) {
                notificationAudio = new Audio(window.appSettings.incomingNotificationAudio);
                notificationAudio.preload = 'auto';
                notificationAudio.playsInline = true;
                notificationAudio.setAttribute('playsinline', 'true');
            }
            return notificationAudio;
        }
        function decodeNotificationAudioBuffer(ctx, arrayBuffer){
            return new Promise((resolve, reject) => {
                const decodeResult = ctx.decodeAudioData(
                    arrayBuffer.slice(0),
                    (buffer) => resolve(buffer),
                    (error) => reject(error)
                );

                if (decodeResult && typeof decodeResult.then === 'function') {
                    decodeResult.then(resolve).catch(reject);
                }
            });
        }
        async function ensureNotificationBuffer(){
            const ctx = ensureAudioContext();
            if (!ctx) return null;
            if (notificationBuffer) return notificationBuffer;
            if (!notificationBufferPromise) {
                notificationBufferPromise = fetch(window.appSettings.incomingNotificationAudio, { cache: 'force-cache' })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error('Audio file request failed.');
                        }
                        return response.arrayBuffer();
                    })
                    .then((arrayBuffer) => decodeNotificationAudioBuffer(ctx, arrayBuffer))
                    .then((buffer) => {
                        notificationBuffer = buffer;
                        return buffer;
                    })
                    .catch((error) => {
                        notificationBufferPromise = null;
                        console.warn('Notification audio buffer unavailable.', error);
                        return null;
                    });
            }
            return notificationBufferPromise;
        }
        async function unlockNotificationAudio(){
            const audio = ensureNotificationAudio();
            ensureAudioContext();

            if (!audio || notificationAudioUnlocked) {
                return;
            }

            const previousMuted = audio.muted;
            const previousVolume = audio.volume;

            try {
                audio.muted = true;
                audio.volume = 0;
                const playPromise = audio.play();
                if (playPromise && typeof playPromise.then === 'function') {
                    await playPromise.catch(() => {});
                }
                audio.pause();
                audio.currentTime = 0;
                notificationAudioUnlocked = true;
                await ensureNotificationBuffer();
            } catch (error) {
                console.warn('Notification audio unlock skipped.', error);
            } finally {
                audio.muted = previousMuted;
                audio.volume = previousVolume;
            }
        }
        async function playIncomingSound(){
            await unlockNotificationAudio();
            playIncomingBeep();
            const ctx = ensureAudioContext();
            const buffer = await ensureNotificationBuffer();
            if (ctx && buffer) {
                try {
                    const source = ctx.createBufferSource();
                    const gain = ctx.createGain();
                    gain.gain.value = 1;
                    source.buffer = buffer;
                    source.connect(gain);
                    gain.connect(ctx.destination);
                    source.start(ctx.currentTime + 0.05);
                    return;
                } catch (error) {
                    console.warn('Buffered notification sound failed, using element fallback.', error);
                }
            }
            const audio = ensureNotificationAudio();
            if (audio) {
                try {
                    audio.pause();
                    audio.currentTime = 0;
                    audio.load();
                    const playPromise = audio.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(() => {});
                    }
                    return;
                } catch (error) {
                    console.warn('Audio notification failed, using beep fallback.', error);
                }
            }
        }
        function playIncomingBeep(){
            const ctx = ensureAudioContext();
            if (!ctx) return;
            [0, 0.18].forEach((offset, index) => {
                const oscillator = ctx.createOscillator();
                const gain = ctx.createGain();
                oscillator.type = 'sine';
                oscillator.frequency.value = index === 0 ? 880 : 1046;
                gain.gain.setValueAtTime(0.0001, ctx.currentTime + offset);
                gain.gain.exponentialRampToValueAtTime(0.16, ctx.currentTime + offset + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + offset + 0.25);
                oscillator.connect(gain);
                gain.connect(ctx.destination);
                oscillator.start(ctx.currentTime + offset);
                oscillator.stop(ctx.currentTime + offset + 0.27);
            });
        }
        function renderIncomingOrders(){
            const container = document.getElementById('incoming-orders-list');
            const unseenCountEl = document.getElementById('incoming-unseen-count');
            const totalCountEl = document.getElementById('incoming-total-count');
            const unseenCount = incomingOrders.filter((order) => !order.cashier_seen_at && order.status !== 'cancelled').length;
            if (typeof window.setWebsiteOrdersBadgeCount === 'function') {
                window.setWebsiteOrdersBadgeCount(unseenCount);
            }
            if (unseenCountEl) {
                unseenCountEl.textContent = String(unseenCount);
            }
            if (totalCountEl) {
                totalCountEl.textContent = String(incomingOrders.length);
            }

            if (!container) return;
            if (incomingOrders.length === 0) {
                container.innerHTML = '<div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500 xl:col-span-2">Belum ada pesanan baru dari website customer.</div>';
                return;
            }

            container.innerHTML = incomingOrders.map((order) => {
                const isUnseen = !order.cashier_seen_at;
                const canFinishCash = order.payment_method === 'cash' && order.status === 'pending';
                const statusClasses = order.status === 'confirmed'
                    ? 'bg-emerald-100 text-emerald-700'
                    : (order.status === 'cancelled' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700');

                return `
                    <article class="rounded-3xl border ${isUnseen ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-white'} p-4 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-500">${escapeHtml(order.order_number || ('#' + order.id))}</div>
                                <h3 class="mt-2 text-lg font-bold text-slate-900">${escapeHtml(order.customer_name || 'Customer')}</h3>
                                <div class="mt-1 text-sm text-slate-500">${escapeHtml(order.customer_phone || 'Tanpa nomor HP')}</div>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ${statusClasses}">${escapeHtml(order.status_label || orderStatusLabel(order.status))}</span>
                                <div class="mt-2 text-sm font-semibold text-slate-900">${formatRupiah(order.final_amount || 0)}</div>
                            </div>
                        </div>
                        <div class="mt-4 grid gap-2 text-sm text-slate-600 md:grid-cols-2">
                            <div>Metode: <span class="font-semibold text-slate-900">${escapeHtml(paymentMethodLabel(order.payment_method))}</span></div>
                            <div>Tipe: <span class="font-semibold text-slate-900">${escapeHtml(orderTypeLabel(order.order_type))}</span></div>
                            <div>Meja/Catatan Ambil: <span class="font-semibold text-slate-900">${escapeHtml(order.table_number || '-')}</span></div>
                            <div>Masuk: <span class="font-semibold text-slate-900">${escapeHtml(formatIncomingTime(order.created_at))}</span></div>
                        </div>
                        ${order.customer_note ? `<div class="mt-3 rounded-2xl bg-slate-50 px-3 py-2 text-sm text-slate-600"><span class="font-semibold text-slate-900">Catatan:</span> ${escapeHtml(order.customer_note)}</div>` : ''}
                        <div class="mt-4 flex flex-wrap gap-2">
                            ${isUnseen ? `<button type="button" class="rounded-xl bg-slate-900 px-3 py-2 text-sm font-semibold text-white" onclick="markIncomingOrderSeen(${Number(order.id)})">Tandai Dilihat</button>` : ''}
                            ${canFinishCash ? `<button type="button" class="rounded-xl px-3 py-2 text-sm font-semibold text-white" style="background: var(--secondary-color, #10B981);" onclick="completeIncomingCashOrder(${Number(order.id)}, ${Number(order.final_amount || 0)})">Bayar Tunai</button>` : ''}
                            <a href="../order_detail.php?id=${Number(order.id)}" class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700">Lihat Detail</a>
                        </div>
                    </article>
                `;
            }).join('');
        }
        async function markIncomingOrderSeen(orderId){
            try {
                const response = await fetch('../ajax_mark_order_seen.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId })
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Pesanan tidak dapat ditandai.');
                }
                incomingOrders = incomingOrders.map((order) => order.id === orderId ? { ...order, cashier_seen_at: new Date().toISOString().slice(0, 19).replace('T', ' ') } : order);
                renderIncomingOrders();
            } catch (error) {
                alert(error.message || 'Pesanan tidak dapat ditandai.');
            }
        }
        async function completeIncomingCashOrder(orderId, total){
            const paidInput = prompt(`Masukkan jumlah bayar tunai untuk pesanan #${orderId}:`, String(Math.round(total)));
            if (paidInput === null) return;
            const amountPaid = Number(String(paidInput).replace(/[^\d]/g, ''));
            if (!Number.isFinite(amountPaid) || amountPaid < total) {
                alert('Jumlah bayar tidak valid atau kurang dari total tagihan.');
                return;
            }

            try {
                const response = await fetch('../ajax_update_order_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId, status: 'confirmed', amount_paid: amountPaid })
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Pembayaran tunai gagal diselesaikan.');
                }
                incomingOrders = incomingOrders.map((order) => order.id === orderId
                    ? { ...order, status: 'confirmed', status_label: 'Lunas', amount_paid: amountPaid, cashier_seen_at: new Date().toISOString().slice(0, 19).replace('T', ' ') }
                    : order
                );
                renderIncomingOrders();
                alert('Pesanan customer berhasil dilunasi di kasir.');
            } catch (error) {
                alert(error.message || 'Pembayaran tunai gagal diselesaikan.');
            }
        }
        async function pollIncomingOrders(){
            if (incomingOrdersPollInFlight) {
                return;
            }
            incomingOrdersPollInFlight = true;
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
                    mergeIncomingOrders(result.orders);
                    renderIncomingOrders();
                    playIncomingSound();
                }
            } catch (error) {
                console.error('Incoming order polling error:', error);
            } finally {
                incomingOrdersPollInFlight = false;
            }
        }

        function scheduleIncomingOrdersPolling(baseDelay = 3000){
            window.clearTimeout(incomingOrdersPollTimer);
            const jitter = Math.floor(Math.random() * 250);
            incomingOrdersPollTimer = window.setTimeout(async () => {
                await pollIncomingOrders();
                scheduleIncomingOrdersPolling(baseDelay);
            }, baseDelay + jitter);
        }

        function addToCart(item){
            // SERAGAMKAN deteksi unlimited di sisi JS juga
            const isUnlimited = (item.initial_stock === -1) || (item.current_stock === -1) || (item.is_available === -1);

            if (!isUnlimited && item.current_stock !== null && item.current_stock <= 0) {
                alert("Stok " + item.name + " habis."); return;
            }
            const existing = cart.find(c => c.id === item.id);
            if (existing) {
                if (!isUnlimited && item.current_stock !== null && existing.quantity >= item.current_stock) {
                    alert("Stok " + item.name + " tidak cukup."); return;
                }
                existing.quantity++;
            } else {
                cart.push({ ...item, quantity:1 });
            }
            saveCart(); renderCart();
        }

        function removeFromCart(id){
            const idx = cart.findIndex(c => c.id === id);
            if (idx > -1) {
                cart[idx].quantity--;
                if (cart[idx].quantity === 0) cart.splice(idx,1);
            }
            saveCart(); renderCart();
        }

        function saveCart(){ localStorage.setItem('cart', JSON.stringify(cart)); }

        function renderCart(){
            const container = document.getElementById('cart-items');
            container.innerHTML = '';
            let subtotal = 0;

            cart.forEach(item => {
                const itemTotal = item.price * item.quantity;
                subtotal += itemTotal;
                const el = document.createElement('div');
                el.className = 'grid grid-cols-[3fr_1fr_1fr] items-center py-2 gap-4';
                el.innerHTML = `
                    <div class="flex flex-col justify-center">
                        <p class="font-semibold">${item.name}</p>
                        <p class="text-sm text-gray-600">${formatRupiah(item.price)}</p>
                    </div>
                    <div class="flex items-center justify-center space-x-2">
                        <button class="w-8 h-8 flex items-center justify-center bg-gray-200 rounded hover:bg-gray-300 transition cursor-pointer" onclick="removeFromCart(${item.id})">-</button>
                        <span class="w-6 h-8 flex items-center justify-center select-none">${item.quantity}</span>
                        <button class="w-8 h-8 flex items-center justify-center bg-gray-200 rounded hover:bg-gray-300 transition cursor-pointer" onclick='addToCart(${JSON.stringify(item)})'>+</button>
                    </div>
                    <span class="font-semibold text-right">${formatRupiah(itemTotal)}</span>`;
                container.appendChild(el);
            });

            const tax = subtotal * taxRate;
            const service = subtotal * serviceRate;
            const total = subtotal + tax + service;
            currentTotals = { subtotal, tax, service, total };

            document.getElementById('subtotal').textContent = formatRupiah(subtotal);
            document.getElementById('tax').textContent = formatRupiah(tax);
            document.getElementById('service').textContent = formatRupiah(service);
            document.getElementById('total').textContent = formatRupiah(total);
        }

        function clearCart(){ cart = []; saveCart(); renderCart(); }

        async function checkout(){
            if (cart.length === 0) { alert("Tidak ada pesanan untuk dibayar."); return; }
            if (!<?= $openShift ? 'true' : 'false' ?>) { alert("Shift kasir belum dibuka."); return; }
            showPaymentMethodModal();
        }

        function showPaymentMethodModal(){
            const modalOverlay = document.createElement('div');
            modalOverlay.id = 'payment-modal-overlay';
            modalOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';

            const modal = document.createElement('div');
            modal.id = 'payment-modal';
            modal.className = 'bg-white rounded-lg p-6 w-96 max-w-full';

            const title = document.createElement('h2');
            title.className = 'text-xl font-bold mb-4';
            title.textContent = 'Pilih Metode Pembayaran';

            const btnContainer = document.createElement('div');
            btnContainer.className = 'flex flex-col gap-4';

            const channels = Array.isArray(window.appSettings.paymentChannels) ? window.appSettings.paymentChannels : [];
            channels.forEach((channel) => {
                const btn = document.createElement('button');
                btn.className = 'flex items-center justify-center gap-2 px-4 py-3 rounded-lg text-white text-lg hover:brightness-95';
                btn.style.background = channel.code === 'cash' ? 'var(--secondary-color, #10B981)' : 'var(--primary-color, #2563EB)';
                btn.innerHTML = `<i class="fas ${channel.code === 'cash' ? 'fa-money-bill-wave' : (channel.code === 'qris' ? 'fa-qrcode' : 'fa-credit-card')}"></i> ${channel.label}`;
                btn.addEventListener('click', () => {
                    selectedPaymentMethod = channel.code;
                    closePaymentModal();
                    if (channel.code === 'cash') {
                        showCashPayment(channel.label);
                    } else if (channel.code === 'qris') {
                        showQRISPayment();
                    } else {
                        showCardPayment(channel.label);
                    }
                });
                btnContainer.appendChild(btn);
            });

            modal.appendChild(title);
            modal.appendChild(btnContainer);
            modalOverlay.appendChild(modal);
            document.body.appendChild(modalOverlay);
        }
        function closePaymentModal(){
            const el = document.getElementById('payment-modal-overlay');
            if (el) el.remove();
        }

        function showCashPayment(channelLabel){
            const modalOverlay = document.createElement('div');
            modalOverlay.id = 'cash-payment-modal-overlay';
            modalOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';

            const modal = document.createElement('div');
            modal.id = 'cash-payment-modal';
            modal.className = 'bg-white rounded-lg p-6 w-96 max-w-full';

            const title = document.createElement('h2');
            title.className = 'text-xl font-bold mb-4';
            title.textContent = 'Pembayaran ' + channelLabel;

            const amountDue = document.createElement('p');
            amountDue.className = 'mb-4 text-lg';
            amountDue.textContent = 'Total: ' + formatRupiah(currentTotals.total);

            const amountPaidLabel = document.createElement('label');
            amountPaidLabel.className = 'block mb-1 font-semibold';
            amountPaidLabel.textContent = 'Jumlah Bayar';

            const amountPaidInput = document.createElement('input');
            amountPaidInput.type = 'number';
            amountPaidInput.id = 'cash-amount-paid';
            amountPaidInput.className = 'w-full px-3 py-2 border rounded-md mb-2';
            amountPaidInput.placeholder = '0';

            const shortcutContainer = document.createElement('div');
            shortcutContainer.className = 'flex gap-2 mb-4';

            [10000, 20000, 50000, 100000].forEach(amount => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'px-3 py-1 rounded-md bg-gray-200 hover:bg-gray-300';
                btn.textContent = formatRupiah(amount);
                btn.addEventListener('click', () => {
                    let currentVal = parseInt(amountPaidInput.value) || 0;
                    amountPaidInput.value = currentVal + amount;
                    updateChange();
                });
                shortcutContainer.appendChild(btn);
            });

            const changeContainer = document.createElement('div');
            changeContainer.className = 'flex justify-between font-bold text-xl mb-4';

            const changeLabel = document.createElement('span');
            changeLabel.textContent = 'Kembalian';

            const changeValue = document.createElement('span');
            changeValue.id = 'cash-change';
            changeValue.textContent = formatRupiah(0);

            changeContainer.appendChild(changeLabel);
            changeContainer.appendChild(changeValue);

            const completeBtn = document.createElement('button');
            completeBtn.className = 'w-full btn-secondary text-white py-2';
            completeBtn.textContent = 'Selesaikan (Tunai)';
            completeBtn.addEventListener('click', () => {
                const amountPaid = parseFloat(amountPaidInput.value);
                if (isNaN(amountPaid) || amountPaid < currentTotals.total) {
                    alert('Jumlah bayar tidak cukup atau tidak valid.'); return;
                }
                closeCashPaymentModal();
                processCheckout(amountPaid, 'confirmed');
            });

            const cancelBtn = document.createElement('button');
            cancelBtn.className = 'w-full btn-danger text-white py-2 mt-2';
            cancelBtn.textContent = 'Batal';
            cancelBtn.addEventListener('click', () => { closeCashPaymentModal(); });

            modal.appendChild(title);
            modal.appendChild(amountDue);
            modal.appendChild(amountPaidLabel);
            modal.appendChild(amountPaidInput);
            modal.appendChild(shortcutContainer);
            modal.appendChild(changeContainer);
            modal.appendChild(completeBtn);
            modal.appendChild(cancelBtn);

            modalOverlay.appendChild(modal);
            document.body.appendChild(modalOverlay);

            amountPaidInput.addEventListener('input', updateChange);
            function updateChange(){
                const amountPaid = parseFloat(amountPaidInput.value) || 0;
                const change = amountPaid - currentTotals.total;
                changeValue.textContent = formatRupiah(change >= 0 ? change : 0);
            }
            updateChange();
        }
        function closeCashPaymentModal(){
            const el = document.getElementById('cash-payment-modal-overlay');
            if (el) el.remove();
        }

        function showQRISPayment(){
            processCheckout(0, 'pending');
        }
        function closeQRISPaymentModal(){
            const el = document.getElementById('qris-payment-modal-overlay');
            if (el) el.remove();
        }

        function showCardPayment(channelLabel){
            const modalOverlay = document.createElement('div');
            modalOverlay.id = 'card-payment-modal-overlay';
            modalOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';

            const modal = document.createElement('div');
            modal.className = 'bg-white rounded-lg p-6 w-96 max-w-full';

            modal.innerHTML = `
                <h2 class="text-xl font-bold mb-3">Pembayaran ${channelLabel}</h2>
                <p class="text-sm text-gray-600 mb-4">Gunakan opsi ini untuk pembayaran kartu debit, kartu kredit, atau transfer bank. Total akan ditandai lunas.</p>
                <div class="flex justify-between items-center font-semibold mb-4">
                    <span>Total Tagihan</span>
                    <span>${formatRupiah(currentTotals.total)}</span>
                </div>
            `;

            const confirmBtn = document.createElement('button');
            confirmBtn.className = 'w-full btn-primary text-white py-2';
            confirmBtn.textContent = 'Konfirmasi Pembayaran';
            confirmBtn.addEventListener('click', () => {
                closeCardPaymentModal();
                processCheckout(currentTotals.total, 'confirmed');
            });

            const cancelBtn = document.createElement('button');
            cancelBtn.className = 'w-full btn-danger text-white py-2 mt-2';
            cancelBtn.textContent = 'Batal';
            cancelBtn.addEventListener('click', closeCardPaymentModal);

            modal.appendChild(confirmBtn);
            modal.appendChild(cancelBtn);
            modalOverlay.appendChild(modal);
            document.body.appendChild(modalOverlay);
        }

        function closeCardPaymentModal(){
            const el = document.getElementById('card-payment-modal-overlay');
            if (el) el.remove();
        }

        function processCheckout(amountPaid, status='pending'){
            const payload = {
                cart: cart,
                totals: currentTotals,
                amountPaid: amountPaid,
                change: amountPaid - currentTotals.total,
                status: status,
                paymentMethod: selectedPaymentMethod,
                customerName: document.getElementById('customer_name').value,
                orderType: document.getElementById('order_type').value,
                paymentStatusInitial: status,
                tableNumber: document.getElementById('table_number').value
            };

            fetch('../ajax_checkout.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(async (response) => {
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Terjadi kesalahan saat menyimpan pesanan.');
                }
                return result;
            })
            .then(result => {
                if (result.success) {
                    currentTotals = result.totals || currentTotals;
                    if (selectedPaymentMethod === 'qris' && result.qris_payment) {
                        showQrisSandboxModal(result.order_id, result.qris_payment);
                        return;
                    }
                    showReceiptModal(result.order_id, result.amount_paid ?? amountPaid, result.change ?? payload.change);
                }
                else { alert('Gagal menyimpan pesanan: ' + (result.error || 'Unknown error')); }
            })
            .catch(err => {
                console.error('Checkout error:', err);
                alert(err?.message || 'Terjadi kesalahan saat menyimpan pesanan.');
            });
        }

        function showQrisSandboxModal(orderId, qrisPayment){
            const modalOverlay = document.createElement('div');
            modalOverlay.id = 'qris-payment-modal-overlay';
            modalOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';

            const modal = document.createElement('div');
            modal.id = 'qris-payment-modal';
            modal.className = 'bg-white rounded-lg p-6 w-[28rem] max-w-full text-center';

            modal.innerHTML = `
                <h2 class="text-xl font-bold mb-2">QRIS Otomatis</h2>
                <p class="text-sm text-slate-500 mb-4">Mode sandbox internal. Nanti tinggal diganti ke provider resmi.</p>
                <img src="${qrisPayment.qr_image_url}" alt="QRIS" class="mx-auto mb-4 h-64 w-64 rounded-2xl border border-slate-200 p-3">
                <div class="space-y-2 text-sm text-left rounded-2xl bg-slate-50 p-4 mb-4">
                    <div class="flex justify-between"><span>Referensi</span><span class="font-semibold">${qrisPayment.reference_code}</span></div>
                    <div class="flex justify-between"><span>Total</span><span class="font-semibold">${formatRupiah(qrisPayment.amount)}</span></div>
                    <div class="flex justify-between"><span>Kedaluwarsa</span><span class="font-semibold">${qrisPayment.expires_at}</span></div>
                </div>
            `;

            const status = document.createElement('p');
            status.className = 'mb-4 text-sm font-semibold text-amber-600';
            status.textContent = 'Menunggu pembayaran QRIS...';

            const simulateBtn = document.createElement('button');
            simulateBtn.className = 'px-4 py-2 btn-secondary text-white';
            simulateBtn.textContent = 'Simulasikan Pembayaran';
            simulateBtn.addEventListener('click', async () => {
                const response = await fetch('../ajax_qris_payment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'simulate_paid', order_id: orderId })
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    alert(result.error || 'Pembayaran QRIS gagal diproses.');
                    return;
                }
                status.textContent = 'Pembayaran berhasil diterima.';
                status.className = 'mb-4 text-sm font-semibold text-emerald-600';
                setTimeout(() => {
                    closeQRISPaymentModal();
                    showReceiptModal(orderId, result.amount_paid || currentTotals.total, result.change || 0);
                }, 700);
            });

            const cancelBtn = document.createElement('button');
            cancelBtn.className = 'ml-3 px-4 py-2 btn-danger text-white';
            cancelBtn.textContent = 'Tutup';
            cancelBtn.addEventListener('click', closeQRISPaymentModal);

            const btnContainer = document.createElement('div');
            btnContainer.className = 'flex justify-center';
            btnContainer.appendChild(simulateBtn);
            btnContainer.appendChild(cancelBtn);

            modal.appendChild(status);
            modal.appendChild(btnContainer);
            modalOverlay.appendChild(modal);
            document.body.appendChild(modalOverlay);
        }

        function showReceiptModal(orderId, amountPaid, change){
            const modalOverlay = document.createElement('div');
            modalOverlay.id = 'receipt-modal-overlay';
            modalOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';

            const modal = document.createElement('div');
            modal.id = 'receipt-modal';
            modal.className = 'bg-white rounded-lg p-6 w-96 max-w-full';

            const phoneLabel = document.createElement('label');
            phoneLabel.className = 'block mb-2 font-semibold';
            phoneLabel.textContent = 'No. HP Pelanggan (untuk WA)';

            const phoneInput = document.createElement('input');
            phoneInput.type = 'tel';
            phoneInput.id = 'customer-phone';
            phoneInput.className = 'w-full px-3 py-2 border rounded-md mb-4';
            phoneInput.placeholder = '08123456789';

            const receiptContent = document.createElement('div');
            receiptContent.id = 'receipt-content';
            receiptContent.className = 'text-sm';

            // Helper functions for text alignment
            function padRight(str, length) {
                return str + ' '.repeat(Math.max(0, length - str.length));
            }

            function padLeft(str, length) {
                return ' '.repeat(Math.max(0, length - str.length)) + str;
            }

            let receiptText = '';
            const printerWidth = 32; // Common thermal printer width

            const storeName = <?= json_encode($settings['store_name'] ?? 'Hiforative') ?>;
            const storeAddress = <?= json_encode($settings['store_address'] ?? 'JL. Soekarno Hatta No. 39') ?>;
            const storePhone = <?= json_encode($settings['store_phone'] ?? 'Telp: 0813-6480-4287') ?>;

            // Header
            receiptText += padLeft(storeName, Math.floor(printerWidth / 2 + storeName.length / 2)) + '\n';
            receiptText += padLeft(storeAddress, Math.floor(printerWidth / 2 + storeAddress.length / 2)) + '\n';
            receiptText += padLeft(storePhone, Math.floor(printerWidth / 2 + storePhone.length / 2)) + '\n';
            receiptText += '-'.repeat(printerWidth) + '\n';

            receiptText += `Order ID: ${orderId}\n`;
            receiptText += `Tanggal: ${new Date().toLocaleString('id-ID')}\n`;
            receiptText += `Kasir: <?= htmlspecialchars($_SESSION['user_name'] ?? '-') ?>
`;
            receiptText += '-'.repeat(printerWidth) + '\n';

            // Items
            cart.forEach(item => {
                const itemName = item.name;
                const itemQty = `x${item.quantity}`;
                const itemPrice = formatRupiah(item.price * item.quantity);

                // Calculate remaining space for item name
                const priceAndQtyLength = itemQty.length + 1 + itemPrice.length; // +1 for space between qty and price
                const nameLength = printerWidth - priceAndQtyLength;

                receiptText += padRight(itemName, nameLength) + ' ' + padLeft(itemQty, 2) + ' ' + padLeft(itemPrice, itemPrice.length) + '\n';
            });

            receiptText += '-'.repeat(printerWidth) + '\n';

            // Totals
            receiptText += padRight('Subtotal:', printerWidth - formatRupiah(currentTotals.subtotal).length) + formatRupiah(currentTotals.subtotal) + '\n';
            receiptText += padRight(`Pajak (${(parseFloat(<?= json_encode((float)$settings['tax_percent']) ?>))}%):`, printerWidth - formatRupiah(currentTotals.tax).length) + formatRupiah(currentTotals.tax) + '\n';
            receiptText += padRight(`Service (${(parseFloat(<?= json_encode((float)$settings['service_percent']) ?>))}%):`, printerWidth - formatRupiah(currentTotals.service).length) + formatRupiah(currentTotals.service) + '\n';
            receiptText += '-'.repeat(printerWidth) + '\n';
            receiptText += padRight('TOTAL:', printerWidth - formatRupiah(currentTotals.total).length) + formatRupiah(currentTotals.total) + '\n';
            receiptText += padRight('Bayar:', printerWidth - formatRupiah(amountPaid).length) + formatRupiah(amountPaid) + '\n';
            receiptText += padRight('Kembalian:', printerWidth - formatRupiah(change).length) + formatRupiah(change) + '\n';

            receiptText += '-'.repeat(printerWidth) + '\n';
            receiptText += padLeft('TERIMA KASIH!', Math.floor(printerWidth / 2 + 'TERIMA KASIH!'.length / 2)) + '\n';
            receiptText += '-'.repeat(printerWidth) + '\n';

            receiptContent.innerHTML = receiptText.replace(/\n/g, '<br>');

            const btnContainer = document.createElement('div');
            btnContainer.className = 'flex gap-4 mt-4';

            const waBtn = document.createElement('button');
            waBtn.className = 'flex-1 btn-secondary text-white py-2';
            waBtn.textContent = 'Kirim WA';
            waBtn.addEventListener('click', () => {
                let phone = phoneInput.value.trim();
                if (!phone){ alert('Masukkan nomor HP pelanggan terlebih dahulu.'); return; }
                if (phone.startsWith('0')) phone = '+62' + phone.substring(1);
                else if (!phone.startsWith('+')) phone = '+62' + phone;
                window.open(`https://web.whatsapp.com/send?phone=${phone}&text=${encodeURIComponent(receiptText)}`, '_blank');
            });

            const printBtn = document.createElement('button');
            printBtn.className = 'flex-1 btn-primary text-white py-2';
            printBtn.textContent = 'Print';
            printBtn.addEventListener('click', () => {
                printReceipt(receiptText, { paperWidth: '80mm', margin: '0', font: 'monospace' });
            });

            const closeBtn = document.createElement('button');
            closeBtn.className = 'flex-1 btn-danger text-white py-2';
            closeBtn.textContent = 'Tutup';
            closeBtn.addEventListener('click', () => {
                closeReceiptModal();
                clearCart();
                window.location.reload();
            });

            btnContainer.appendChild(waBtn);
            btnContainer.appendChild(printBtn);
            btnContainer.appendChild(closeBtn);

            modal.appendChild(phoneLabel);
            modal.appendChild(phoneInput);
            modal.appendChild(receiptContent);
            modal.appendChild(btnContainer);
            modalOverlay.appendChild(modal);
            document.body.appendChild(modalOverlay);
        }
        function closeReceiptModal(){
            const el = document.getElementById('receipt-modal-overlay');
            if (el) el.remove();
        }

        function printReceipt(receiptText, { paperWidth = '80mm', margin = '0', font = 'monospace' } = {}) {
          const iframe = document.createElement('iframe');
          iframe.style.position = 'fixed';
          iframe.style.right = '0';
          iframe.style.bottom = '0';
          iframe.style.width = '0';
          iframe.style.height = '0';
          iframe.style.border = '0';
          iframe.style.visibility = 'hidden';
          document.body.appendChild(iframe);

          const esc = (s) => String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

          const html = `
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Print</title>
  <style>
    @page { size: ${paperWidth} auto; margin: ${margin}; }
    @media print { html, body { width: ${paperWidth}; } }
    html, body { margin: ${margin}; }
    body { font-family: ${font}; font-size: 12px; line-height: 1.35; text-align: left; }
    pre  { white-space: pre-wrap; word-wrap: break-word; margin: 0; }
  </style>
</head>
<body><pre>${esc(receiptText)}</pre></body>
</html>`.trim();

          const cleanup = () => { try { document.body.removeChild(iframe); } catch {} };

          const triggerPrint = () => {
            try {
              const w = iframe.contentWindow || iframe;
              const done = () => { w.removeEventListener && w.removeEventListener('afterprint', done); cleanup(); };
              w.addEventListener && w.addEventListener('afterprint', done);
              w.focus && w.focus();
              w.print();
              setTimeout(done, 1500);
            } catch (e) {
              cleanup();
              alert('Gagal mencetak: ' + e.message);
            }
          };

          if ('srcdoc' in iframe) {
            iframe.srcdoc = html;
            iframe.addEventListener('load', triggerPrint, { once: true });
          } else {
            const idoc = iframe.contentDocument || (iframe.contentWindow && iframe.contentWindow.document);
            idoc.open(); idoc.write(html); idoc.close();
            setTimeout(triggerPrint, 50);
          }
        }
    </script>

    <script src="../js/fullscreen_toggle.js?v=<?= urlencode(app_asset_version()) ?>"></script>
</body>
</html>
