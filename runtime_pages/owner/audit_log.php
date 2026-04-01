<?php
include __DIR__ . '/../../bootstrap.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Owner') {
    header('Location: ../login.php');
    exit;
}

$themeSettings = $Settings->getAllThemeSettings();
$userId = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;
$action = trim((string)($_GET['action'] ?? '')) ?: null;
$startDate = $_GET['start_date'] ?? null;
$endDate = $_GET['end_date'] ?? null;
$logs = $AuditLogRepo->getLogs($userId, $action, $startDate ?: null, $endDate ?: null, 300);
$users = $PermissionRepo->getAllUsersWithRole('Kasir');
$actionOptions = $AuditLogRepo->getActionOptions();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin • Audit Log</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../tema/style.php">
</head>
<body class="min-h-screen">
    <div class="ui-layout flex">
        <?php include 'sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48">
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>
            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Audit Trail</p>
                <h1 class="ui-heading text-3xl font-black mt-2">Audit Log</h1>
            </div>
            <form method="get" class="ui-surface mb-5 grid gap-3 p-4 md:grid-cols-4">
                <select name="user_id" class="ui-select">
                    <option value="">Semua User</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= $user['id'] ?>" <?= $userId === (int)$user['id'] ? 'selected' : '' ?>><?= htmlspecialchars($user['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="action" class="ui-select">
                    <option value="">Semua Aksi</option>
                    <?php foreach ($actionOptions as $opt): ?>
                        <option value="<?= htmlspecialchars($opt) ?>" <?= $action === $opt ? 'selected' : '' ?>><?= htmlspecialchars($opt) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="start_date" value="<?= htmlspecialchars((string)$startDate) ?>" class="ui-input">
                <input type="date" name="end_date" value="<?= htmlspecialchars((string)$endDate) ?>" class="ui-input">
                <button type="submit" class="ui-btn-primary md:col-span-4">Filter</button>
            </form>
            <div class="ui-table-wrap overflow-x-auto">
                <table class="ui-table min-w-full text-sm">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>User</th>
                            <th>Aksi</th>
                            <th>Entitas</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$logs): ?>
                        <tr><td colspan="5" class="text-center text-gray-500">Belum ada audit log.</td></tr>
                    <?php else: foreach ($logs as $log): ?>
                        <tr>
                            <td><?= htmlspecialchars($log['created_at']) ?></td>
                            <td><?= htmlspecialchars($log['user_name'] ?? $log['username'] ?? 'System') ?></td>
                            <td><?= htmlspecialchars($log['action']) ?></td>
                            <td><?= htmlspecialchars($log['entity_type']) ?><?= $log['entity_id'] ? ' #' . (int)$log['entity_id'] : '' ?></td>
                            <td>
                                <div><?= htmlspecialchars($log['description'] ?? '-') ?></div>
                                <?php if (!empty($log['metadata_json'])): ?>
                                    <pre class="mt-2 whitespace-pre-wrap text-xs text-slate-500"><?= htmlspecialchars($log['metadata_json']) ?></pre>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="../js/fullscreen_toggle.js"></script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
