<?php
// ============================================================
// models/AdModel.php
// ============================================================

class AdModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    private static ?array $activeCache = null;

    private function invalidateCache(): void {
        self::$activeCache = null;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
    }

    /** Active ads ordered by sort_order ASC (frontend carousel) */
    public function getActive(): array {
        if (self::$activeCache !== null) {
            return self::$activeCache;
        }
        $cached = cacheGet('ads_active');
        if ($cached !== null) {
            self::$activeCache = $cached;
            return $cached;
        }
        self::$activeCache = $this->db->query(
            'SELECT * FROM ads_tbl WHERE is_active = 1 ORDER BY sort_order ASC, ad_id ASC'
        )->fetchAll();
        cacheSet('ads_active', self::$activeCache);
        return self::$activeCache;
    }

    /** All ads for admin (ordered by sort_order ASC) */
    public function getAll(): array {
        return $this->db->query(
            'SELECT * FROM ads_tbl ORDER BY sort_order ASC, ad_id ASC'
        )->fetchAll();
    }

    /** Single ad by ID */
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare(
            'SELECT * FROM ads_tbl WHERE ad_id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Insert a new ad */
    public function create(array $data): int {
        $stmt = $this->db->prepare('
            INSERT INTO ads_tbl
              (title, description, image, mobile_image, link, cta_text, cta_url, is_active, sort_order)
            VALUES (?,?,?,?,?,?,?,?,?)
        ');
        $stmt->execute([
            $data['title']        ?? null,
            $data['description']  ?? null,
            $data['image'],
            $data['mobile_image'] ?? null,
            $data['link']         ?? null,
            $data['cta_text']     ?? null,
            $data['cta_url']      ?? null,
            $data['is_active']    ?? 1,
            $data['sort_order']   ?? 0,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->invalidateCache();
        return $id;
    }

    /** Update all text fields (image + mobile_image optional — pass null to keep existing) */
    public function update(int $id, array $data): bool {
        // Always update mobile_image (can be set, cleared, or left as passed-in value)
        if (!empty($data['image'])) {
            $stmt = $this->db->prepare('
                UPDATE ads_tbl
                SET title=?, description=?, image=?, mobile_image=?, link=?, cta_text=?, cta_url=?, is_active=?, sort_order=?
                WHERE ad_id=?
            ');
            $res = $stmt->execute([
                $data['title']        ?? null,
                $data['description']  ?? null,
                $data['image'],
                $data['mobile_image'] ?? null,
                $data['link']         ?? null,
                $data['cta_text']     ?? null,
                $data['cta_url']      ?? null,
                $data['is_active']    ?? 1,
                $data['sort_order']   ?? 0,
                $id,
            ]);
            $this->invalidateCache();
            return $res;
        }

        // No desktop image change — update everything else including mobile_image
        $stmt = $this->db->prepare('
            UPDATE ads_tbl
            SET title=?, description=?, mobile_image=?, link=?, cta_text=?, cta_url=?, is_active=?, sort_order=?
            WHERE ad_id=?
        ');
        $res = $stmt->execute([
            $data['title']        ?? null,
            $data['description']  ?? null,
            $data['mobile_image'] ?? null,
            $data['link']         ?? null,
            $data['cta_text']     ?? null,
            $data['cta_url']      ?? null,
            $data['is_active']    ?? 1,
            $data['sort_order']   ?? 0,
            $id,
        ]);
        $this->invalidateCache();
        return $res;
    }

    /** Toggle is_active for a single ad */
    public function toggleActive(int $id): bool {
        $stmt = $this->db->prepare(
            'UPDATE ads_tbl SET is_active = 1 - is_active WHERE ad_id = ?'
        );
        $res = $stmt->execute([$id]);
        $this->invalidateCache();
        return $res;
    }

    /** Set sort_order for a single ad */
    public function updateOrder(int $id, int $order): bool {
        $stmt = $this->db->prepare(
            'UPDATE ads_tbl SET sort_order = ? WHERE ad_id = ?'
        );
        $res = $stmt->execute([$order, $id]);
        $this->invalidateCache();
        return $res;
    }

    /** Delete an ad record (caller responsible for file cleanup) */
    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM ads_tbl WHERE ad_id = ?');
        $res  = $stmt->execute([$id]);
        $this->invalidateCache();
        return $res;
    }
}
