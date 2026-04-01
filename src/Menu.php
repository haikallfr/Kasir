<?php
class Menu {
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    // Categories
    public function categories(): array {
        $stmt = $this->db->query("SELECT * FROM categories ORDER BY name ASC");
        return $stmt->fetchAll();
    }
    public function createCategory(string $name, int $active = 1): int {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($name)));

        // Check if slug exists
        $stmt = $this->db->prepare("SELECT id FROM categories WHERE slug = ?");
        $stmt->execute([$slug]);
        $existing = $stmt->fetch();
        if ($existing) {
            return (int)$existing['id'];
        }

        $stmt = $this->db->prepare("INSERT INTO categories(name, slug, active) VALUES(:name, :slug, :active)");
        return Db::insertAndReturnId($this->db, "INSERT INTO categories(name, slug, active) VALUES(:name, :slug, :active)", [
            ':name'=>$name,
            ':slug'=>$slug,
            ':active'=>$active,
        ]);
    }

    // Menu Items
    public function listItems(?string $q = null, ?int $cat = null, ?int $active = null, bool $includeDailyStock = false): array {
        $sql = "SELECT mi.*, c.name AS category_name";
        $join = " FROM menu_items mi LEFT JOIN categories c ON c.id = mi.category_id";
        $where = " WHERE mi.is_deleted = 0";
        $params = [];

        if ($includeDailyStock) {
            $today = date('Y-m-d');
            $join .= " LEFT JOIN daily_menu_stock dms ON dms.menu_item_id = mi.id AND dms.stock_date = :today_date";
            $sql .= ", dms.initial_stock, dms.current_stock";
            $params[':today_date'] = $today;
        }

        if ($q) {
            $where .= " AND (mi.name LIKE :q_name OR mi.sku LIKE :q_sku)";
            $params[':q_name'] = '%' . $q . '%';
            $params[':q_sku'] = '%' . $q . '%';
        }
        if ($cat) { $where .= " AND mi.category_id = :cat"; $params[':cat'] = $cat; }

        // Adjust active filter based on daily stock
        if ($active !== null) {
            if ($active === 1 && $includeDailyStock) {
                $where .= " AND mi.active = 1"; // Removed dms.current_stock > 0
            } else {
                $where .= " AND mi.active = :active_status";
                $params[':active_status'] = $active;
            }
        }

        $sql .= $join . $where . " ORDER BY mi.updated_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findItem(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM menu_items WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function saveItem(array $data, ?int $id = null): int {
        // Allowed keys
        $fields = [
            'sku','name','description','category_id','price','price_mode',
            'apply_tax','apply_service','active','image_path'
        ];
        $payload = [];
        foreach ($fields as $f) {
            $payload[$f] = $data[$f] ?? null;
        }
        $payload['category_id'] = $payload['category_id'] ? (int)$payload['category_id'] : null;
        $payload['price'] = isset($payload['price']) ? (float)$payload['price'] : 0;
        $payload['apply_tax'] = isset($payload['apply_tax']) ? (int)!!$payload['apply_tax'] : 0;
        $payload['apply_service'] = isset($payload['apply_service']) ? (int)!!$payload['apply_service'] : 0;
        $payload['active'] = isset($payload['active']) ? (int)!!$payload['active'] : 1;
        $payload['now'] = Db::currentTimestamp();

        if ($id) {
            $sql = "UPDATE menu_items SET sku=:sku, name=:name, description=:description, category_id=:category_id,
                    price=:price, price_mode=:price_mode, apply_tax=:apply_tax, apply_service=:apply_service,
                    active=:active, image_path=:image_path, updated_at=:now WHERE id=:id";
            $payload['id'] = $id;
        } else {
            $sql = "INSERT INTO menu_items(sku,name,description,category_id,price,price_mode,apply_tax,apply_service,active,image_path,created_at,updated_at)
                    VALUES(:sku,:name,:description,:category_id,:price,:price_mode,:apply_tax,:apply_service,:active,:image_path,:now,:now)";
        }

        if ($id) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($payload);
            return $id;
        }

        return Db::insertAndReturnId($this->db, $sql, $payload);
    }

    public function deleteItem(int $id): bool {
        $stmt = $this->db->prepare("UPDATE menu_items SET is_deleted = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function updateAvailability(int $id, int $is_available): bool {
        $stmt = $this->db->prepare("UPDATE menu_items SET is_available = ?, updated_at = ? WHERE id = ?");
        return $stmt->execute([$is_available, Db::currentTimestamp(), $id]);
    }

    public function getDailyStock(int $menuItemId, string $date): ?array {
        $stmt = $this->db->prepare("SELECT * FROM daily_menu_stock WHERE menu_item_id = ? AND stock_date = ?");
        $stmt->execute([$menuItemId, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateDailyStock(int $menuItemId, string $date, int $initialStock, int $currentStock): bool {
        $now = Db::currentTimestamp();
        $sql = Db::isPostgres($this->db)
            ? "INSERT INTO daily_menu_stock (menu_item_id, stock_date, initial_stock, current_stock, created_at, updated_at)
               VALUES (?, ?, ?, ?, ?, ?)
               ON CONFLICT (menu_item_id, stock_date)
               DO UPDATE SET initial_stock = EXCLUDED.initial_stock, current_stock = EXCLUDED.current_stock, updated_at = EXCLUDED.updated_at"
            : "INSERT INTO daily_menu_stock (menu_item_id, stock_date, initial_stock, current_stock, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE initial_stock = VALUES(initial_stock), current_stock = VALUES(current_stock), updated_at = VALUES(updated_at)";

        $params = [$menuItemId, $date, $initialStock, $currentStock, $now, $now];

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function setStock(int $menuItemId, int $stock): bool
    {
        $today = date('Y-m-d');
        $this->updateDailyStock($menuItemId, $today, $stock, $stock);
        // Also set the general availability status
        return $this->updateAvailability($menuItemId, $stock > 0 ? 1 : 0);
    }

    public function setUnlimitedStock(int $menuItemId): bool
    {
        $today = date('Y-m-d');
        // Set daily stock to -1 to indicate unlimited for today
        $this->updateDailyStock($menuItemId, $today, -1, -1);
        // Also set the general availability status to -1
        return $this->updateAvailability($menuItemId, -1);
    }

    public function decrementStock(int $menuItemId, int $quantity): bool {
        $today = date('Y-m-d');
        $stmt = $this->db->prepare("UPDATE daily_menu_stock
            SET current_stock = CASE
                WHEN current_stock < 0 THEN current_stock
                ELSE GREATEST(0, current_stock - ?)
            END
            WHERE menu_item_id = ? AND stock_date = ?");
        return $stmt->execute([$quantity, $menuItemId, $today]);
    }

    public function incrementStock(int $menuItemId, int $quantity): bool
    {
        $today = date('Y-m-d');
        $stmt = $this->db->prepare("UPDATE daily_menu_stock
            SET current_stock = CASE
                WHEN current_stock < 0 THEN current_stock
                ELSE current_stock + ?
            END
            WHERE menu_item_id = ? AND stock_date = ?");
        return $stmt->execute([$quantity, $menuItemId, $today]);
    }
}
