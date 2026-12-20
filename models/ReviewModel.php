<?php
// ============================================================
// models/ReviewModel.php
// ============================================================

class ReviewModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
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

    public function getByListing(int $listingId): array {
        $stmt = $this->db->prepare('SELECT * FROM reviews_tbl WHERE listing_id = ? ORDER BY created_at DESC');
        $stmt->execute([$listingId]);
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
