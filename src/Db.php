<?php
class Db {
    public static ?PDO $pdo = null;

    public static function get(): PDO {
        if (self::$pdo === null) {
            [$dsn, $user, $pass] = self::buildConnectionConfig();
            $isPgsql = str_starts_with(strtolower($dsn), 'pgsql:');
            $opts = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // PgBouncer/serverless Postgres is more stable with emulated prepares.
                PDO::ATTR_EMULATE_PREPARES => $isPgsql,
            ];
            self::$pdo = new PDO($dsn, $user, $pass, $opts);
        }
        return self::$pdo;
    }

    public static function driver(?PDO $pdo = null): string
    {
        if ($pdo !== null) {
            return strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        }
        return strtolower((string)DB_DRIVER);
    }

    public static function isPostgres(?PDO $pdo = null): bool
    {
        return self::driver($pdo) === 'pgsql';
    }

    public static function currentTimestamp(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function currentDate(): string
    {
        return date('Y-m-d');
    }

    public static function insertAndReturnId(PDO $pdo, string $sql, array $params = []): int
    {
        if (self::isPostgres($pdo)) {
            $stmt = $pdo->prepare(rtrim($sql, " \t\n\r;") . ' RETURNING id');
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$pdo->lastInsertId();
    }

    private static function buildConnectionConfig(): array
    {
        if (DATABASE_URL !== '') {
            $url = parse_url(DATABASE_URL);
            if ($url && isset($url['scheme'])) {
                $scheme = strtolower((string)$url['scheme']);
                $host = $url['host'] ?? DB_HOST;
                $port = $url['port'] ?? null;
                $dbName = ltrim((string)($url['path'] ?? ''), '/');
                $user = $url['user'] ?? DB_USER;
                $pass = $url['pass'] ?? DB_PASS;

                if (in_array($scheme, ['postgres', 'postgresql', 'pgsql'], true)) {
                    $dsn = 'pgsql:host=' . $host . ';dbname=' . $dbName;
                    if ($port) {
                        $dsn .= ';port=' . $port;
                    }
                    return [$dsn, $user, $pass];
                }
            }
        }

        $driver = strtolower((string)DB_DRIVER);
        if ($driver === 'pgsql' || $driver === 'postgres' || $driver === 'postgresql') {
            $dsn = 'pgsql:host=' . DB_HOST . ';dbname=' . DB_NAME;
            if (DB_PORT !== '') {
                $dsn .= ';port=' . DB_PORT;
            }
            return [$dsn, DB_USER, DB_PASS];
        }

        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        if (DB_PORT !== '') {
            $dsn .= ';port=' . DB_PORT;
        }
        return [$dsn, DB_USER, DB_PASS];
    }
}
