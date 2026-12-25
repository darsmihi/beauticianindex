<?php
// =============================================================================
// models/ClientDraftModel.php
// Manages admin-assisted client onboarding drafts, one-time signed payment /
// Google-login approval links, and post-activation claim state.
// =============================================================================

class ClientDraftModel {
    private PDO $db;
    private static ?bool $tableReadyCache = null;

    public function __construct() {
        $this->db = getDb();
    }

    /**
     * Check safely whether migration 0004 has been applied.
     */
    public function tableExists(): bool {
        if (self::$tableReadyCache !== null) {
            return self::$tableReadyCache;
        }
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'admin_client_drafts_tbl'");
            self::$tableReadyCache = ($stmt !== false && $stmt->fetchColumn() !== false);
        } catch (Throwable $e) {
            self::$tableReadyCache = false;
        }
        return self::$tableReadyCache;
    }

    /**
     * Create a new client onboarding draft and return its draft_id.
     */
    public function createDraft(array $data): int {
        $payloadJson = is_string($data['listing_payload'] ?? null)
            ? $data['listing_payload']
            : json_encode($data['listing_payload'] ?? [], JSON_UNESCAPED_UNICODE);

        $stmt = $this->db->prepare("
            INSERT INTO admin_client_drafts_tbl (
                created_by_admin_id, client_name, client_email, client_phone,
                category_id, category_slug, business_name,
                login_mode, payment_mode, applied_coupon_code,
                listing_payload, status, claim_allowed, approved_user_id, approved_email
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            (int)($data['created_by_admin_id'] ?? 0),
            trim((string)($data['client_name'] ?? '')),
            strtolower(trim((string)($data['client_email'] ?? ''))),
            trim((string)($data['client_phone'] ?? '')),
            !empty($data['category_id']) ? (int)$data['category_id'] : null,
            trim((string)($data['category_slug'] ?? '')),
            trim((string)($data['business_name'] ?? '')),
            $this->sanitizeLoginMode((string)($data['login_mode'] ?? 'google_approval')),
            $this->sanitizePaymentMode((string)($data['payment_mode'] ?? 'client_link')),
            !empty($data['applied_coupon_code']) ? strtoupper(trim((string)$data['applied_coupon_code'])) : null,
            $payloadJson ?: '{}',
            $this->sanitizeStatus((string)($data['status'] ?? 'draft')),
            isset($data['claim_allowed']) ? (int)(bool)$data['claim_allowed'] : 1,
            !empty($data['approved_user_id']) ? (int)$data['approved_user_id'] : null,
            !empty($data['approved_email']) ? strtolower(trim((string)$data['approved_email'])) : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Update an existing unpaid/non-completed draft.
     */
    public function updateDraft(int $draftId, array $data): bool {
        $payloadJson = is_string($data['listing_payload'] ?? null)
            ? $data['listing_payload']
            : json_encode($data['listing_payload'] ?? [], JSON_UNESCAPED_UNICODE);

        $stmt = $this->db->prepare("
            UPDATE admin_client_drafts_tbl
            SET client_name = ?,
                client_email = ?,
                client_phone = ?,
                category_id = ?,
                category_slug = ?,
                business_name = ?,
                login_mode = ?,
                payment_mode = ?,
                applied_coupon_code = ?,
                listing_payload = ?,
                razorpay_order_id = NULL
            WHERE draft_id = ? AND status <> 'completed'
        ");
        return $stmt->execute([
            trim((string)($data['client_name'] ?? '')),
            strtolower(trim((string)($data['client_email'] ?? ''))),
            trim((string)($data['client_phone'] ?? '')),
            !empty($data['category_id']) ? (int)$data['category_id'] : null,
            trim((string)($data['category_slug'] ?? '')),
            trim((string)($data['business_name'] ?? '')),
            $this->sanitizeLoginMode((string)($data['login_mode'] ?? 'google_approval')),
            $this->sanitizePaymentMode((string)($data['payment_mode'] ?? 'client_link')),
            !empty($data['applied_coupon_code']) ? strtoupper(trim((string)$data['applied_coupon_code'])) : null,
            $payloadJson ?: '{}',
            $draftId,
        ]);
    }

    public function getById(int $draftId): ?array {
        if (!$this->tableExists()) return null;
        $stmt = $this->db->prepare("
            SELECT d.*,
                   (d.token_expires_at IS NOT NULL AND d.token_expires_at <= NOW()) AS is_token_expired,
                   l.slug AS listing_slug,
                   l.status AS listing_status,
                   u.email AS user_email,
                   u.google_id AS user_google_id,
                   p.status AS payment_status,
                   p.amount AS payment_amount,
                   p.razorpay_payment_id AS payment_txn_id
            FROM admin_client_drafts_tbl d
            LEFT JOIN listings_tbl l ON d.listing_id = l.listing_id
            LEFT JOIN users_tbl u ON d.approved_user_id = u.user_id
            LEFT JOIN payments_tbl p ON d.razorpay_order_id = p.razorpay_order_id
            WHERE d.draft_id = ?
            LIMIT 1
        ");
        $stmt->execute([$draftId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Look up a draft safely from its raw 64-hex token (stores SHA-256 hash in DB).
     */
    public function findByRawToken(string $rawToken): ?array {
        if (!$this->tableExists()) return null;
        $rawToken = strtolower(trim($rawToken));
        if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
            return null;
        }
        $hash = hash('sha256', $rawToken);
        $stmt = $this->db->prepare("
            SELECT d.*,
                   (d.token_expires_at IS NOT NULL AND d.token_expires_at <= NOW()) AS is_token_expired,
                   l.slug AS listing_slug,
                   l.status AS listing_status,
                   u.email AS user_email,
                   u.google_id AS user_google_id,
                   p.status AS payment_status,
                   p.amount AS payment_amount,
                   p.razorpay_payment_id AS payment_txn_id
            FROM admin_client_drafts_tbl d
            LEFT JOIN listings_tbl l ON d.listing_id = l.listing_id
            LEFT JOIN users_tbl u ON d.approved_user_id = u.user_id
            LEFT JOIN payments_tbl p ON d.razorpay_order_id = p.razorpay_order_id
            WHERE d.token_hash = ?
            LIMIT 1
        ");
        $stmt->execute([$hash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPendingByEmail(string $email): ?array {
        if (!$this->tableExists()) return null;
        $email = strtolower(trim($email));
        if ($email === '') return null;
        $stmt = $this->db->prepare("
            SELECT *
            FROM admin_client_drafts_tbl
            WHERE client_email = ? AND status IN ('draft','awaiting_client','awaiting_payment')
            ORDER BY draft_id DESC
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAllRecent(int $limit = 100): array {
        if (!$this->tableExists()) return [];
        $limit = max(1, min(300, $limit));
        $stmt = $this->db->prepare("
            SELECT d.*,
                   (d.token_expires_at IS NOT NULL AND d.token_expires_at <= NOW()) AS is_token_expired,
                   l.slug AS listing_slug,
                   l.status AS listing_status,
                   u.email AS user_email,
                   u.google_id AS user_google_id,
                   p.status AS payment_status,
                   p.amount AS payment_amount,
                   p.razorpay_payment_id AS payment_txn_id,
                   p.created_at AS payment_created_at
            FROM admin_client_drafts_tbl d
            LEFT JOIN listings_tbl l ON d.listing_id = l.listing_id
            LEFT JOIN users_tbl u ON d.approved_user_id = u.user_id
            LEFT JOIN payments_tbl p ON d.razorpay_order_id = p.razorpay_order_id
            ORDER BY d.draft_id DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Issue or rotate a cryptographically random 64-hex token; only SHA-256 hash
     * is stored in DB. Returns raw token to embed in the one-time share URL.
     */
    public function issueToken(int $draftId, int $ttlDays = 7, ?string $statusOverride = null): string {
        $ttlDays  = max(1, min(30, $ttlDays));
        $rawToken = bin2hex(random_bytes(32));
        $hash     = hash('sha256', $rawToken);

        $sql = "
            UPDATE admin_client_drafts_tbl
            SET token_hash = ?,
                token_expires_at = DATE_ADD(NOW(), INTERVAL {$ttlDays} DAY),
                claim_allowed = 1,
                last_sent_at = NOW()
        ";
        $params = [$hash];

        if ($statusOverride !== null) {
            $sql .= ", status = ? ";
            $params[] = $this->sanitizeStatus($statusOverride);
        } else {
            $sql .= ", status = CASE WHEN status IN ('draft','revoked','expired') THEN 'awaiting_client' ELSE status END ";
        }

        $sql .= " WHERE draft_id = ?";
        $params[] = $draftId;

        $this->db->prepare($sql)->execute($params);
        return $rawToken;
    }

    public function touchLastSent(int $draftId): void {
        if (!$this->tableExists()) return;
        $this->db->prepare("UPDATE admin_client_drafts_tbl SET last_sent_at = NOW() WHERE draft_id = ?")
                 ->execute([$draftId]);
    }

    public function revokeToken(int $draftId): bool {
        if (!$this->tableExists()) return false;
        $stmt = $this->db->prepare("
            UPDATE admin_client_drafts_tbl
            SET token_hash = NULL,
                token_expires_at = NULL,
                claim_allowed = 0,
                status = CASE WHEN status = 'completed' THEN 'completed' ELSE 'revoked' END
            WHERE draft_id = ?
        ");
        return $stmt->execute([$draftId]);
    }

    /**
     * Record that client explicitly approved/connected Google Sign-In.
     */
    public function markGoogleApproved(int $draftId, int $userId, string $email): bool {
        $stmt = $this->db->prepare("
            UPDATE admin_client_drafts_tbl
            SET approved_user_id = ?,
                approved_email = ?,
                google_approved_at = NOW(),
                status = CASE WHEN status IN ('draft','awaiting_client') THEN 'awaiting_payment' ELSE status END,
                razorpay_order_id = CASE WHEN status = 'completed' THEN razorpay_order_id ELSE NULL END,
                claim_allowed = CASE WHEN status = 'completed' THEN 0 ELSE claim_allowed END,
                token_expires_at = CASE WHEN status = 'completed' THEN NOW() ELSE token_expires_at END
            WHERE draft_id = ?
        ");
        return $stmt->execute([$userId, strtolower(trim($email)), $draftId]);
    }

    /**
     * Attach a non-Google verified client account (password fallback or existing user).
     */
    public function markAccountApproved(int $draftId, int $userId, string $email): bool {
        $stmt = $this->db->prepare("
            UPDATE admin_client_drafts_tbl
            SET approved_user_id = ?,
                approved_email = ?,
                status = CASE WHEN status IN ('draft','awaiting_client') THEN 'awaiting_payment' ELSE status END,
                razorpay_order_id = CASE WHEN status = 'completed' THEN razorpay_order_id ELSE NULL END,
                claim_allowed = CASE WHEN status = 'completed' THEN 0 ELSE claim_allowed END
            WHERE draft_id = ?
        ");
        return $stmt->execute([$userId, strtolower(trim($email)), $draftId]);
    }

    public function attachOrderId(int $draftId, string $orderId, string $newStatus = 'awaiting_payment'): bool {
        $stmt = $this->db->prepare("
            UPDATE admin_client_drafts_tbl
            SET razorpay_order_id = ?,
                status = CASE WHEN status = 'completed' THEN 'completed' ELSE ? END
            WHERE draft_id = ?
        ");
        return $stmt->execute([$orderId, $this->sanitizeStatus($newStatus), $draftId]);
    }

    /**
     * Mark draft completed after payment verification creates its listing.
     * In Scenario 2 (admin_pay + google_approval before client linked Google),
     * keeps claim_allowed = 1 and token intact so client can still connect Google.
     */
    public function markCompleted(int $draftId, int $listingId, ?int $userId = null): bool {
        if (!$this->tableExists()) return false;
        $stmt = $this->db->prepare("
            UPDATE admin_client_drafts_tbl
            SET status = 'completed',
                listing_id = ?,
                approved_user_id = COALESCE(approved_user_id, ?),
                claim_allowed = CASE
                    WHEN login_mode = 'google_approval' AND google_approved_at IS NULL THEN 1
                    ELSE 0
                END,
                token_expires_at = CASE
                    WHEN login_mode <> 'google_approval' OR google_approved_at IS NOT NULL THEN NOW()
                    ELSE token_expires_at
                END
            WHERE draft_id = ?
        ");
        return $stmt->execute([$listingId, $userId, $draftId]);
    }

    public function deleteDraft(int $draftId): bool {
        if (!$this->tableExists() || $draftId <= 0) return false;
        $stmt = $this->db->prepare("DELETE FROM admin_client_drafts_tbl WHERE draft_id = ?");
        return $stmt->execute([$draftId]);
    }

    /**
     * Collect normalized relative upload paths stored inside a draft's JSON payload.
     *
     * @return string[]
     */
    public function extractPayloadMediaPaths(?string $payloadJson): array {
        $snap = json_decode((string)$payloadJson, true);
        if (!is_array($snap)) return [];
        $paths = [];
        foreach (['image', 'logo', 'logo_path', 'video_path'] as $key) {
            if (!empty($snap[$key]) && is_string($snap[$key])) {
                $paths[] = trim($snap[$key]);
            }
        }
        foreach (['work_photos', 'gallery'] as $gKey) {
            if (!empty($snap[$gKey]) && is_array($snap[$gKey])) {
                foreach ($snap[$gKey] as $img) {
                    if (!empty($img) && is_string($img)) {
                        $paths[] = trim($img);
                    }
                }
            }
        }
        return array_values(array_unique(array_filter($paths)));
    }

    /**
     * Checks whether a given upload filename is still referenced by any live
     * listing, unpaid payment snapshot, or another client onboarding draft.
     */
    public function isMediaReferencedElsewhere(string $relativePath, int $excludeDraftId = 0): bool {
        $base = basename($relativePath);
        if ($base === '' || $base === '.' || $base === '..') return true;
        $like = '%' . $base . '%';

        try {
            $s1 = $this->db->prepare("
                SELECT 1 FROM listings_tbl
                WHERE image LIKE ? OR logo LIKE ? OR video_path LIKE ? OR gallery LIKE ?
                LIMIT 1
            ");
            $s1->execute([$like, $like, $like, $like]);
            if ($s1->fetchColumn() !== false) return true;

            $s2 = $this->db->prepare("
                SELECT 1 FROM payments_tbl
                WHERE listing_id IS NULL AND temp_listing_data LIKE ?
                LIMIT 1
            ");
            $s2->execute([$like]);
            if ($s2->fetchColumn() !== false) return true;

            if ($this->tableExists()) {
                $s3 = $this->db->prepare("
                    SELECT 1 FROM admin_client_drafts_tbl
                    WHERE draft_id <> ? AND listing_payload LIKE ?
                    LIMIT 1
                ");
                $s3->execute([$excludeDraftId, $like]);
                if ($s3->fetchColumn() !== false) return true;
            }
        } catch (Throwable $e) {
            return true; // Fail safe: keep file if DB check fails
        }
        return false;
    }

    /**
     * Lock draft inside an active DB transaction to prevent concurrent checkouts.
     */
    public function lockForUpdate(int $draftId): ?array {
        $stmt = $this->db->prepare("
            SELECT *,
                   (token_expires_at IS NOT NULL AND token_expires_at <= NOW()) AS is_token_expired
            FROM admin_client_drafts_tbl
            WHERE draft_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$draftId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Build shareable one-time portal URL from raw token.
     */
    public static function buildShareUrl(string $rawToken): string {
        return APP_URL . 'index.php?page=client_pay&t=' . urlencode($rawToken);
    }

    public static function isTokenValidForPortal(array $draft): bool {
        if (!empty($draft['is_token_expired'])) return false;
        $status = (string)($draft['status'] ?? '');
        if ($status === 'revoked' || $status === 'expired') return false;
        if ($status === 'completed') {
            return !empty($draft['claim_allowed'])
                && ($draft['login_mode'] ?? '') === 'google_approval'
                && empty($draft['google_approved_at']);
        }
        return in_array($status, ['awaiting_client', 'awaiting_payment'], true);
    }

    private function sanitizeLoginMode(string $mode): string {
        return in_array($mode, ['google_approval', 'email_password', 'existing_account'], true)
            ? $mode
            : 'google_approval';
    }

    private function sanitizePaymentMode(string $mode): string {
        return in_array($mode, ['client_link', 'admin_pay'], true)
            ? $mode
            : 'client_link';
    }

    private function sanitizeStatus(string $status): string {
        $allowed = ['draft', 'awaiting_client', 'awaiting_payment', 'completed', 'revoked', 'expired'];
        return in_array($status, $allowed, true) ? $status : 'draft';
    }
}
