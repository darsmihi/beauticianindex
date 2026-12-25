<?php
// ============================================================
// models/UserModel.php
// ============================================================

class UserModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users_tbl WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users_tbl WHERE user_id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByGoogleId(string $googleId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users_tbl WHERE google_id = ? LIMIT 1');
        $stmt->execute([$googleId]);
        return $stmt->fetch() ?: null;
    }

    public function countByGoogleId(string $googleId): int {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users_tbl WHERE google_id = ?');
        $stmt->execute([$googleId]);
        return (int)$stmt->fetchColumn();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare('
            INSERT INTO users_tbl (name, email, phone, password_hash, role, google_id, avatar)
            VALUES (:name, :email, :phone, :password_hash, :role, :google_id, :avatar)
        ');
        $stmt->execute([
            ':name'          => $data['name'],
            ':email'         => $data['email'],
            ':phone'         => $data['phone'] ?? null,
            ':password_hash' => $data['password_hash'] ?? null,
            ':role'          => $data['role'] ?? ROLE_BUSINESS,
            ':google_id'     => $data['google_id'] ?? null,
            ':avatar'        => $data['avatar'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $fields = [];
        $params = [];
        foreach (['name','email','phone','password_hash','avatar','is_active','google_id','role'] as $col) {
            if (array_key_exists($col, $data)) {
                $fields[] = "`$col` = :$col";
                $params[":$col"] = $data[$col];
            }
        }
        if (empty($fields)) return false;
        $params[':id'] = $id;
        $stmt = $this->db->prepare('UPDATE users_tbl SET ' . implode(',', $fields) . ' WHERE user_id = :id');
        return $stmt->execute($params);
    }

    public function getAll(): array {
        return $this->db->query('SELECT * FROM users_tbl ORDER BY created_at DESC')->fetchAll();
    }

    public function getAllWithStatus(bool $includeDeveloper = false): array {
        $where  = '';
        $params = [];
        if (!$includeDeveloper && defined('DEVELOPER_EMAIL') && DEVELOPER_EMAIL !== '') {
            $where    = 'WHERE LOWER(u.email) <> ?';
            $params[] = DEVELOPER_EMAIL;
        }
        $sql = "
            SELECT 
                u.user_id, u.name, u.email, u.phone, u.created_at, u.role, u.is_active,
                (SELECT COUNT(*) FROM payments_tbl p WHERE p.user_id = u.user_id AND p.status='paid') as paid_count,
                (SELECT COUNT(*) FROM listings_tbl l WHERE l.user_id = u.user_id AND l.status='active') as listing_count
            FROM users_tbl u
            {$where}
            ORDER BY u.created_at DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function emailExists(string $email, int $excludeId = 0): bool {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users_tbl WHERE email = ? AND user_id != ?');
        $stmt->execute([$email, $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
