<?php
include __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);

try {
    $action = (string)($payload['action'] ?? '');
    $orderId = (int)($payload['order_id'] ?? 0);

    if ($orderId <= 0) {
        throw new InvalidArgumentException('Order tidak valid.');
    }

    $order = $OrderRepo->getOrderDetails($orderId);
    if (!$order) {
        throw new RuntimeException('Pesanan tidak ditemukan.');
    }

    if (($order['payment_method'] ?? '') !== 'qris') {
        throw new RuntimeException('Pesanan ini bukan pembayaran QRIS.');
    }

    if ($action === 'simulate_paid') {
        $payment = $QrisPaymentRepo->refreshStatus($orderId);
        if (!$payment || $payment['status'] !== 'pending') {
            throw new RuntimeException('QRIS sudah tidak aktif atau sudah dibayar.');
        }

        $QrisPaymentRepo->markPaid($orderId);
        $updated = false;
        if (($order['status'] ?? '') === 'pending') {
            $updated = $OrderRepo->confirmPendingOrder($orderId, (float)$order['final_amount']);
        }

        $actingUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

        $AuditLogRepo->log(
            $actingUserId,
            'qris_paid',
            'order',
            $orderId,
            'Pembayaran QRIS sandbox diterima',
            ['reference_code' => $payment['reference_code'] ?? null]
        );

        echo json_encode([
            'success' => true,
            'updated' => $updated,
            'amount_paid' => (float)$order['final_amount'],
            'change' => 0,
        ]);
        exit;
    }

    if ($action === 'status') {
        $payment = $QrisPaymentRepo->refreshStatus($orderId);
        echo json_encode(['success' => true, 'payment' => $payment]);
        exit;
    }

    throw new InvalidArgumentException('Aksi QRIS tidak valid.');
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('QRIS payment error: ' . $e->getMessage());
    echo json_encode(['error' => 'QRIS tidak dapat diproses.']);
}
