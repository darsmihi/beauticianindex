<?php
// ============================================================
// models/CouponSalesModel.php – Coupon Sales Tracker CRUD
// ============================================================

class CouponSalesModel {

    private PDO $db;

    public function __construct() {
        $this->db = getDb();
    }

    // ── Fetch all entries (newest first) ──────────────────────
    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM coupon_sales_tbl ORDER BY entry_date DESC, created_at DESC");
        return $stmt->fetchAll();
    }

    // ── Fetch single entry by ID ─────────────────────────────
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM coupon_sales_tbl WHERE entry_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // ── Create a new entry ───────────────────────────────────
    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO coupon_sales_tbl
                (coupon_code, salesperson_name, employee_code, entry_date, due_date, parlour_name, discount_amount, notes, custom_data)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['coupon_code'],
            $data['salesperson_name'],
            $data['employee_code'],
            $data['entry_date'],
            $data['due_date'] ?? null,
            $data['parlour_name'],
            $data['discount_amount'],
            $data['notes'] ?? null,
            $data['custom_data'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    // ── Update an existing entry ─────────────────────────────
    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE coupon_sales_tbl SET
                coupon_code      = ?,
                salesperson_name = ?,
                employee_code    = ?,
                entry_date       = ?,
                due_date         = ?,
                parlour_name     = ?,
                discount_amount  = ?,
                notes            = ?,
                custom_data      = ?
            WHERE entry_id = ?
        ");
        return $stmt->execute([
            $data['coupon_code'],
            $data['salesperson_name'],
            $data['employee_code'],
            $data['entry_date'],
            $data['due_date'] ?? null,
            $data['parlour_name'],
            $data['discount_amount'],
            $data['notes'] ?? null,
            $data['custom_data'] ?? null,
            $id,
        ]);
    }

    // ── Delete an entry ──────────────────────────────────────
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM coupon_sales_tbl WHERE entry_id = ?");
        return $stmt->execute([$id]);
    }

    // ── Fetch all for CSV export ─────────────────────────────
    public function getAllForExport(): array {
        $stmt = $this->db->query("
            SELECT
                coupon_code,
                salesperson_name,
                employee_code,
                entry_date,
                due_date,
                parlour_name,
                discount_amount,
                notes,
                custom_data,
                created_at
            FROM coupon_sales_tbl
            ORDER BY entry_date DESC, created_at DESC
        ");
        return $stmt->fetchAll();
    }

    // ── Dashboard stats ──────────────────────────────────────
    public function getStats(): array {
        $total      = $this->db->query("SELECT COUNT(*) FROM coupon_sales_tbl")->fetchColumn() ?: 0;
        $totalDisc  = $this->db->query("SELECT COALESCE(SUM(discount_amount), 0) FROM coupon_sales_tbl")->fetchColumn();
        $uniqueSP   = $this->db->query("SELECT COUNT(DISTINCT employee_code) FROM coupon_sales_tbl")->fetchColumn() ?: 0;
        $uniqueParl = $this->db->query("SELECT COUNT(DISTINCT parlour_name) FROM coupon_sales_tbl")->fetchColumn() ?: 0;

        return [
            'total_entries'      => (int)$total,
            'total_discount'     => (float)$totalDisc,
            'unique_salespersons'=> (int)$uniqueSP,
            'unique_parlours'    => (int)$uniqueParl,
        ];
    }

    // ── Custom Field Management ──────────────────────────────

    public function getCustomFields(): array {
        return $this->db->query("SELECT * FROM coupon_sales_fields_tbl ORDER BY sort_order ASC, created_at ASC")->fetchAll();
    }

    public function addField(array $data): bool {
        $stmt = $this->db->prepare("
            INSERT INTO coupon_sales_fields_tbl (field_name, field_key, field_type, is_required)
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['field_name'],
            $data['field_key'],
            $data['field_type'],
            $data['is_required'] ?? 0
        ]);
    }

    public function deleteField(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM coupon_sales_fields_tbl WHERE field_id = ?");
        return $stmt->execute([$id]);
    }
}
