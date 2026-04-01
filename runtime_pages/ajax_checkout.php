<?php
include __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesi login berakhir. Silakan login kembali.']);
    exit;
}

if (empty($payload['cart']) || !isset($payload['amountPaid'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Data checkout tidak lengkap.']);
    exit;
}

try {
    $cart = $payload['cart'];
    $amountPaid = round((float)$payload['amountPaid'], 2);
    $customerName = trim((string)($payload['customerName'] ?? '')) ?: null;
    $orderType = (string)($payload['orderType'] ?? 'dine_in');
    $tableNumber = trim((string)($payload['tableNumber'] ?? '')) ?: null;
    $status = $OrderRepo->normalizeStatus($payload['paymentStatusInitial'] ?? ($payload['status'] ?? 'pending'));
    $paymentMethod = $OrderRepo->normalizePaymentMethod($payload['paymentMethod'] ?? 'cash');
    $currentShift = $ShiftRepo->getOpenShiftForUser((int)$_SESSION['user_id']);
    $channel = $PaymentChannelRepo->getByCode($paymentMethod);

    if (!$currentShift) {
        throw new RuntimeException('Kasir harus membuka shift terlebih dahulu sebelum membuat transaksi.');
    }
    if (empty($currentShift['stock_prepared_at'])) {
        throw new RuntimeException('Kasir harus mengatur ketersediaan menu lebih dulu sebelum transaksi.');
    }
    if (!$channel || empty($channel['enabled'])) {
        throw new InvalidArgumentException('Channel pembayaran tidak aktif.');
    }
    if ($channel['type'] === 'non_cash' && !in_array($paymentMethod, $currentShift['active_payment_channels'] ?? [], true)) {
        throw new RuntimeException('Channel pembayaran ini belum diaktifkan pada shift saat ini.');
    }

    if ($paymentMethod === 'qris') {
        $status = 'pending';
        $amountPaid = 0.0;
    }

    if (!in_array($orderType, ['dine_in', 'takeaway', 'delivery_app'], true)) {
        throw new InvalidArgumentException('Tipe pesanan tidak valid.');
    }

    $calculated = $OrderRepo->prepareCheckout(
        $cart,
        (float)$Settings->get('tax_percent', '0'),
        (float)$Settings->get('service_percent', '0')
    );

    if ($status === 'confirmed' && $amountPaid < $calculated['total']) {
        throw new RuntimeException('Jumlah bayar kurang dari total tagihan.');
    }

    if ($status === 'pending') {
        $amountPaid = max(0, $amountPaid);
    }

    $change = max(0, round($amountPaid - $calculated['total'], 2));

    $orderId = $OrderRepo->createOrder(
        $calculated['cart'],
        $calculated['subtotal'],
        $calculated['tax'],
        $calculated['service'],
        $calculated['total'],
        $amountPaid,
        $change,
        $status,
        $customerName,
        $orderType,
        $tableNumber,
        $paymentMethod,
        (int)$_SESSION['user_id'],
        (int)$currentShift['id']
    );

    // Decrement stock for each item in the cart
    foreach ($calculated['cart'] as $item) {
        $MenuRepo->decrementStock($item['id'], $item['quantity']);
    }

    if ($status === 'confirmed' && $channel['type'] === 'cash') {
        $ShiftRepo->registerCashTransaction((int)$currentShift['id'], $calculated['total']);
    }

    $qrisPayment = null;
    if ($paymentMethod === 'qris') {
        $qrisPayment = $QrisPaymentRepo->createForOrder($orderId, $calculated['total'], $customerName);
        $AuditLogRepo->log(
            (int)$_SESSION['user_id'],
            'qris_generated',
            'order',
            $orderId,
            'QRIS sandbox dibuat untuk transaksi',
            [
                'reference_code' => $qrisPayment['reference_code'] ?? null,
                'expires_at' => $qrisPayment['expires_at'] ?? null,
            ]
        );
    }

    $AuditLogRepo->log(
        (int)$_SESSION['user_id'],
        'order_created',
        'order',
        $orderId,
        'Transaksi baru dibuat',
        [
            'order_type' => $orderType,
            'payment_method' => $paymentMethod,
            'status' => $status,
            'total' => $calculated['total'],
            'customer_name' => $customerName,
            'shift_id' => (int)$currentShift['id'],
        ]
    );

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'totals' => [
            'subtotal' => $calculated['subtotal'],
            'tax' => $calculated['tax'],
            'service' => $calculated['service'],
            'total' => $calculated['total'],
        ],
        'amount_paid' => $amountPaid,
        'change' => $change,
        'payment_method_label' => $PaymentChannelRepo->getLabel($paymentMethod),
        'qris_payment' => $qrisPayment,
    ]);
} catch (InvalidArgumentException|RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e->getMessage());
    echo json_encode(['error' => 'Pesanan gagal disimpan.']);
}
