<?php
include __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesi login berakhir.']);
    exit;
}

if (empty($payload['order_id']) || empty($payload['status'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Data permintaan tidak lengkap.']);
    exit;
}

try {
    $orderId = (int)$payload['order_id'];
    $status = $OrderRepo->normalizeStatus($payload['status']);
    $reason = trim((string)($payload['reason'] ?? ''));
    $existingOrder = $OrderRepo->getOrderDetails($orderId);

    if (!$existingOrder) {
        http_response_code(404);
        echo json_encode(['error' => 'Pesanan tidak ditemukan.']);
        exit;
    }

    if ($status === 'cancelled') {
        $updated = $OrderRepo->cancelOrder($orderId, (int)$_SESSION['user_id'], $reason);
        if ($updated) {
            foreach ($existingOrder['items'] as $item) {
                $MenuRepo->incrementStock((int)$item['menu_item_id'], (int)$item['quantity']);
            }

            if (($existingOrder['payment_method'] ?? 'cash') === 'cash' && $existingOrder['status'] === 'confirmed') {
                $ShiftRepo->adjustExpectedCash(
                    isset($existingOrder['shift_id']) ? (int)$existingOrder['shift_id'] : null,
                    -1 * (float)$existingOrder['final_amount']
                );
            }
        }
    } else {
        if ($existingOrder['status'] === 'pending' && $status === 'confirmed') {
            if (($existingOrder['payment_method'] ?? 'cash') === 'qris' && ($existingOrder['order_source'] ?? 'cashier') === 'customer_web') {
                throw new RuntimeException('Pesanan QRIS website hanya bisa menjadi lunas setelah pembayaran QRIS berhasil.');
            }

            $amountPaid = isset($payload['amount_paid'])
                ? round((float)$payload['amount_paid'], 2)
                : (float)$existingOrder['final_amount'];

            $updated = $OrderRepo->confirmPendingOrder($orderId, $amountPaid);
            if ($updated) {
                $openShift = $ShiftRepo->getOpenShiftForUser((int)$_SESSION['user_id']);
                $effectiveShiftId = isset($existingOrder['shift_id']) && $existingOrder['shift_id']
                    ? (int)$existingOrder['shift_id']
                    : (int)($openShift['id'] ?? 0);

                if (($existingOrder['order_source'] ?? 'cashier') === 'customer_web') {
                    $OrderRepo->attachOrderToCashier($orderId, (int)$_SESSION['user_id'], $effectiveShiftId ?: null);
                }

                if (($existingOrder['payment_method'] ?? 'cash') === 'cash') {
                    $ShiftRepo->registerCashTransaction($effectiveShiftId ?: null, (float)$existingOrder['final_amount']);
                }
            }
        } else {
            $updated = $OrderRepo->updateOrderStatus($orderId, $status);
        }
    }

    if ($updated) {
        $AuditLogRepo->log(
            (int)$_SESSION['user_id'],
            $status === 'cancelled' ? 'order_cancelled' : 'order_status_updated',
            'order',
            $orderId,
            $status === 'cancelled' ? 'Pesanan dibatalkan' : 'Status pesanan diperbarui',
            ['status' => $status, 'reason' => $reason]
        );
        echo json_encode(['success' => true]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Pesanan tidak ditemukan atau status tidak berubah.']);
    }
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log("Error updating order status: " . $e->getMessage() . "\nStack trace:\n" . $e->getTraceAsString());
    echo json_encode(['error' => 'Status pesanan gagal diperbarui.']);
}
