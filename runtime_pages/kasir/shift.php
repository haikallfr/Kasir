<?php
include __DIR__ . '/../../bootstrap.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Owner', 'Kasir'], true)) {
    header('Location: ../login.php');
    exit;
}

$themeSettings = $Settings->getAllThemeSettings();
$userId = (int)$_SESSION['user_id'];
$openShift = $ShiftRepo->getOpenShiftForUser($userId);
$flash = null;
$error = null;
$cashChannels = $PaymentChannelRepo->getCashChannels();
$nonCashChannels = $PaymentChannelRepo->getNonCashChannels();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        try {
            if (isset($_POST['open_shift'])) {
                $openingAmounts = $_POST['opening_amount'] ?? [];
                $openingBreakdown = [];
                $openingCash = 0.0;
                foreach ($cashChannels as $channel) {
                    $raw = preg_replace('/\D+/', '', (string)($openingAmounts[$channel['code']] ?? '0')) ?: '0';
                    $amount = (float)$raw;
                    $openingBreakdown[$channel['code']] = [
                        'label' => $channel['label'],
                        'amount' => $amount,
                    ];
                    $openingCash += $amount;
                }
                $selectedNonCash = array_values(array_filter(array_map('strval', $_POST['active_non_cash_channels'] ?? [])));
                $notes = trim((string)($_POST['notes'] ?? '')) ?: null;
                $shiftId = $ShiftRepo->openShift($userId, $openingCash, $notes, $openingBreakdown, $selectedNonCash);
                $AuditLogRepo->log($userId, 'shift_opened', 'shift', $shiftId, 'Shift kasir dibuka', [
                    'opening_cash' => $openingCash,
                    'opening_breakdown' => $openingBreakdown,
                    'active_non_cash_channels' => $selectedNonCash,
                ]);
                header('Location: set_availability.php');
                exit;
            } elseif (isset($_POST['close_shift']) && $openShift) {
                $closingCash = max(0, (float)($_POST['closing_cash'] ?? 0));
                $notes = trim((string)($_POST['closing_notes'] ?? '')) ?: null;
                $ShiftRepo->closeShift((int)$openShift['id'], $userId, $closingCash, $notes);
                $AuditLogRepo->log($userId, 'shift_closed', 'shift', (int)$openShift['id'], 'Shift kasir ditutup', [
                    'closing_cash' => $closingCash,
                ]);
                $flash = 'Shift berhasil ditutup.';
                $openShift = null;
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir • Shift Kasir</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../tema/style.php">
</head>
<body class="min-h-screen">
    <div class="ui-layout flex">
        <?php include 'kasir_sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48">
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>

            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Cashier Shift</p>
                <h1 class="ui-heading text-3xl font-black mt-2">Kas Awal Shift</h1>
                <p class="ui-subheading mt-2 text-sm">Kasir harus isi kas awal lebih dulu. Sebelum itu, halaman lain tidak bisa dipakai agar alur operasional lebih tertib dan sulit dimanipulasi.</p>
            </div>

            <?php if ($flash): ?><div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <div class="max-w-3xl">
                <div class="ui-surface p-6">
                    <h2 class="text-xl font-semibold mb-4"><?= $openShift ? 'Shift Aktif' : 'Buka Shift Baru' ?></h2>
                    <?php if ($openShift): ?>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between"><span>Mulai Shift</span><span class="font-semibold"><?= htmlspecialchars($openShift['opened_at']) ?></span></div>
                            <div class="flex justify-between"><span>Kas Awal</span><span class="font-semibold">Rp <?= number_format((float)$openShift['opening_cash'], 0, ',', '.') ?></span></div>
                            <div class="flex justify-between"><span>Ekspektasi Kas</span><span class="font-semibold">Rp <?= number_format((float)$openShift['expected_cash'], 0, ',', '.') ?></span></div>
                            <?php if (!empty($openShift['opening_breakdown'])): ?>
                                <div class="rounded-2xl bg-slate-50 p-4">
                                    <p class="mb-2 font-semibold text-slate-700">Rincian Kas Awal</p>
                                    <div class="space-y-2">
                                        <?php foreach ($openShift['opening_breakdown'] as $breakdown): ?>
                                            <div class="flex justify-between">
                                                <span><?= htmlspecialchars($breakdown['label'] ?? '-') ?></span>
                                                <span class="font-semibold">Rp <?= number_format((float)($breakdown['amount'] ?? 0), 0, ',', '.') ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($openShift['active_payment_channels'])): ?>
                                <div class="rounded-2xl bg-slate-50 p-4">
                                    <p class="mb-2 font-semibold text-slate-700">Channel Non-Tunai Aktif</p>
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($openShift['active_payment_channels'] as $channelCode): ?>
                                            <span class="rounded-full bg-slate-200 px-3 py-1 text-xs font-semibold"><?= htmlspecialchars($PaymentChannelRepo->getLabel((string)$channelCode)) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="pt-4 border-t ui-divider">
                                <form method="post" class="space-y-4">
                                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                    <input type="hidden" name="close_shift" value="1">
                                    <div>
                                        <label class="block text-sm mb-1">Kas Fisik Saat Tutup</label>
                                        <input type="number" step="0.01" min="0" name="closing_cash" class="ui-input" required>
                                    </div>
                                    <div>
                                        <label class="block text-sm mb-1">Catatan Penutupan</label>
                                        <textarea name="closing_notes" rows="3" class="ui-textarea"></textarea>
                                    </div>
                                    <button type="submit" class="ui-btn-primary w-full">Tutup Shift</button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="post" class="space-y-4">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="open_shift" value="1">
                            <div class="grid gap-4">
                                <?php foreach ($cashChannels as $channel): ?>
                                    <div>
                                        <label class="block text-sm mb-1">Kas Awal <?= htmlspecialchars($channel['label']) ?></label>
                                        <input type="text" name="opening_amount[<?= htmlspecialchars($channel['code']) ?>]" class="ui-input currency-input" inputmode="numeric" placeholder="0" required>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($nonCashChannels): ?>
                                <div>
                                    <label class="block text-sm mb-2">Channel Non-Tunai Aktif Hari Ini</label>
                                    <div class="grid gap-2 md:grid-cols-2">
                                        <?php foreach ($nonCashChannels as $channel): ?>
                                            <label class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium">
                                                <input type="checkbox" name="active_non_cash_channels[]" value="<?= htmlspecialchars($channel['code']) ?>" <?= $channel['code'] === 'qris' ? 'checked' : '' ?>>
                                                <?= htmlspecialchars($channel['label']) ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div>
                                <label class="block text-sm mb-1">Catatan</label>
                                <textarea name="notes" rows="3" class="ui-textarea"></textarea>
                            </div>
                            <button type="submit" class="ui-btn-primary w-full">Simpan Kas Awal & Lanjut Atur Menu</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('.currency-input').forEach((input) => {
            input.addEventListener('input', () => {
                const digits = input.value.replace(/\D+/g, '');
                input.value = digits ? Number(digits).toLocaleString('id-ID') : '';
            });
        });
    </script>
    <script src="../js/fullscreen_toggle.js"></script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
