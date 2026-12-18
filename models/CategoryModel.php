<?php
// ============================================================
// models/CategoryModel.php
// ============================================================

class CategoryModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // Memory Object Cache
    private static ?array $allCache = null;

    public function getAll(): array {
        if (self::$allCache !== null) {
            return self::$allCache;
        }
        $cached = cacheGet('categories_all');
        if ($cached !== null) {
            self::$allCache = $cached;
            return $cached;
        }
        self::$allCache = $this->db->query('SELECT * FROM categories_tbl ORDER BY sort_order ASC')->fetchAll();
        cacheSet('categories_all', self::$allCache);
        return self::$allCache;
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT * FROM categories_tbl WHERE category_id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function getBySlug(string $slug): ?array {
        $stmt = $this->db->prepare('SELECT * FROM categories_tbl WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int {
        $slug = slugify($data['name']);
        $stmt = $this->db->prepare('
            INSERT INTO categories_tbl (name, slug, icon, description, sort_order)
            VALUES (:name, :slug, :icon, :description, :sort_order)
        ');
        $stmt->execute([
            ':name'        => $data['name'],
            ':slug'        => $slug,
            ':icon'        => $data['icon'] ?? 'bi-stars',
            ':description' => $data['description'] ?? null,
            ':sort_order'  => $data['sort_order'] ?? 0,
        ]);
        $id = (int)$this->db->lastInsertId();
        self::$allCache = null;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $id;
    }

    public function update(int $id, array $data): bool {
        $slug = slugify($data['name']);
        $stmt = $this->db->prepare('
            UPDATE categories_tbl SET name=:name, slug=:slug, icon=:icon, description=:description, sort_order=:sort_order
            WHERE category_id = :id
        ');
        $res = $stmt->execute([
            ':name'        => $data['name'],
            ':slug'        => $slug,
            ':icon'        => $data['icon'] ?? 'bi-stars',
            ':description' => $data['description'] ?? null,
            ':sort_order'  => $data['sort_order'] ?? 0,
            ':id'          => $id,
        ]);
        self::$allCache = null;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $res;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM categories_tbl WHERE category_id = ?');
        $res = $stmt->execute([$id]);
        self::$allCache = null;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $res;
    }

    public function countListings(int $id): int {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM listings_tbl WHERE category_id = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }
}
