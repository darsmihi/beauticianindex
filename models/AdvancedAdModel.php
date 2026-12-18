<?php
// ============================================================
// models/AdvancedAdModel.php
// ============================================================

class AdvancedAdModel {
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

    /** Raw active ads (cached in memory + object cache) */
    public function getActive(): array {
        if (self::$activeCache !== null) {
            return self::$activeCache;
        }
        if (function_exists('cacheGet')) {
            $cached = cacheGet('advanced_ads_active');
            if (is_array($cached)) {
                self::$activeCache = $cached;
                return $cached;
            }
        }
        self::$activeCache = $this->db->query(
            'SELECT * FROM advanced_ads_tbl WHERE is_active = 1 ORDER BY sort_order ASC, ad_id ASC'
        )->fetchAll();
        if (function_exists('cacheSet')) {
            cacheSet('advanced_ads_active', self::$activeCache);
        }
        return self::$activeCache;
    }

    /** Active ads returned in deterministic per-session order without mutating global mt_srand() */
    public function getActiveRandomized(): array {
        $ads = $this->getActive();
        if (count($ads) <= 1) {
            return $ads;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!isset($_SESSION['adv_ad_seed'])) {
                $_SESSION['adv_ad_seed'] = random_int(1, 2147483647);
            }
            $seed = (int)$_SESSION['adv_ad_seed'];
        } else {
            // Deterministic fallback for stateless contexts
            $seed = (int)date('YmdH');
        }

        usort($ads, static function (array $a, array $b) use ($seed): int {
            $ha = crc32($seed . '_' . ($a['ad_id'] ?? 0));
            $hb = crc32($seed . '_' . ($b['ad_id'] ?? 0));
            return $ha <=> $hb;
        });

        return $ads;
    }

    /** All ads for admin (ordered by sort_order ASC) */
    public function getAll(): array {
        return $this->db->query(
            'SELECT * FROM advanced_ads_tbl ORDER BY sort_order ASC, ad_id ASC'
        )->fetchAll();
    }

    /** Single ad by ID */
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare(
            'SELECT * FROM advanced_ads_tbl WHERE ad_id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Insert a new ad */
    public function create(array $data): int {
        $stmt = $this->db->prepare('
            INSERT INTO advanced_ads_tbl
              (image, mobile_image, link, is_active, sort_order)
            VALUES (?,?,?,?,?)
        ');
        $stmt->execute([
            $data['image'],
            $data['mobile_image'] ?? null,
            $data['link']         ?? null,
            $data['is_active']    ?? 1,
            $data['sort_order']   ?? 0,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->invalidateCache();
        return $id;
    }

    /** Update fields (image + mobile_image optional) */
    public function update(int $id, array $data): bool {
        if (!empty($data['image'])) {
            $stmt = $this->db->prepare('
                UPDATE advanced_ads_tbl
                SET image=?, mobile_image=?, link=?, is_active=?, sort_order=?
                WHERE ad_id=?
            ');
            $res = $stmt->execute([
                $data['image'],
                $data['mobile_image'] ?? null,
                $data['link']         ?? null,
                $data['is_active']    ?? 1,
                $data['sort_order']   ?? 0,
                $id,
            ]);
            $this->invalidateCache();
            return $res;
        }

        $stmt = $this->db->prepare('
            UPDATE advanced_ads_tbl
            SET mobile_image=?, link=?, is_active=?, sort_order=?
            WHERE ad_id=?
        ');
        $res = $stmt->execute([
            $data['mobile_image'] ?? null,
            $data['link']         ?? null,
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
            'UPDATE advanced_ads_tbl SET is_active = 1 - is_active WHERE ad_id = ?'
        );
        $res = $stmt->execute([$id]);
        $this->invalidateCache();
        return $res;
    }

    /** Set sort_order for a single ad */
    public function updateOrder(int $id, int $order): bool {
        $stmt = $this->db->prepare(
            'UPDATE advanced_ads_tbl SET sort_order = ? WHERE ad_id = ?'
        );
        $res = $stmt->execute([$order, $id]);
        $this->invalidateCache();
        return $res;
    }

    /** Delete an ad record */
    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM advanced_ads_tbl WHERE ad_id = ?');
        $res  = $stmt->execute([$id]);
        $this->invalidateCache();
        return $res;
    }
}
