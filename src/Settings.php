<?php
class Settings {
    private PDO $db;
    private array $cache = [];

    public function __construct(PDO $db) { $this->db = $db; }

    public function get(string $key, $default = null) {
        if (isset($this->cache[$key])) return $this->cache[$key];
        $stmt = $this->db->prepare("SELECT v FROM settings WHERE k = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $val = $row ? $row['v'] : $default;
        $this->cache[$key] = $val;
        return $val;
    }

    public function set(string $key, ?string $value): void {
        $sql = Db::isPostgres($this->db)
            ? "INSERT INTO settings(k, v) VALUES(:k, :v) ON CONFLICT (k) DO UPDATE SET v = EXCLUDED.v"
            : "INSERT INTO settings(k, v) VALUES(:k, :v) ON DUPLICATE KEY UPDATE v = VALUES(v)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':k' => $key, ':v' => $value]);
        $this->cache[$key] = $value;
    }

    public function all(): array {
        $stmt = $this->db->query("SELECT k, v FROM settings");
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $r) { $out[$r['k']] = $r['v']; }
        return $out;
    }

    public function getThemeSetting(string $key, $default = null) {
        if (isset($this->cache['theme_' . $key])) return $this->cache['theme_' . $key];
        $stmt = $this->db->prepare("SELECT setting_value FROM theme_settings WHERE setting_name = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $val = $row ? $row['setting_value'] : $default;
        $this->cache['theme_' . $key] = $val;
        return $val;
    }

    public function setThemeSetting(string $key, string $value): void {
        $sql = Db::isPostgres($this->db)
            ? "INSERT INTO theme_settings(setting_name, setting_value) VALUES(:setting_name, :setting_value) ON CONFLICT (setting_name) DO UPDATE SET setting_value = EXCLUDED.setting_value"
            : "INSERT INTO theme_settings(setting_name, setting_value) VALUES(:setting_name, :setting_value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':setting_name' => $key, ':setting_value' => $value]);
        $this->cache['theme_' . $key] = $value;
    }

    public function getAllThemeSettings(): array {
        $stmt = $this->db->query("SELECT setting_name, setting_value FROM theme_settings");
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $r) { $out[$r['setting_name']] = $r['setting_value']; }
        return $out;
    }
}
