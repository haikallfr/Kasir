<?php
include __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? null) !== 'Kasir') {
    http_response_code(401);
    echo json_encode(['error' => 'Akses ditolak.']);
    exit;
}

try {
    $lastOrderId = isset($_GET['last_order_id']) ? (int)$_GET['last_order_id'] : 0;
    $orders = $lastOrderId > 0
        ? $OrderRepo->getIncomingCustomerOrdersSince($lastOrderId)
        : $OrderRepo->getIncomingCustomerOrders();

    $serialized = array_map(function (array $order) use ($PaymentChannelRepo, $OrderRepo): array {
        return [
            'id' => (int)$order['id'],
            'order_number' => $order['order_number'] ?? null,
            'customer_name' => $order['customer_name'] ?? '-',
            'customer_phone' => $order['customer_phone'] ?? null,
            'customer_note' => $order['customer_note'] ?? null,
            'order_type' => $order['order_type'] ?? 'dine_in',
            'table_number' => $order['table_number'] ?? null,
            'status' => $order['status'],
            'status_label' => $OrderRepo->getStatusLabel($order['status']),
            'payment_method' => $order['payment_method'] ?? 'cash',
            'payment_method_label' => $PaymentChannelRepo->getLabel($order['payment_method'] ?? 'cash'),
            'final_amount' => (float)$order['final_amount'],
            'created_at' => $order['created_at'],
            'cashier_seen_at' => $order['cashier_seen_at'] ?? null,
        ];
    }, $orders);

    echo json_encode(['success' => true, 'orders' => $serialized]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Incoming orders error: ' . $e->getMessage());
    echo json_encode(['error' => 'Daftar pesanan masuk gagal diambil.']);
}
