<?php
// ============================================================
// models/EventModel.php
// ============================================================

class EventModel {

    private PDO $db;
    private static ?array $activeCache = null;

    public function __construct() {
        $this->db = getDb();
    }

    private function invalidateCache(): void {
        self::$activeCache = null;
        if (function_exists('cacheInvalidateAll')) {
            cacheInvalidateAll();
        }
    }

    /** Return all active events ordered by sort_order, then newest (cached) */
    public function getActive(): array {
        if (self::$activeCache !== null) {
            return self::$activeCache;
        }
        if (function_exists('cacheGet')) {
            $cached = cacheGet('events_active');
            if (is_array($cached)) {
                self::$activeCache = $cached;
                return $cached;
            }
        }
        $stmt = $this->db->query(
            "SELECT * FROM events_tbl WHERE status = 1 ORDER BY sort_order ASC, created_at DESC"
        );
        self::$activeCache = $stmt->fetchAll();
        if (function_exists('cacheSet')) {
            cacheSet('events_active', self::$activeCache);
        }
        return self::$activeCache;
    }

    /** Return all events (admin) */
    public function getAll(): array {
        $stmt = $this->db->query(
            "SELECT * FROM events_tbl ORDER BY sort_order ASC, created_at DESC"
        );
        return $stmt->fetchAll();
    }

    /** Get single event by ID */
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM events_tbl WHERE event_id = ?");
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        return $r ?: null;
    }

    /** Create a new event */
    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO events_tbl (name, description, price, event_link, image, event_date, venue, whatsapp, instagram, facebook, youtube, other_socials, status, sort_order)
             VALUES (:name, :description, :price, :event_link, :image, :event_date, :venue, :whatsapp, :instagram, :facebook, :youtube, :other_socials, :status, :sort_order)"
        );
        $stmt->execute([
            ':name'         => $data['name'],
            ':description'  => $data['description']  ?? null,
            ':price'        => $data['price']         ?? 'Free',
            ':event_link'   => $data['event_link']    ?? null,
            ':image'        => $data['image']         ?? null,
            ':event_date'   => $data['event_date']    ?? null,
            ':venue'        => $data['venue']         ?? null,
            ':whatsapp'     => $data['whatsapp']      ?? null,
            ':instagram'    => $data['instagram']     ?? null,
            ':facebook'     => $data['facebook']      ?? null,
            ':youtube'      => $data['youtube']       ?? null,
            ':other_socials'=> $data['other_socials'] ?? null,
            ':status'       => $data['status']        ?? 1,
            ':sort_order'   => $data['sort_order']    ?? 0,
        ]);
        $id = (int)$this->db->lastInsertId();
        $this->invalidateCache();
        return $id;
    }

    /** Toggle active/inactive */
    public function toggleStatus(int $id): void {
        $this->db->prepare("UPDATE events_tbl SET status = 1 - status WHERE event_id = ?")->execute([$id]);
        $this->invalidateCache();
    }

    /** Delete an event */
    public function delete(int $id): void {
        $this->db->prepare("DELETE FROM events_tbl WHERE event_id = ?")->execute([$id]);
        $this->invalidateCache();
    }

    /** Update an event */
    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare(
            "UPDATE events_tbl SET 
                name = :name, 
                description = :description, 
                price = :price, 
                event_link = :event_link, 
                image = :image, 
                event_date = :event_date, 
                venue = :venue, 
                whatsapp = :whatsapp,
                instagram = :instagram,
                facebook = :facebook,
                youtube = :youtube,
                other_socials = :other_socials,
                sort_order = :sort_order 
             WHERE event_id = :id"
        );
        $res = $stmt->execute([
            ':name'         => $data['name'],
            ':description'  => $data['description']  ?? null,
            ':price'        => $data['price']         ?? 'Free',
            ':event_link'   => $data['event_link']    ?? null,
            ':image'        => $data['image']         ?? null,
            ':event_date'   => $data['event_date']    ?? null,
            ':venue'        => $data['venue']         ?? null,
            ':whatsapp'     => $data['whatsapp']      ?? null,
            ':instagram'    => $data['instagram']     ?? null,
            ':facebook'     => $data['facebook']      ?? null,
            ':youtube'      => $data['youtube']       ?? null,
            ':other_socials'=> $data['other_socials'] ?? null,
            ':sort_order'   => $data['sort_order']    ?? 0,
            ':id'           => $id
        ]);
        $this->invalidateCache();
        return $res;
    }
}
