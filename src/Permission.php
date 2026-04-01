<?php
class Permission {
    private PDO $db;
    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function getRolePermissions(string $role): array {
        $stmt = $this->db->prepare("SELECT page FROM role_permissions WHERE role = ?");
        $stmt->execute([$role]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function hasPermission(string $role, string $page): bool {
        $stmt = $this->db->prepare("SELECT 1 FROM role_permissions WHERE role = ? AND page = ?");
        $stmt->execute([$role, $page]);
        return $stmt->fetchColumn() !== false;
    }

    public function setPermissions(string $role, array $pages): void {
        // First, delete all existing permissions for the role
        $deleteStmt = $this->db->prepare("DELETE FROM role_permissions WHERE role = ?");
        $deleteStmt->execute([$role]);

        // Then, insert the new permissions
        if (!empty($pages)) {
            $insertStmt = $this->db->prepare("INSERT INTO role_permissions (role, page) VALUES (?, ?)");
            foreach ($pages as $page) {
                $insertStmt->execute([$role, $page]);
            }
        }
    }

    public function getUserPermissions(int $userId): array {
        try {
            $stmt = $this->db->prepare("SELECT page FROM user_permissions WHERE user_id = ?");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            // If table doesn't exist, return empty
            return [];
        }
    }

    public function hasUserPermission(int $userId, string $page): bool {
        $stmt = $this->db->prepare("SELECT 1 FROM user_permissions WHERE user_id = ? AND page = ?");
        $stmt->execute([$userId, $page]);
        return $stmt->fetchColumn() !== false;
    }

    public function setUserPermissions(int $userId, array $pages): void {
        // First, delete all existing permissions for the user
        $deleteStmt = $this->db->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $deleteStmt->execute([$userId]);

        // Then, insert the new permissions
        if (!empty($pages)) {
            $insertStmt = $this->db->prepare("INSERT INTO user_permissions (user_id, page) VALUES (?, ?)");
            foreach ($pages as $page) {
                $insertStmt->execute([$userId, $page]);
            }
        }
    }

    public function getAllUsersWithRole(string $role): array {
        $stmt = $this->db->prepare("SELECT id, name, email FROM users WHERE role = ?");
        $stmt->execute([$role]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
