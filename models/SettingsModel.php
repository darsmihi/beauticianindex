<?php
// ============================================================
// models/SettingsModel.php
// key/value site settings backed by site_settings_tbl
// ============================================================

class SettingsModel {
    private PDO $db;
    private static array $memCache = [];

    public function __construct() {
        $this->db = getDB();
    }

    public function get(string $key, ?string $default = null): ?string {
        if (array_key_exists($key, self::$memCache)) {
            return self::$memCache[$key] ?? $default;
        }
        $cacheKey = 'setting_' . $key;
        if (function_exists('cacheGet')) {
            $cached = cacheGet($cacheKey);
            if (is_array($cached) && array_key_exists('val', $cached)) {
                self::$memCache[$key] = $cached['val'];
                return $cached['val'] ?? $default;
            }
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT setting_value FROM site_settings_tbl WHERE setting_key = ? LIMIT 1'
            );
            $stmt->execute([$key]);
            $row = $stmt->fetch();
            $val = $row ? $row['setting_value'] : null;
            self::$memCache[$key] = $val;
            if (function_exists('cacheSet')) {
                cacheSet($cacheKey, ['val' => $val]);
            }
            return $val ?? $default;
        } catch (PDOException $e) {
            return $default;
        }
    }

    public function set(string $key, string $value): void {
        $stmt = $this->db->prepare('
            INSERT INTO site_settings_tbl (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = ?
        ');
        $stmt->execute([$key, $value, $value]);
        self::$memCache[$key] = $value;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
    }
}
