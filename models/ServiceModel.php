<?php
// ============================================================
// models/ServiceModel.php
// ============================================================

class ServiceModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function getByListing(int $listingId): array {
        $stmt = $this->db->prepare(
            'SELECT * FROM services_tbl WHERE listing_id = ? ORDER BY sort_order ASC, service_id ASC'
        );
        $stmt->execute([$listingId]);
        return $stmt->fetchAll();
    }

    public function saveForListing(int $listingId, array $services): void {
        // Delete existing then re-insert
        $del = $this->db->prepare('DELETE FROM services_tbl WHERE listing_id = ?');
        $del->execute([$listingId]);

        $ins = $this->db->prepare(
            'INSERT INTO services_tbl (listing_id, service_name, price, sort_order) VALUES (?,?,?,?)'
        );
        foreach ($services as $i => $svc) {
            if (empty(trim($svc['name'] ?? ''))) continue;
            $ins->execute([
                $listingId,
                trim($svc['name']),
                isset($svc['price']) && $svc['price'] !== '' ? (float)$svc['price'] : null,
                $i,
            ]);
        }
    }

    public function delete(int $serviceId): bool {
        $stmt = $this->db->prepare('DELETE FROM services_tbl WHERE service_id = ?');
        return $stmt->execute([$serviceId]);
    }
}
