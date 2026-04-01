<?php
class Order {
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    private const ALLOWED_STATUSES = ['pending', 'confirmed', 'cancelled'];
    public function createOrder(array $cart, float $subtotal, float $tax, float $service, float $total, float $amountPaid, float $changeAmount, string $status = 'pending', ?string $customerName = null, string $orderType = 'dine_in', ?string $tableNumber = null, string $paymentMethod = 'cash', ?int $createdByUserId = null, ?int $shiftId = null, string $orderSource = 'cashier', ?string $customerPhone = null, ?string $customerNote = null): int {
        $status = $this->normalizeStatus($status);
        $paymentMethod = $this->normalizePaymentMethod($paymentMethod);
        $orderSource = $this->normalizeOrderSource($orderSource);
        $orderNumber = $this->generateOrderNumber();
        $this->db->beginTransaction();
        try {
            // Insert into orders table
            try {
                $orderId = Db::insertAndReturnId($this->db,
                    "INSERT INTO orders(order_number, total_amount, tax_amount, service_amount, final_amount, amount_paid, change_amount, status, customer_name, order_type, table_number, payment_method, created_by_user_id, shift_id, order_source, customer_phone, customer_note, created_at)
                     VALUES(:order_number, :total_amount, :tax_amount, :service_amount, :final_amount, :amount_paid, :change_amount, :status, :customer_name, :order_type, :table_number, :payment_method, :created_by_user_id, :shift_id, :order_source, :customer_phone, :customer_note, :created_at)",
                    [
                        ':order_number' => $orderNumber,
                        ':total_amount' => $subtotal,
                        ':tax_amount' => $tax,
                        ':service_amount' => $service,
                        ':final_amount' => $total,
                        ':amount_paid' => $amountPaid,
                        ':change_amount' => $changeAmount,
                        ':status' => $status,
                        ':customer_name' => $customerName,
                        ':order_type' => $orderType,
                        ':table_number' => $tableNumber,
                        ':payment_method' => $paymentMethod,
                        ':created_by_user_id' => $createdByUserId,
                        ':shift_id' => $shiftId,
                        ':order_source' => $orderSource,
                        ':customer_phone' => $customerPhone,
                        ':customer_note' => $customerNote,
                        ':created_at' => Db::currentTimestamp(),
                    ]
                );
            } catch (Throwable $e) {
                throw new RuntimeException('orders insert failed: ' . $e->getMessage(), 0, $e);
            }

            // Insert into order_items table
            $stmt = $this->db->prepare(
                "INSERT INTO order_items(order_id, menu_item_id, quantity, price_per_item, total_price)
                 VALUES(:order_id, :menu_item_id, :quantity, :price_per_item, :total_price)"
            );
            foreach ($cart as $item) {
                try {
                    $stmt->execute([
                        ':order_id' => $orderId,
                        ':menu_item_id' => $item['id'],
                        ':quantity' => $item['quantity'],
                        ':price_per_item' => $item['price'],
                        ':total_price' => $item['price'] * $item['quantity'],
                    ]);
                } catch (Throwable $e) {
                    throw new RuntimeException('order_items insert failed for menu_item_id ' . $item['id'] . ': ' . $e->getMessage(), 0, $e);
                }
            }

            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function prepareCheckout(array $cart, float $taxPercent, float $servicePercent): array {
        if (empty($cart)) {
            throw new RuntimeException('Keranjang belanja kosong.');
        }

        $normalizedCart = [];
        foreach ($cart as $item) {
            $menuItemId = isset($item['id']) ? (int)$item['id'] : 0;
            $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;

            if ($menuItemId <= 0 || $quantity <= 0) {
                throw new RuntimeException('Data item pesanan tidak valid.');
            }

            if (isset($normalizedCart[$menuItemId])) {
                $normalizedCart[$menuItemId]['quantity'] += $quantity;
            } else {
                $normalizedCart[$menuItemId] = [
                    'id' => $menuItemId,
                    'quantity' => $quantity,
                ];
            }
        }

        $menuItems = $this->getMenuItemsForCheckout(array_keys($normalizedCart));
        $preparedCart = [];
        $subtotal = 0.0;
        $taxTotal = 0.0;
        $serviceTotal = 0.0;

        foreach ($normalizedCart as $menuItemId => $cartItem) {
            if (!isset($menuItems[$menuItemId])) {
                throw new RuntimeException('Salah satu item menu tidak ditemukan atau tidak aktif.');
            }

            $menuItem = $menuItems[$menuItemId];
            if ((int)$menuItem['is_available'] === 0) {
                throw new RuntimeException('Item "' . $menuItem['name'] . '" sedang tidak tersedia.');
            }

            $availableStock = $menuItem['current_stock'] !== null ? (int)$menuItem['current_stock'] : null;
            $isUnlimited = (
                (int)($menuItem['initial_stock'] ?? 0) === -1 ||
                (int)($menuItem['current_stock'] ?? 0) === -1 ||
                (int)$menuItem['is_available'] === -1
            );

            if (!$isUnlimited && $availableStock !== null && $cartItem['quantity'] > $availableStock) {
                throw new RuntimeException('Stok item "' . $menuItem['name'] . '" tidak mencukupi.');
            }

            $line = $this->calculateLineTotals($menuItem, $cartItem['quantity'], $taxPercent, $servicePercent);
            $preparedCart[] = [
                'id' => $menuItemId,
                'quantity' => $cartItem['quantity'],
                'price' => $line['unit_price'],
                'line_subtotal' => $line['subtotal'],
                'line_tax' => $line['tax'],
                'line_service' => $line['service'],
                'line_total' => $line['total'],
            ];

            $subtotal += $line['subtotal'];
            $taxTotal += $line['tax'];
            $serviceTotal += $line['service'];
        }

        $subtotal = round($subtotal, 2);
        $taxTotal = round($taxTotal, 2);
        $serviceTotal = round($serviceTotal, 2);

        return [
            'cart' => $preparedCart,
            'subtotal' => $subtotal,
            'tax' => $taxTotal,
            'service' => $serviceTotal,
            'total' => round($subtotal + $taxTotal + $serviceTotal, 2),
        ];
    }

    public function getSalesSummary(string $period = 'today'): array {
        $filter = $this->buildDateFilter($period);
        $sql = "SELECT COUNT(id) as order_count, SUM(final_amount) as total_sales FROM orders WHERE 1=1{$filter['sql']}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return [
            'order_count' => (int)($result['order_count'] ?? 0),
            'total_sales' => (float)($result['total_sales'] ?? 0),
        ];
    }

    public function getTopSellingItems(string $period = 'today', int $limit = 5): array {
        $filter = $this->buildDateFilter($period, 'o.created_at');
        $sql = "SELECT mi.name, SUM(oi.quantity) as total_quantity
                FROM order_items oi
                JOIN menu_items mi ON mi.id = oi.menu_item_id
                JOIN orders o ON o.id = oi.order_id
                WHERE 1=1{$filter['sql']}
                GROUP BY mi.name
                ORDER BY total_quantity DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        foreach ($filter['params'] as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllOrders(string $period = 'today', ?string $customerName = null, ?string $startDate = null, ?string $endDate = null): array {
        $filter = $this->buildDateFilter($period, 'o.created_at', $startDate, $endDate);
        $sql = "SELECT o.*, u.name AS cashier_name FROM orders o LEFT JOIN users u ON u.id = o.created_by_user_id WHERE 1=1{$filter['sql']}";
        $params = $filter['params'];
        if ($customerName) {
            $sql .= " AND o.customer_name LIKE :customer_name";
            $params[':customer_name'] = '%' . $customerName . '%';
        }
        $sql .= " ORDER BY o.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderDetails(int $orderId): ?array {
        // Fetch main order details
        $stmt = $this->db->prepare("SELECT o.*, u.name AS cashier_name, cb.name AS cancelled_by_name, s.shift_date
            FROM orders o
            LEFT JOIN users u ON u.id = o.created_by_user_id
            LEFT JOIN users cb ON cb.id = o.cancelled_by_user_id
            LEFT JOIN cashier_shifts s ON s.id = o.shift_id
            WHERE o.id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            return null; // Order not found
        }

        // Fetch order items
        $stmt = $this->db->prepare("
            SELECT
                oi.*,
                mi.name AS menu_item_name,
                mi.sku AS menu_item_sku
            FROM
                order_items oi
            JOIN
                menu_items mi ON oi.menu_item_id = mi.id
            WHERE
                oi.order_id = ?
        ");
        $stmt->execute([$orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $order['items'] = $orderItems;

        return $order;
    }

    public function updateOrderStatus(int $orderId, string $status): bool {
        $status = $this->normalizeStatus($status);
        $stmt = $this->db->prepare("UPDATE orders SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $orderId]);
        return $stmt->rowCount() > 0;
    }

    public function confirmPendingOrder(int $orderId, float $amountPaid): bool
    {
        $order = $this->getOrderDetails($orderId);
        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (($order['status'] ?? null) !== 'pending') {
            throw new RuntimeException('Hanya pesanan pending yang bisa dikonfirmasi.');
        }

        $total = (float)$order['final_amount'];
        if ($amountPaid < $total) {
            throw new RuntimeException('Jumlah bayar kurang dari total tagihan.');
        }

        $changeAmount = max(0, round($amountPaid - $total, 2));
        $stmt = $this->db->prepare(
            "UPDATE orders
             SET status = 'confirmed', amount_paid = :amount_paid, change_amount = :change_amount
             WHERE id = :id AND status = 'pending'"
        );
        $stmt->execute([
            ':amount_paid' => $amountPaid,
            ':change_amount' => $changeAmount,
            ':id' => $orderId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function attachOrderToCashier(int $orderId, int $userId, ?int $shiftId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE orders
             SET created_by_user_id = COALESCE(created_by_user_id, :user_id),
                 shift_id = COALESCE(shift_id, :shift_id),
                 cashier_seen_at = COALESCE(cashier_seen_at, :cashier_seen_at)
             WHERE id = :id"
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':shift_id' => $shiftId,
            ':cashier_seen_at' => Db::currentTimestamp(),
            ':id' => $orderId,
        ]);
    }

    public function markCashierSeen(int $orderId, ?int $userId = null): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE orders
             SET cashier_seen_at = COALESCE(cashier_seen_at, :cashier_seen_at),
                 created_by_user_id = COALESCE(created_by_user_id, :user_id)
             WHERE id = :id"
        );
        $stmt->execute([
            ':cashier_seen_at' => Db::currentTimestamp(),
            ':user_id' => $userId,
            ':id' => $orderId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function getIncomingCustomerOrders(): array
    {
        $stmt = $this->db->query(
            "SELECT o.*
             FROM orders o
             WHERE o.order_source = 'customer_web'
               AND o.status <> 'cancelled'
               AND (o.payment_method = 'cash' OR o.status = 'confirmed')
             ORDER BY (o.cashier_seen_at IS NULL) DESC, o.created_at DESC
             LIMIT 50"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getIncomingCustomerOrdersSince(int $lastOrderId = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT o.*
             FROM orders o
             WHERE o.order_source = 'customer_web'
               AND o.id > :last_order_id
               AND o.status <> 'cancelled'
               AND (o.payment_method = 'cash' OR o.status = 'confirmed')
             ORDER BY o.id ASC"
        );
        $stmt->execute([':last_order_id' => $lastOrderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cancelOrder(int $orderId, int $cancelledByUserId, string $reason): bool
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        }

        $stmt = $this->db->prepare(
            "UPDATE orders
             SET status = 'cancelled', cancelled_reason = :reason, cancelled_by_user_id = :cancelled_by_user_id, cancelled_at = :cancelled_at
             WHERE id = :id AND status <> 'cancelled'"
        );
        return $stmt->execute([
            ':reason' => $reason,
            ':cancelled_by_user_id' => $cancelledByUserId,
            ':cancelled_at' => Db::currentTimestamp(),
            ':id' => $orderId,
        ]);
    }

    public function getOrderTypeSummary(string $period = 'today'): array {
        $filter = $this->buildDateFilter($period);
        $sql = "SELECT order_type, COUNT(id) as count FROM orders WHERE 1=1{$filter['sql']} GROUP BY order_type";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = [
            'dine_in' => 0,
            'takeaway' => 0,
            'delivery_app' => 0,
            'total' => 0
        ];

        foreach ($results as $row) {
            $summary[$row['order_type']] = (int)$row['count'];
            $summary['total'] += (int)$row['count'];
        }
        return $summary;
    }

    public function normalizeStatus(?string $status): string {
        $status = strtolower(trim((string)$status));

        if ($status === 'completed') {
            $status = 'confirmed';
        }

        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException('Status pesanan tidak valid.');
        }

        return $status;
    }

    public function getStatusLabel(?string $status): string {
        return match ($this->normalizeStatus($status)) {
            'confirmed' => 'Lunas',
            'pending' => 'Belum Lunas',
            'cancelled' => 'Dibatalkan',
        };
    }

    public function normalizePaymentMethod(?string $paymentMethod): string
    {
        $paymentMethod = strtolower(trim((string)$paymentMethod));
        if ($paymentMethod === '' || !preg_match('/^[a-z0-9_]{2,40}$/', $paymentMethod)) {
            throw new InvalidArgumentException('Metode pembayaran tidak valid.');
        }
        return $paymentMethod;
    }

    public function getPaymentMethodLabel(?string $paymentMethod): string
    {
        $paymentMethod = $this->normalizePaymentMethod($paymentMethod);
        return match ($paymentMethod) {
            'cash' => 'Tunai',
            'qris' => 'QRIS',
            'card_transfer' => 'Kartu/Transfer',
            default => ucwords(str_replace('_', ' ', $paymentMethod)),
        };
    }

    public function normalizeOrderSource(?string $orderSource): string
    {
        $orderSource = strtolower(trim((string)$orderSource));
        if (!in_array($orderSource, ['cashier', 'customer_web'], true)) {
            throw new InvalidArgumentException('Sumber pesanan tidak valid.');
        }
        return $orderSource;
    }

    private function buildDateFilter(string $period, string $field = 'created_at', ?string $startDate = null, ?string $endDate = null): array {
        if ($period === 'custom' && $startDate && $endDate) {
            return [
                'sql' => " AND {$field} BETWEEN :start_date AND :end_date",
                'params' => [
                    ':start_date' => $startDate . ' 00:00:00',
                    ':end_date' => $endDate . ' 23:59:59',
                ],
            ];
        }

        switch ($period) {
            case '7days':
                return ['sql' => " AND {$field} >= :start_period", 'params' => [':start_period' => date('Y-m-d H:i:s', strtotime('-7 days'))]];
            case '30days':
                return ['sql' => " AND {$field} >= :start_period", 'params' => [':start_period' => date('Y-m-d H:i:s', strtotime('-30 days'))]];
            case 'today':
                return ['sql' => " AND {$field} BETWEEN :today_start AND :today_end", 'params' => [
                    ':today_start' => date('Y-m-d 00:00:00'),
                    ':today_end' => date('Y-m-d 23:59:59'),
                ]];
            case 'all':
                return ['sql' => '', 'params' => []];
            default:
                return ['sql' => " AND {$field} BETWEEN :today_start AND :today_end", 'params' => [
                    ':today_start' => date('Y-m-d 00:00:00'),
                    ':today_end' => date('Y-m-d 23:59:59'),
                ]];
        }
    }

    private function getMenuItemsForCheckout(array $menuItemIds): array {
        $placeholders = implode(',', array_fill(0, count($menuItemIds), '?'));
        $today = date('Y-m-d');
        $sql = "SELECT mi.id, mi.name, mi.price, mi.price_mode, mi.apply_tax, mi.apply_service, mi.active, mi.is_available,
                       dms.initial_stock, dms.current_stock
                FROM menu_items mi
                LEFT JOIN daily_menu_stock dms ON dms.menu_item_id = mi.id AND dms.stock_date = ?
                WHERE mi.id IN ({$placeholders}) AND mi.is_deleted = 0 AND mi.active = 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_merge([$today], $menuItemIds));

        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $items[(int)$row['id']] = $row;
        }

        return $items;
    }

    private function calculateLineTotals(array $menuItem, int $quantity, float $taxPercent, float $servicePercent): array {
        $unitPrice = round((float)$menuItem['price'], 2);
        $gross = round($unitPrice * $quantity, 2);

        $taxRate = !empty($menuItem['apply_tax']) ? $taxPercent / 100 : 0.0;
        $serviceRate = !empty($menuItem['apply_service']) ? $servicePercent / 100 : 0.0;

        if (($menuItem['price_mode'] ?? 'EXCLUSIVE') === 'INCLUSIVE') {
            $divisor = 1 + $taxRate + $serviceRate;
            $subtotal = $divisor > 0 ? round($gross / $divisor, 2) : $gross;
            $tax = round($subtotal * $taxRate, 2);
            $service = round($subtotal * $serviceRate, 2);
            $total = round($subtotal + $tax + $service, 2);
        } else {
            $subtotal = $gross;
            $tax = round($subtotal * $taxRate, 2);
            $service = round($subtotal * $serviceRate, 2);
            $total = round($subtotal + $tax + $service, 2);
        }

        return [
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'service' => $service,
            'total' => $total,
        ];
    }

    public function getDailySales(int $days = 7): array {
        $dateExpr = Db::isPostgres($this->db) ? "CAST(created_at AS DATE)" : "DATE(created_at)";
        $sql = "SELECT {$dateExpr} as sale_date, SUM(final_amount) as total_sales
                FROM orders
                WHERE created_at >= :start_date
                GROUP BY {$dateExpr}
                ORDER BY sale_date ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':start_date', date('Y-m-d H:i:s', strtotime('-' . max(0, $days) . ' days')));
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSalesByDateRange(string $startDate, string $endDate): array {
        $dateExpr = Db::isPostgres($this->db) ? "CAST(created_at AS DATE)" : "DATE(created_at)";
        $sql = "SELECT {$dateExpr} as sale_date, SUM(final_amount) as total_sales
                FROM orders
                WHERE created_at BETWEEN :start_date AND :end_date
                GROUP BY {$dateExpr}
                ORDER BY sale_date ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':start_date' => $startDate . ' 00:00:00', ':end_date' => $endDate . ' 23:59:59']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentOrders(int $limit = 5): array {
        $sql = "SELECT id, order_number, customer_name, final_amount, status, order_source, created_at
                FROM orders
                ORDER BY created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function generateOrderNumber(): string
    {
        $datePart = date('Ymd');
        $prefix = 'INV-' . $datePart . '-';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE created_at BETWEEN :today_start AND :today_end");
        $stmt->execute([
            ':today_start' => date('Y-m-d 00:00:00'),
            ':today_end' => date('Y-m-d 23:59:59'),
        ]);
        $running = (int)$stmt->fetchColumn() + 1;
        return $prefix . str_pad((string)$running, 4, '0', STR_PAD_LEFT);
    }
}
