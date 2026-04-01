<?php

class DatabaseSessionHandler implements SessionHandlerInterface
{
    private PDO $db;
    private int $ttl;

    public function __construct(PDO $db, int $ttl = 86400)
    {
        $this->db = $db;
        $this->ttl = $ttl;
    }

    public function open(string $savePath, string $sessionName): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->db->prepare(
            'SELECT payload FROM app_sessions WHERE session_id = :session_id AND expires_at > :now LIMIT 1'
        );
        $stmt->execute([
            ':session_id' => $id,
            ':now' => Db::currentTimestamp(),
        ]);

        $payload = $stmt->fetchColumn();
        return $payload === false ? '' : (string)$payload;
    }

    public function write(string $id, string $data): bool
    {
        $now = time();
        $expiresAt = date('Y-m-d H:i:s', $now + $this->ttl);
        $updatedAt = date('Y-m-d H:i:s', $now);

        $sql = Db::isPostgres($this->db)
            ? 'INSERT INTO app_sessions (session_id, payload, expires_at, updated_at)
               VALUES (:session_id, :payload, :expires_at, :updated_at)
               ON CONFLICT (session_id) DO UPDATE
               SET payload = EXCLUDED.payload,
                   expires_at = EXCLUDED.expires_at,
                   updated_at = EXCLUDED.updated_at'
            : 'REPLACE INTO app_sessions (session_id, payload, expires_at, updated_at)
               VALUES (:session_id, :payload, :expires_at, :updated_at)';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':session_id' => $id,
            ':payload' => $data,
            ':expires_at' => $expiresAt,
            ':updated_at' => $updatedAt,
        ]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM app_sessions WHERE session_id = :session_id');
        return $stmt->execute([':session_id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = $this->db->prepare('DELETE FROM app_sessions WHERE expires_at <= :now');
        $stmt->execute([':now' => Db::currentTimestamp()]);
        return $stmt->rowCount();
    }
}
