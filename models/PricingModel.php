<?php
// ============================================================
// models/PricingModel.php
// ============================================================

class PricingModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    // ── Plans ──────────────────────────────────────────
    public function getActivePlan(): ?array {
        // Find the active default plan
        $stmt = $this->db->query("SELECT * FROM listing_plans_tbl WHERE is_active = 1 LIMIT 1");
        return $stmt->fetch() ?: null;
    }

    public function getPlan(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM listing_plans_tbl WHERE plan_id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function updatePlan(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE listing_plans_tbl 
            SET name = ?, description = ?, base_price = ?, duration_days = ?, is_active = ? 
            WHERE plan_id = ?
        ");
        $res = $stmt->execute([
            $data['name'], 
            $data['description'] ?? null, 
            $data['base_price'], 
            $data['duration_days'], 
            $data['is_active'], 
            $id
        ]);
        if ($res && function_exists('cacheInvalidateAll')) cacheInvalidateAll();
        return $res;
    }

    // ── Promotions ─────────────────────────────────────
    public function getActivePromotion(): ?array {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            SELECT * FROM promotional_offers_tbl 
            WHERE is_active = 1 
              AND (start_date IS NULL OR start_date <= ?)
              AND (end_date IS NULL OR end_date >= ?)
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$now, $now]);
        return $stmt->fetch() ?: null;
    }

    public function getAllPromotions(): array {
        $stmt = $this->db->query("SELECT * FROM promotional_offers_tbl ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    public function createPromotion(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO promotional_offers_tbl (name, discount_type, discount_value, start_date, end_date, is_active)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['name'], 
            $data['discount_type'], 
            $data['discount_value'], 
            $data['start_date'] ?: null, 
            $data['end_date'] ?: null, 
            $data['is_active']
        ]);
        $id = (int)$this->db->lastInsertId();
        if (function_exists('cacheInvalidateAll')) cacheInvalidateAll();
        return $id;
    }

    public function updatePromotion(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE promotional_offers_tbl 
            SET name = ?, discount_type = ?, discount_value = ?, start_date = ?, end_date = ?, is_active = ?
            WHERE offer_id = ?
        ");
        $res = $stmt->execute([
            $data['name'], 
            $data['discount_type'], 
            $data['discount_value'], 
            $data['start_date'] ?: null, 
            $data['end_date'] ?: null, 
            $data['is_active'], 
            $id
        ]);
        if ($res && function_exists('cacheInvalidateAll')) cacheInvalidateAll();
        return $res;
    }

    // ── Coupons ────────────────────────────────────────
    public function getValidCoupon(string $code): ?array {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare("
            SELECT * FROM coupons_tbl 
            WHERE code = ? AND is_active = 1 
              AND (expiry_date IS NULL OR expiry_date >= ?)
            LIMIT 1
        ");
        $stmt->execute([$code, $now]);
        $coupon = $stmt->fetch();

        if ($coupon) {
            if (!empty($coupon['max_usage']) && $coupon['used_count'] >= $coupon['max_usage']) {
                return null; // Limit reached
            }
            return $coupon;
        }
        return null;
    }

    public function getAllCoupons(): array {
        $stmt = $this->db->query("SELECT * FROM coupons_tbl ORDER BY created_at DESC");
        return $stmt->fetchAll();
    }

    public function createCoupon(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO coupons_tbl (code, discount_type, discount_value, max_usage, expiry_date, is_active, is_auto_gen)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            strtoupper($data['code']), 
            $data['discount_type'], 
            $data['discount_value'], 
            $data['max_usage'] ?: null, 
            $data['expiry_date'] ?: null, 
            $data['is_active'], 
            $data['is_auto_gen'] ?? 0
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateCoupon(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE coupons_tbl 
            SET code = ?, discount_type = ?, discount_value = ?, max_usage = ?, expiry_date = ?, is_active = ?, is_auto_gen = ?
            WHERE coupon_id = ?
        ");
        return $stmt->execute([
            strtoupper($data['code']), 
            $data['discount_type'], 
            $data['discount_value'], 
            $data['max_usage'] ?: null, 
            $data['expiry_date'] ?: null, 
            $data['is_active'], 
            $data['is_auto_gen'] ?? 0,
            $id
        ]);
    }

    public function deleteCoupon(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM coupons_tbl WHERE coupon_id = ?");
        $res = $stmt->execute([$id]);
        if ($res && function_exists('cacheInvalidateAll')) cacheInvalidateAll();
        return $res;
    }

    public function deletePromotion(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM promotional_offers_tbl WHERE offer_id = ?");
        $res  = $stmt->execute([$id]);
        if ($res && function_exists('cacheInvalidateAll')) cacheInvalidateAll();
        return $res;
    }

    public function recordCouponUsage(string $code): bool {
        $stmt = $this->db->prepare("
            UPDATE coupons_tbl
            SET used_count = used_count + 1
            WHERE code = ?
              AND (max_usage IS NULL OR used_count < max_usage)
        ");
        $stmt->execute([strtoupper(trim($code))]);
        return $stmt->rowCount() > 0;
    }

    // ── Core Engine logic ──────────────────────────────
    public function calculateFinalPrice(?string $couponCode = null): array {
        $plan = $this->getActivePlan();
        
        if ($plan) {
            $basePrice = (int)$plan['base_price'];
            $planName = $plan['name'];
            $duration = (int)$plan['duration_days'];
        } else {
            // Fallback to constants if DB fails or record is missing
            $basePrice = defined('LISTING_FEE_PAISE') ? LISTING_FEE_PAISE : 299900;
            $planName = 'Standard Plan';
            $duration = 365;
        }

        $finalPrice = $basePrice;
        $applied = 'none';
        $couponError = null;
        $validCoupon = null;
        $activePromo = $this->getActivePromotion();

        // 1. Promotions (Applied automatically if active)
        if ($activePromo) {
            $applied = 'promotion';
            $finalPrice = $this->applyDiscount($basePrice, $activePromo);
        }

        // 2. Coupons (Overrides promo if valid)
        if (!empty($couponCode)) {
            $couponCode = strtoupper(trim($couponCode));
            $couponInfo = $this->getValidCoupon($couponCode);
            if ($couponInfo) {
                $applied = 'coupon';
                $validCoupon = $couponInfo;
                $finalPrice = $this->applyDiscount($basePrice, $couponInfo);
            } else {
                $couponError = 'Invalid Coupon Code';
            }
        }

        // Floor at zero
        $finalPrice = max(0, $finalPrice);
        $discountAmount = max(0, $basePrice - $finalPrice);

        return [
            'plan_name' => $planName,
            'duration_days' => $duration,
            'original_amount' => $basePrice,
            'final_amount' => $finalPrice,
            'discount' => $discountAmount,
            'applied' => $applied,
            'coupon_code' => $validCoupon ? $validCoupon['code'] : null,
            'active_promo_name' => $activePromo ? $activePromo['name'] : null,
            'active_promo' => $activePromo,
            'error' => $couponError
        ];
    }

    private function applyDiscount(int $base, array $offer): int {
        $type = $offer['discount_type'];
        $val = (int)$offer['discount_value'];

        if ($type === 'override') {
            return $val;
        } elseif ($type === 'fixed') {
            return $base - $val;
        } elseif ($type === 'percentage') {
            return (int)round($base * (100 - $val) / 100);
        }
        return $base;
    }
    
    // ── Analytics ──────────────────────────────────────
    public function getAnalytics(): array {
        $now = date('Y-m-d H:i:s');
        $totalRev = $this->db->query("SELECT SUM(amount) FROM payments_tbl WHERE status = 'paid'")->fetchColumn() ?: 0;
        
        $activePromosCount = $this->db->prepare("SELECT COUNT(*) FROM promotional_offers_tbl WHERE is_active = 1 AND (end_date IS NULL OR end_date >= ?)");
        $activePromosCount->execute([$now]);
        $activePromosCount = $activePromosCount->fetchColumn();
        
        $expiredPromosCount = $this->db->prepare("SELECT COUNT(*) FROM promotional_offers_tbl WHERE (end_date IS NOT NULL AND end_date < ?) OR is_active = 0");
        $expiredPromosCount->execute([$now]);
        $expiredPromosCount = $expiredPromosCount->fetchColumn();
        
        $usedCouponsCount = $this->db->query("SELECT SUM(used_count) FROM coupons_tbl")->fetchColumn() ?: 0;
        
        $totalCoupons = $this->db->prepare("SELECT COUNT(*) FROM coupons_tbl WHERE is_active = 1 AND (expiry_date IS NULL OR expiry_date >= ?)");
        $totalCoupons->execute([$now]);
        $totalCoupons = $totalCoupons->fetchColumn() ?: 0;
        
        $flashOffers = $this->db->prepare("SELECT COUNT(*) FROM coupons_tbl WHERE is_active = 1 AND is_auto_gen = 1 AND (expiry_date IS NULL OR expiry_date >= ?)");
        $flashOffers->execute([$now]);
        $flashOffers = $flashOffers->fetchColumn() ?: 0;
        
        return [
            'revenue' => $totalRev / 100, // Show in rupees
            'active_promotions' => $activePromosCount,
            'expired_promotions' => $expiredPromosCount,
            'used_coupons' => $usedCouponsCount,
            'total_coupons' => $totalCoupons,
            'flash_offers' => $flashOffers
        ];
    }
}
