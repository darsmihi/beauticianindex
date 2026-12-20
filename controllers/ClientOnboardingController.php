<?php
// =============================================================================
// controllers/ClientOnboardingController.php
// Public token-gated Client Portal for Admin-Assisted Onboarding:
//   - Scenario 1: Client reviews listing, explicitly approves Google Sign-In
//     (or sets/uses email+password), and pays safely via Razorpay (or ₹0 free).
//   - Scenario 2: Listing is already live via Admin pay; client opens link to
//     explicitly approve and connect their Google Sign-In to manage it later.
// =============================================================================

require_once BASE_PATH . 'models/ClientDraftModel.php';
require_once BASE_PATH . 'models/PricingModel.php';
require_once BASE_PATH . 'models/ListingModel.php';
require_once BASE_PATH . 'models/UserModel.php';
require_once BASE_PATH . 'controllers/PaymentController.php';

class ClientOnboardingController {

    private function sendPortalSecurityHeaders(): void {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
    }

    /**
     * GET ?page=client_pay&t=<64-hex-token>
     */
    public function showPortal(): void {
        $this->sendPortalSecurityHeaders();

        if (!RateLimiter::check('client_portal_view', 40, 60)) {
            $portalState = 'rate_limited';
            $draft       = null;
            include BASE_PATH . 'views/client/pay_link.php';
            return;
        }

        $rawToken = strtolower(trim((string)($_GET['t'] ?? '')));
        $draftMdl = new ClientDraftModel();
        if (!$draftMdl->tableExists()) {
            $portalState = 'invalid';
            $draft       = null;
            include BASE_PATH . 'views/client/pay_link.php';
            return;
        }

        $draft = $draftMdl->findByRawToken($rawToken);
        if (!$draft) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Invalid client onboarding token accessed');
            }
            $portalState = 'invalid';
            include BASE_PATH . 'views/client/pay_link.php';
            return;
        }

        $status  = (string)($draft['status'] ?? '');

        // Auto-reconcile if Razorpay already captured payment while browser lost internet / before webhook
        if (
            !empty($draft['razorpay_order_id']) &&
            in_array($status, ['awaiting_client', 'awaiting_payment'], true) &&
            ($draft['payment_status'] ?? '') !== 'paid'
        ) {
            $recon = (new PaymentController())->reconcileOrderWithRazorpay((string)$draft['razorpay_order_id'], true);
            if ($recon['status'] === 'paid' || $recon['status'] === 'failed') {
                $refreshed = $draftMdl->findByRawToken($rawToken);
                if ($refreshed) {
                    $draft  = $refreshed;
                    $status = (string)($draft['status'] ?? '');
                }
            }
        }

        $expired = !empty($draft['is_token_expired']) || $status === 'expired';

        if ($status === 'revoked') {
            $portalState = 'revoked';
            include BASE_PATH . 'views/client/pay_link.php';
            return;
        }

        if ($status === 'completed') {
            $googleConnected = !empty($draft['google_approved_at']) || !empty($draft['user_google_id']);
            if (!$expired && !$googleConnected && ($draft['login_mode'] ?? '') === 'google_approval' && !empty($draft['claim_allowed'])) {
                $portalState = 'completed_claim_google';
            } else {
                $portalState = 'completed_done';
            }
            $payload    = json_decode($draft['listing_payload'] ?? '{}', true) ?: [];
            $listingUrl = !empty($draft['listing_slug'])
                ? APP_URL . 'index.php?page=listing&slug=' . urlencode($draft['listing_slug'])
                : APP_URL . 'index.php?page=search';
            include BASE_PATH . 'views/client/pay_link.php';
            return;
        }

        if ($expired || !in_array($status, ['awaiting_client', 'awaiting_payment'], true)) {
            $portalState = 'expired';
            include BASE_PATH . 'views/client/pay_link.php';
            return;
        }

        // Valid unpaid onboarding link (Scenario 1)
        $portalState = 'ready';
        $payload     = json_decode($draft['listing_payload'] ?? '{}', true) ?: [];
        $catSlug     = (string)($draft['category_slug'] ?? ($payload['cat_slug'] ?? ''));
        $catName     = (string)($payload['cat_name'] ?? ucwords(str_replace('-', ' ', $catSlug)));

        $pricingModel = new PricingModel();
        $couponCode   = !empty($draft['applied_coupon_code']) ? (string)$draft['applied_coupon_code'] : null;
        $priceData    = $pricingModel->calculateFinalPrice($couponCode);
        $couponNotice = null;
        if ($couponCode !== null && !empty($priceData['error'])) {
            $couponNotice = 'Note: Promo code "' . $couponCode . '" is no longer active (' . $priceData['error'] . '). Showing standard pricing.';
            $couponCode   = null;
            $priceData    = $pricingModel->calculateFinalPrice(null);
        }

        $draftId        = (int)$draft['draft_id'];
        $approvedUid    = (int)($draft['approved_user_id'] ?? 0);
        $browserVerified = $approvedUid > 0 && (
            (isLoggedIn() && (int)currentUser()['user_id'] === $approvedUid) ||
            (isAdmin() && (int)($_SESSION['client_portal_verified'][$draftId] ?? 0) === $approvedUid)
        );

        include BASE_PATH . 'views/client/pay_link.php';
    }

    /**
     * POST ?page=client_pay_google
     * Initiates explicit client-consented Google OAuth ("prompt=select_account").
     */
    public function initiateGoogleApproval(): void {
        $this->sendPortalSecurityHeaders();
        verifyCsrf();

        $rawToken = strtolower(trim((string)($_POST['t'] ?? '')));
        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->findByRawToken($rawToken);

        if (!$draft || !ClientDraftModel::isTokenValidForPortal($draft)) {
            flash('This onboarding link is no longer valid or has expired.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=client_pay&t=' . urlencode($rawToken));
            return;
        }

        if (!defined('GOOGLE_CLIENT_ID') || GOOGLE_CLIENT_ID === '') {
            flash('Google Sign-In is temporarily unavailable. Please use Email & Password below.', FLASH_WARNING);
            redirect(APP_URL . 'index.php?page=client_pay&t=' . urlencode($rawToken));
            return;
        }

        // Clear any stale OAuth flows so branches never mix
        unset($_SESSION['admin_google_link'], $_SESSION['google_oauth_state'], $_SESSION['google_oauth_state_time']);

        $state = bin2hex(random_bytes(32));
        $_SESSION['client_onboard'] = [
            'draft_id'  => (int)$draft['draft_id'],
            'raw_token' => $rawToken,
            'state'     => $state,
            'expires'   => time() + 600,
        ];

        $params = http_build_query([
            'client_id'     => GOOGLE_CLIENT_ID,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'access_type'   => 'online',
            'prompt'        => 'select_account',
            'state'         => $state,
        ]);
        redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    /**
     * POST ?page=client_pay_password
     * Fallback: client sets a password or signs into an existing non-admin account.
     */
    public function handlePasswordSetup(): void {
        $this->sendPortalSecurityHeaders();
        verifyCsrf();

        $rawToken = strtolower(trim((string)($_POST['t'] ?? '')));
        $backUrl  = APP_URL . 'index.php?page=client_pay&t=' . urlencode($rawToken);

        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $rlKey    = 'client_auth|' . getRealIpAddr() . '|' . $email;
        if (!RateLimiter::check($rlKey, 10, 900)) {
            flash('Too many authentication attempts. Please wait 15 minutes and try again.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->findByRawToken($rawToken);
        if (!$draft || !ClientDraftModel::isTokenValidForPortal($draft)) {
            flash('This onboarding link has expired or been revoked.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $submode  = trim((string)($_POST['submode'] ?? 'create_password'));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm_password'] ?? '');
        $name     = trim((string)($_POST['name'] ?? ($draft['client_name'] ?? '')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Please enter a valid email address.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $um = new UserModel();
        $lm = new ListingModel();
        $draftId = (int)$draft['draft_id'];

        // Scenario 2 claim via password (when listing is already live under approved_user_id)
        if (($draft['status'] ?? '') === 'completed' && !empty($draft['approved_user_id'])) {
            $ownerUid  = (int)$draft['approved_user_id'];
            $ownerUser = $um->findById($ownerUid);
            if (!$ownerUser || ($ownerUser['role'] ?? '') === ROLE_ADMIN) {
                flash('Account is not eligible for password claim. Contact support.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if (strlen($password) < 8 || $password !== $confirm) {
                flash('Password must be at least 8 characters and match confirmation.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if (!empty($ownerUser['email']) && strcasecmp((string)$ownerUser['email'], $email) !== 0) {
                flash('Password setup on an active listing must use the registered account email (' . $ownerUser['email'] . '). Use "Approve & Connect My Google Account" above to link a different Gmail.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            $upd = ['password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])];
            if (empty($ownerUser['email'])) {
                $upd['email'] = $email;
            }
            $um->update($ownerUid, $upd);
            $finalEmail = (string)($ownerUser['email'] ?: $email);
            $draftMdl->markAccountApproved($draftId, $ownerUid, $finalEmail);
            $fresh = $um->findById($ownerUid);
            if (!isAdmin()) {
                loginUser($fresh);
                redirect(APP_URL . 'index.php?page=dashboard');
                return;
            }
            $_SESSION['client_portal_verified'][$draftId] = $ownerUid;
            flash('Client password set successfully (kept your Admin session active).', FLASH_SUCCESS);
            redirect($backUrl);
            return;
        }

        $existing = $um->findByEmail($email);
        if ($existing) {
            if (($existing['role'] ?? '') === ROLE_ADMIN) {
                if (class_exists('Logger')) {
                    Logger::security('WARNING', 'Blocked client onboarding password attempt on admin email', ['draft_id' => $draftId, 'email' => $email]);
                }
                flash('Administrator accounts cannot be linked to client business listings.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if (!(int)($existing['is_active'] ?? 0)) {
                flash('This account is disabled. Please contact support.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if ($lm->hasListingForUser((int)$existing['user_id'])) {
                flash('This account already owns an active listing. Use a different email or Google account.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if (empty($existing['password_hash']) || !password_verify($password, (string)$existing['password_hash'])) {
                $note = $submode === 'create_password'
                    ? 'An account with this email already exists — sign in with its existing password (or use Google Sign-In above).'
                    : 'Incorrect password for that existing account.';
                flash($note, FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            $user = $existing;
        } else {
            if ($submode !== 'create_password') {
                flash('No account found with that email. Use "Create Account Password" or Google Sign-In.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if (strlen($password) < 8) {
                flash('Password must be at least 8 characters.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if ($password !== $confirm) {
                flash('Passwords do not match.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            $uid = $um->create([
                'name'          => $name ?: 'Business Owner',
                'email'         => $email,
                'phone'         => ($draft['client_phone'] ?? '') ?: null,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'role'          => ROLE_END,
                'google_id'     => null,
                'avatar'        => null,
            ]);
            $user = $um->findById($uid);
        }

        $ownerUid = (int)$user['user_id'];
        $draftMdl->markAccountApproved($draftId, $ownerUid, $email);

        if (!isAdmin()) {
            loginUser($user);
        } else {
            $_SESSION['client_portal_verified'][$draftId] = $ownerUid;
        }

        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Client onboarding account verified via email/password', ['draft_id' => $draftId, 'uid' => $ownerUid]);
        }
        flash('Account connected! You can now review and complete payment below.', FLASH_SUCCESS);
        redirect($backUrl);
    }

    /**
     * POST ?page=client_pay_checkout
     * Starts server-priced Razorpay (or ₹0 Free) checkout strictly after
     * confirming the viewer authenticated as approved_user_id.
     */
    public function startCheckout(): void {
        $this->sendPortalSecurityHeaders();
        verifyCsrf();

        $rawToken = strtolower(trim((string)($_POST['t'] ?? '')));
        $backUrl  = APP_URL . 'index.php?page=client_pay&t=' . urlencode($rawToken);

        if (!RateLimiter::check('client_checkout', 12, 60)) {
            flash('Too many checkout attempts. Please wait a minute and try again.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        if (empty($_POST['agree_subscription'])) {
            flash('Please accept the Subscription Terms before continuing.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->findByRawToken($rawToken);
        if (!$draft || !empty($draft['is_token_expired'])) {
            flash('This onboarding link is invalid or has expired.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $status  = (string)($draft['status'] ?? '');
        $draftId = (int)$draft['draft_id'];
        if (!in_array($status, ['awaiting_client', 'awaiting_payment'], true) || !empty($draft['listing_id'])) {
            flash($status === 'completed' ? 'This listing has already been paid and activated!' : 'This link is no longer active.', FLASH_INFO);
            redirect($backUrl);
            return;
        }

        $ownerUid = (int)($draft['approved_user_id'] ?? 0);
        if ($ownerUid <= 0) {
            flash('Please complete Step 1 (Connect Google Sign-In or Password) first.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        // Strict verification that current session owns or just consented as $ownerUid
        $browserVerified = (isLoggedIn() && (int)currentUser()['user_id'] === $ownerUid)
            || (isAdmin() && (int)($_SESSION['client_portal_verified'][$draftId] ?? 0) === $ownerUid);
        if (!$browserVerified) {
            flash('Please confirm your Google Sign-In (or Password) in Step 1 before paying.', FLASH_WARNING);
            redirect($backUrl);
            return;
        }

        $ownerUser = (new UserModel())->findById($ownerUid);
        if (!$ownerUser || ($ownerUser['role'] ?? '') === ROLE_ADMIN || !(int)($ownerUser['is_active'] ?? 0)) {
            flash('Selected account is not eligible to own a business listing.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        if ((new ListingModel())->hasListingForUser($ownerUid)) {
            flash('The selected account already owns an active listing. Please switch to a different Google account in Step 1.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $payload = json_decode($draft['listing_payload'] ?? '{}', true);
        if (!is_array($payload) || empty($payload)) {
            flash('Listing draft data is incomplete. Please contact support.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        // Quick concurrency check under FOR UPDATE lock, released before external Razorpay API call
        $pdo = getDb();
        $pdo->beginTransaction();
        try {
            $locked = $draftMdl->lockForUpdate($draftId);
            if (!$locked || !empty($locked['listing_id']) || !in_array($locked['status'] ?? '', ['awaiting_client', 'awaiting_payment'], true)) {
                $pdo->rollBack();
                flash('This listing order is already completed or no longer active.', FLASH_INFO);
                redirect($backUrl);
                return;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }

        $_SESSION['client_pay_return_token'] = $rawToken;

        $checkoutRes = (new PaymentController())->startDraftCheckout(
            $draftId,
            $ownerUid,
            $payload,
            !empty($draft['applied_coupon_code']) ? (string)$draft['applied_coupon_code'] : null,
            'client_link'
        );

        if (empty($checkoutRes['ok'])) {
            flash($checkoutRes['error'] ?? 'Could not initiate payment right now.', FLASH_ERROR);
            redirect($backUrl);
        }
    }
}
