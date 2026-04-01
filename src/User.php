<?php
class User {
    private PDO $db;
    private Permission $permissionRepo;

    public function __construct(PDO $db, Permission $permissionRepo) {
        $this->db = $db;
        $this->permissionRepo = $permissionRepo;
    }

    // Modified register method to accept username and email
    public function register(string $name, string $username, string $email, string $password, string $role = 'Kasir'): bool {
        if (!in_array($role, ['Owner', 'Kasir'], true)) {
            throw new InvalidArgumentException("Role tidak valid.");
        }

        // Check if email already exists
        $existingUser = $this->findByEmail($email);
        if ($existingUser) {
            // Email already registered
            throw new Exception("Email sudah terdaftar.");
        }

        if ($this->findByUsername($username)) {
            throw new Exception("Username sudah terdaftar.");
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $params = [
            ':name' => $name,
            ':username' => $username,
            ':email' => $email, // Store email for OTP/recovery
            ':password' => $hashedPassword,
            ':role' => $role,
        ];

        $userId = Db::insertAndReturnId(
            $this->db,
            "INSERT INTO users (name, username, email, password, role) VALUES (:name, :username, :email, :password, :role)",
            $params
        );
        $success = $userId > 0;

        if ($success) {
            if ($role === 'Kasir') {
                $defaultKasirPages = ['shift.php', 'kasir.php', 'website_orders.php', 'order_history.php'];
                $this->permissionRepo->setUserPermissions($userId, $defaultKasirPages);
            }
        }
        return $success;
    }

    // Modified login method to use username
    public function login(string $username, string $password): ?array {
        $user = $this->findByUsername($username); // Use findByUsername
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return null;
    }

    // New method to find user by username
    public function findByUsername(string $username): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    // findByEmail remains as is, but its usage might change
    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    // New method to delete a user and their permissions
    public function deleteUser(int $userId): bool {
        try {
            // Start a transaction to ensure atomicity
            $this->db->beginTransaction();

            // Delete user's permissions first
            $this->permissionRepo->setUserPermissions($userId, []); // Passing empty array clears all permissions for the user

            // Then delete the user from the users table
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $success = $stmt->execute([$userId]);

            $this->db->commit();
            return $success;
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log("Error deleting user: " . $e->getMessage());
            return false;
        }
    }

    // New method to update profile picture path
    public function updateProfilePicture(int $userId, ?string $imagePath): bool {
        $stmt = $this->db->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
        return $stmt->execute([$imagePath, $userId]);
    }

    // New method to change user password
    public function changePassword(int $userId, string $newPassword): bool {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hashedPassword, $userId]);
    }

    // New method to update user profile information (name, username, email)
    public function updateProfile(int $userId, string $name, string $username, string $email): bool {
        $name = trim($name);
        $username = trim($username);
        $email = trim($email);

        if ($name === '' || $username === '' || $email === '') {
            throw new InvalidArgumentException('Nama, username, dan email wajib diisi.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $username)) {
            throw new InvalidArgumentException('Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda minus (3-30 karakter).');
        }

        $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ? AND id <> ?");
        $stmt->execute([$username, $userId]);
        if ($stmt->fetch()) {
            throw new InvalidArgumentException('Username sudah digunakan akun lain.');
        }

        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            throw new InvalidArgumentException('Email sudah digunakan akun lain.');
        }

        $stmt = $this->db->prepare("UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?");
        return $stmt->execute([$name, $username, $email, $userId]);
    }
}
