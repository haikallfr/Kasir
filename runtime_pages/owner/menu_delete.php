<?php
include __DIR__ . '/../../bootstrap.php';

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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit('Bad CSRF token');
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id > 0) {
    $MenuRepo->deleteItem($id); // This now performs a soft delete
    $AuditLogRepo->log((int)$_SESSION['user_id'], 'menu_deleted', 'menu_item', $id, 'Item menu dinonaktifkan');
    $_SESSION['flash_message'] = 'Item menu berhasil dinonaktifkan.'; // Changed message
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'ID item menu tidak valid.';
    $_SESSION['flash_type'] = 'error';
}

header('Location: menu.php');
exit;
