<?php
// ============================================================
// models/PaymentModel.php
// ============================================================

class PaymentModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare('
            INSERT INTO payments_tbl
              (listing_id, user_id, razorpay_order_id, amount, currency, status, temp_listing_data)
            VALUES
              (:listing_id, :user_id, :razorpay_order_id, :amount, :currency, :status, :temp_listing_data)
        ');
        $stmt->execute([
            ':listing_id'        => $data['listing_id'] ?? null,
            ':user_id'           => $data['user_id']    ?? null,
            ':razorpay_order_id' => $data['razorpay_order_id'],
            ':amount'            => $data['amount'],
            ':currency'          => $data['currency']   ?? 'INR',
            ':status'            => 'created',
            ':temp_listing_data' => isset($data['temp_listing_data'])
                ? json_encode($data['temp_listing_data'])
                : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Creates a payment record already marked as 'paid' for ₹0 / free enrollments.
     * Returns a cryptographically random synthetic order ID (FREE_<hex>).
     */
    public function createFreeOrder(array $data): string {
        $freeOrderId = 'FREE_' . strtoupper(bin2hex(random_bytes(8)));
        $stmt = $this->db->prepare('
            INSERT INTO payments_tbl
              (listing_id, user_id, razorpay_order_id, amount, currency, status, temp_listing_data)
            VALUES
              (:listing_id, :user_id, :razorpay_order_id, :amount, :currency, :status, :temp_listing_data)
        ');
        $stmt->execute([
            ':listing_id'        => null,
            ':user_id'           => $data['user_id'] ?? null,
            ':razorpay_order_id' => $freeOrderId,
            ':amount'            => 0,
            ':currency'          => 'INR',
            ':status'            => 'paid',
            ':temp_listing_data' => isset($data['temp_listing_data'])
                ? json_encode($data['temp_listing_data'])
                : null,
        ]);
        return $freeOrderId;
    }

    /**
     * Creates a payment record marked as 'paid' specifically for local development simulations.
     * Distinctly identified with 'DEV_SIM_' prefix so it is never confused with a live transaction.
     */
    public function createDevSimulatedOrder(array $data): string {
        $devOrderId   = 'DEV_SIM_' . strtoupper(bin2hex(random_bytes(6)));
        $devPaymentId = 'pay_sim_' . bin2hex(random_bytes(6));
        $stmt = $this->db->prepare('
            INSERT INTO payments_tbl
              (listing_id, user_id, razorpay_order_id, razorpay_payment_id, razorpay_signature, amount, currency, status, temp_listing_data)
            VALUES
              (:listing_id, :user_id, :razorpay_order_id, :razorpay_payment_id, :razorpay_signature, :amount, :currency, :status, :temp_listing_data)
        ');
        $stmt->execute([
            ':listing_id'           => null,
            ':user_id'              => $data['user_id'] ?? null,
            ':razorpay_order_id'    => $devOrderId,
            ':razorpay_payment_id'  => $devPaymentId,
            ':razorpay_signature'   => 'DEV_SIMULATED_LOCAL_BYPASS',
            ':amount'               => (int)($data['amount'] ?? 0),
            ':currency'             => 'INR',
            ':status'               => 'paid',
            ':temp_listing_data'    => isset($data['temp_listing_data'])
                ? json_encode($data['temp_listing_data'])
                : null,
        ]);
        return $devOrderId;
    }

    public function updateOnSuccess(string $orderId, string $paymentId, string $signature): bool {
        // Idempotency: Do not process if already paid
        $check = $this->db->prepare('SELECT status FROM payments_tbl WHERE razorpay_order_id = ? LIMIT 1');
        $check->execute([$orderId]);
        $row = $check->fetch();
        if ($row && $row['status'] === 'paid') {
            return true; // Already processed
        }

        $stmt = $this->db->prepare('
            UPDATE payments_tbl
            SET razorpay_payment_id = :pid, razorpay_signature = :sig, status = "paid"
            WHERE razorpay_order_id = :oid AND status != "paid"
        ');
        return $stmt->execute([':pid' => $paymentId, ':sig' => $signature, ':oid' => $orderId]);
    }

    public function markFailed(string $orderId): bool {
        $stmt = $this->db->prepare('UPDATE payments_tbl SET status = "failed" WHERE razorpay_order_id = ? AND status != "paid"');
        return $stmt->execute([$orderId]);
    }

    public function getByOrderId(string $orderId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM payments_tbl WHERE razorpay_order_id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        return $stmt->fetch() ?: null;
    }

    public function linkListing(string $orderId, int $listingId, int $userId): bool {
        $stmt = $this->db->prepare(
            'UPDATE payments_tbl SET listing_id = ?, user_id = ? WHERE razorpay_order_id = ? AND listing_id IS NULL'
        );
        return $stmt->execute([$listingId, $userId, $orderId]);
    }

    public function updateTempListingData(string $orderId, array $listingData): bool {
        $stmt = $this->db->prepare(
            'UPDATE payments_tbl SET temp_listing_data = ? WHERE razorpay_order_id = ? AND status = "created"'
        );
        return $stmt->execute([json_encode($listingData, JSON_UNESCAPED_UNICODE), $orderId]);
    }

    /**
     * Marks a payment as paid and atomically records coupon usage once (inside a transaction).
     * Safe to call repeatedly from both browser callback and Razorpay webhook.
     */
    public function markPaidAndRecordCoupon(string $orderId, string $paymentId, string $signature): ?array {
        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }
        try {
            $sel = $this->db->prepare('SELECT * FROM payments_tbl WHERE razorpay_order_id = ? LIMIT 1 FOR UPDATE');
            $sel->execute([$orderId]);
            $payment = $sel->fetch();
            if (!$payment) {
                if ($ownTx) $this->db->rollBack();
                return null;
            }

            if ($payment['status'] !== 'paid') {
                $upd = $this->db->prepare('
                    UPDATE payments_tbl
                    SET razorpay_payment_id = :pid, razorpay_signature = :sig, status = "paid"
                    WHERE razorpay_order_id = :oid AND status != "paid"
                ');
                $upd->execute([':pid' => $paymentId, ':sig' => $signature, ':oid' => $orderId]);
                $payment['status']              = 'paid';
                $payment['razorpay_payment_id'] = $paymentId;
                $payment['razorpay_signature']  = $signature;
            }

            $tempData = json_decode($payment['temp_listing_data'] ?? '{}', true);
            if (!is_array($tempData)) $tempData = [];

            if (!empty($tempData['applied_coupon']) && empty($tempData['coupon_usage_recorded'])) {
                require_once BASE_PATH . 'models/PricingModel.php';
                (new PricingModel())->recordCouponUsage((string)$tempData['applied_coupon']);
                $tempData['coupon_usage_recorded'] = true;
                $updTemp = $this->db->prepare('UPDATE payments_tbl SET temp_listing_data = ? WHERE razorpay_order_id = ?');
                $encoded = json_encode($tempData);
                $updTemp->execute([$encoded, $orderId]);
                $payment['temp_listing_data'] = $encoded;
            }

            if ($ownTx) {
                $this->db->commit();
            }
            return $payment;
        } catch (Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Atomically creates a listing from a verified-paid order and links it to $userId.
     * Guarantees 1 payment -> at most 1 listing (SELECT ... FOR UPDATE).
     * Returns ['ok' => bool, 'listing_id' => ?int, 'already_linked' => bool, 'error' => ?string].
     */
    public function finalizePaidOrder(string $orderId, int $userId): array {
        if ($orderId === '' || $userId <= 0) {
            return ['ok' => false, 'listing_id' => null, 'already_linked' => false, 'error' => 'Invalid order or user.'];
        }

        require_once BASE_PATH . 'models/ListingModel.php';
        require_once BASE_PATH . 'models/PricingModel.php';
        require_once BASE_PATH . 'models/UserModel.php';

        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }
        try {
            $sel = $this->db->prepare('SELECT * FROM payments_tbl WHERE razorpay_order_id = ? LIMIT 1 FOR UPDATE');
            $sel->execute([$orderId]);
            $payment = $sel->fetch();

            if (!$payment || ($payment['status'] ?? '') !== 'paid') {
                if ($ownTx) $this->db->rollBack();
                return ['ok' => false, 'listing_id' => null, 'already_linked' => false, 'error' => 'Payment not verified.'];
            }

            // Ownership check — never allow claiming another user's payment or listing
            if (!empty($payment['user_id']) && (int)$payment['user_id'] !== $userId) {
                if ($ownTx) $this->db->rollBack();
                return ['ok' => false, 'listing_id' => null, 'already_linked' => false, 'error' => 'Payment belongs to another account.'];
            }

            // Idempotency: if already linked to a listing, return it without creating a duplicate
            if (!empty($payment['listing_id'])) {
                if ($ownTx) $this->db->commit();
                return ['ok' => true, 'listing_id' => (int)$payment['listing_id'], 'already_linked' => true, 'error' => null];
            }

            $tempData = json_decode($payment['temp_listing_data'] ?? '{}', true);
            if (empty($tempData) || !is_array($tempData)) {
                if ($ownTx) $this->db->rollBack();
                return ['ok' => false, 'listing_id' => null, 'already_linked' => false, 'error' => 'Missing listing data snapshot.'];
            }

            // Guard against duplicate completion of an Admin Client Onboarding draft
            $clientDraftId  = !empty($tempData['client_draft_id']) ? (int)$tempData['client_draft_id'] : 0;
            $hasDraftTable  = false;
            if ($clientDraftId > 0) {
                $hasDraftTable = (bool)$this->db->query(
                    "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'admin_client_drafts_tbl' LIMIT 1"
                )->fetchColumn();
                if ($hasDraftTable) {
                    $dSel = $this->db->prepare('SELECT draft_id, status, listing_id FROM admin_client_drafts_tbl WHERE draft_id = ? LIMIT 1 FOR UPDATE');
                    $dSel->execute([$clientDraftId]);
                    $draftRow = $dSel->fetch();
                    if ($draftRow && !empty($draftRow['listing_id']) && ($draftRow['status'] ?? '') === 'completed') {
                        if ($ownTx) $this->db->rollBack();
                        return ['ok' => false, 'listing_id' => (int)$draftRow['listing_id'], 'already_linked' => false, 'error' => 'Client onboarding draft already completed with a live listing.'];
                    }
                }
            }

            // ── Self-Serve Subscription Renewal Branch ────────────────
            if (($tempData['mode'] ?? '') === 'renewal' && !empty($tempData['listing_id'])) {
                $targetId     = (int)$tempData['listing_id'];
                $durationDays = max(1, (int)($tempData['duration_days'] ?? 365));

                $lstStmt = $this->db->prepare('SELECT listing_id, user_id, start_date, end_date, status FROM listings_tbl WHERE listing_id = ? LIMIT 1 FOR UPDATE');
                $lstStmt->execute([$targetId]);
                $existing = $lstStmt->fetch();
                if (!$existing || (int)$existing['user_id'] !== $userId) {
                    if ($ownTx) $this->db->rollBack();
                    return ['ok' => false, 'listing_id' => null, 'already_linked' => false, 'error' => 'Renewal target listing not found or unauthorized.'];
                }

                $today = date('Y-m-d');
                if (!empty($existing['end_date']) && $existing['end_date'] >= $today) {
                    // Extend from existing end_date so owner never loses remaining paid days
                    $newStart = $existing['start_date'] ?: $today;
                    $newEnd   = date('Y-m-d', strtotime($existing['end_date'] . ' +' . $durationDays . ' days'));
                } else {
                    $newStart = $today;
                    $newEnd   = date('Y-m-d', strtotime($today . ' +' . $durationDays . ' days'));
                }

                $updLst = $this->db->prepare('UPDATE listings_tbl SET status = ?, start_date = ?, end_date = ? WHERE listing_id = ?');
                $updLst->execute([STATUS_ACTIVE, $newStart, $newEnd, $targetId]);

                $linkStmt = $this->db->prepare(
                    'UPDATE payments_tbl SET listing_id = ?, user_id = ? WHERE razorpay_order_id = ? AND listing_id IS NULL'
                );
                $linkStmt->execute([$targetId, $userId, $orderId]);
                if ($linkStmt->rowCount() === 0) {
                    throw new RuntimeException('Renewal order already linked concurrently.');
                }

                if (!empty($tempData['applied_coupon']) && empty($tempData['coupon_usage_recorded'])) {
                    (new PricingModel())->recordCouponUsage((string)$tempData['applied_coupon']);
                    $tempData['coupon_usage_recorded'] = true;
                    $updTemp = $this->db->prepare('UPDATE payments_tbl SET temp_listing_data = ? WHERE razorpay_order_id = ?');
                    $updTemp->execute([json_encode($tempData), $orderId]);
                }

                if ($ownTx) {
                    $this->db->commit();
                }
                if (function_exists('cacheInvalidateAll')) {
                    cacheInvalidateAll();
                }
                if (class_exists('Logger')) {
                    Logger::payment('INFO', 'Listing subscription renewed', [
                        'order_id'   => $orderId,
                        'listing_id' => $targetId,
                        'uid'        => $userId,
                        'new_end'    => $newEnd,
                    ]);
                }
                return ['ok' => true, 'listing_id' => $targetId, 'already_linked' => false, 'renewed' => true, 'error' => null];
            }

            $listingData = [
                'user_id'        => $userId,
                'category_id'    => $tempData['category_id']    ?? null,
                'name'           => $tempData['name']           ?? $tempData['display_name'] ?? 'My Listing',
                'display_name'   => $tempData['display_name']   ?? null,
                'applicant_name' => $tempData['applicant_name'] ?? null,
                'specialization' => $tempData['specialization'] ?? null,
                'description'    => $tempData['description']    ?? null,
                'address'        => $tempData['address']        ?? null,
                'city'           => $tempData['city']           ?? null,
                'state'          => $tempData['state']          ?? null,
                'phone'          => $tempData['phone']          ?? $tempData['owner_phone'] ?? null,
                'owner_phone'    => $tempData['owner_phone']    ?? null,
                'whatsapp'       => $tempData['whatsapp']       ?? null,
                'website'        => $tempData['website']        ?? null,
                'email'          => $tempData['email']          ?? null,
                'instagram'      => $tempData['instagram']      ?? null,
                'facebook'       => $tempData['facebook']       ?? null,
                'telegram'       => $tempData['telegram']       ?? null,
                'youtube'        => $tempData['youtube']        ?? null,
                'lat'            => $tempData['lat']            ?? null,
                'lng'            => $tempData['lng']            ?? null,
                'map_url'        => $tempData['map_url']        ?? null,
                'image'          => $tempData['image']          ?? null,
                'logo'           => $tempData['logo']           ?? $tempData['logo_path'] ?? null,
                'video_path'     => $tempData['video_path']     ?? null,
                'work_photos'    => $tempData['work_photos']    ?? [],
                'working_hours'  => $tempData['working_hours']  ?? null,
                'duration_days'  => max(1, (int)($tempData['duration_days'] ?? 365)),
            ];

            $services = [];
            if (!empty($tempData['services']) && is_array($tempData['services'])) {
                foreach ($tempData['services'] as $svc) {
                    $n = trim((string)($svc['name'] ?? ''));
                    if ($n !== '') {
                        $services[] = ['name' => $n, 'price' => $svc['price'] ?? null];
                    }
                }
            }

            $listingModel = new ListingModel();
            $listingId    = $listingModel->createWithServices($listingData, $services);

            $linkStmt = $this->db->prepare(
                'UPDATE payments_tbl SET listing_id = ?, user_id = ? WHERE razorpay_order_id = ? AND listing_id IS NULL'
            );
            $linkStmt->execute([$listingId, $userId, $orderId]);
            if ($linkStmt->rowCount() === 0) {
                throw new RuntimeException('Order already linked concurrently.');
            }

            // Atomically record coupon usage if not yet recorded
            if (!empty($tempData['applied_coupon']) && empty($tempData['coupon_usage_recorded'])) {
                (new PricingModel())->recordCouponUsage((string)$tempData['applied_coupon']);
                $tempData['coupon_usage_recorded'] = true;
                $updTemp = $this->db->prepare('UPDATE payments_tbl SET temp_listing_data = ? WHERE razorpay_order_id = ?');
                $updTemp->execute([json_encode($tempData), $orderId]);
            }

            // Upgrade ROLE_END -> ROLE_BUSINESS only now that listing is live
            $roleStmt = $this->db->prepare("UPDATE users_tbl SET role = ? WHERE user_id = ? AND role = ?");
            $roleStmt->execute([ROLE_BUSINESS, $userId, ROLE_END]);

            // Sync linked Admin Client Onboarding draft atomically (keeps claim_allowed = 1
            // in Scenario 2 if login_mode is google_approval and Google isn't linked yet;
            // expires the handoff token immediately once payment & login setup are complete)
            if ($clientDraftId > 0 && $hasDraftTable) {
                $draftUpd = $this->db->prepare("
                    UPDATE admin_client_drafts_tbl
                    SET status = 'completed',
                        listing_id = ?,
                        approved_user_id = COALESCE(approved_user_id, ?),
                        razorpay_order_id = COALESCE(razorpay_order_id, ?),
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
                $draftUpd->execute([$listingId, $userId, $orderId, $clientDraftId]);
            }

            if ($ownTx) {
                $this->db->commit();
            }

            if (function_exists('cacheInvalidateAll')) {
                cacheInvalidateAll();
            }

            if (isset($_SESSION['user']['user_id']) && (int)$_SESSION['user']['user_id'] === $userId && ($_SESSION['user']['role'] ?? '') === ROLE_END) {
                $_SESSION['user']['role'] = ROLE_BUSINESS;
            }
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Order finalized and listing activated', ['order_id' => $orderId, 'listing_id' => $listingId, 'uid' => $userId]);
            }

            return ['ok' => true, 'listing_id' => $listingId, 'already_linked' => false, 'error' => null];
        } catch (Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (class_exists('Logger')) {
                Logger::payment('ERROR', 'Order finalization failed', ['order_id' => $orderId, 'uid' => $userId, 'error' => $e->getMessage()]);
                Logger::logThrowable($e, 'ERROR', ['order_id' => $orderId]);
            } else {
                error_log('PaymentModel::finalizePaidOrder error (' . $orderId . '): ' . $e->getMessage());
            }
            return ['ok' => false, 'listing_id' => null, 'already_linked' => false, 'error' => $e->getMessage()];
        }
    }

    public function getAll(int $page = 1): array {
        $offset = ($page - 1) * PER_PAGE;
        $stmt   = $this->db->prepare('
            SELECT p.*, l.name AS listing_name, u.email AS user_email
            FROM payments_tbl p
            LEFT JOIN listings_tbl l ON p.listing_id = l.listing_id
            LEFT JOIN users_tbl u    ON p.user_id    = u.user_id
            ORDER BY p.created_at DESC
            LIMIT ' . PER_PAGE . ' OFFSET ' . $offset);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Full payment report with all required columns, filters, sorting, pagination.
     */
    public function reportData(array $filters = [], int $page = 1, int $perPage = 25): array {
        [$where, $params] = $this->buildReportWhere($filters);
        $offset = ($page - 1) * $perPage;

        $sortMap = [
            'amount'    => 'p.amount',
            'date'      => 'p.created_at',
            'status'    => 'p.status',
            'listing'   => 'l.name',
        ];
        $sortCol = $sortMap[$filters['sort'] ?? ''] ?? 'p.created_at';
        $sortDir = strtoupper($filters['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

        $sql = "
            SELECT
                p.payment_id,
                p.razorpay_order_id,
                p.razorpay_payment_id,
                p.amount,
                p.currency,
                p.status   AS payment_status,
                p.created_at,
                l.listing_id,
                l.name     AS listing_name,
                l.slug     AS slug,
                l.status   AS listing_status,
                l.phone    AS listing_phone,
                c.name     AS category_name,
                u.name     AS owner_name,
                u.email    AS owner_email,
                u.phone    AS owner_phone
            FROM payments_tbl p
            LEFT JOIN listings_tbl  l ON p.listing_id  = l.listing_id
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN users_tbl     u ON p.user_id     = u.user_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$sortCol} {$sortDir}
            LIMIT {$perPage} OFFSET {$offset}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countReport(array $filters = []): int {
        [$where, $params] = $this->buildReportWhere($filters);
        $sql = "
            SELECT COUNT(*)
            FROM payments_tbl p
            LEFT JOIN listings_tbl  l ON p.listing_id  = l.listing_id
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN users_tbl     u ON p.user_id     = u.user_id
            WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function reportStats(array $filters = []): array {
        [$where, $params] = $this->buildReportWhere($filters);
        $sql = "
            SELECT
                COUNT(*)                                                           AS total_payments,
                COALESCE(SUM(p.amount / 100), 0)                                   AS total_revenue,
                COALESCE(SUM(CASE WHEN p.status = 'paid'    THEN p.amount / 100 ELSE 0 END), 0) AS paid_revenue,
                SUM(CASE WHEN p.status = 'paid'     THEN 1 ELSE 0 END)            AS paid_count,
                SUM(CASE WHEN p.status = 'failed'   THEN 1 ELSE 0 END)            AS failed_count,
                SUM(CASE WHEN p.status = 'created'  THEN 1 ELSE 0 END)            AS pending_count
            FROM payments_tbl p
            LEFT JOIN listings_tbl   l ON p.listing_id  = l.listing_id
            LEFT JOIN categories_tbl c ON l.category_id = c.category_id
            LEFT JOIN users_tbl      u ON p.user_id     = u.user_id
            WHERE " . implode(' AND ', $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return [
            'total_payments' => (int)($row['total_payments'] ?? 0),
            'total_revenue'  => round((float)($row['total_revenue']  ?? 0), 2),
            'paid_revenue'   => round((float)($row['paid_revenue']   ?? 0), 2),
            'paid_count'     => (int)($row['paid_count']     ?? 0),
            'failed_count'   => (int)($row['failed_count']   ?? 0),
            'pending_count'  => (int)($row['pending_count']  ?? 0),
        ];
    }


    // ── Private: shared WHERE builder ────────────────────────────
    private function buildReportWhere(array $f): array {
        $where  = ['1=1'];
        $params = [];

        if (!empty($f['date_from'])) {
            $where[]              = 'DATE(p.created_at) >= :date_from';
            $params[':date_from'] = $f['date_from'];
        }
        if (!empty($f['date_to'])) {
            $where[]            = 'DATE(p.created_at) <= :date_to';
            $params[':date_to'] = $f['date_to'];
        }
        if (!empty($f['payment_status'])) {
            $where[]           = 'p.status = :pstatus';
            $params[':pstatus'] = $f['payment_status'];
        }
        if (!empty($f['listing_status'])) {
            $where[]           = 'l.status = :lstatus';
            $params[':lstatus'] = $f['listing_status'];
        }
        if (!empty($f['category_id'])) {
            $where[]         = 'l.category_id = :cat';
            $params[':cat']  = (int)$f['category_id'];
        }
        if (!empty($f['search'])) {
            $where[]          = '(l.name LIKE :s1 OR u.email LIKE :s2 OR l.phone LIKE :s3 OR u.phone LIKE :s4)';
            $q = '%' . $f['search'] . '%';
            $params[':s1'] = $q;
            $params[':s2'] = $q;
            $params[':s3'] = $q;
            $params[':s4'] = $q;
        }

        return [$where, $params];
    }
}