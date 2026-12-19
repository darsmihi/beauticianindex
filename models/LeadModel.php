<?php
// ============================================================
// models/LeadModel.php
// Privacy-safe daily aggregated lead click counter per listing.
// Stores zero visitor IP/email/cookie PII — counts only.
// Fails gracefully if migration 0003 has not been run yet.
// ============================================================

class LeadModel {
    private PDO $db;

    public const CHANNELS = [
        'call'     => 'call_clicks',
        'whatsapp' => 'whatsapp_clicks',
        'map'      => 'map_clicks',
        'website'  => 'website_clicks',
    ];

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Atomically increments a daily lead counter for an active listing.
     */
    public function recordClick(int $listingId, string $channel): bool {
        if ($listingId <= 0 || !isset(self::CHANNELS[$channel])) {
            return false;
        }
        $col = self::CHANNELS[$channel]; // strictly allowlisted column name

        try {
            // Confirm listing exists and is active (never count arbitrary/expired IDs)
            $chk = $this->db->prepare(
                "SELECT 1 FROM listings_tbl WHERE listing_id = ? AND status = ? AND (end_date IS NULL OR end_date >= CURDATE()) LIMIT 1"
            );
            $chk->execute([$listingId, STATUS_ACTIVE]);
            if (!$chk->fetchColumn()) {
                return false;
            }

            $sql = "INSERT INTO listing_leads_daily_tbl (listing_id, lead_date, `{$col}`)
                    VALUES (?, CURDATE(), 1)
                    ON DUPLICATE KEY UPDATE `{$col}` = `{$col}` + 1";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$listingId]);
        } catch (\Throwable $e) {
            // Graceful fallback if migration 0003 hasn't been applied yet
            return false;
        }
    }

    /**
     * Returns 30-day & lifetime lead totals grouped by listing_id for a business owner.
     */
    public function getSummaryForUser(int $userId): array {
        if ($userId <= 0) {
            return [];
        }
        try {
            $since30 = date('Y-m-d', strtotime('-29 days'));
            $stmt = $this->db->prepare("
                SELECT
                    l.listing_id,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since THEN d.call_clicks ELSE 0 END), 0)     AS calls_30d,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since2 THEN d.whatsapp_clicks ELSE 0 END), 0) AS wa_30d,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since3 THEN d.map_clicks ELSE 0 END), 0)    AS maps_30d,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since4 THEN d.website_clicks ELSE 0 END), 0) AS web_30d,
                    COALESCE(SUM(d.call_clicks + d.whatsapp_clicks + d.map_clicks + d.website_clicks), 0) AS total_all
                FROM listings_tbl l
                LEFT JOIN listing_leads_daily_tbl d ON l.listing_id = d.listing_id
                WHERE l.user_id = :uid
                GROUP BY l.listing_id
            ");
            $stmt->execute([
                ':since'  => $since30,
                ':since2' => $since30,
                ':since3' => $since30,
                ':since4' => $since30,
                ':uid'    => $userId,
            ]);
            $out = [];
            foreach ($stmt->fetchAll() as $row) {
                $id = (int)$row['listing_id'];
                $calls = (int)$row['calls_30d'];
                $wa    = (int)$row['wa_30d'];
                $maps  = (int)$row['maps_30d'];
                $web   = (int)$row['web_30d'];
                $out[$id] = [
                    'calls_30d' => $calls,
                    'wa_30d'    => $wa,
                    'maps_30d'  => $maps,
                    'web_30d'   => $web,
                    'total_30d' => $calls + $wa + $maps + $web,
                    'total_all' => (int)$row['total_all'],
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
