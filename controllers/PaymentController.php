<?php
// ============================================================
// controllers/PaymentController.php
// ============================================================

require_once BASE_PATH . 'models/PaymentModel.php';

class PaymentController {

        // ── Self-Serve Listing Renewal View ──────────────────────
    public function showRenewal(int $listingId): void {
        requireBusiness();
        require_once BASE_PATH . 'models/ListingModel.php';
        require_once BASE_PATH . 'models/PricingModel.php';

        $listing = (new ListingModel())->getById($listingId);
        if (!$listing || ((int)$listing['user_id'] !== effectiveUserId() && !isDeveloper())) {
            flash('Listing not found or access denied.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }

        // Only allow renewal when expired or within 30 days of expiry
        $daysLeft = null;
        if (!empty($listing['end_date'])) {
            $endTs = strtotime((string)$listing['end_date']);
            if ($endTs !== false) {
                $daysLeft = (int)floor(($endTs - time()) / 86400);
            }
        }
        if ($daysLeft !== null && $daysLeft > 30) {
            flash('Your listing is active for another ' . $daysLeft . ' days. Renewal opens 30 days before expiry.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }

        $couponCode = $_SESSION['applied_coupon_code'] ?? null;
        $priceData  = (new PricingModel())->calculateFinalPrice($couponCode);
        if (!empty($couponCode) && !empty($priceData['error'])) {
            unset($_SESSION['applied_coupon_code']);
            $couponCode = null;
            $priceData  = (new PricingModel())->calculateFinalPrice(null);
        }

        include BASE_PATH . 'views/dashboard/renew.php';
    }

    // ── Self-Serve Listing Renewal Checkout ──────────────────
    public function createRenewalOrder(int $listingId): void {
        requireBusiness();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(APP_URL . 'index.php?page=renew_listing&id=' . $listingId);
            return;
        }
        verifyCsrf();

        if (empty($_POST['agree_subscription'])) {
            flash('Please agree to the subscription terms before proceeding.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=renew_listing&id=' . $listingId);
            return;
        }

        require_once BASE_PATH . 'models/ListingModel.php';
        require_once BASE_PATH . 'models/PricingModel.php';

        $listing = (new ListingModel())->getById($listingId);
        $userId  = (int)currentUser()['user_id'];
        if (!$listing || (int)$listing['user_id'] !== $userId) {
            flash('Listing not found or access denied.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }

        if (!empty($listing['end_date'])) {
            $endTs = strtotime((string)$listing['end_date']);
            if ($endTs !== false && (int)floor(($endTs - time()) / 86400) > 30) {
                flash('Renewal opens 30 days before expiry.', FLASH_INFO);
                redirect(APP_URL . 'index.php?page=dashboard');
                return;
            }
        }

        $couponCode = $_SESSION['applied_coupon_code'] ?? null;
        $priceData  = (new PricingModel())->calculateFinalPrice($couponCode);
        if (!empty($couponCode) && !empty($priceData['error'])) {
            unset($_SESSION['applied_coupon_code']);
            flash('Your coupon is no longer valid. Please review the updated total.', FLASH_WARNING);
            redirect(APP_URL . 'index.php?page=renew_listing&id=' . $listingId);
            return;
        }

        $finalAmountPaise = (int)$priceData['final_amount'];
        $durationDays     = max(1, (int)($priceData['duration_days'] ?? 365));
        $renewalData = [
            'mode'            => 'renewal',
            'listing_id'      => $listingId,
            'listing_name'    => $listing['name'] ?? 'Your Listing',
            'duration_days'   => $durationDays,
            'original_amount' => (int)($priceData['original_amount'] ?? $finalAmountPaise),
            'discount_amount' => (int)($priceData['discount'] ?? 0),
        ];
        if ($couponCode && ($priceData['applied'] ?? '') === 'coupon') {
            $renewalData['applied_coupon'] = strtoupper(trim($couponCode));
        }

        $pm = new PaymentModel();

        // ₹0 Free Renewal
        if ($finalAmountPaise === 0) {
            $freeOrderId = $pm->createFreeOrder([
                'user_id'           => $userId,
                'temp_listing_data' => $renewalData,
            ]);
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Free ₹0 renewal order created', ['order_id' => $freeOrderId, 'listing_id' => $listingId]);
            }
            $this->createListingForLoggedInUser($freeOrderId);
            return;
        }

        // Localhost dev bypass
        if (isEligibleForLocalPaymentBypass()) {
            $devOrderId = $pm->createDevSimulatedOrder([
                'user_id'           => $userId,
                'amount'            => $finalAmountPaise,
                'temp_listing_data' => $renewalData,
            ]);
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Local dev simulated renewal order created', ['order_id' => $devOrderId, 'listing_id' => $listingId]);
            }
            $this->createListingForLoggedInUser($devOrderId);
            return;
        }

        $response = $this->razorpayCreateOrder([
            'amount'   => $finalAmountPaise,
            'currency' => 'INR',
            'receipt'  => 'bi_ren_' . $listingId . '_' . time(),
            'notes'    => ['purpose' => 'Beautician Index Listing Renewal', 'listing_id' => (string)$listingId],
        ]);
        if (!$response || empty($response['id'])) {
            if (class_exists('Logger')) {
                Logger::payment('ERROR', 'Razorpay renewal order creation failed', ['listing_id' => $listingId, 'amount_paise' => $finalAmountPaise]);
            }
            flash('Unable to create renewal payment order. Please try again.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=renew_listing&id=' . $listingId);
            return;
        }

        $razorpayOrderId = $response['id'];
        $pm->create([
            'user_id'           => $userId,
            'razorpay_order_id' => $razorpayOrderId,
            'amount'            => $finalAmountPaise,
            'currency'          => 'INR',
            'temp_listing_data' => $renewalData,
        ]);
        $_SESSION['checkout_order_id'] = $razorpayOrderId;
        if (class_exists('Logger')) {
            Logger::payment('INFO', 'Razorpay renewal order created', ['order_id' => $razorpayOrderId, 'listing_id' => $listingId, 'amount_paise' => $finalAmountPaise]);
        }

        $key            = RAZORPAY_KEY_ID;
        $amount         = $finalAmountPaise;
        $businessName   = ($listing['name'] ?? 'Your Listing') . ' (Renewal)';
        $originalAmount = $priceData['original_amount'];
        $discountAmount = $priceData['discount'];
        include BASE_PATH . 'views/payment.php';
    }

    // ── Step 5 (internal): Create Razorpay Order ─────────────
    public function createOrder(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(APP_URL . 'index.php?page=add_listing');
            return;
        }

        verifyCsrf();

        if (empty($_POST['agree_subscription'])) {
            flash('Please agree to the subscription terms before proceeding to payment.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=add_listing&step=5');
            return;
        }

        // Enforce 1-listing-per-user rule inside createOrder() as well (prevents concurrent two-tab double payment)
        if (isLoggedIn()) {
            $user = currentUser();
            if ($user['role'] !== ROLE_ADMIN) {
                require_once BASE_PATH . 'models/ListingModel.php';
                if ((new ListingModel())->hasListingForUser((int)$user['user_id'])) {
                    flash('You already have a listing associated with your account.', FLASH_ERROR);
                    redirect(APP_URL . 'index.php?page=dashboard');
                    return;
                }
            }
        }

        $listingData = $_SESSION['pending_listing'] ?? [];
        if (empty($listingData)) {
            flash('No listing data found. Please start again.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=add_listing');
            return;
        }

        // Fetch dynamic pricing
        require_once BASE_PATH . 'models/PricingModel.php';
        $pricingModel = new PricingModel();
        
        $couponCode = $_SESSION['applied_coupon_code'] ?? null;
        $priceData = $pricingModel->calculateFinalPrice($couponCode);
        // Never silently charge full price if a coupon expired or hit max_usage after Step 5 loaded
        if (!empty($couponCode) && !empty($priceData['error'])) {
            unset($_SESSION['applied_coupon_code']);
            flash('Your coupon "' . strtoupper((string)$couponCode) . '" is no longer valid or has reached its usage limit. Please review the updated total before paying.', FLASH_WARNING);
            redirect(APP_URL . 'index.php?page=add_listing&step=5');
            return;
        }
        $finalAmountPaise = $priceData['final_amount'];

        // Persist pricing snapshot (duration, coupon, promo) inside temp_listing_data for atomic finalization & webhook recovery
        $listingData['duration_days']   = max(1, (int)($priceData['duration_days'] ?? 365));
        $listingData['original_amount'] = (int)($priceData['original_amount'] ?? $finalAmountPaise);
        $listingData['discount_amount'] = (int)($priceData['discount'] ?? 0);
        if ($couponCode && $priceData['applied'] === 'coupon') {
            $listingData['applied_coupon'] = strtoupper(trim($couponCode));
        } else {
            unset($listingData['applied_coupon']);
        }
        if ($priceData['active_promo_name'] && $priceData['applied'] === 'promotion') {
            $listingData['applied_promo'] = $priceData['active_promo_name'];
        } else {
            unset($listingData['applied_promo']);
        }

        // ── ₹0 FREE ENROLLMENT — bypass Razorpay entirely ───────
        if ($finalAmountPaise === 0) {
            $pm = new PaymentModel();
            $freeOrderId = $pm->createFreeOrder([
                'user_id'           => isLoggedIn() ? currentUser()['user_id'] : null,
                'temp_listing_data' => $listingData,
            ]);
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Free ₹0 order created', ['order_id' => $freeOrderId, 'coupon' => $listingData['applied_coupon'] ?? null]);
            }

            if (isLoggedIn()) {
                $this->createListingForLoggedInUser($freeOrderId);
            } else {
                // Record coupon usage atomically once on verified free order
                $pm->markPaidAndRecordCoupon($freeOrderId, 'FREE_PAYMENT', 'FREE_BYPASS');
                unset($_SESSION['applied_coupon_code']);
                $_SESSION['pending_order_id'] = $freeOrderId;
                redirect(APP_URL . 'index.php?page=create_account');
            }
            return;
        }
        // ────────────────────────────────────────────────────────

        // ── LOCALHOST-ONLY PAYMENT BYPASS (DEV ONLY) ────────────
        if (isEligibleForLocalPaymentBypass()) {
            $pm = new PaymentModel();
            $devOrderId = $pm->createDevSimulatedOrder([
                'user_id'           => isLoggedIn() ? currentUser()['user_id'] : null,
                'amount'            => $finalAmountPaise,
                'temp_listing_data' => $listingData,
            ]);
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Local dev simulated order created', ['order_id' => $devOrderId, 'amount_paise' => $finalAmountPaise]);
            }

            if (isLoggedIn()) {
                $this->createListingForLoggedInUser($devOrderId);
            } else {
                $pm->markPaidAndRecordCoupon($devOrderId, 'pay_sim_guest', 'DEV_SIMULATED_LOCAL_BYPASS');
                unset($_SESSION['applied_coupon_code']);
                $_SESSION['pending_order_id'] = $devOrderId;
                flash('🧪 [Development Mode] Local payment simulated successfully!', FLASH_SUCCESS);
                redirect(APP_URL . 'index.php?page=create_account');
            }
            return;
        }
        // ────────────────────────────────────────────────────────

        // Create Razorpay order via REST API (no Composer SDK required)
        $orderData = [
            'amount'   => $finalAmountPaise,
            'currency' => 'INR',
            'receipt'  => 'bi_' . time(),
            'notes'    => ['purpose' => 'Beautician Index Listing Fee'],
        ];

        $response = $this->razorpayCreateOrder($orderData);

        if (!$response || empty($response['id'])) {
            if (class_exists('Logger')) {
                Logger::payment('ERROR', 'Razorpay order creation failed', ['amount_paise' => $finalAmountPaise]);
            }
            flash('Unable to create payment order. Please try again.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=add_listing&step=5');
            return;
        }

        $razorpayOrderId = $response['id'];
        if (class_exists('Logger')) {
            Logger::payment('INFO', 'Razorpay order created', ['order_id' => $razorpayOrderId, 'amount_paise' => $finalAmountPaise, 'coupon' => $listingData['applied_coupon'] ?? null]);
        }

        // Save payment record (listing not yet created — temp data stored as JSON)
        $pm = new PaymentModel();
        $pm->create([
            'user_id'           => isLoggedIn() ? currentUser()['user_id'] : null,
            'razorpay_order_id' => $razorpayOrderId,
            'amount'            => $finalAmountPaise,
            'currency'          => 'INR',
            'temp_listing_data' => $listingData,
        ]);

        // Bind order ID to current session to prevent third-party pay_fail / order tampering
        $_SESSION['checkout_order_id'] = $razorpayOrderId;

        // Show payment page
        $key          = RAZORPAY_KEY_ID;
        $amount       = $finalAmountPaise;
        $businessName = $listingData['name'] ?? $listingData['display_name'] ?? 'Your Listing';
        
        // Pass dynamic price elements for invoice display
        $originalAmount = $priceData['original_amount'];
        $discountAmount = $priceData['discount'];
        $durationDays   = $listingData['duration_days'];

        include BASE_PATH . 'views/payment.php';
    }

    // ── Razorpay Callback: Verify & finalise ─────────────────
    public function verifyPayment(): void {
        verifyCsrf();

        // Fields are named pmt_* (not razorpay_*) to prevent Cloudflare WAF
        // from blocking the POST — razorpay_signature is a 64-char hex string
        // that WAF pattern-matches as a potential injection attempt.
        $orderId   = trim((string)($_POST['pmt_oid'] ?? ''));
        $paymentId = trim((string)($_POST['pmt_pid'] ?? ''));
        $signature = trim((string)($_POST['pmt_sig'] ?? ''));

        if (!$orderId || !$paymentId || !$signature) {
            flash('Payment verification failed — missing data.', FLASH_ERROR);
            redirect($this->resolveFailureRedirectUrl());
            return;
        }

        // Verify HMAC signature (or validate local simulated bypass)
        $isSimulatedDev = isEligibleForLocalPaymentBypass() && $signature === 'DEV_SIMULATED_LOCAL_BYPASS';
        if (!$isSimulatedDev) {
            $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
            if (!hash_equals($expected, $signature)) {
                $sessionOrderId = (string)($_SESSION['checkout_order_id'] ?? '');
                if ($sessionOrderId !== '' && hash_equals($sessionOrderId, $orderId)) {
                    (new PaymentModel())->markFailed($orderId);
                }
                if (class_exists('Logger')) {
                    Logger::payment('WARNING', 'Payment signature invalid', ['order_id' => $orderId, 'payment_id' => $paymentId]);
                    Logger::security('WARNING', 'Invalid Razorpay callback signature', ['order_id' => $orderId]);
                }
                flash('Payment signature invalid. Please contact support.', FLASH_ERROR);
                redirect($this->resolveFailureRedirectUrl());
                return;
            }
        }

        // Atomically mark payment paid & record coupon usage once
        $pm = new PaymentModel();
        $payment = $pm->markPaidAndRecordCoupon($orderId, $paymentId, $signature);
        if (!$payment) {
            if (class_exists('Logger')) {
                Logger::payment('ERROR', 'Verified payment order not found in DB', ['order_id' => $orderId, 'payment_id' => $paymentId]);
            }
            flash('Payment record not found. Please contact support.', FLASH_ERROR);
            redirect($this->resolveFailureRedirectUrl());
            return;
        }
        if (class_exists('Logger')) {
            Logger::payment('INFO', 'Payment verified and marked paid', ['order_id' => $orderId, 'payment_id' => $paymentId]);
        }

        unset($_SESSION['checkout_order_id'], $_SESSION['applied_coupon_code']);

        // Client Onboarding drafts (Scenario 1 client link OR Scenario 2 admin pay)
        $tempData = json_decode($payment['temp_listing_data'] ?? '{}', true);
        if (is_array($tempData) && !empty($tempData['client_draft_id'])) {
            $this->finalizeClientOnboardingOrder($orderId, $payment, $tempData);
            return;
        }

        // If user is already logged in → create listing atomically (idempotent)
        if (isLoggedIn()) {
            $this->createListingForLoggedInUser($orderId);
        } else {
            // Redirect to account creation (session-bound order)
            $_SESSION['pending_order_id'] = $orderId;
            redirect(APP_URL . 'index.php?page=create_account');
        }
    }

    // ── Razorpay Server-to-Server Webhook (payment.captured / order.paid) ──
    public function handleWebhook(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
            return;
        }

        $webhookSecret = defined('RAZORPAY_WEBHOOK_SECRET') ? trim((string)RAZORPAY_WEBHOOK_SECRET) : '';
        if ($webhookSecret === '') {
            http_response_code(503);
            echo json_encode(['ok' => false, 'error' => 'Webhook not configured']);
            return;
        }

        $rawBody   = file_get_contents('php://input') ?: '';
        $signature = (string)($_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '');
        if ($signature === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $hKey => $hVal) {
                if (strcasecmp((string)$hKey, 'X-Razorpay-Signature') === 0) {
                    $signature = (string)$hVal;
                    break;
                }
            }
        }
        $signature = trim($signature);
        $expected  = hash_hmac('sha256', $rawBody, $webhookSecret);
        if ($signature === '' || !hash_equals($expected, $signature)) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Invalid Razorpay webhook signature');
            }
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid signature']);
            return;
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload) || empty($payload['event'])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid payload']);
            return;
        }

        $event = $payload['event'];
        if (!in_array($event, ['payment.captured', 'order.paid'], true)) {
            echo json_encode(['ok' => true, 'ignored' => $event]);
            return;
        }

        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        $orderEntity   = $payload['payload']['order']['entity']   ?? [];
        $orderId       = (string)($paymentEntity['order_id'] ?? $orderEntity['id'] ?? '');
        $paymentId     = (string)($paymentEntity['id'] ?? '');
        if ($orderId === '' || $paymentId === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing order or payment ID']);
            return;
        }

        $pm      = new PaymentModel();
        $existingPayment = $pm->getByOrderId($orderId);
        if (!$existingPayment) {
            if (class_exists('Logger')) {
                Logger::payment('WARNING', 'Webhook order not found', ['event' => $event, 'order_id' => $orderId, 'payment_id' => $paymentId]);
            }
            // Return 200 so Razorpay doesn't retry forever for unknown orders
            echo json_encode(['ok' => false, 'error' => 'Order not found']);
            return;
        }

        // Verify captured amount & currency match our server-stored order (defense-in-depth)
        $webhookAmount   = isset($paymentEntity['amount'])
            ? (int)$paymentEntity['amount']
            : (isset($orderEntity['amount']) ? (int)$orderEntity['amount'] : null);
        $webhookCurrency = strtoupper((string)($paymentEntity['currency'] ?? $orderEntity['currency'] ?? 'INR'));
        $expectedAmount  = (int)($existingPayment['amount'] ?? 0);
        if ($webhookAmount !== null && ($webhookAmount < $expectedAmount || $webhookCurrency !== 'INR')) {
            if (class_exists('Logger')) {
                Logger::payment('CRITICAL', 'Webhook amount/currency mismatch', [
                    'event'             => $event,
                    'order_id'          => $orderId,
                    'payment_id'        => $paymentId,
                    'expected_amount'   => $expectedAmount,
                    'webhook_amount'    => $webhookAmount,
                    'webhook_currency'  => $webhookCurrency,
                ]);
                Logger::security('CRITICAL', 'Razorpay webhook amount mismatch blocked', ['order_id' => $orderId]);
            }
            echo json_encode(['ok' => false, 'error' => 'Amount mismatch']);
            return;
        }

        $payment = $pm->markPaidAndRecordCoupon($orderId, $paymentId, $signature);
        if (!$payment) {
            if (class_exists('Logger')) {
                Logger::payment('WARNING', 'Webhook order update failed', ['event' => $event, 'order_id' => $orderId, 'payment_id' => $paymentId]);
            }
            echo json_encode(['ok' => false, 'error' => 'Order not found']);
            return;
        }
        if (class_exists('Logger')) {
            Logger::payment('INFO', 'Webhook processed', ['event' => $event, 'order_id' => $orderId, 'payment_id' => $paymentId]);
        }

        // If user_id is already attached (logged-in or client onboarding checkout where browser closed), activate listing immediately
        if (!empty($payment['user_id']) && empty($payment['listing_id'])) {
            $fRes = $pm->finalizePaidOrder($orderId, (int)$payment['user_id']);
            if (!empty($fRes['ok']) && empty($fRes['already_linked'])) {
                $this->notifyDraftActivatedIfClientLink($payment, (int)$fRes['listing_id']);
            }
        }

        echo json_encode(['ok' => true, 'order_id' => $orderId]);
    }

    // ── Payment failed callback ──────────────────────────────
    public function paymentFailed(): void {
        verifyCsrf();
        $orderId        = trim((string)($_POST['pmt_oid'] ?? ''));
        $sessionOrderId = (string)($_SESSION['checkout_order_id'] ?? '');
        if ($orderId !== '' && $sessionOrderId !== '' && hash_equals($sessionOrderId, $orderId)) {
            (new PaymentModel())->markFailed($orderId);
            if (class_exists('Logger')) {
                Logger::payment('WARNING', 'Payment failed callback received', ['order_id' => $orderId]);
            }
            unset($_SESSION['checkout_order_id']);
        }
        flash('Payment was not completed. Please try again.', FLASH_ERROR);
        redirect($this->resolveFailureRedirectUrl());
    }

    // ── Apply Coupon (AJAX JSON) ─────────────────────────────
    public function applyCoupon(): void {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            return;
        }

        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) || !hash_equals(csrfToken(), $token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Security token invalid. Please refresh the page.']);
            return;
        }

        if (!RateLimiter::check('coupon', 15, 60)) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Too many coupon attempts. Please try again in a minute.']);
            return;
        }

        require_once BASE_PATH . 'models/PricingModel.php';
        $code    = trim($_POST['coupon_code'] ?? '');
        $pricing = new PricingModel();

        if ($code === '') {
            unset($_SESSION['applied_coupon_code']);
            if (isset($_SESSION['admin_client_draft']) && is_array($_SESSION['admin_client_draft'])) {
                $_SESSION['admin_client_draft']['_applied_coupon_code'] = '';
            }
            echo json_encode([
                'success'   => true,
                'message'   => 'Coupon removed',
                'priceData' => $pricing->calculateFinalPrice(null),
            ]);
            return;
        }

        $priceData = $pricing->calculateFinalPrice($code);
        if ($priceData['error']) {
            unset($_SESSION['applied_coupon_code']);
            if (isset($_SESSION['admin_client_draft']) && is_array($_SESSION['admin_client_draft'])) {
                $_SESSION['admin_client_draft']['_applied_coupon_code'] = '';
            }
            echo json_encode([
                'success'   => false,
                'message'   => $priceData['error'],
                'priceData' => $pricing->calculateFinalPrice(null),
            ]);
            return;
        }

        $_SESSION['applied_coupon_code'] = strtoupper($code);
        if (isset($_SESSION['admin_client_draft']) && is_array($_SESSION['admin_client_draft'])) {
            $_SESSION['admin_client_draft']['_applied_coupon_code'] = strtoupper($code);
        }
        echo json_encode([
            'success'   => true,
            'message'   => 'Coupon applied successfully!',
            'priceData' => $priceData,
        ]);
    }

    // ── Private helpers ──────────────────────────────────────

    /**
     * Delegates listing creation to PaymentModel::finalizePaidOrder() inside a single DB transaction.
     */
    private function createListingForLoggedInUser(string $orderId): void {
        $pm     = new PaymentModel();
        $userId = (int)currentUser()['user_id'];
        $res    = $pm->finalizePaidOrder($orderId, $userId);

        if (!$res['ok']) {
            flash('Listing could not be saved after payment. Please contact support. (Ref: ' . $orderId . ')', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }

        unset($_SESSION['pending_listing'], $_SESSION['form_errors'], $_SESSION['applied_coupon_code']);

        if ($res['already_linked']) {
            flash('Your payment was already processed and your listing is live!', FLASH_SUCCESS);
        } elseif (!empty($res['renewed'])) {
            $successMsg = str_starts_with($orderId, 'DEV_SIM_')
                ? '🧪 [Development Mode] Listing renewal simulated successfully! Your listing is active.'
                : '🎉 Subscription renewed! Your listing is live.';
            flash($successMsg, FLASH_SUCCESS);
        } else {
            $successMsg = str_starts_with($orderId, 'DEV_SIM_')
                ? '🧪 [Development Mode] Local payment simulated successfully! Your listing is now live.'
                : '🎉 Payment successful! Your listing is now live.';
            flash($successMsg, FLASH_SUCCESS);
        }
        redirect(APP_URL . 'index.php?page=dashboard');
    }

    /**
     * Finalize an Admin Client Onboarding payment (both Scenario 1 Client Link
     * and Scenario 2 Admin/Staff Pay) strictly under the client's user_id.
     */
    private function finalizeClientOnboardingOrder(string $orderId, array $payment, array $tempData): void {
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/ListingModel.php';
        require_once BASE_PATH . 'helpers/MailHelper.php';

        $draftId  = (int)($tempData['client_draft_id'] ?? 0);
        $channel  = (string)($tempData['onboarding_channel'] ?? 'client_link');
        $ownerId  = (int)(!empty($payment['user_id'])
            ? $payment['user_id']
            : ($tempData['client_user_id'] ?? 0));
        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->getById($draftId);

        if ($ownerId <= 0 && $draft && !empty($draft['approved_user_id'])) {
            $ownerId = (int)$draft['approved_user_id'];
        }

        if ($ownerId <= 0) {
            if (class_exists('Logger')) {
                Logger::payment('ERROR', 'Client onboarding payment missing target client user_id', ['order_id' => $orderId, 'draft_id' => $draftId]);
            }
            flash('Payment verified, but client account link is missing. Please contact admin. (Ref: ' . $orderId . ')', FLASH_ERROR);
            redirect($this->resolveFailureRedirectUrl());
            return;
        }

        $pm  = new PaymentModel();
        $res = $pm->finalizePaidOrder($orderId, $ownerId);

        if (!$res['ok']) {
            flash('Listing could not be saved after payment. Please contact support. (Ref: ' . $orderId . ')', FLASH_ERROR);
            redirect(isAdmin() ? (APP_URL . 'index.php?page=admin_client_listings') : $this->resolveFailureRedirectUrl());
            return;
        }

        $listingId = (int)$res['listing_id'];
        $listing   = (new ListingModel())->getById($listingId);
        $listingUrl = $listing && !empty($listing['slug'])
            ? APP_URL . 'index.php?page=listing&slug=' . urlencode($listing['slug'])
            : APP_URL . 'index.php?page=search';
        $bizName = $tempData['display_name'] ?? $tempData['name'] ?? ($draft['business_name'] ?? 'Listing');

        $returnToken = $_SESSION['client_pay_return_token'] ?? '';
        unset(
            $_SESSION['admin_client_draft'],
            $_SESSION['admin_client_checkout'],
            $_SESSION['applied_coupon_code'],
            $_SESSION['client_pay_return_token'],
            $_SESSION['client_portal_verified'][$draftId]
        );

        // Scenario 2: Admin/Staff completed payment in Admin browser
        if ($channel === 'admin_pay' && isAdmin()) {
            $_SESSION['admin_last_activated_draft_id'] = $draftId;
            if ($draft && ($draft['login_mode'] ?? '') === 'google_approval' && empty($draft['google_approved_at'])) {
                $claimToken = $draftMdl->issueToken($draftId, 7, 'completed');
                $_SESSION['admin_generated_claim'] = [
                    'draft_id' => $draftId,
                    'url'      => ClientDraftModel::buildShareUrl($claimToken),
                ];
            }
            if (class_exists('Logger')) {
                Logger::admin('INFO', 'Admin activated client listing via staff checkout', ['draft_id' => $draftId, 'listing_id' => $listingId, 'order_id' => $orderId]);
            }
            flash("Listing for \"{$bizName}\" is now LIVE! Share the Google Sign-In claim link below with the client.", FLASH_SUCCESS);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }

        // Scenario 1: Client completed payment via private portal link
        if (empty($res['already_linked'])) {
            $this->notifyDraftActivatedIfClientLink(
                ['temp_listing_data' => json_encode($tempData)],
                $listingId,
                $draft ?: null,
                $listingUrl
            );
        }

        flash('🎉 Payment successful! Your listing is now live.', FLASH_SUCCESS);
        if (isLoggedIn() && (int)currentUser()['user_id'] === $ownerId) {
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }
        if ($returnToken !== '') {
            redirect(APP_URL . 'index.php?page=client_pay&t=' . urlencode($returnToken));
            return;
        }
        redirect($listingUrl);
    }

    private function resolveFailureRedirectUrl(): string {
        if (!empty($_SESSION['admin_client_checkout']) && isAdmin()) {
            unset($_SESSION['admin_client_checkout']);
            return APP_URL . 'index.php?page=admin_client_listings&step=5';
        }
        if (!empty($_SESSION['client_pay_return_token'])) {
            return APP_URL . 'index.php?page=client_pay&t=' . urlencode((string)$_SESSION['client_pay_return_token']);
        }
        return APP_URL . 'index.php?page=add_listing';
    }

    /**
     * Initiates Razorpay (or ₹0 Free / Local Dev) checkout for an Admin Client
     * Onboarding draft — shared by both Client Portal (Scenario 1) and Admin
     * Staff Checkout (Scenario 2) so pricing, coupons, and snapshots match 100%.
     */
    public function startDraftCheckout(
        int $draftId,
        int $ownerUserId,
        array $listingData,
        ?string $couponCode,
        string $channel
    ): array {
        require_once BASE_PATH . 'models/PricingModel.php';
        require_once BASE_PATH . 'models/ClientDraftModel.php';

        $pricingModel = new PricingModel();
        $couponCode   = ($couponCode !== null && trim($couponCode) !== '') ? strtoupper(trim($couponCode)) : null;
        $priceData    = $pricingModel->calculateFinalPrice($couponCode);

        if ($couponCode !== null && !empty($priceData['error'])) {
            return [
                'ok'    => false,
                'error' => 'Coupon "' . $couponCode . '" is no longer valid: ' . $priceData['error'],
            ];
        }

        $finalAmountPaise = (int)$priceData['final_amount'];
        $listingData['client_draft_id']    = $draftId;
        $listingData['client_user_id']     = $ownerUserId;
        $listingData['onboarding_channel'] = $channel;
        $listingData['duration_days']      = max(1, (int)($priceData['duration_days'] ?? 365));
        $listingData['original_amount']    = (int)($priceData['original_amount'] ?? $finalAmountPaise);
        $listingData['discount_amount']    = (int)($priceData['discount'] ?? 0);
        if ($couponCode && ($priceData['applied'] ?? '') === 'coupon') {
            $listingData['applied_coupon'] = $couponCode;
        } else {
            unset($listingData['applied_coupon']);
        }
        if (!empty($priceData['active_promo_name']) && ($priceData['applied'] ?? '') === 'promotion') {
            $listingData['applied_promo'] = $priceData['active_promo_name'];
        } else {
            unset($listingData['applied_promo']);
        }

        $pm       = new PaymentModel();
        $draftMdl = new ClientDraftModel();

        // Reconcile any previously created Razorpay order on this draft first (prevents double payment if net dropped)
        $existingDraft   = $draftMdl->getById($draftId);
        $reusableOrderId = null;
        if ($existingDraft && !empty($existingDraft['razorpay_order_id']) && ($existingDraft['status'] ?? '') !== 'completed') {
            $prevOrderId = (string)$existingDraft['razorpay_order_id'];
            $recon       = $this->reconcileOrderWithRazorpay($prevOrderId, false);
            if ($recon['status'] === 'paid') {
                $paidRow = $pm->getByOrderId($prevOrderId);
                if ($paidRow) {
                    $paidTemp = json_decode($paidRow['temp_listing_data'] ?? '{}', true) ?: $listingData;
                    $this->finalizeClientOnboardingOrder($prevOrderId, $paidRow, $paidTemp);
                    return ['ok' => true, 'finalized' => true];
                }
            } elseif ($recon['status'] === 'created') {
                $prevOrder = $pm->getByOrderId($prevOrderId);
                $prevAgeOk = $prevOrder && !empty($prevOrder['created_at']) && strtotime((string)$prevOrder['created_at']) > (time() - 1800);
                if (
                    $prevOrder &&
                    ($prevOrder['status'] ?? '') === 'created' &&
                    (int)($prevOrder['amount'] ?? -1) === $finalAmountPaise &&
                    (int)($prevOrder['user_id'] ?? 0) === $ownerUserId &&
                    $prevAgeOk
                ) {
                    $reusableOrderId = $prevOrderId;
                }
            }
        }

        // ₹0 Free Enrollment (e.g. 100% off coupon)
        if ($finalAmountPaise === 0) {
            $freeOrderId = $pm->createFreeOrder([
                'user_id'           => $ownerUserId,
                'temp_listing_data' => $listingData,
            ]);
            $draftMdl->attachOrderId($draftId, $freeOrderId, 'awaiting_payment');
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Client onboarding free ₹0 order created', [
                    'order_id' => $freeOrderId,
                    'draft_id' => $draftId,
                    'uid'      => $ownerUserId,
                    'coupon'   => $listingData['applied_coupon'] ?? null,
                ]);
            }
            $this->finalizeClientOnboardingOrder(
                $freeOrderId,
                ['user_id' => $ownerUserId, 'temp_listing_data' => json_encode($listingData)],
                $listingData
            );
            return ['ok' => true, 'finalized' => true];
        }

        // Localhost-only simulated bypass (DEV ONLY)
        if (isEligibleForLocalPaymentBypass()) {
            $devOrderId = $pm->createDevSimulatedOrder([
                'user_id'           => $ownerUserId,
                'amount'            => $finalAmountPaise,
                'temp_listing_data' => $listingData,
            ]);
            $draftMdl->attachOrderId($draftId, $devOrderId, 'awaiting_payment');
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Client onboarding local dev simulated order created', [
                    'order_id'     => $devOrderId,
                    'draft_id'     => $draftId,
                    'uid'          => $ownerUserId,
                    'amount_paise' => $finalAmountPaise,
                ]);
            }
            $this->finalizeClientOnboardingOrder(
                $devOrderId,
                ['user_id' => $ownerUserId, 'temp_listing_data' => json_encode($listingData)],
                $listingData
            );
            return ['ok' => true, 'finalized' => true];
        }

        // Reuse pending created order of exact same amount & user (prevents duplicate orders on browser refresh/retry)
        if ($reusableOrderId !== null) {
            $razorpayOrderId = $reusableOrderId;
            $pm->updateTempListingData($razorpayOrderId, $listingData);
        } else {
            // Live Razorpay Order creation
            $orderData = [
                'amount'   => $finalAmountPaise,
                'currency' => 'INR',
                'receipt'  => 'bi_d' . $draftId . '_' . time(),
                'notes'    => [
                    'purpose'  => 'Beautician Index Listing Fee',
                    'draft_id' => (string)$draftId,
                    'channel'  => $channel,
                ],
            ];
            $response = $this->razorpayCreateOrder($orderData);
            if (!$response || empty($response['id'])) {
                if (class_exists('Logger')) {
                    Logger::payment('ERROR', 'Razorpay client onboarding order creation failed', [
                        'draft_id'     => $draftId,
                        'amount_paise' => $finalAmountPaise,
                    ]);
                }
                return ['ok' => false, 'error' => 'Unable to create Razorpay payment order right now. Please try again.'];
            }

            $razorpayOrderId = $response['id'];
            $pm->create([
                'user_id'           => $ownerUserId,
                'razorpay_order_id' => $razorpayOrderId,
                'amount'            => $finalAmountPaise,
                'currency'          => 'INR',
                'temp_listing_data' => $listingData,
            ]);
        }
        $draftMdl->attachOrderId($draftId, $razorpayOrderId, 'awaiting_payment');

        if (class_exists('Logger')) {
            Logger::payment('INFO', 'Razorpay client onboarding order created', [
                'order_id'     => $razorpayOrderId,
                'draft_id'     => $draftId,
                'uid'          => $ownerUserId,
                'amount_paise' => $finalAmountPaise,
                'channel'      => $channel,
            ]);
        }

        $_SESSION['checkout_order_id'] = $razorpayOrderId;
        if ($channel === 'admin_pay') {
            $_SESSION['admin_client_checkout'] = [
                'draft_id'       => $draftId,
                'client_user_id' => $ownerUserId,
            ];
        }

        $key            = RAZORPAY_KEY_ID;
        $amount         = $finalAmountPaise;
        $businessName   = $listingData['name'] ?? $listingData['display_name'] ?? 'Business Listing';
        $originalAmount = $priceData['original_amount'];
        $discountAmount = $priceData['discount'];
        $durationDays   = $listingData['duration_days'];

        include BASE_PATH . 'views/payment.php';
        return ['ok' => true, 'rendered' => true];
    }

    /**
     * Checks live Razorpay Order status via REST API (/v1/orders/{id}/payments) and
     * finalizes any captured payment missed due to browser net loss or webhook delay.
     *
     * @return array{checked:bool,status:string,finalized:bool,listing_id:?int,payment_id:?string,error:?string}
     */
    public function reconcileOrderWithRazorpay(string $orderId, bool $useThrottle = true): array {
        $out = [
            'checked'    => false,
            'status'     => 'skipped',
            'finalized'  => false,
            'listing_id' => null,
            'payment_id' => null,
            'error'      => null,
        ];
        if (
            $orderId === '' ||
            str_starts_with($orderId, 'FREE_') ||
            str_starts_with($orderId, 'DEV_SIM_')
        ) {
            return $out;
        }

        $pm      = new PaymentModel();
        $payment = $pm->getByOrderId($orderId);
        if (!$payment) {
            $out['status'] = 'not_found';
            return $out;
        }

        $tempData = json_decode($payment['temp_listing_data'] ?? '{}', true);
        if (!is_array($tempData)) $tempData = [];
        $ownerId  = (int)($payment['user_id'] ?? $tempData['client_user_id'] ?? 0);
        if ($ownerId <= 0 && !empty($tempData['client_draft_id'])) {
            require_once BASE_PATH . 'models/ClientDraftModel.php';
            $dRow = (new ClientDraftModel())->getById((int)$tempData['client_draft_id']);
            if ($dRow && !empty($dRow['approved_user_id'])) {
                $ownerId = (int)$dRow['approved_user_id'];
            }
        }

        if (($payment['status'] ?? '') === 'paid') {
            $out['status']     = 'paid';
            $out['payment_id'] = $payment['razorpay_payment_id'] ?? null;
            $out['listing_id'] = !empty($payment['listing_id']) ? (int)$payment['listing_id'] : null;
            if (empty($payment['listing_id']) && $ownerId > 0) {
                $fRes = $pm->finalizePaidOrder($orderId, $ownerId);
                if (!empty($fRes['ok'])) {
                    $out['finalized']  = true;
                    $out['listing_id'] = (int)$fRes['listing_id'];
                    if (empty($fRes['already_linked'])) {
                        $this->notifyDraftActivatedIfClientLink($payment, (int)$fRes['listing_id']);
                    }
                }
            }
            return $out;
        }

        if (!$this->hasRazorpayCredentials()) {
            return $out;
        }

        $cacheKey = 'rzp_sync_' . md5($orderId);
        if ($useThrottle && function_exists('cacheGet') && cacheGet($cacheKey, 6) !== null) {
            $out['status'] = (string)($payment['status'] ?? 'created');
            return $out;
        }

        $resp = $this->razorpayGetOrderPayments($orderId);
        if ($resp === null) {
            $out['status'] = 'api_error';
            $out['error']  = 'Could not reach Razorpay to verify status right now.';
            return $out;
        }

        if (function_exists('cacheSet')) {
            cacheSet($cacheKey, ['ts' => time()]);
        }
        $out['checked'] = true;

        $items          = is_array($resp['items'] ?? null) ? $resp['items'] : [];
        $expectedAmount = (int)($payment['amount'] ?? 0);
        $captured       = null;
        $hasNonFailed   = false;
        $lastFailReason = '';

        foreach ($items as $item) {
            $st = (string)($item['status'] ?? '');
            if ($st === 'captured') {
                $amt = (int)($item['amount'] ?? 0);
                $cur = strtoupper((string)($item['currency'] ?? 'INR'));
                if ($amt >= $expectedAmount && $cur === 'INR') {
                    $captured = $item;
                    break;
                }
            } elseif ($st === 'failed') {
                if ($lastFailReason === '') {
                    $lastFailReason = trim((string)($item['error_description'] ?? $item['error_reason'] ?? ''));
                }
            } else {
                $hasNonFailed = true;
            }
        }

        if ($captured !== null) {
            $pid  = (string)$captured['id'];
            $paid = $pm->markPaidAndRecordCoupon($orderId, $pid, 'RZP_API_RECONCILED');
            $out['status']     = 'paid';
            $out['payment_id'] = $pid;

            if ($paid && $ownerId > 0) {
                $fRes = $pm->finalizePaidOrder($orderId, $ownerId);
                if (!empty($fRes['ok'])) {
                    $out['finalized']  = true;
                    $out['listing_id'] = (int)$fRes['listing_id'];
                    if (empty($fRes['already_linked'])) {
                        $this->notifyDraftActivatedIfClientLink($paid, (int)$fRes['listing_id']);
                    }
                }
            }
            if (class_exists('Logger')) {
                Logger::payment('INFO', 'Razorpay order reconciled cleanly from Orders API', [
                    'order_id'   => $orderId,
                    'payment_id' => $pid,
                    'listing_id' => $out['listing_id'],
                ]);
            }
            return $out;
        }

        if (!empty($items) && !$hasNonFailed) {
            $pm->markFailed($orderId);
            $out['status']     = 'failed';
            $out['payment_id'] = (string)($items[0]['id'] ?? '');
            $out['error']      = $lastFailReason !== '' ? $lastFailReason : null;
            return $out;
        }

        $out['status'] = (string)($payment['status'] ?? 'created');
        return $out;
    }

    private function notifyDraftActivatedIfClientLink(
        array $paymentRow,
        int $listingId,
        ?array $draftOverride = null,
        ?string $listingUrlOverride = null
    ): void {
        $tempData = json_decode((string)($paymentRow['temp_listing_data'] ?? '{}'), true);
        if (!is_array($tempData) || empty($tempData['client_draft_id'])) {
            return;
        }
        if (($tempData['onboarding_channel'] ?? 'client_link') !== 'client_link') {
            return;
        }

        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/ListingModel.php';
        require_once BASE_PATH . 'helpers/MailHelper.php';

        $draftId = (int)$tempData['client_draft_id'];
        $draft   = $draftOverride ?? (new ClientDraftModel())->getById($draftId);
        if (!$draft) return;

        $clientEmail = (string)($draft['approved_email'] ?: ($draft['client_email'] ?? ''));
        if ($clientEmail === '') return;

        $bizName = (string)($tempData['display_name'] ?? $tempData['name'] ?? ($draft['business_name'] ?? 'Listing'));
        $listingUrl = $listingUrlOverride;
        if (!$listingUrl) {
            $listing = (new ListingModel())->getById($listingId);
            $listingUrl = ($listing && !empty($listing['slug']))
                ? APP_URL . 'index.php?page=listing&slug=' . urlencode($listing['slug'])
                : APP_URL . 'index.php?page=search';
        }

        try {
            MailHelper::sendClientListingActivated(
                $clientEmail,
                (string)($draft['client_name'] ?? $bizName),
                $bizName,
                $listingUrl,
                APP_URL . 'index.php?page=dashboard'
            );
        } catch (Throwable $e) {
            // Non-fatal: never block activation flow on mail transport
        }
    }

    protected function hasRazorpayCredentials(): bool {
        return defined('RAZORPAY_KEY_ID') && RAZORPAY_KEY_ID !== '' &&
               defined('RAZORPAY_KEY_SECRET') && RAZORPAY_KEY_SECRET !== '';
    }

    protected function razorpayGetOrderPayments(string $orderId): ?array {
        $ch = curl_init('https://api.razorpay.com/v1/orders/' . rawurlencode($orderId) . '/payments');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err || $code < 200 || $code >= 300) return null;
        return json_decode($resp, true) ?: null;
    }

    private function razorpayCreateOrder(array $data): ?array {
        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($data),
        ]);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err || $code < 200 || $code >= 300) return null;
        return json_decode($resp, true) ?: null;
    }
}
