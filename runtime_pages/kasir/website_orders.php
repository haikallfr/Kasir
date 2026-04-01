<?php
include __DIR__ . '/../../bootstrap.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
enforceCashierFlow(basename(__FILE__), $ShiftRepo);

$settings = $Settings->all();
$incomingOrders = $OrderRepo->getIncomingCustomerOrders();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir • Pesanan Website</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../tema/style.php?v=<?= urlencode(app_asset_version()) ?>">
    <script>
        window.websiteOrdersSettings = {
            incomingOrders: <?= json_encode($incomingOrders, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
            notificationAudio: <?= json_encode('../uploads/notifications/pesanan-masuk.mp3?v=' . app_asset_version()) ?>
        };
    </script>
    <style>
        .incoming-scroll {
            max-height: min(68vh, 46rem);
            overflow-y: auto;
            padding-right: .25rem;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }
        .incoming-scroll::-webkit-scrollbar {
            width: 8px;
        }
        .incoming-scroll::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, .55);
            border-radius: 999px;
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="ui-layout flex">
        <?php include 'kasir_sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48 relative z-30">
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>

            <div class="mb-8 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Incoming Website Orders</p>
                    <h1 class="ui-heading mt-2 text-3xl font-black">Pesanan Website</h1>
                    <p class="ui-subheading mt-2 text-sm">Semua order dari website customer masuk ke halaman ini. Kasir bisa memantau, menandai sudah dilihat, dan menyelesaikan pembayaran tunai dari sini.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="button" id="enable-browser-notification-btn" class="ui-btn-secondary">Aktifkan Notifikasi Browser</button>
                    <button type="button" id="test-order-sound-btn" class="ui-btn-primary">Tes Suara</button>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3 mb-6">
                <div class="ui-surface p-4">
                    <p class="text-sm text-slate-500">Belum Dilihat</p>
                    <p id="incoming-unseen-count" class="mt-2 text-3xl font-black text-slate-900">0</p>
                </div>
                <div class="ui-surface p-4">
                    <p class="text-sm text-slate-500">Total Pesanan Tampil</p>
                    <p id="incoming-total-count" class="mt-2 text-3xl font-black text-slate-900">0</p>
                </div>
                <div class="ui-surface p-4">
                    <p class="text-sm text-slate-500">Status Browser</p>
                    <p id="browser-notification-status" class="mt-2 text-lg font-bold text-slate-900">Belum aktif</p>
                </div>
            </div>

            <div class="ui-surface p-5">
                <div class="incoming-scroll">
                    <div id="incoming-orders-list" class="grid gap-4 xl:grid-cols-2"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let incomingOrders = Array.isArray(window.websiteOrdersSettings.incomingOrders) ? window.websiteOrdersSettings.incomingOrders : [];
        let latestIncomingOrderId = incomingOrders.reduce((maxId, order) => Math.max(maxId, Number(order.id || 0)), 0);
        let incomingOrdersPollInFlight = false;
        let incomingOrdersPollTimer = null;
        let audioContext = null;
        let notificationAudio = null;
        let notificationAudioUnlocked = false;
        let notificationBuffer = null;
        let notificationBufferPromise = null;

        function escapeHtml(value){
            return String(value ?? '').replace(/[&<>"']/g, function(match){
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[match];
            });
        }

        function formatRupiah(number){
            return 'Rp ' + Number(number || 0).toLocaleString('id-ID');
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
            switch (code) {
                case 'qris': return 'QRIS';
                case 'cash': return 'Tunai';
                default: return String(code || '-').replace(/_/g, ' ');
            }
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
                notificationAudio = new Audio(window.websiteOrdersSettings.notificationAudio);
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
                notificationBufferPromise = fetch(window.websiteOrdersSettings.notificationAudio, { cache: 'force-cache' })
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

        function updateNotificationStatus(){
            const statusEl = document.getElementById('browser-notification-status');
            if (!('Notification' in window)) {
                statusEl.textContent = 'Browser tidak mendukung';
                return;
            }
            const statusMap = {
                granted: 'Aktif',
                denied: 'Diblokir',
                default: 'Belum diizinkan'
            };
            statusEl.textContent = statusMap[Notification.permission] || 'Belum aktif';
        }

        async function enableBrowserNotifications(){
            if (!('Notification' in window)) {
                alert('Browser ini tidak mendukung notifikasi.');
                return;
            }
            if (Notification.permission === 'granted') {
                updateNotificationStatus();
                alert('Notifikasi browser sudah aktif.');
                return;
            }
            const permission = await Notification.requestPermission();
            updateNotificationStatus();
            if (permission !== 'granted') {
                alert('Izin notifikasi belum diberikan.');
            }
        }

        function showBrowserNotification(order){
            if (!('Notification' in window) || Notification.permission !== 'granted') {
                return;
            }
            const body = `${order.customer_name || 'Customer'} • ${formatRupiah(order.final_amount)} • ${paymentMethodLabel(order.payment_method)}`;
            const notification = new Notification('Pesanan website baru masuk', {
                body
            });
            setTimeout(() => notification.close(), 8000);
        }

        function renderIncomingOrders(){
            const container = document.getElementById('incoming-orders-list');
            const unseenCount = incomingOrders.filter((order) => !order.cashier_seen_at && order.status !== 'cancelled').length;
            document.getElementById('incoming-unseen-count').textContent = String(unseenCount);
            document.getElementById('incoming-total-count').textContent = String(incomingOrders.length);
            if (typeof window.setWebsiteOrdersBadgeCount === 'function') {
                window.setWebsiteOrdersBadgeCount(unseenCount);
            }

            if (incomingOrders.length === 0) {
                container.innerHTML = '<div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500 xl:col-span-2">Belum ada pesanan website yang masuk.</div>';
                return;
            }

            container.innerHTML = incomingOrders.map((order) => {
                const isUnseen = !order.cashier_seen_at;
                const canFinishCash = order.payment_method === 'cash' && order.status === 'pending';
                const statusClasses = order.status === 'confirmed'
                    ? 'bg-emerald-100 text-emerald-700'
                    : (order.status === 'cancelled' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700');

                return `
                    <article class="rounded-3xl border ${isUnseen ? 'border-amber-300 bg-amber-50/70' : 'border-slate-200 bg-white'} p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-500">${escapeHtml(order.order_number || ('#' + order.id))}</div>
                                <h3 class="mt-2 text-xl font-black text-slate-900">${escapeHtml(order.customer_name || 'Customer')}</h3>
                                <div class="mt-1 text-sm text-slate-500">${escapeHtml(order.customer_phone || 'Tanpa nomor HP')}</div>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold ${statusClasses}">${escapeHtml(order.status_label || orderStatusLabel(order.status))}</span>
                                <div class="mt-2 text-lg font-black text-slate-900">${formatRupiah(order.final_amount || 0)}</div>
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
                    result.orders.forEach(showBrowserNotification);
                }
            } catch (error) {
                console.error('Incoming order polling error:', error);
            } finally {
                incomingOrdersPollInFlight = false;
            }
        }

        function scheduleIncomingOrdersPolling(baseDelay = 2000){
            window.clearTimeout(incomingOrdersPollTimer);
            const jitter = Math.floor(Math.random() * 250);
            incomingOrdersPollTimer = window.setTimeout(async () => {
                await pollIncomingOrders();
                scheduleIncomingOrdersPolling(baseDelay);
            }, baseDelay + jitter);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const openBtn = document.getElementById('sidebar-open-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');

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

            document.addEventListener('click', unlockNotificationAudio, { once: true });
            document.addEventListener('keydown', unlockNotificationAudio, { once: true });
            document.addEventListener('touchstart', unlockNotificationAudio, { once: true, passive: true });
            document.addEventListener('pointerdown', unlockNotificationAudio, { once: true });

            document.getElementById('enable-browser-notification-btn').addEventListener('click', enableBrowserNotifications);
            document.getElementById('test-order-sound-btn').addEventListener('click', playIncomingSound);
            document.addEventListener('visibilitychange', function(){
                if (document.visibilityState === 'visible') {
                    pollIncomingOrders();
                }
            });
            window.addEventListener('focus', pollIncomingOrders);

            updateNotificationStatus();
            renderIncomingOrders();
            pollIncomingOrders();
            scheduleIncomingOrdersPolling(2000);
        });
    </script>

    <script src="../js/fullscreen_toggle.js?v=<?= urlencode(app_asset_version()) ?>"></script>
</body>
</html>
