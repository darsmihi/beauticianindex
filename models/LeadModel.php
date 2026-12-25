<?php
// ============================================================
// models/LeadModel.php
// Privacy-safe daily aggregated lead click counter per listing.
// Stores zero visitor IP/email/cookie PII — counts only.
// Fails gracefully if migration 0003 has not been run yet.
// ============================================================

class LeadModel {
    private PDO $db;
    private static array $schemaCap = [];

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
     * Checks whether listing_leads_daily_tbl & its view_count column exist.
     * On MySQL, lazily ensures view_count column exists if table already exists.
     */
    private function capabilities(): array {
        $id = spl_object_id($this->db);
        if (isset(self::$schemaCap[$id])) {
            return self::$schemaCap[$id];
        }

        $driver = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $hasTable = false;
        $hasViewCount = false;

        try {
            if ($driver === 'sqlite') {
                $t = $this->db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='listing_leads_daily_tbl' LIMIT 1")->fetchColumn();
                $hasTable = (bool)$t;
                if ($hasTable) {
                    foreach ($this->db->query("PRAGMA table_info('listing_leads_daily_tbl')")->fetchAll() as $col) {
                        if (($col['name'] ?? '') === 'view_count') {
                            $hasViewCount = true;
                            break;
                        }
                    }
                }
            } else {
                $t = $this->db->query("SHOW TABLES LIKE 'listing_leads_daily_tbl'")->fetchColumn();
                $hasTable = (bool)$t;
                if ($hasTable) {
                    $c = $this->db->query("SHOW COLUMNS FROM `listing_leads_daily_tbl` LIKE 'view_count'")->fetchColumn();
                    if ($c) {
                        $hasViewCount = true;
                    } else {
                        try {
                            $this->db->exec("ALTER TABLE `listing_leads_daily_tbl` ADD COLUMN `view_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `website_clicks`");
                            $hasViewCount = true;
                        } catch (\Throwable $e) {
                            $hasViewCount = false;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            $hasTable = false;
            $hasViewCount = false;
        }

        self::$schemaCap[$id] = ['table' => $hasTable, 'view_count' => $hasViewCount];
        return self::$schemaCap[$id];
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

            $driver = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $sql = "INSERT INTO listing_leads_daily_tbl (listing_id, lead_date, {$col})
                        VALUES (?, CURDATE(), 1)
                        ON CONFLICT(listing_id, lead_date) DO UPDATE SET {$col} = {$col} + 1";
            } else {
                $sql = "INSERT INTO listing_leads_daily_tbl (listing_id, lead_date, `{$col}`)
                        VALUES (?, CURDATE(), 1)
                        ON DUPLICATE KEY UPDATE `{$col}` = `{$col}` + 1";
            }
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$listingId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Atomically records a daily customer view for an active listing.
     */
    public function recordView(int $listingId): bool {
        if ($listingId <= 0) {
            return false;
        }
        $cap = $this->capabilities();
        if (!$cap['table'] || !$cap['view_count']) {
            return false;
        }

        try {
            $chk = $this->db->prepare(
                "SELECT 1 FROM listings_tbl WHERE listing_id = ? AND status = ? AND (end_date IS NULL OR end_date >= CURDATE()) LIMIT 1"
            );
            $chk->execute([$listingId, STATUS_ACTIVE]);
            if (!$chk->fetchColumn()) {
                return false;
            }

            $driver = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $sql = "INSERT INTO listing_leads_daily_tbl (listing_id, lead_date, view_count)
                        VALUES (?, CURDATE(), 1)
                        ON CONFLICT(listing_id, lead_date) DO UPDATE SET view_count = view_count + 1";
            } else {
                $sql = "INSERT INTO listing_leads_daily_tbl (listing_id, lead_date, `view_count`)
                        VALUES (?, CURDATE(), 1)
                        ON DUPLICATE KEY UPDATE `view_count` = `view_count` + 1";
            }
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$listingId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Returns lifetime views, lead interactions, and combined customer engagement for a listing.
     */
    public function getListingEngagement(int $listingId): array {
        $empty = ['views' => 0, 'interactions' => 0, 'total_engagement' => 0];
        if ($listingId <= 0) return $empty;

        $cap = $this->capabilities();
        if (!$cap['table']) return $empty;

        $viewExpr = $cap['view_count'] ? 'COALESCE(SUM(view_count), 0)' : '0';
        try {
            $stmt = $this->db->prepare("
                SELECT
                    {$viewExpr} AS total_views,
                    COALESCE(SUM(call_clicks + whatsapp_clicks + map_clicks + website_clicks), 0) AS total_interactions
                FROM listing_leads_daily_tbl
                WHERE listing_id = ?
            ");
            $stmt->execute([$listingId]);
            $row = $stmt->fetch();
            if (!$row) return $empty;

            $views        = (int)$row['total_views'];
            $interactions = (int)$row['total_interactions'];
            return [
                'views'            => $views,
                'interactions'     => $interactions,
                'total_engagement' => $views + $interactions,
            ];
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    /**
     * Returns 30-day & lifetime lead + view totals grouped by listing_id for a business owner.
     */
    public function getSummaryForUser(int $userId): array {
        if ($userId <= 0) {
            return [];
        }
        $cap = $this->capabilities();
        if (!$cap['table']) {
            return [];
        }

        $view30Expr  = $cap['view_count'] ? 'COALESCE(SUM(CASE WHEN d.lead_date >= :since5 THEN d.view_count ELSE 0 END), 0)' : '0';
        $viewAllExpr = $cap['view_count'] ? 'COALESCE(SUM(d.view_count), 0)' : '0';

        try {
            $since30 = date('Y-m-d', strtotime('-29 days'));
            $params = [
                ':since'  => $since30,
                ':since2' => $since30,
                ':since3' => $since30,
                ':since4' => $since30,
                ':uid'    => $userId,
            ];
            if ($cap['view_count']) {
                $params[':since5'] = $since30;
            }

            $stmt = $this->db->prepare("
                SELECT
                    l.listing_id,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since THEN d.call_clicks ELSE 0 END), 0)      AS calls_30d,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since2 THEN d.whatsapp_clicks ELSE 0 END), 0) AS wa_30d,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since3 THEN d.map_clicks ELSE 0 END), 0)      AS maps_30d,
                    COALESCE(SUM(CASE WHEN d.lead_date >= :since4 THEN d.website_clicks ELSE 0 END), 0)  AS web_30d,
                    {$view30Expr} AS views_30d,
                    {$viewAllExpr} AS views_all,
                    COALESCE(SUM(d.call_clicks + d.whatsapp_clicks + d.map_clicks + d.website_clicks), 0) AS total_all
                FROM listings_tbl l
                LEFT JOIN listing_leads_daily_tbl d ON l.listing_id = d.listing_id
                WHERE l.user_id = :uid
                GROUP BY l.listing_id
            ");
            $stmt->execute($params);
            $out = [];
            foreach ($stmt->fetchAll() as $row) {
                $id = (int)$row['listing_id'];
                $calls    = (int)$row['calls_30d'];
                $wa       = (int)$row['wa_30d'];
                $maps     = (int)$row['maps_30d'];
                $web      = (int)$row['web_30d'];
                $views30  = (int)$row['views_30d'];
                $viewsAll = (int)$row['views_all'];
                $allActs  = (int)$row['total_all'];
                $out[$id] = [
                    'calls_30d'        => $calls,
                    'wa_30d'           => $wa,
                    'maps_30d'         => $maps,
                    'web_30d'          => $web,
                    'views_30d'        => $views30,
                    'views_all'        => $viewsAll,
                    'total_30d'        => $calls + $wa + $maps + $web,
                    'total_all'        => $allActs,
                    'total_engagement' => $viewsAll + $allActs,
                ];
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
