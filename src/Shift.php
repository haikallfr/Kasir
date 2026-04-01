<?php
class Shift {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function getOpenShiftForUser(int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM cashier_shifts WHERE user_id = ? AND status = 'open' ORDER BY opened_at DESC LIMIT 1");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateShift($row) : null;
    }

    public function openShift(int $userId, float $openingCash, ?string $notes = null, array $openingBreakdown = [], array $activeChannels = []): int
    {
        if ($this->getOpenShiftForUser($userId)) {
            throw new RuntimeException('Masih ada shift yang belum ditutup.');
        }

        return Db::insertAndReturnId(
            $this->db,
            "INSERT INTO cashier_shifts
            (user_id, opened_by_user_id, shift_date, opened_at, opening_cash, expected_cash, status, notes, opening_breakdown_json, active_payment_channels_json, stock_prepared_at)
             VALUES
            (:user_id, :opened_by_user_id, :shift_date, :opened_at, :opening_cash, :expected_cash, 'open', :notes, :opening_breakdown_json, :active_payment_channels_json, NULL)",
            [
                ':user_id' => $userId,
                ':opened_by_user_id' => $userId,
                ':shift_date' => Db::currentDate(),
                ':opened_at' => Db::currentTimestamp(),
                ':opening_cash' => $openingCash,
                ':expected_cash' => $openingCash,
                ':notes' => $notes,
                ':opening_breakdown_json' => json_encode($openingBreakdown, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':active_payment_channels_json' => json_encode(array_values($activeChannels), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]
        );
    }

    public function closeShift(int $shiftId, int $userId, float $closingCash, ?string $notes = null): bool
    {
        $shift = $this->findById($shiftId);
        if (!$shift || $shift['status'] !== 'open') {
            throw new RuntimeException('Shift tidak ditemukan atau sudah ditutup.');
        }

        $difference = round($closingCash - (float)$shift['expected_cash'], 2);
        $stmt = $this->db->prepare(
            "UPDATE cashier_shifts
             SET status = 'closed', closed_at = :closed_at, closing_cash = :closing_cash, cash_difference = :cash_difference,
                 closed_by_user_id = :closed_by_user_id, notes = :notes
             WHERE id = :id"
        );
        return $stmt->execute([
            ':closed_at' => Db::currentTimestamp(),
            ':closing_cash' => $closingCash,
            ':cash_difference' => $difference,
            ':closed_by_user_id' => $userId,
            ':notes' => $notes ?: $shift['notes'],
            ':id' => $shiftId,
        ]);
    }

    public function registerCashTransaction(?int $shiftId, float $amount): void
    {
        if (!$shiftId || $amount <= 0) {
            return;
        }

        $this->adjustExpectedCash($shiftId, $amount);
    }

    public function adjustExpectedCash(?int $shiftId, float $amount): void
    {
        if (!$shiftId || $amount == 0.0) {
            return;
        }

        $stmt = $this->db->prepare("UPDATE cashier_shifts SET expected_cash = expected_cash + :amount WHERE id = :id AND status = 'open'");
        $stmt->execute([':amount' => $amount, ':id' => $shiftId]);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT cs.*, u.name AS cashier_name
            FROM cashier_shifts cs
            LEFT JOIN users u ON u.id = cs.user_id
            WHERE cs.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateShift($row) : null;
    }

    public function getShifts(?int $userId = null, ?string $status = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $sql = "SELECT cs.*, u.name AS cashier_name, u.username
                FROM cashier_shifts cs
                LEFT JOIN users u ON u.id = cs.user_id
                WHERE 1=1";
        $params = [];

        if ($userId) {
            $sql .= " AND cs.user_id = :user_id";
            $params[':user_id'] = $userId;
        }

        if ($status) {
            $sql .= " AND cs.status = :status";
            $params[':status'] = $status;
        }

        if ($startDate) {
            $sql .= " AND cs.shift_date >= :start_date";
            $params[':start_date'] = $startDate;
        }

        if ($endDate) {
            $sql .= " AND cs.shift_date <= :end_date";
            $params[':end_date'] = $endDate;
        }

        $sql .= " ORDER BY cs.opened_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateShift'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function markStockPrepared(int $shiftId): void
    {
        $stmt = $this->db->prepare("UPDATE cashier_shifts SET stock_prepared_at = COALESCE(stock_prepared_at, ?) WHERE id = ?");
        $stmt->execute([Db::currentTimestamp(), $shiftId]);
    }

    private function hydrateShift(array $row): array
    {
        $row['opening_breakdown'] = $this->decodeJsonArray($row['opening_breakdown_json'] ?? null);
        $row['active_payment_channels'] = $this->decodeJsonArray($row['active_payment_channels_json'] ?? null);
        return $row;
    }

    private function decodeJsonArray(?string $value): array
    {
        if (!$value) {
            return [];
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [];
    }
}
