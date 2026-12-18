<?php
// ============================================================
// models/ProductModel.php
// ============================================================

require_once BASE_PATH . 'config/db_config.php';

class ProductModel {
    private PDO $db;
    private static ?array $activeCache = null;

    public function __construct() {
        $this->db = getDB();
    }

    private function invalidateCache(): void {
        self::$activeCache = null;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
    }

    public function getAll(bool $activeOnly = false): array {
        if ($activeOnly) {
            if (self::$activeCache !== null) {
                return self::$activeCache;
            }
            if (function_exists('cacheGet')) {
                $cached = cacheGet('products_active');
                if (is_array($cached)) {
                    self::$activeCache = $cached;
                    return $cached;
                }
            }
        }
        $sql = "SELECT * FROM products_tbl";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY created_at DESC";
        $rows = $this->db->query($sql)->fetchAll();
        if ($activeOnly) {
            self::$activeCache = $rows;
            if (function_exists('cacheSet')) {
                cacheSet('products_active', $rows);
            }
        }
        return $rows;
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM products_tbl WHERE product_id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int {
        $sql = "INSERT INTO products_tbl 
                (name, price, image, buy_link, phone, whatsapp, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['name'],
            $data['price'],
            $data['image'],
            $data['buy_link'],
            $data['phone'] ?? null,
            $data['whatsapp'] ?? null,
            $data['is_active'] ?? 1
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->invalidateCache();
        return $id;
    }

    public function update(int $id, array $data): bool {
        $fields = [];
        $values = [];
        
        $allowed = ['name', 'price', 'image', 'buy_link', 'phone', 'whatsapp', 'is_active'];
        
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        
        if (empty($fields)) return false;
        
        $values[] = $id;
        $sql = "UPDATE products_tbl SET " . implode(', ', $fields) . " WHERE product_id = ?";
        
        $stmt = $this->db->prepare($sql);
        $res  = $stmt->execute($values);
        $this->invalidateCache();
        return $res;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM products_tbl WHERE product_id = ?");
        $res  = $stmt->execute([$id]);
        $this->invalidateCache();
        return $res;
    }

    public function toggleActive(int $id): bool {
        $stmt = $this->db->prepare("UPDATE products_tbl SET is_active = NOT is_active WHERE product_id = ?");
        $res  = $stmt->execute([$id]);
        $this->invalidateCache();
        return $res;
    }
}
