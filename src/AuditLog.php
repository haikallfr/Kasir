<?php
class AuditLog {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function log(?int $userId, string $action, string $entityType, ?int $entityId = null, ?string $description = null, array $metadata = []): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, description, metadata_json, ip_address, user_agent, created_at)
             VALUES (:user_id, :action, :entity_type, :entity_id, :description, :metadata_json, :ip_address, :user_agent, :created_at)"
        );

        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':description' => $description,
            ':metadata_json' => !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ':created_at' => Db::currentTimestamp(),
        ]);
    }

    public function getLogs(?int $userId = null, ?string $action = null, ?string $startDate = null, ?string $endDate = null, int $limit = 200): array
    {
        $sql = "SELECT al.*, u.name AS user_name, u.username
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id
                WHERE 1=1";
        $params = [];

        if ($userId) {
            $sql .= " AND al.user_id = :user_id";
            $params[':user_id'] = $userId;
        }

        if ($action) {
            $sql .= " AND al.action = :action";
            $params[':action'] = $action;
        }

        if ($startDate) {
            $sql .= " AND al.created_at >= :start_date";
            $params[':start_date'] = $startDate . ' 00:00:00';
        }

        if ($endDate) {
            $sql .= " AND al.created_at <= :end_date";
            $params[':end_date'] = $endDate . ' 23:59:59';
        }

        $sql .= " ORDER BY al.created_at DESC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActionOptions(): array
    {
        $stmt = $this->db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action ASC");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
