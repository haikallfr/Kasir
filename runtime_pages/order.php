<?php
include __DIR__ . '/../bootstrap.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$themeSettings = $Settings->getAllThemeSettings();
$menuItems = $MenuRepo->listItems(null, null, 1, true);
$categories = $MenuRepo->categories();
$settings = $Settings->all();
$enabledChannels = $PaymentChannelRepo->getEnabled();
$customerChannels = array_values(array_filter($enabledChannels, static fn(array $channel): bool => in_array($channel['code'], ['cash', 'qris'], true)));

function format_rupiah_customer($number): string
{
    return 'Rp ' . number_format((float)$number, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Menu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="tema/style.php?v=<?= urlencode(app_asset_version()) ?>">
    <style>
        .customer-shell {
            min-height: 100vh;
            overflow-x: hidden;
            background:
                radial-gradient(circle at top left, rgba(255, 211, 218, 0.45), transparent 24%),
                radial-gradient(circle at bottom right, rgba(191, 219, 254, 0.35), transparent 26%);
        }
        .menu-card {
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .menu-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 22px 40px rgba(15, 23, 42, 0.12);
            border-color: rgba(251, 146, 60, 0.32);
        }
        .floating-order-bar {
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.2);
            backdrop-filter: blur(18px);
        }
        .customer-order-summary,
        .customer-order-summary span,
        .customer-order-summary div {
            color: #0f172a !important;
        }
        .customer-order-summary .customer-order-summary__eyebrow {
            color: #334155 !important;
        }
        .customer-order-summary .customer-order-summary__count {
            background: rgba(15, 23, 42, 0.08);
            color: #0f172a !important;
            border: 1px solid rgba(15, 23, 42, 0.12);
        }
        .customer-order-summary .customer-order-summary__total {
            color: #020617 !important;
            text-shadow: none;
        }
        .checkout-modal-scroll {
            max-height: min(16rem, 34vh);
            overflow-y: auto;
        }
        .checkout-sheet {
            max-height: min(92vh, 920px);
            overflow: hidden;
        }
        .checkout-sheet-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            padding-right: .25rem;
        }
        .customer-checkout-modal,
        .customer-checkout-modal label,
        .customer-checkout-modal h2,
        .customer-checkout-modal h3,
        .customer-checkout-modal p,
        .customer-checkout-modal span,
        .customer-checkout-modal div {
            color: #0f172a;
        }
        .customer-checkout-modal .text-slate-500,
        .customer-checkout-modal .text-slate-400,
        .customer-checkout-modal .text-slate-600 {
            color: #64748b !important;
        }
        .customer-checkout-modal .text-slate-900 {
            color: #0f172a !important;
        }
        .customer-checkout-modal input,
        .customer-checkout-modal select,
        .customer-checkout-modal textarea {
            color: #0f172a !important;
        }
        .customer-checkout-modal input::placeholder,
        .customer-checkout-modal textarea::placeholder {
            color: #94a3b8 !important;
        }
        @media (max-width: 767px) {
            .checkout-modal-scroll {
                max-height: min(12rem, 24vh);
            }
        }
    </style>
</head>
<body class="customer-shell">
    <div class="mx-auto max-w-7xl px-4 pb-36 pt-4 md:px-6 md:pt-8">
        <section class="ui-surface relative overflow-hidden px-6 py-8 md:px-8">
            <div class="absolute right-0 top-0 h-32 w-32 rounded-full bg-orange-200/40 blur-3xl"></div>
            <div class="absolute bottom-0 left-12 h-24 w-24 rounded-full bg-sky-200/40 blur-3xl"></div>
            <div class="relative z-10 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Customer Ordering</p>
                    <h1 class="ui-heading mt-3 text-4xl font-black md:text-5xl">Pesan Menu Tanpa Antre Lama</h1>
                    <p class="ui-subheading mt-3 text-sm md:text-base">Pilih menu, cek kembali pesanan Anda, lalu lanjutkan pembayaran. Tunai diselesaikan di kasir, QRIS bisa langsung dibayar dari halaman ini.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl bg-white/80 px-4 py-4 shadow-sm">
                        <div class="text-xs uppercase tracking-[0.25em] text-slate-400">1</div>
                        <div class="mt-2 font-semibold text-slate-900">Pilih Menu</div>
                    </div>
                    <div class="rounded-2xl bg-white/80 px-4 py-4 shadow-sm">
                        <div class="text-xs uppercase tracking-[0.25em] text-slate-400">2</div>
                        <div class="mt-2 font-semibold text-slate-900">Konfirmasi Pesanan</div>
                    </div>
                    <div class="rounded-2xl bg-white/80 px-4 py-4 shadow-sm">
                        <div class="text-xs uppercase tracking-[0.25em] text-slate-400">3</div>
                        <div class="mt-2 font-semibold text-slate-900">Bayar Tunai / QRIS</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mt-8">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <button type="button" class="ui-chip ui-chip--active" data-filter="all">Semua</button>
                <?php foreach ($categories as $category): ?>
                    <button type="button" class="ui-chip" data-filter="<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['name']) ?></button>
                <?php endforeach; ?>
            </div>

            <div id="customer-menu-grid" class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4">
                <?php foreach ($menuItems as $item): ?>
                    <?php
                        $isUnlimited = (
                            (isset($item['initial_stock']) && (int)$item['initial_stock'] === -1) ||
                            (isset($item['current_stock']) && (int)$item['current_stock'] === -1) ||
                            (isset($item['is_available']) && (int)$item['is_available'] === -1)
                        );
                        $isSoldOut = !$isUnlimited && ($item['current_stock'] !== null && $item['current_stock'] <= 0);
                    ?>
                    <button
                        type="button"
                        class="customer-item menu-card ui-surface p-4 text-left <?= $isSoldOut ? 'cursor-not-allowed opacity-50' : '' ?>"
                        data-category-id="<?= (int)($item['category_id'] ?? 0) ?>"
                        <?= $isSoldOut ? 'disabled' : '' ?>
                        onclick='addCustomerItem(<?= json_encode([
                            'id' => (int)$item['id'],
                            'name' => $item['name'],
                            'price' => (float)$item['price'],
                            'current_stock' => $item['current_stock'],
                            'initial_stock' => $item['initial_stock'],
                            'is_available' => $item['is_available'],
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'>
                        <div class="relative">
                            <img src="<?= $item['image_path'] ? htmlspecialchars('../' . $item['image_path']) : 'https://via.placeholder.com/150' ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="mb-4 h-36 w-full rounded-2xl object-cover">
                            <?php if ($isSoldOut): ?>
                                <span class="absolute left-3 top-3 rounded-full bg-rose-500 px-3 py-1 text-xs font-bold text-white">Sold Out</span>
                            <?php endif; ?>
                        </div>
                        <div class="font-bold text-base md:text-lg"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="mt-1 text-sm text-slate-500"><?= format_rupiah_customer($item['price']) ?></div>
                        <div class="mt-3 flex items-center justify-between">
                            <div class="text-xs text-slate-400"><?= $isUnlimited ? 'Tak terbatas' : 'Stok: ' . (int)($item['current_stock'] ?? 0) ?></div>
                            <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-semibold text-white">Tambah</span>
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div id="floating-order-bar" class="pointer-events-none fixed inset-x-0 bottom-0 z-40 px-3 pb-3 pt-6 opacity-0 transition duration-200 md:px-4 md:pb-4">
        <div class="floating-order-bar customer-order-summary mx-auto flex max-w-4xl flex-col gap-3 rounded-[1.75rem] border border-slate-200 bg-white/96 px-4 py-4 text-slate-900 sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-5">
            <div class="min-w-0">
                <div class="customer-order-summary__eyebrow text-xs font-semibold uppercase tracking-[0.25em]">Pesanan Anda</div>
                <div class="mt-1 flex flex-wrap items-center gap-2 sm:gap-3">
                    <span id="floating-order-count" class="customer-order-summary__count rounded-full px-3 py-1 text-sm font-semibold">0 item</span>
                    <span id="floating-order-total" class="customer-order-summary__total truncate text-lg font-black">Rp 0</span>
                </div>
            </div>
            <button type="button" id="open-checkout-modal-btn" class="ui-btn-primary w-full shrink-0 px-6 sm:w-auto">Bayar Sekarang</button>
        </div>
    </div>

    <div id="checkout-modal" class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-950/50 p-0 md:items-center md:p-4">
        <div class="customer-checkout-modal checkout-sheet flex w-full max-w-5xl flex-col rounded-t-[2rem] bg-white p-4 shadow-2xl md:rounded-[2rem] md:p-6">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Konfirmasi Pesanan</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-900">Periksa Lagi Sebelum Bayar</h2>
                    <p class="mt-2 text-sm text-slate-500">Pastikan item, data customer, dan metode pembayaran sudah benar.</p>
                </div>
                <button type="button" id="close-checkout-modal-btn" class="rounded-full bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600">Tutup</button>
            </div>

            <div class="checkout-sheet-body mt-5 grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
                <div>
                    <div class="rounded-[1.5rem] bg-slate-50 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-slate-900">Ringkasan Item</h3>
                            <span id="modal-order-count" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-sm">0 item</span>
                        </div>
                        <div id="customer-cart-items" class="checkout-modal-scroll divide-y divide-slate-200"></div>
                    </div>
                </div>

                <div class="space-y-4 pb-2">
                    <div class="rounded-[1.5rem] border border-slate-200 p-4">
                        <div class="space-y-4">
                            <div>
                                <label class="mb-1 block text-sm font-semibold">Nama</label>
                                <input id="customer_name" type="text" class="ui-input" placeholder="Nama pelanggan">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-semibold">No. HP</label>
                                <input id="customer_phone" type="tel" class="ui-input" placeholder="08xxxxxxxxxx">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-semibold">Tipe Pesanan</label>
                                <select id="customer_order_type" class="ui-select">
                                    <option value="dine_in">Makan di Tempat</option>
                                    <option value="takeaway">Ambil Sendiri</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-semibold">Nomor Meja / Catatan Ambil</label>
                                <input id="customer_table" type="text" class="ui-input" placeholder="Contoh: Meja 4 / Ambil jam 19:00">
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-semibold">Catatan Pesanan</label>
                                <textarea id="customer_note" rows="3" class="ui-textarea" placeholder="Contoh: tidak pedas"></textarea>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-semibold">Metode Pembayaran</label>
                                <div class="grid gap-2">
                                    <?php foreach ($customerChannels as $index => $channel): ?>
                                        <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3">
                                            <input type="radio" name="customer_payment_method" value="<?= htmlspecialchars($channel['code']) ?>" <?= $index === 0 ? 'checked' : '' ?>>
                                            <span class="font-medium"><?= htmlspecialchars($channel['label']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[1.5rem] border border-slate-200 bg-slate-50 p-4">
                        <div class="flex justify-between"><span>Subtotal</span><span id="customer_subtotal">Rp 0</span></div>
                        <div class="mt-2 flex justify-between"><span>Pajak (<?= (float)($settings['tax_percent'] ?? 0) ?>%)</span><span id="customer_tax">Rp 0</span></div>
                        <div class="mt-2 flex justify-between"><span>Service (<?= (float)($settings['service_percent'] ?? 0) ?>%)</span><span id="customer_service">Rp 0</span></div>
                        <div class="mt-4 flex justify-between text-xl font-black"><span>Total</span><span id="customer_total">Rp 0</span></div>
                        <button type="button" id="submit-customer-order-btn" class="ui-btn-primary mt-4 w-full">Konfirmasi & Bayar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const customerCart = [];
        const taxRate = parseFloat(<?= json_encode((float)($settings['tax_percent'] ?? 0)) ?>) / 100;
        const serviceRate = parseFloat(<?= json_encode((float)($settings['service_percent'] ?? 0)) ?>) / 100;
        let isSubmittingCustomerOrder = false;

        function rupiah(value){
            return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
        }

        function getCustomerTotals(){
            const subtotal = customerCart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const tax = subtotal * taxRate;
            const service = subtotal * serviceRate;
            const total = subtotal + tax + service;
            return { subtotal, tax, service, total };
        }

        function getCustomerItemCount(){
            return customerCart.reduce((sum, item) => sum + item.quantity, 0);
        }

        function addCustomerItem(item){
            const existing = customerCart.find(entry => entry.id === item.id);
            if (existing) {
                existing.quantity += 1;
            } else {
                customerCart.push({ ...item, quantity: 1 });
            }
            renderCustomerCart();
        }

        function adjustCustomerQty(id, delta){
            const entry = customerCart.find(item => item.id === id);
            if (!entry) return;
            entry.quantity += delta;
            if (entry.quantity <= 0) {
                const idx = customerCart.findIndex(item => item.id === id);
                if (idx >= 0) customerCart.splice(idx, 1);
            }
            renderCustomerCart();
        }

        function renderCustomerCart(){
            const container = document.getElementById('customer-cart-items');
            const floatingBar = document.getElementById('floating-order-bar');
            const itemCount = getCustomerItemCount();
            const totals = getCustomerTotals();

            container.innerHTML = '';
            if (customerCart.length === 0) {
                container.innerHTML = '<div class="py-8 text-center text-sm text-slate-500">Belum ada menu di pesanan Anda.</div>';
            } else {
                customerCart.forEach(item => {
                    const row = document.createElement('div');
                    row.className = 'grid grid-cols-[1fr_auto] gap-3 py-3';
                    row.innerHTML = `
                        <div>
                            <div class="font-semibold text-slate-900">${item.name}</div>
                            <div class="mt-1 text-sm text-slate-500">${rupiah(item.price)} x ${item.quantity}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" class="h-9 w-9 rounded-xl bg-white text-lg font-bold text-slate-700 shadow-sm" onclick="adjustCustomerQty(${item.id}, -1)">-</button>
                            <span class="min-w-[1.5rem] text-center font-semibold">${item.quantity}</span>
                            <button type="button" class="h-9 w-9 rounded-xl bg-white text-lg font-bold text-slate-700 shadow-sm" onclick="adjustCustomerQty(${item.id}, 1)">+</button>
                        </div>
                    `;
                    container.appendChild(row);
                });
            }

            document.getElementById('customer_subtotal').textContent = rupiah(totals.subtotal);
            document.getElementById('customer_tax').textContent = rupiah(totals.tax);
            document.getElementById('customer_service').textContent = rupiah(totals.service);
            document.getElementById('customer_total').textContent = rupiah(totals.total);
            document.getElementById('modal-order-count').textContent = `${itemCount} item`;
            document.getElementById('floating-order-count').textContent = `${itemCount} item`;
            document.getElementById('floating-order-total').textContent = rupiah(totals.total);

            if (itemCount > 0) {
                floatingBar.classList.remove('pointer-events-none', 'opacity-0');
            } else {
                floatingBar.classList.add('pointer-events-none', 'opacity-0');
                closeCheckoutModal();
            }
        }

        function openCheckoutModal(){
            if (customerCart.length === 0) {
                alert('Pilih menu terlebih dahulu.');
                return;
            }
            document.getElementById('checkout-modal').classList.remove('hidden');
            document.getElementById('checkout-modal').classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function closeCheckoutModal(){
            const modal = document.getElementById('checkout-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        function resetCustomerOrderForm(){
            customerCart.length = 0;
            document.getElementById('customer_name').value = '';
            document.getElementById('customer_phone').value = '';
            document.getElementById('customer_order_type').value = 'dine_in';
            document.getElementById('customer_table').value = '';
            document.getElementById('customer_note').value = '';
            const firstMethod = document.querySelector('input[name="customer_payment_method"]');
            if (firstMethod) firstMethod.checked = true;
            renderCustomerCart();
        }

        async function submitCustomerOrder(){
            if (isSubmittingCustomerOrder) return;
            if (customerCart.length === 0) {
                alert('Pilih menu terlebih dahulu.');
                return;
            }

            const paymentMethod = document.querySelector('input[name="customer_payment_method"]:checked')?.value || 'cash';
            const payload = {
                cart: customerCart.map(item => ({ id: item.id, quantity: item.quantity })),
                customerName: document.getElementById('customer_name').value,
                customerPhone: document.getElementById('customer_phone').value,
                customerNote: document.getElementById('customer_note').value,
                orderType: document.getElementById('customer_order_type').value,
                tableNumber: document.getElementById('customer_table').value,
                paymentMethod,
            };

            isSubmittingCustomerOrder = true;
            const submitButton = document.getElementById('submit-customer-order-btn');
            submitButton.disabled = true;
            submitButton.textContent = 'Memproses...';

            try {
                const response = await fetch('ajax_customer_checkout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.success) {
                    throw new Error(result.error || 'Pesanan gagal dibuat.');
                }

                closeCheckoutModal();

                if (paymentMethod === 'qris' && result.qris_payment) {
                    showCustomerQrisModal(result);
                    return;
                }

                alert(`Pesanan ${result.order_number || '#' + result.order_id} berhasil dibuat. Silakan selesaikan pembayaran tunai di kasir.`);
                resetCustomerOrderForm();
            } catch (error) {
                alert(error.message || 'Pesanan gagal dibuat.');
            } finally {
                isSubmittingCustomerOrder = false;
                submitButton.disabled = false;
                submitButton.textContent = 'Konfirmasi & Bayar';
            }
        }

        function showCustomerQrisModal(result){
            const overlay = document.createElement('div');
            overlay.className = 'fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4';
            overlay.innerHTML = `
                <div class="w-full max-w-md rounded-[2rem] bg-white p-6 text-center shadow-2xl">
                    <h2 class="text-2xl font-black mb-2 text-slate-900">Bayar QRIS</h2>
                    <p class="text-sm text-slate-500 mb-4">Pesanan ${result.order_number || '#' + result.order_id}</p>
                    <img src="${result.qris_payment.qr_image_url}" alt="QRIS" class="mx-auto mb-4 h-64 w-64 rounded-[1.5rem] border border-slate-200 p-3">
                    <div class="mb-4 rounded-[1.5rem] bg-slate-50 p-4 text-left text-sm">
                        <div class="flex justify-between"><span>Total</span><span class="font-semibold">${rupiah(result.totals.total)}</span></div>
                        <div class="mt-2 flex justify-between"><span>Referensi</span><span class="font-semibold">${result.qris_payment.reference_code}</span></div>
                    </div>
                    <div class="grid gap-2">
                        <button class="ui-btn-primary w-full" id="customer-qris-check-btn">Saya Sudah Bayar</button>
                        <button class="rounded-2xl border border-slate-200 px-4 py-3 font-semibold text-slate-600" id="customer-qris-close-btn">Tutup</button>
                    </div>
                </div>
            `;
            document.body.appendChild(overlay);

            overlay.querySelector('#customer-qris-check-btn').addEventListener('click', async () => {
                const response = await fetch('ajax_qris_payment.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'simulate_paid', order_id: result.order_id })
                });
                const paymentResult = await response.json().catch(() => ({}));
                if (!response.ok || !paymentResult.success) {
                    alert(paymentResult.error || 'Pembayaran belum berhasil.');
                    return;
                }
                alert(`Pembayaran QRIS untuk ${result.order_number || '#' + result.order_id} berhasil.`);
                resetCustomerOrderForm();
                overlay.remove();
            });

            overlay.querySelector('#customer-qris-close-btn').addEventListener('click', () => {
                overlay.remove();
            });
        }

        document.querySelectorAll('[data-filter]').forEach((button) => {
            button.addEventListener('click', () => {
                const filter = button.getAttribute('data-filter');
                document.querySelectorAll('[data-filter]').forEach(btn => btn.classList.remove('ui-chip--active'));
                button.classList.add('ui-chip--active');
                document.querySelectorAll('.customer-item').forEach((item) => {
                    const categoryId = item.getAttribute('data-category-id');
                    item.classList.toggle('hidden', filter !== 'all' && filter !== categoryId);
                });
            });
        });

        document.getElementById('open-checkout-modal-btn').addEventListener('click', openCheckoutModal);
        document.getElementById('close-checkout-modal-btn').addEventListener('click', closeCheckoutModal);
        document.getElementById('submit-customer-order-btn').addEventListener('click', submitCustomerOrder);
        document.getElementById('checkout-modal').addEventListener('click', (event) => {
            if (event.target.id === 'checkout-modal') {
                closeCheckoutModal();
            }
        });

        renderCustomerCart();
    </script>
</body>
</html>
