<?php
// ============================================================
// models/ListingModel.php
// ============================================================

class ListingModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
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
            $where .= ' AND l.city LIKE :city';
            $params[':city'] = "%$city%";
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
        $stmt = $this->db->prepare('
            SELECT l.*, c.name AS category_name,
                   COALESCE(AVG(r.rating), 0) AS avg_rating,
                   COUNT(r.review_id) AS review_count
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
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
        $where  = ["l.status = 'active'", "(l.end_date IS NULL OR l.end_date >= CURDATE())"];
        $params = [];
        if ($featuredOnly) {
            $where[] = 'l.is_featured = 1';
        }

        if ($query !== '') {
            $where[]           = '(l.name LIKE :q OR l.display_name LIKE :q_dn OR l.specialization LIKE :q_sp OR l.description LIKE :q_desc)';
            $params[':q']      = "%$query%";
            $params[':q_dn']   = "%$query%";
            $params[':q_sp']   = "%$query%";
            $params[':q_desc'] = "%$query%";
        }
        if ($city !== '') {
            $where[]           = 'l.city LIKE :city';
            $params[':city']   = "%$city%";
        }
        if ($categoryId > 0) {
            $where[]           = 'l.category_id = :cat';
            $params[':cat']    = $categoryId;
        }

        $orderBy = match ($sort) {
            'rating' => 'avg_rating DESC, review_count DESC, l.is_featured DESC',
            'newest' => 'l.created_at DESC',
            default  => 'l.is_featured DESC, avg_rating DESC, l.created_at DESC',
        };

        $offset = ($page - 1) * PER_PAGE;
        $sql    = '
            SELECT l.*, c.name AS category_name, c.icon AS category_icon,
                   COALESCE(AVG(r.rating), 0) AS avg_rating,
                   COUNT(r.review_id) AS review_count
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY l.listing_id
            ORDER BY ' . $orderBy . '
            LIMIT ' . PER_PAGE . ' OFFSET ' . $offset;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countSearch(string $query = '', string $city = '', int $categoryId = 0, bool $featuredOnly = false): int {
        $where  = ["l.status = 'active'", "(l.end_date IS NULL OR l.end_date >= CURDATE())"];
        $params = [];
        if ($featuredOnly) {
            $where[] = 'l.is_featured = 1';
        }
        if ($query !== '') {
            $where[]           = '(l.name LIKE :q OR l.display_name LIKE :q_dn OR l.specialization LIKE :q_sp OR l.description LIKE :q_desc)';
            $params[':q']      = "%$query%";
            $params[':q_dn']   = "%$query%";
            $params[':q_sp']   = "%$query%";
            $params[':q_desc'] = "%$query%";
        }
        if ($city !== '') {
            $where[]         = 'l.city LIKE :city';
            $params[':city'] = "%$city%";
        }
        if ($categoryId > 0) {
            $where[]      = 'l.category_id = :cat';
            $params[':cat'] = $categoryId;
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT l.listing_id) FROM listings_tbl l WHERE ' . implode(' AND ', $where)
        );
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Autocomplete suggestions for type-ahead search
     * Returns matching categories and top active listings
     */
    public function autocomplete(string $query, string $city = '', int $limit = 6): array {
        $results = [
            'categories' => [],
            'listings'   => [],
        ];

        $query = trim($query);
        $city  = trim($city);

        if (mb_strlen($query) < 2 && mb_strlen($city) < 2) {
            return $results;
        }

        // 1. Categories (matched against query)
        if (mb_strlen($query) >= 2) {
            $catStmt = $this->db->prepare('
                SELECT category_id, name, slug, icon
                FROM categories_tbl
                WHERE name LIKE :q
                ORDER BY sort_order ASC, name ASC
                LIMIT 3
            ');
            $catStmt->execute([':q' => "%$query%"]);
            $cats = $catStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cats as $c) {
                $results['categories'][] = [
                    'id'   => (int)$c['category_id'],
                    'name' => $c['name'],
                    'slug' => $c['slug'],
                    'icon' => $c['icon'] ?: 'bi-tag',
                    'url'  => APP_URL . 'index.php?page=search&cat=' . (int)$c['category_id'] . ($city !== '' ? '&city=' . urlencode($city) : ''),
                ];
            }
        }

        // 2. Active Listings
        $where = ["l.status = 'active'", "(l.end_date IS NULL OR l.end_date >= CURDATE())"];
        $params = [];

        if ($query !== '') {
            $where[] = '(l.name LIKE :q OR l.display_name LIKE :q_dn OR l.specialization LIKE :q_sp OR l.city LIKE :q_city)';
            $params[':q']     = "%$query%";
            $params[':q_dn']  = "%$query%";
            $params[':q_sp']  = "%$query%";
            $params[':q_city']= "%$query%";
        }

        if ($city !== '') {
            $where[] = 'l.city LIKE :city_filter';
            $params[':city_filter'] = "%$city%";
        }

        $sql = '
            SELECT l.listing_id, l.name, l.display_name, l.slug, l.city, l.state, l.image, l.logo,
                   c.name AS category_name,
                   ROUND(COALESCE(AVG(r.rating), 0), 1) AS avg_rating,
                   COUNT(r.review_id) AS review_count
            FROM listings_tbl l
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN reviews_tbl r ON l.listing_id = r.listing_id AND r.is_approved = 1
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY l.listing_id
            ORDER BY l.is_featured DESC, avg_rating DESC, l.name ASC
            LIMIT ' . (int)$limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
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
