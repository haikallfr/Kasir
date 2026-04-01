<?php

class QrisPayment
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function createForOrder(int $orderId, float $amount, ?string $customerName = null): array
    {
        $existing = $this->findByOrderId($orderId);
        if ($existing && in_array($existing['status'], ['pending', 'paid'], true)) {
            return $existing;
        }

        $reference = 'QRIS-' . date('YmdHis') . '-' . $orderId;
        $payload = implode('|', ['SANDBOX-QRIS', $reference, (int)round($amount), trim((string)$customerName) ?: 'Customer']);
        $qrImageUrl = 'https://quickchart.io/qr?size=300&text=' . rawurlencode($payload);
        $expiresAt = date('Y-m-d H:i:s', time() + (15 * 60));

        $stmt = $this->db->prepare(
            "INSERT INTO qris_payment_requests
            (order_id, reference_code, amount, qr_payload, qr_image_url, provider_mode, status, expires_at, created_at, updated_at)
            VALUES (:order_id, :reference_code, :amount, :qr_payload, :qr_image_url, 'sandbox_internal', 'pending', :expires_at, :created_at, :updated_at)"
        );
        $stmt->execute([
            ':order_id' => $orderId,
            ':reference_code' => $reference,
            ':amount' => $amount,
            ':qr_payload' => $payload,
            ':qr_image_url' => $qrImageUrl,
            ':expires_at' => $expiresAt,
            ':created_at' => Db::currentTimestamp(),
            ':updated_at' => Db::currentTimestamp(),
        ]);

        return $this->findByOrderId($orderId) ?? [];
    }

    public function findByOrderId(int $orderId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM qris_payment_requests WHERE order_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function markPaid(int $orderId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE qris_payment_requests
             SET status = 'paid', paid_at = :paid_at, updated_at = :updated_at
             WHERE order_id = :order_id AND status = 'pending'"
        );
        $stmt->execute([
            ':order_id' => $orderId,
            ':paid_at' => Db::currentTimestamp(),
            ':updated_at' => Db::currentTimestamp(),
        ]);
        return $stmt->rowCount() > 0;
    }

    public function markExpired(int $orderId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE qris_payment_requests
             SET status = 'expired', updated_at = :updated_at
             WHERE order_id = :order_id AND status = 'pending'"
        );
        $stmt->execute([
            ':order_id' => $orderId,
            ':updated_at' => Db::currentTimestamp(),
        ]);
        return $stmt->rowCount() > 0;
    }

    public function refreshStatus(int $orderId): ?array
    {
        $payment = $this->findByOrderId($orderId);
        if (!$payment) {
            return null;
        }

        if ($payment['status'] === 'pending' && !empty($payment['expires_at']) && strtotime($payment['expires_at']) <= time()) {
            $this->markExpired($orderId);
            $payment = $this->findByOrderId($orderId);
        }

        return $payment;
    }
}
