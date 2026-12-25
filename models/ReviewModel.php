<?php
// ============================================================
// models/ReviewModel.php
// ============================================================

class ReviewModel {
    private PDO $db;
    private static array $schemaCap = [];

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Checks & lazily provisions Google-review reply & helpful vote columns on MySQL.
     * Safe for SQLite unit tests where legacy schemas may lack additive columns.
     */
    public function capabilities(): array {
        $id = spl_object_id($this->db);
        if (isset(self::$schemaCap[$id])) {
            return self::$schemaCap[$id];
        }

        $hasReply   = false;
        $hasHelpful = false;
        $driver     = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);

        try {
            if ($driver === 'sqlite') {
                foreach ($this->db->query("PRAGMA table_info('reviews_tbl')")->fetchAll() as $col) {
                    $name = (string)($col['name'] ?? '');
                    if ($name === 'owner_reply')   $hasReply = true;
                    if ($name === 'helpful_count') $hasHelpful = true;
                }
            } else {
                $cols = [];
                foreach ($this->db->query("SHOW COLUMNS FROM `reviews_tbl`")->fetchAll() as $col) {
                    $cols[(string)($col['Field'] ?? '')] = true;
                }
                $hasReply   = isset($cols['owner_reply']) && isset($cols['owner_reply_at']);
                $hasHelpful = isset($cols['helpful_count']);

                if (!$hasReply || !$hasHelpful) {
                    try {
                        if (!$hasReply) {
                            $this->db->exec("
                                ALTER TABLE `reviews_tbl`
                                ADD COLUMN `owner_reply` TEXT DEFAULT NULL AFTER `comment`,
                                ADD COLUMN `owner_reply_by` INT(10) UNSIGNED DEFAULT NULL AFTER `owner_reply`,
                                ADD COLUMN `owner_reply_at` DATETIME DEFAULT NULL AFTER `owner_reply_by`
                            ");
                            $hasReply = true;
                        }
                        if (!$hasHelpful) {
                            $this->db->exec("
                                ALTER TABLE `reviews_tbl`
                                ADD COLUMN `helpful_count` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `owner_reply_at`
                            ");
                            $hasHelpful = true;
                        }
                    } catch (\Throwable $e) {
                        // Fall back cleanly if ALTER lacks privileges
                    }
                }
            }
        } catch (\Throwable $e) {
            $hasReply   = false;
            $hasHelpful = false;
        }

        self::$schemaCap[$id] = ['reply' => $hasReply, 'helpful' => $hasHelpful];
        return self::$schemaCap[$id];
    }

    /**
     * Detects bot, spam, placeholder, SQL-probe, HTML/link, Cyrillic, and gibberish reviews.
     * Shared across listing display filtering, submission blocking, and Admin cleanup.
     */
    public static function isBotReview(array $row, bool $checkApprovalFlag = true): bool {
        if ($checkApprovalFlag && isset($row['is_approved']) && (int)$row['is_approved'] === 0) {
            return true;
        }
        $name    = trim((string)($row['user_name'] ?? ''));
        $email   = trim((string)($row['user_email'] ?? ''));
        $comment = trim((string)($row['comment'] ?? ''));

        if ($name !== '' && strcasecmp($name, 'Your Name') === 0) {
            return true;
        }
        if ($email !== '' && (stripos($email, 'Email (optional)') !== false || preg_match('/["\'\\\\()]/', $email))) {
            return true;
        }

        $blob = $name . ' ' . $comment;
        if (preg_match('/<\s*[a-z\/]|href=|src=|https?:\/\/|t\.me\/|wa\.me\/|bit\.ly\/|tinyurl\.|www\.|\.(ru|su|by|ua|kz|cn|tk|pw|cc|ws|casino|xyz|cfd|icu)\b|[a-z0-9-]+\.(com|net|org|in|info|biz|top|club|shop|online|store|click)[\/?>]|@[a-z0-9_]*bot\b/i', $blob)) {
            return true;
        }
        // Block Cyrillic SEO/Telegram spam while preserving English & all Indian scripts (Malayalam, Hindi, Tamil, etc.)
        if (preg_match('/[\x{0400}-\x{04FF}]/u', $blob)) {
            return true;
        }
        // Random mixed gibberish tokens with no word spaces (e.g. TycVtvxupwIavPIQIZerExbM)
        if (preg_match('/^[A-Za-z0-9]{18,}$/', $name) || preg_match('/^[A-Za-z0-9]{18,}$/', $comment)) {
            return true;
        }
        return false;
    }

    public function getByListing(int $listingId, string $sort = 'newest'): array {
        $cap = $this->capabilities();
        $orderSql = match ($sort) {
            'highest' => 'rating DESC, ' . ($cap['helpful'] ? 'helpful_count DESC, ' : '') . 'created_at DESC',
            'lowest'  => 'rating ASC, created_at DESC',
            'helpful' => ($cap['helpful'] ? 'helpful_count DESC, ' : '') . 'rating DESC, LENGTH(COALESCE(comment, "")) DESC, created_at DESC',
            default   => 'created_at DESC, review_id DESC',
        };
        $stmt = $this->db->prepare("SELECT * FROM reviews_tbl WHERE listing_id = ? ORDER BY {$orderSql}");
        $stmt->execute([$listingId]);
        $rows = $stmt->fetchAll();
        return array_values(array_filter($rows, static fn(array $r) => !self::isBotReview($r)));
    }

    /**
     * Computes Google-style rating summary, 5..1 distribution, and standout highlight picks.
     */
    public function summarizeListingReviews(array $cleanReviews): array {
        $count = count($cleanReviews);
        $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = 0;

        foreach ($cleanReviews as $r) {
            $stars = max(1, min(5, (int)($r['rating'] ?? 0)));
            $breakdown[$stars]++;
            $sum += $stars;
        }
        $avg = $count > 0 ? round($sum / $count, 1) : 0.0;

        $mostHelpful  = null;
        $highestRated = null;

        if ($count > 0) {
            // Standout Helpful pick: highest helpful_count > 0 (tie-broken by rating + comment length)
            $helpfulPool = $cleanReviews;
            usort($helpfulPool, static function (array $a, array $b): int {
                $hcCmp = ((int)($b['helpful_count'] ?? 0)) <=> ((int)($a['helpful_count'] ?? 0));
                if ($hcCmp !== 0) return $hcCmp;
                $rCmp = ((int)($b['rating'] ?? 0)) <=> ((int)($a['rating'] ?? 0));
                if ($rCmp !== 0) return $rCmp;
                return mb_strlen(trim((string)($b['comment'] ?? ''))) <=> mb_strlen(trim((string)($a['comment'] ?? '')));
            });
            if ((int)($helpfulPool[0]['helpful_count'] ?? 0) > 0) {
                $mostHelpful = $helpfulPool[0];
            }

            // Highest-Rated detailed pick: prefers 4-5 star reviews with helpfulness/detail, excluding duplicate pick
            $topPool = $cleanReviews;
            usort($topPool, static function (array $a, array $b): int {
                $rCmp = ((int)($b['rating'] ?? 0)) <=> ((int)($a['rating'] ?? 0));
                if ($rCmp !== 0) return $rCmp;
                $hcCmp = ((int)($b['helpful_count'] ?? 0)) <=> ((int)($a['helpful_count'] ?? 0));
                if ($hcCmp !== 0) return $hcCmp;
                return mb_strlen(trim((string)($b['comment'] ?? ''))) <=> mb_strlen(trim((string)($a['comment'] ?? '')));
            });
            foreach ($topPool as $cand) {
                if ((int)($cand['rating'] ?? 0) < 4) break;
                if ($mostHelpful && (int)$cand['review_id'] === (int)$mostHelpful['review_id']) {
                    continue;
                }
                $highestRated = $cand;
                break;
            }
        }

        return [
            'count'         => $count,
            'avg'           => $avg,
            'breakdown'     => $breakdown,
            'most_helpful'  => $mostHelpful,
            'highest_rated' => $highestRated,
        ];
    }

    /**
     * Atomically increments helpful vote count on a verified non-bot review.
     */
    public function markHelpful(int $reviewId): ?int {
        $cap = $this->capabilities();
        if (!$cap['helpful'] || $reviewId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare("
            SELECT r.*, l.status, l.end_date
            FROM reviews_tbl r
            JOIN listings_tbl l ON l.listing_id = r.listing_id
            WHERE r.review_id = ?
            LIMIT 1
        ");
        $stmt->execute([$reviewId]);
        $row = $stmt->fetch();
        if (!$row || self::isBotReview($row)) {
            return null;
        }
        if (($row['status'] ?? '') !== STATUS_ACTIVE || (!empty($row['end_date']) && $row['end_date'] < date('Y-m-d'))) {
            return null;
        }

        $upd = $this->db->prepare('UPDATE reviews_tbl SET helpful_count = helpful_count + 1 WHERE review_id = ?');
        $upd->execute([$reviewId]);

        $cntStmt = $this->db->prepare('SELECT helpful_count FROM reviews_tbl WHERE review_id = ?');
        $cntStmt->execute([$reviewId]);
        $newCount = (int)$cntStmt->fetchColumn();

        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $newCount;
    }

    /**
     * Saves or updates a listing owner's public response to a customer review.
     * Strictly enforces listing ownership.
     */
    public function saveOwnerReply(int $reviewId, int $ownerUserId, string $reply): array {
        $cap = $this->capabilities();
        if (!$cap['reply']) {
            return ['ok' => false, 'error' => 'Reply feature requires database migration 0006.'];
        }
        if ($reviewId <= 0 || $ownerUserId <= 0) {
            return ['ok' => false, 'error' => 'Invalid review or account.'];
        }

        $reply = mb_substr(trim($reply), 0, 1000);
        if (mb_strlen($reply) < 2) {
            return ['ok' => false, 'error' => 'Reply must be at least 2 characters long.'];
        }
        if (self::isBotReview(['user_name' => 'Owner', 'user_email' => '', 'comment' => $reply, 'is_approved' => 1], false)) {
            return ['ok' => false, 'error' => 'Reply cannot include disallowed links, HTML, or spam patterns.'];
        }

        $stmt = $this->db->prepare('
            SELECT r.review_id, r.listing_id, l.user_id, l.slug, l.name
            FROM reviews_tbl r
            JOIN listings_tbl l ON l.listing_id = r.listing_id
            WHERE r.review_id = ?
            LIMIT 1
        ');
        $stmt->execute([$reviewId]);
        $row = $stmt->fetch();
        if (!$row || (int)($row['user_id'] ?? 0) !== $ownerUserId) {
            return ['ok' => false, 'error' => 'Review not found or access denied.'];
        }

        $upd = $this->db->prepare('
            UPDATE reviews_tbl
            SET owner_reply = :reply, owner_reply_by = :uid, owner_reply_at = NOW()
            WHERE review_id = :rid
        ');
        $upd->execute([
            ':reply' => $reply,
            ':uid'   => $ownerUserId,
            ':rid'   => $reviewId,
        ]);

        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return [
            'ok'         => true,
            'listing_id' => (int)$row['listing_id'],
            'slug'       => (string)($row['slug'] ?? ''),
        ];
    }

    /**
     * Deletes an owner reply (allowed for listing owner or admin).
     */
    public function deleteOwnerReply(int $reviewId, int $actorUserId, bool $isAdmin = false): array {
        $cap = $this->capabilities();
        if (!$cap['reply'] || $reviewId <= 0) {
            return ['ok' => false, 'error' => 'Invalid request.'];
        }
        $stmt = $this->db->prepare('
            SELECT r.review_id, r.listing_id, l.user_id, l.slug
            FROM reviews_tbl r
            JOIN listings_tbl l ON l.listing_id = r.listing_id
            WHERE r.review_id = ?
            LIMIT 1
        ');
        $stmt->execute([$reviewId]);
        $row = $stmt->fetch();
        if (!$row || (!$isAdmin && (int)($row['user_id'] ?? 0) !== $actorUserId)) {
            return ['ok' => false, 'error' => 'Access denied.'];
        }

        $upd = $this->db->prepare('UPDATE reviews_tbl SET owner_reply = NULL, owner_reply_by = NULL, owner_reply_at = NULL WHERE review_id = ?');
        $upd->execute([$reviewId]);

        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return ['ok' => true, 'slug' => (string)($row['slug'] ?? '')];
    }

    /**
     * Fetches clean customer reviews across all listings owned by $userId (for Business Dashboard).
     */
    public function getByOwner(int $userId, int $limit = 40): array {
        if ($userId <= 0) return [];
        $stmt = $this->db->prepare('
            SELECT r.*, l.name AS listing_name, l.slug AS listing_slug, l.logo AS listing_logo, l.image AS listing_image
            FROM reviews_tbl r
            JOIN listings_tbl l ON r.listing_id = l.listing_id
            WHERE l.user_id = ?
            ORDER BY r.created_at DESC
            LIMIT ' . max(1, min(100, (int)$limit))
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        return array_values(array_filter($rows, static fn(array $r) => !self::isBotReview($r)));
    }

    public function hasRecentDuplicate(int $listingId, string $comment): bool {
        $norm = strtolower(preg_replace('/\s+/', ' ', trim($comment)));
        if ($norm === '') return false;
        $stmt = $this->db->prepare('SELECT comment FROM reviews_tbl WHERE listing_id = ? ORDER BY created_at DESC LIMIT 30');
        $stmt->execute([$listingId]);
        foreach ($stmt->fetchAll() as $r) {
            if (strtolower(preg_replace('/\s+/', ' ', trim((string)($r['comment'] ?? '')))) === $norm) {
                return true;
            }
        }
        return false;
    }

    public function countBotReviews(): int {
        $rows = $this->db->query('SELECT review_id, user_name, user_email, comment, is_approved FROM reviews_tbl')->fetchAll();
        $cnt = 0;
        foreach ($rows as $r) {
            if (self::isBotReview($r)) $cnt++;
        }
        return $cnt;
    }

    public function purgeBotReviews(): int {
        $rows = $this->db->query('SELECT review_id, user_name, user_email, comment, is_approved FROM reviews_tbl')->fetchAll();
        $ids = [];
        foreach ($rows as $r) {
            if (self::isBotReview($r)) {
                $ids[] = (int)$r['review_id'];
            }
        }
        if (empty($ids)) return 0;

        $ownTx = !$this->db->inTransaction();
        if ($ownTx) $this->db->beginTransaction();
        try {
            $deleted = 0;
            foreach (array_chunk($ids, 100) as $chunk) {
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $del = $this->db->prepare("DELETE FROM reviews_tbl WHERE review_id IN ({$placeholders})");
                $del->execute($chunk);
                $deleted += $del->rowCount();
            }
            if ($ownTx) $this->db->commit();
            if (function_exists('cacheInvalidateAll')) {
                cacheInvalidateAll();
            }
            return $deleted;
        } catch (Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function getAll(int $page = 1): array {
        $offset = ($page - 1) * PER_PAGE;
        $stmt   = $this->db->prepare('
            SELECT r.*, l.name AS listing_name
            FROM reviews_tbl r
            LEFT JOIN listings_tbl l ON r.listing_id = l.listing_id
            ORDER BY r.created_at DESC
            LIMIT ' . PER_PAGE . ' OFFSET ' . $offset);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        $isApproved = isset($data['is_approved']) ? (int)$data['is_approved'] : 1;
        $stmt = $this->db->prepare('
            INSERT INTO reviews_tbl (listing_id, user_name, user_email, rating, comment, is_approved)
            VALUES (:listing_id, :user_name, :user_email, :rating, :comment, :is_approved)
        ');
        $stmt->execute([
            ':listing_id'  => $data['listing_id'],
            ':user_name'   => $data['user_name'],
            ':user_email'  => $data['user_email'] ?? null,
            ':rating'      => max(1, min(5, (int)$data['rating'])),
            ':comment'     => $data['comment'] ?? null,
            ':is_approved' => $isApproved,
        ]);
        $id = (int)$this->db->lastInsertId();
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $id;
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM reviews_tbl WHERE review_id = ?');
        $res  = $stmt->execute([$id]);
        if ($res && function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
        return $res;
    }

    public function getRatingAvg(int $listingId): float {
        $clean = $this->getByListing($listingId);
        if (empty($clean)) return 0.0;
        $sum = 0;
        foreach ($clean as $r) {
            $sum += max(1, min(5, (int)($r['rating'] ?? 0)));
        }
        return round($sum / count($clean), 1);
    }

    public function getCount(int $listingId): int {
        return count($this->getByListing($listingId));
    }

    public function approve(int $id): bool {
        $stmt = $this->db->prepare('UPDATE reviews_tbl SET is_approved = 1 WHERE review_id = ?');
        return $stmt->execute([$id]);
    }
}
