<?php
include __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? null) !== 'Kasir') {
    http_response_code(401);
    echo json_encode(['error' => 'Akses ditolak.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);

try {
    $orderId = (int)($payload['order_id'] ?? 0);
    if ($orderId <= 0) {
        throw new InvalidArgumentException('Order tidak valid.');
    }

    $updated = $OrderRepo->markCashierSeen($orderId, (int)$_SESSION['user_id']);
    if ($updated) {
        $AuditLogRepo->log((int)$_SESSION['user_id'], 'incoming_order_seen', 'order', $orderId, 'Pesanan customer ditandai sudah dilihat kasir');
    }

    echo json_encode(['success' => true, 'updated' => $updated]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Mark order seen error: ' . $e->getMessage());
    echo json_encode(['error' => 'Pesanan tidak dapat diperbarui.']);
}
