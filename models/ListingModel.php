<?php
// ============================================================
// models/ListingModel.php
// ============================================================

class ListingModel {
    private PDO $db;
    private static array $rankCaps = [];

    /** Bidirectional Indian city / district / alternate-name groups for location matching */
    private const LOCATION_ALIAS_GROUPS = [
        ['kochi', 'cochin', 'ernakulam'],
        ['calicut', 'kozhikode'],
        ['trivandrum', 'thiruvananthapuram'],
        ['alleppey', 'alappuzha'],
        ['trichur', 'thrissur'],
        ['palghat', 'palakkad'],
        ['quilon', 'kollam'],
        ['cannanore', 'kannur'],
        ['kasaragod', 'kasargod'],
        ['bangalore', 'bengaluru', 'bengaluru urban'],
        ['bombay', 'mumbai', 'mumbai city', 'mumbai suburban'],
        ['madras', 'chennai', 'greater chennai'],
        ['calcutta', 'kolkata'],
        ['pondicherry', 'puducherry'],
        ['gurgaon', 'gurugram'],
        ['mysore', 'mysuru'],
        ['mangalore', 'mangaluru', 'dakshina kannada'],
        ['hubli', 'hubballi', 'hubli-dharwad', 'dharwad'],
        ['belgaum', 'belagavi'],
        ['gulbarga', 'kalaburagi'],
        ['shimoga', 'shivamogga'],
        ['tumkur', 'tumakuru'],
        ['chikmagalur', 'chikkamagaluru'],
        ['trichy', 'tiruchirappalli', 'tiruchirapalli'],
        ['tuticorin', 'thoothukudi'],
        ['baroda', 'vadodara'],
        ['benares', 'banaras', 'varanasi'],
        ['prayagraj', 'allahabad'],
        ['ayodhya', 'faizabad'],
        ['gauhati', 'guwahati', 'kamrup metropolitan'],
        ['noida', 'greater noida', 'gautam buddha nagar'],
        ['mohali', 'sahibzada ajit singh nagar'],
        ['secunderabad', 'hyderabad'],
        ['vizag', 'visakhapatnam'],
        ['poona', 'pune'],
    ];

    /** Additional district/state names recognized as pure location searches */
    private const KNOWN_LOCATION_TERMS = [
        'kerala', 'kottayam', 'idukki', 'malappuram', 'wayanad', 'pathanamthitta',
        'karnataka', 'tamil nadu', 'maharashtra', 'delhi', 'new delhi', 'telangana',
        'andhra pradesh', 'goa', 'gujarat', 'rajasthan', 'west bengal', 'uttar pradesh',
        'punjab', 'haryana', 'odisha', 'assam', 'coimbatore', 'madurai', 'salem', 'erode',
        'tiruppur', 'vellore', 'jaipur', 'ahmedabad', 'surat', 'nagpur', 'indore', 'bhopal',
        'lucknow', 'kanpur', 'patna', 'chandigarh', 'dehradun', 'shimla', 'srinagar',
    ];

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Detects optional engagement & review-quality columns across MySQL and SQLite safely.
     */
    private function rankingCapabilities(): array {
        $id = spl_object_id($this->db);
        if (isset(self::$rankCaps[$id])) {
            return self::$rankCaps[$id];
        }

        $cap = ['leads' => false, 'viewCount' => false, 'comment' => false, 'helpful' => false, 'reply' => false];
        $driver = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);

        try {
            if ($driver === 'sqlite') {
                $cap['leads'] = (bool)$this->db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='listing_leads_daily_tbl' LIMIT 1")->fetchColumn();
                if ($cap['leads']) {
                    foreach ($this->db->query("PRAGMA table_info('listing_leads_daily_tbl')")->fetchAll() as $c) {
                        if (($c['name'] ?? '') === 'view_count') { $cap['viewCount'] = true; break; }
                    }
                }
                foreach ($this->db->query("PRAGMA table_info('reviews_tbl')")->fetchAll() as $c) {
                    $n = (string)($c['name'] ?? '');
                    if ($n === 'comment')       $cap['comment'] = true;
                    if ($n === 'helpful_count') $cap['helpful'] = true;
                    if ($n === 'owner_reply')   $cap['reply']   = true;
                }
            } else {
                $cap['leads'] = (bool)$this->db->query("SHOW TABLES LIKE 'listing_leads_daily_tbl'")->fetchColumn();
                if ($cap['leads']) {
                    $cap['viewCount'] = (bool)$this->db->query("SHOW COLUMNS FROM `listing_leads_daily_tbl` LIKE 'view_count'")->fetchColumn();
                }
                $revCols = [];
                foreach ($this->db->query("SHOW COLUMNS FROM `reviews_tbl`")->fetchAll() as $c) {
                    $revCols[(string)($c['Field'] ?? '')] = true;
                }
                $cap['comment'] = isset($revCols['comment']);
                $cap['helpful'] = isset($revCols['helpful_count']);
                $cap['reply']   = isset($revCols['owner_reply']);
            }
        } catch (\Throwable $e) {
            // Keep safe defaults
        }

        self::$rankCaps[$id] = $cap;
        return $cap;
    }

    /**
     * Builds shared SQL SELECT columns, pre-aggregated engagement JOIN, and quality ranking expressions.
     */
    private function buildRankingSqlParts(): array {
        $cap = $this->rankingCapabilities();

        $engJoin   = '';
        $viewCol   = '0';
        $interCol  = '0';
        if ($cap['leads']) {
            $innerView = $cap['viewCount'] ? 'COALESCE(SUM(view_count), 0)' : '0';
            $engJoin = '
                LEFT JOIN (
                    SELECT listing_id,
                           ' . $innerView . ' AS total_views,
                           COALESCE(SUM(call_clicks + whatsapp_clicks + map_clicks + website_clicks), 0) AS total_interactions
                    FROM listing_leads_daily_tbl
                    GROUP BY listing_id
                ) eng ON eng.listing_id = l.listing_id
            ';
            $viewCol  = 'COALESCE(MAX(eng.total_views), 0)';
            $interCol = 'COALESCE(MAX(eng.total_interactions), 0)';
        }

        // Portable ANSI SQL review quality + Bayesian rating + engagement ranking formula
        $bayesianExpr = '((COALESCE(SUM(r.rating), 0) + 11.4) / (COUNT(r.review_id) + 3.0))';
        $volumeExpr   = '((CASE WHEN COUNT(r.review_id) > 50 THEN 50 ELSE COUNT(r.review_id) END) * 0.04)';
        $depthExpr    = $cap['comment']
            ? '((CASE WHEN COALESCE(SUM(CASE WHEN LENGTH(COALESCE(r.comment, \'\')) >= 30 THEN 1 ELSE 0 END), 0) > 25 THEN 25 ELSE COALESCE(SUM(CASE WHEN LENGTH(COALESCE(r.comment, \'\')) >= 30 THEN 1 ELSE 0 END), 0) END) * 0.03)'
            : '0';
        $helpfulExpr  = $cap['helpful']
            ? '((CASE WHEN COALESCE(SUM(COALESCE(r.helpful_count, 0)), 0) > 50 THEN 50 ELSE COALESCE(SUM(COALESCE(r.helpful_count, 0)), 0) END) * 0.02)'
            : '0';
        $replyExpr    = $cap['reply']
            ? '((CASE WHEN COALESCE(SUM(CASE WHEN r.owner_reply IS NOT NULL AND r.owner_reply != \'\' THEN 1 ELSE 0 END), 0) > 25 THEN 25 ELSE COALESCE(SUM(CASE WHEN r.owner_reply IS NOT NULL AND r.owner_reply != \'\' THEN 1 ELSE 0 END), 0) END) * 0.03)'
            : '0';
        $engBonusExpr = $cap['leads']
            ? '(((CASE WHEN ' . $interCol . ' > 250 THEN 250 ELSE ' . $interCol . ' END) * 0.015) + ((CASE WHEN ' . $viewCol . ' > 1000 THEN 1000 ELSE ' . $viewCol . ' END) * 0.002))'
            : '0';

        $qualityScoreExpr = "({$bayesianExpr} + {$volumeExpr} + {$depthExpr} + {$helpfulExpr} + {$replyExpr} + {$engBonusExpr})";
        $popularScoreExpr = "(({$interCol} * 3) + {$viewCol})";

        return [
            'select' => $viewCol . ' AS view_count, ' .
                        $interCol . ' AS interaction_count, ' .
                        '(' . $viewCol . ' + ' . $interCol . ') AS engagement_count, ' .
                        $qualityScoreExpr . ' AS quality_score, ' .
                        $popularScoreExpr . ' AS popular_score',
            'join'   => $engJoin,
        ];
    }

    private function escapeLike(string $term): string {
        return strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']);
    }

    private function normalizeLocationToken(string $val): string {
        $clean = trim(mb_strtolower($val, 'UTF-8'));
        $clean = preg_replace('/\s+(district|dist\.?|taluk|taluka|tehsil|mandal|city|urban|suburban)$/iu', '', $clean);
        $clean = preg_replace('/\s+/u', ' ', (string)$clean);
        return trim((string)$clean);
    }

    /**
     * Expand one location segment into unique query terms including known city/district aliases.
     */
    private function expandLocationTerms(string $rawSegment): array {
        $trimmed = trim($rawSegment);
        if ($trimmed === '') return [];

        $terms = [$trimmed];
        $norm  = $this->normalizeLocationToken($trimmed);
        if ($norm !== '' && mb_strtolower($trimmed, 'UTF-8') !== $norm) {
            $terms[] = $norm;
        }

        foreach (self::LOCATION_ALIAS_GROUPS as $group) {
            foreach ($group as $alias) {
                if ($norm === $alias || mb_strtolower($trimmed, 'UTF-8') === $alias) {
                    foreach ($group as $gTerm) {
                        $terms[] = $gTerm;
                    }
                    break;
                }
            }
        }

        $uniq = [];
        foreach ($terms as $t) {
            $k = mb_strtolower($t, 'UTF-8');
            if ($k !== '' && !isset($uniq[$k])) {
                $uniq[$k] = $t;
            }
        }
        return array_values($uniq);
    }

    /**
     * Build location predicate across city, state, and address with alias expansion.
     * Splits comma-separated input (e.g. "Kochi, Kerala") into conjunctive segments.
     */
    private function buildLocationWhere(string $tableAlias, string $rawLocation, array &$params, string $prefix): string {
        $segments = array_values(array_filter(array_map('trim', explode(',', $rawLocation)), static fn($s) => $s !== ''));
        if (empty($segments)) {
            $segments = [trim($rawLocation)];
        }
        $segments = array_slice($segments, 0, 3);

        $segClauses = [];
        foreach ($segments as $sIdx => $seg) {
            $terms = $this->expandLocationTerms($seg);
            if (empty($terms)) continue;

            $orParts = [];
            foreach ($terms as $tIdx => $term) {
                $likeVal = '%' . $this->escapeLike($term) . '%';
                $pCity   = ":{$prefix}_{$sIdx}_{$tIdx}_c";
                $pState  = ":{$prefix}_{$sIdx}_{$tIdx}_s";
                $pAddr   = ":{$prefix}_{$sIdx}_{$tIdx}_a";
                $params[$pCity]  = $likeVal;
                $params[$pState] = $likeVal;
                $params[$pAddr]  = $likeVal;
                $orParts[] = "({$tableAlias}.city LIKE {$pCity} ESCAPE '!' OR {$tableAlias}.state LIKE {$pState} ESCAPE '!' OR {$tableAlias}.address LIKE {$pAddr} ESCAPE '!')";
            }
            if (!empty($orParts)) {
                $segClauses[] = '(' . implode(' OR ', $orParts) . ')';
            }
        }

        return !empty($segClauses) ? '(' . implode(' AND ', $segClauses) . ')' : '';
    }

    private function isLocationQuery(string $rawQuery): bool {
        $clean = trim($rawQuery);
        if ($clean === '') return false;

        $segments = preg_split('/[,\s]+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $candidates = array_unique(array_merge([$clean], $segments));

        foreach ($candidates as $cand) {
            $norm = $this->normalizeLocationToken($cand);
            if ($norm === '' || mb_strlen($norm, 'UTF-8') < 3) continue;
            if (in_array($norm, self::KNOWN_LOCATION_TERMS, true)) {
                return true;
            }
            foreach (self::LOCATION_ALIAS_GROUPS as $group) {
                if (in_array($norm, $group, true)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Build shared WHERE clause & bindings for search() and countSearch().
     */
    private function buildSearchCriteria(string $query, string $city, int $categoryId, bool $featuredOnly): array {
        $where  = ["l.status = 'active'", "(l.end_date IS NULL OR l.end_date >= CURDATE())"];
        $params = [];

        if ($featuredOnly) {
            $where[] = 'l.is_featured = 1';
        }

        $query = trim($query);
        if ($query !== '') {
            $tokens = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $tokens = array_slice($tokens, 0, 5);
            foreach ($tokens as $idx => $tok) {
                $esc = '%' . $this->escapeLike($tok) . '%';
                $pN  = ":sq_{$idx}_n";
                $pDn = ":sq_{$idx}_dn";
                $pSp = ":sq_{$idx}_sp";
                $pDs = ":sq_{$idx}_ds";
                $pC  = ":sq_{$idx}_c";
                $pS  = ":sq_{$idx}_s";
                $pA  = ":sq_{$idx}_a";
                $pCn = ":sq_{$idx}_cn";
                $params[$pN]  = $esc;
                $params[$pDn] = $esc;
                $params[$pSp] = $esc;
                $params[$pDs] = $esc;
                $params[$pC]  = $esc;
                $params[$pS]  = $esc;
                $params[$pA]  = $esc;
                $params[$pCn] = $esc;

                $tokenParts = [
                    "l.name LIKE {$pN} ESCAPE '!'",
                    "l.display_name LIKE {$pDn} ESCAPE '!'",
                    "l.specialization LIKE {$pSp} ESCAPE '!'",
                    "l.description LIKE {$pDs} ESCAPE '!'",
                    "l.city LIKE {$pC} ESCAPE '!'",
                    "l.state LIKE {$pS} ESCAPE '!'",
                    "l.address LIKE {$pA} ESCAPE '!'",
                    "c.name LIKE {$pCn} ESCAPE '!'",
                ];

                // Also expand location aliases when token matches a known city/district (e.g. Kochi -> Ernakulam)
                $locTerms = $this->expandLocationTerms($tok);
                $tokLow = mb_strtolower($tok, 'UTF-8');
                foreach ($locTerms as $aIdx => $aliasTerm) {
                    if (mb_strtolower($aliasTerm, 'UTF-8') === $tokLow) continue;
                    $aEsc = '%' . $this->escapeLike($aliasTerm) . '%';
                    $pAc = ":sq_{$idx}_ac{$aIdx}";
                    $pAs = ":sq_{$idx}_as{$aIdx}";
                    $pAa = ":sq_{$idx}_aa{$aIdx}";
                    $params[$pAc] = $aEsc;
                    $params[$pAs] = $aEsc;
                    $params[$pAa] = $aEsc;
                    $tokenParts[] = "l.city LIKE {$pAc} ESCAPE '!'";
                    $tokenParts[] = "l.state LIKE {$pAs} ESCAPE '!'";
                    $tokenParts[] = "l.address LIKE {$pAa} ESCAPE '!'";
                }

                $where[] = '(' . implode(' OR ', $tokenParts) . ')';
            }
        }

        $city = trim($city);
        if ($city !== '') {
            $locClause = $this->buildLocationWhere('l', $city, $params, 'sloc');
            if ($locClause !== '') {
                $where[] = $locClause;
            }
        }

        if ($categoryId > 0) {
            $where[]        = 'l.category_id = :cat';
            $params[':cat'] = $categoryId;
        }

        return ['where' => $where, 'params' => $params];
    }

    // ── Read ─────────────────────────────────────────────────

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare('
            SELECT l.*, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                   u.name AS owner_name
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN users_tbl u ON l.user_id = u.user_id
            WHERE l.listing_id = ? LIMIT 1
        ');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function getBySlug(string $slug, bool $activeOnly = true): ?array {
        $sql = '
            SELECT l.*, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            WHERE l.slug = ?' . ($activeOnly ? ' AND l.status = ? AND (l.end_date IS NULL OR l.end_date >= CURDATE())' : '') . ' LIMIT 1
        ';
        $stmt = $this->db->prepare($sql);
        $params = [$slug];
        if ($activeOnly) {
            $params[] = STATUS_ACTIVE;
        }
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    private static array $featuredCache = [];

    public function getFeatured(int $limit = 6, string $city = ''): array {
        $cacheKey = $limit . '_' . md5($city);
        if (isset(self::$featuredCache[$cacheKey])) {
            return self::$featuredCache[$cacheKey];
        }

        $where = 'l.is_featured = 1 AND l.status = :status AND (l.end_date IS NULL OR l.end_date >= CURDATE())';
        $params = [':status' => STATUS_ACTIVE];

        if ($city !== '') {
            $locClause = $this->buildLocationWhere('l', $city, $params, 'feat_loc');
            if ($locClause !== '') {
                $where .= ' AND ' . $locClause;
            }
        }

        $stmt = $this->db->prepare('
            SELECT l.*, c.name AS category_name, c.icon AS category_icon,
                   COALESCE(AVG(r.rating), 0) AS avg_rating,
                   COUNT(r.review_id) AS review_count
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
            WHERE ' . $where . '
            GROUP BY l.listing_id
            ORDER BY l.updated_at DESC
            LIMIT ' . (int)$limit . '
        ');
        $stmt->execute($params);
        self::$featuredCache[$cacheKey] = $stmt->fetchAll();
        return self::$featuredCache[$cacheKey];
    }

    public function getByUser(int $userId): array {
        $rank = $this->buildRankingSqlParts();
        $stmt = $this->db->prepare('
            SELECT l.*, c.name AS category_name,
                   COALESCE(AVG(r.rating), 0) AS avg_rating,
                   COUNT(r.review_id) AS review_count,
                   ' . $rank['select'] . '
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
            ' . $rank['join'] . '
            WHERE l.user_id = ?
            GROUP BY l.listing_id
            ORDER BY l.created_at DESC
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Returns true if the user already has at least one active or pending listing */
    public function hasListingForUser(int $userId): bool {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM listings_tbl WHERE user_id = ? AND status IN ("active", "pending")');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function getAll(array $filters = [], int $page = 1): array {
        $where   = ['1=1'];
        $params  = [];

        if (!empty($filters['status'])) {
            $where[] = 'l.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'l.category_id = :category_id';
            $params[':category_id'] = $filters['category_id'];
        }
        if (!empty($filters['is_featured'])) {
            $where[] = 'l.is_featured = 1';
        }

        $offset = ($page - 1) * PER_PAGE;
        $sql    = '
            SELECT l.*, c.name AS category_name,
                   COALESCE(AVG(r.rating), 0) AS avg_rating,
                   COUNT(r.review_id) AS review_count,
                   u.name AS owner_name
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
            LEFT JOIN users_tbl u ON l.user_id = u.user_id
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY l.listing_id
            ORDER BY l.created_at DESC
            LIMIT ' . PER_PAGE . ' OFFSET ' . $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function search(string $query = '', string $city = '', int $categoryId = 0, int $page = 1, bool $featuredOnly = false, string $sort = 'featured'): array {
        $criteria = $this->buildSearchCriteria($query, $city, $categoryId, $featuredOnly);
        $where    = $criteria['where'];
        $params   = $criteria['params'];
        $rank     = $this->buildRankingSqlParts();

        $orderBy = match ($sort) {
            'rating'  => 'quality_score DESC, avg_rating DESC, review_count DESC, l.is_featured DESC',
            'popular' => 'popular_score DESC, quality_score DESC, avg_rating DESC',
            'newest'  => 'l.created_at DESC',
            default   => 'l.is_featured DESC, quality_score DESC, avg_rating DESC, review_count DESC, l.created_at DESC',
        };

        $offset = ($page - 1) * PER_PAGE;
        $sql    = '
            SELECT l.*, c.name AS category_name, c.icon AS category_icon,
                   COALESCE(AVG(r.rating), 0) AS avg_rating,
                   COUNT(r.review_id) AS review_count,
                   ' . $rank['select'] . '
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
            ' . $rank['join'] . '
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY l.listing_id
            ORDER BY ' . $orderBy . '
            LIMIT ' . PER_PAGE . ' OFFSET ' . $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countSearch(string $query = '', string $city = '', int $categoryId = 0, bool $featuredOnly = false): int {
        $criteria = $this->buildSearchCriteria($query, $city, $categoryId, $featuredOnly);
        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT l.listing_id)
             FROM listings_tbl l
             LEFT JOIN categories_tbl c ON l.category_id = c.category_id
             WHERE ' . implode(' AND ', $criteria['where'])
        );
        $stmt->execute($criteria['params']);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Autocomplete suggestions for type-ahead search.
     * For location-based queries (city filter set, city input active, or q is a location),
     * returns matching active listings directly (mentioning each item's category) without category shortcuts.
     */
    public function autocomplete(string $query, string $city = '', int $limit = 6, string $focusField = 'q'): array {
        $results = [
            'categories' => [],
            'listings'   => [],
        ];

        $query = trim($query);
        $city  = trim($city);
        $limit = max(1, min(12, $limit));

        if (mb_strlen($query) < 2 && mb_strlen($city) < 2) {
            return $results;
        }

        $isLocationBased = ($city !== '' || $focusField === 'city' || $this->isLocationQuery($query));

        // 1. Categories (only for non-location keyword searches)
        if (!$isLocationBased && mb_strlen($query) >= 2) {
            $catStmt = $this->db->prepare('
                SELECT category_id, name, slug, icon
                FROM categories_tbl
                WHERE name LIKE :q ESCAPE \'!\'
                ORDER BY sort_order ASC, name ASC
                LIMIT 3
            ');
            $catStmt->execute([':q' => '%' . $this->escapeLike($query) . '%']);
            $cats = $catStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cats as $c) {
                $results['categories'][] = [
                    'id'   => (int)$c['category_id'],
                    'name' => $c['name'],
                    'slug' => $c['slug'],
                    'icon' => $c['icon'] ?: 'bi-tag',
                    'url'  => APP_URL . 'index.php?page=search&cat=' . (int)$c['category_id'],
                ];
            }
        }

        // 2. Active Listings (always include category metadata & rank by quality + engagement)
        $criteria = $this->buildSearchCriteria($query, $city, 0, false);
        $rank     = $this->buildRankingSqlParts();

        $sql = '
            SELECT l.listing_id, l.name, l.display_name, l.slug, l.city, l.state, l.address, l.image, l.logo,
                   c.name AS category_name,
                   ROUND(COALESCE(AVG(r.rating), 0), 1) AS avg_rating,
                   COUNT(r.review_id) AS review_count,
                   ' . $rank['select'] . '
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
            ' . $rank['join'] . '
            WHERE ' . implode(' AND ', $criteria['where']) . '
            GROUP BY l.listing_id
            ORDER BY l.is_featured DESC, quality_score DESC, avg_rating DESC, l.name ASC
            LIMIT ' . (int)$limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($criteria['params']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $r) {
            $displayName = !empty($r['name']) ? $r['name'] : $r['display_name'];
            $thumb = '';
            if (!empty($r['logo'])) {
                $thumb = UPLOAD_URL . $r['logo'];
            } elseif (!empty($r['image'])) {
                $thumb = UPLOAD_URL . $r['image'];
            } else {
                $thumb = APP_URL . 'assets/images/placeholder.jpg';
            }

            $results['listings'][] = [
                'id'       => (int)$r['listing_id'],
                'name'     => $displayName,
                'slug'     => $r['slug'],
                'city'     => $r['city'] ?: '',
                'state'    => $r['state'] ?: '',
                'category' => $r['category_name'] ?: 'Salon & Spa',
                'rating'   => (float)$r['avg_rating'],
                'reviews'  => (int)$r['review_count'],
                'thumb'    => $thumb,
                'url'      => APP_URL . 'index.php?page=listing&slug=' . urlencode($r['slug']),
            ];
        }

        return $results;
    }

    // ── Write ────────────────────────────────────────────────

    /**
     * Insert a single listing row. Returns new listing_id.
     */
    public function create(array $data): int {
        $slug = $this->uniqueSlug(slugify($data['name'] ?? 'listing'));

        $cols = 'user_id, category_id, name, slug, display_name, applicant_name,
               specialization, description, address, city, state, phone, owner_phone, whatsapp,
               website, email, instagram, facebook, telegram, youtube,
               lat, lng, map_url, image, logo, gallery, video_path,
               working_hours, is_featured, status, start_date, end_date';

        $vals = ':user_id, :category_id, :name, :slug, :display_name, :applicant_name,
               :specialization, :description, :address, :city, :state, :phone, :owner_phone, :whatsapp,
               :website, :email, :instagram, :facebook, :telegram, :youtube,
               :lat, :lng, :map_url, :image, :logo, :gallery, :video_path,
               :working_hours, :is_featured, :status, :start_date, :end_date';

        $stmt = $this->db->prepare("INSERT INTO listings_tbl ($cols) VALUES ($vals)");

        // gallery can arrive as array (from session work_photos) – JSON-encode
        $gallery = $data['gallery'] ?? $data['work_photos'] ?? null;
        if (is_array($gallery)) $gallery = json_encode(array_values($gallery));

        // Subscription dates default to today + active plan duration_days (fallback 365 days)
        $startDate    = $data['start_date'] ?? date('Y-m-d');
        $durationDays = max(1, (int)($data['duration_days'] ?? 365));
        $endDate      = $data['end_date']   ?? date('Y-m-d', strtotime($startDate . ' +' . $durationDays . ' days'));

        $bindings = [
            ':user_id'       => $data['user_id']       ?? null,
            ':category_id'   => $data['category_id'],
            ':name'          => $data['name'],
            ':slug'          => $slug,
            ':display_name'  => $data['display_name']  ?? null,
            ':applicant_name'=> $data['applicant_name']?? null,
            ':specialization'=> $data['specialization']?? null,
            ':description'   => $data['description']   ?? null,
            ':address'       => $data['address']        ?? null,
            ':city'          => $data['city']           ?? null,
            ':state'         => $data['state']          ?? null,
            ':phone'         => $data['phone']          ?? null,
            ':owner_phone'   => $data['owner_phone']    ?? null,
            ':whatsapp'      => $data['whatsapp']       ?? null,
            ':website'       => $data['website']        ?? null,
            ':email'         => $data['email']          ?? null,
            ':instagram'     => $data['instagram']      ?? null,
            ':facebook'      => $data['facebook']       ?? null,
            ':telegram'      => $data['telegram']       ?? null,
            ':youtube'       => $data['youtube']        ?? null,
            ':lat'           => $data['lat']            ?? null,
            ':lng'           => $data['lng']            ?? null,
            ':map_url'       => $data['map_url']        ?? null,
            ':image'         => $data['image']          ?? null,
            ':logo'          => $data['logo']           ?? $data['logo_path'] ?? null,
            ':gallery'       => $gallery,
            ':video_path'    => $data['video_path']     ?? null,
            ':working_hours' => $data['working_hours']  ?? null,
            ':is_featured'   => 0,
            ':status'        => STATUS_ACTIVE,
            ':start_date'    => $startDate,
            ':end_date'      => $endDate,
        ];

        $stmt->execute($bindings);
        $id = (int)$this->db->lastInsertId();
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $id;
    }

    /**
     * Create listing + save services atomically inside a transaction (reentrant-safe).
     * Returns listing_id on success or throws on failure.
     */
    public function createWithServices(array $listingData, array $services): int {
        require_once BASE_PATH . 'models/ServiceModel.php';
        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }
        try {
            $listingId = $this->create($listingData);
            if (!empty($services)) {
                (new ServiceModel())->saveForListing($listingId, $services);
            }
            if ($ownTx) {
                $this->db->commit();
            }
            if (function_exists('cacheInvalidateAll')) {
                cacheInvalidateAll();
            }
            return $listingId;
        } catch (Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool {
        $allowed = [
            'category_id', 'name', 'display_name', 'applicant_name', 'specialization',
            'description', 'address', 'city', 'state', 'phone', 'owner_phone', 'whatsapp',
            'website', 'email', 'instagram', 'facebook', 'telegram', 'youtube',
            'lat', 'lng', 'map_url', 'image', 'logo', 'gallery', 'video_path',
            'working_hours', 'status', 'is_featured', 'user_id',
            'start_date', 'end_date',  // subscription dates
        ];
        $fields  = [];
        $params  = [':id' => $id];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $fields[] = "`$col` = :$col";
                $val = $data[$col];
                if ($col === 'gallery' && is_array($val)) {
                    $val = json_encode(array_values($val));
                }
                $params[":$col"] = $val;
            }
        }
        if (empty($fields)) return false;
        $stmt = $this->db->prepare('UPDATE listings_tbl SET ' . implode(',', $fields) . ' WHERE listing_id = :id');
        $res = $stmt->execute($params);
        if ($res && function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $res;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM listings_tbl WHERE listing_id = ?');
        $res = $stmt->execute([$id]);
        if ($res && function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $res;
    }

    public function toggleFeatured(int $id): bool {
        $stmt = $this->db->prepare('UPDATE listings_tbl SET is_featured = NOT is_featured WHERE listing_id = ?');
        $res = $stmt->execute([$id]);
        if ($res && function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $res;
    }

    public function toggleStatus(int $id): bool {
        $stmt = $this->db->prepare("
            UPDATE listings_tbl
            SET status = IF(status='active','disabled','active')
            WHERE listing_id = ?
        ");
        $res = $stmt->execute([$id]);
        if ($res && function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $res;
    }

    public function linkToUser(int $listingId, int $userId): bool {
        $stmt = $this->db->prepare('UPDATE listings_tbl SET user_id = ? WHERE listing_id = ?');
        return $stmt->execute([$userId, $listingId]);
    }

    // ── Helpers ──────────────────────────────────────────────
    private function uniqueSlug(string $base): string {
        $slug  = $base;
        $i     = 1;
        while (true) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM listings_tbl WHERE slug = ?');
            $stmt->execute([$slug]);
            if ((int)$stmt->fetchColumn() === 0) break;
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function totalCount(string $status = ''): int {
        if ($status) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM listings_tbl WHERE status = ?');
            $stmt->execute([$status]);
        } else {
            $stmt = $this->db->query('SELECT COUNT(*) FROM listings_tbl');
        }
        return (int)$stmt->fetchColumn();
    }
}
