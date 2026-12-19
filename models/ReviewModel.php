<?php
// ============================================================
// models/ReviewModel.php
// ============================================================

class ReviewModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function getByListing(int $listingId): array {
        $stmt = $this->db->prepare('SELECT * FROM reviews_tbl WHERE listing_id = ? ORDER BY created_at DESC');
        $stmt->execute([$listingId]);
        return $stmt->fetchAll();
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
        $stmt = $this->db->prepare('
            SELECT COALESCE(AVG(rating), 0) FROM reviews_tbl WHERE listing_id = ?
        ');
        $stmt->execute([$listingId]);
        return round((float)$stmt->fetchColumn(), 1);
    }

    public function getCount(int $listingId): int {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reviews_tbl WHERE listing_id = ?');
        $stmt->execute([$listingId]);
        return (int)$stmt->fetchColumn();
    }

    public function approve(int $id): bool {
        $stmt = $this->db->prepare('UPDATE reviews_tbl SET is_approved = 1 WHERE review_id = ?');
        return $stmt->execute([$id]);
    }
}
