<?php
include __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);

if (empty($payload['cart'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Pesanan belum berisi item.']);
    exit;
}

try {
    $customerName = trim((string)($payload['customerName'] ?? ''));
    $customerPhone = trim((string)($payload['customerPhone'] ?? '')) ?: null;
    $customerNote = trim((string)($payload['customerNote'] ?? '')) ?: null;
    $paymentMethod = $OrderRepo->normalizePaymentMethod($payload['paymentMethod'] ?? 'cash');
    $orderType = (string)($payload['orderType'] ?? 'dine_in');
    $tableNumber = trim((string)($payload['tableNumber'] ?? '')) ?: null;

    if ($customerName === '') {
        throw new InvalidArgumentException('Nama pelanggan wajib diisi.');
    }

    $channel = $PaymentChannelRepo->getByCode($paymentMethod);
    if (!$channel || empty($channel['enabled'])) {
        throw new InvalidArgumentException('Metode pembayaran tidak tersedia.');
    }

    $calculated = $OrderRepo->prepareCheckout(
        $payload['cart'],
        (float)$Settings->get('tax_percent', '0'),
        (float)$Settings->get('service_percent', '0')
    );

    $status = $paymentMethod === 'qris' ? 'pending' : 'pending';
    try {
        $orderId = $OrderRepo->createOrder(
            $calculated['cart'],
            $calculated['subtotal'],
            $calculated['tax'],
            $calculated['service'],
            $calculated['total'],
            0,
            0,
            $status,
            $customerName,
            $orderType,
            $tableNumber,
            $paymentMethod,
            null,
            null,
            'customer_web',
            $customerPhone,
            $customerNote
        );
    } catch (Throwable $e) {
        throw new RuntimeException('createOrder failed: ' . $e->getMessage(), 0, $e);
    }

    foreach ($calculated['cart'] as $item) {
        try {
            $MenuRepo->decrementStock($item['id'], $item['quantity']);
        } catch (Throwable $e) {
            throw new RuntimeException('decrementStock failed for menu_item_id ' . $item['id'] . ': ' . $e->getMessage(), 0, $e);
        }
    }

    $qrisPayment = null;
    if ($paymentMethod === 'qris') {
        try {
            $qrisPayment = $QrisPaymentRepo->createForOrder($orderId, $calculated['total'], $customerName);
        } catch (Throwable $e) {
            throw new RuntimeException('createForOrder failed: ' . $e->getMessage(), 0, $e);
        }
    }

    try {
        $AuditLogRepo->log(
            null,
            'customer_order_created',
            'order',
            $orderId,
            'Pesanan dibuat dari website customer',
            [
                'payment_method' => $paymentMethod,
                'customer_name' => $customerName,
                'total' => $calculated['total'],
            ]
        );
    } catch (Throwable $e) {
        throw new RuntimeException('audit log failed: ' . $e->getMessage(), 0, $e);
    }

    try {
        $orderDetails = $OrderRepo->getOrderDetails($orderId);
    } catch (Throwable $e) {
        throw new RuntimeException('getOrderDetails failed: ' . $e->getMessage(), 0, $e);
    }

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'order_number' => $orderDetails['order_number'] ?? null,
        'payment_method_label' => $PaymentChannelRepo->getLabel($paymentMethod),
        'totals' => $calculated,
        'qris_payment' => $qrisPayment,
    ]);
} catch (InvalidArgumentException|RuntimeException $e) {
    http_response_code(422);
    error_log('Customer checkout validation/runtime error [' . get_class($e) . ']: ' . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Customer checkout error [' . get_class($e) . ']: ' . $e->getMessage());
    echo json_encode(['error' => 'Pesanan customer gagal dibuat.']);
}
