<?php
require_once __DIR__ . '/../config/db_config.php';

class PopupModel {
    private PDO $db;
    private static bool $activeLoaded = false;
    private static ?array $activeCache = null;

    public function __construct() {
        $this->db = getDb();
    }

    private function invalidateCache(): void {
        self::$activeLoaded = false;
        self::$activeCache  = null;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
    }

    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM popups ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    public function getActivePopup(): ?array {
        if (self::$activeLoaded) {
            return self::$activeCache;
        }
        if (function_exists('cacheGet')) {
            $cached = cacheGet('popup_active');
            if (is_array($cached) && array_key_exists('popup', $cached)) {
                self::$activeLoaded = true;
                self::$activeCache  = $cached['popup'];
                return self::$activeCache;
            }
        }
        $stmt   = $this->db->query("SELECT * FROM popups WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
        $result = $stmt->fetch() ?: null;
        self::$activeLoaded = true;
        self::$activeCache  = $result;
        if (function_exists('cacheSet')) {
            cacheSet('popup_active', ['popup' => $result]);
        }
        return $result;
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM popups WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO popups (title, image, link, whatsapp_number, is_active)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['title'],
            $data['image'],
            $data['link'] ?? null,
            $data['whatsapp_number'] ?? null,
            $data['is_active'] ?? 0
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->invalidateCache();
        return $id;
    }

    public function update(int $id, array $data): bool {
        $fields = [];
        $values = [];
        
        foreach (['title', 'image', 'link', 'whatsapp_number', 'is_active'] as $col) {
            if (array_key_exists($col, $data)) {
                $fields[] = "$col = ?";
                $values[] = $data[$col];
            }
        }
        
        if (empty($fields)) return false;
        
        $values[] = $id;
        $sql = "UPDATE popups SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $res  = $stmt->execute($values);
        $this->invalidateCache();
        return $res;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM popups WHERE id = ?");
        $res  = $stmt->execute([$id]);
        $this->invalidateCache();
        return $res;
    }

    public function toggleActive(int $id, int $status): bool {
        $stmt = $this->db->prepare("UPDATE popups SET is_active = ? WHERE id = ?");
        $res  = $stmt->execute([$status, $id]);
        $this->invalidateCache();
        return $res;
    }
}
