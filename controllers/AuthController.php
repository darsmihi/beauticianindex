<?php
// ============================================================
// controllers/AuthController.php
// ============================================================

require_once BASE_PATH . 'models/UserModel.php';
require_once BASE_PATH . 'models/PasswordResetModel.php';
require_once BASE_PATH . 'helpers/MailHelper.php';

class AuthController {
    private UserModel $users;

    public function __construct() {
        $this->users = new UserModel();
    }

    private function isDeveloperEmail(string $email): bool {
        return defined('DEVELOPER_EMAIL') && DEVELOPER_EMAIL !== '' && hash_equals(DEVELOPER_EMAIL, strtolower(trim($email)));
    }

    // ── Handle signup (called after payment) ─────────────────
    public function handleSignup(): void {
        verifyCsrf();

        // Rate limit signup attempts (10 per 5 mins per IP)
        if (!RateLimiter::check('signup', 10, 300)) {
            flash('Too many attempts. Please try again in a few minutes.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=create_account');
            return;
        }

        $name     = trim($_POST['name']     ?? '');
        $email    = strtolower(trim($_POST['email']    ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $orderId  = trim($_POST['order_id'] ?? '');
        $method   = $_POST['auth_method']  ?? 'email';

        // Strictly bind order_id to the current session's verified pending_order_id
        $sessionOrderId = (string)($_SESSION['pending_order_id'] ?? '');
        if ($orderId === '' || $sessionOrderId === '' || !hash_equals($sessionOrderId, $orderId)) {
            flash('Invalid or expired payment session. Please log in or contact support.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        if ($method === 'email') {
            // Validate
            $errors = [];
            if (strlen($name)     < 2)  $errors[] = 'Name is too short.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
            if (strlen($password) < 8)  $errors[] = 'Password must be at least 8 characters.';
            if ($this->isDeveloperEmail($email) || $this->users->emailExists($email)) {
                $errors[] = 'Email already registered. Please log in.';
            }

            if (!empty($errors)) {
                $_SESSION['signup_errors'] = $errors;
                redirect(APP_URL . 'index.php?page=create_account');
                return;
            }

            $userId = $this->users->create([
                'name'          => $name,
                'email'         => $email,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'role'          => ROLE_BUSINESS,
            ]);
        } else {
            flash('Google signup is initiated via the Google button.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=create_account');
            return;
        }

        // Link payment & pending listing to user (strictly session-bound & unlinked only)
        $this->finalizePendingListing($userId, $sessionOrderId);
        unset($_SESSION['pending_order_id']);

        $user = $this->users->findById($userId);
        loginUser($user);
        flash('Account created! Your listing is now live.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=dashboard');
    }

    // ── Show standalone register form ────────────────────────
    public function showRegister(): void {
        if (isLoggedIn()) redirect(APP_URL . 'index.php?page=dashboard');
        include BASE_PATH . 'views/auth/register.php';
    }

    // ── Process standalone register ──────────────────────────
    public function handleRegister(): void {
        verifyCsrf();

        // Rate limit registration attempts (10 per 5 mins per IP)
        if (!RateLimiter::check('register', 10, 300)) {
            flash('Too many registration attempts. Please try again in a few minutes.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=register');
            return;
        }

        $name     = trim($_POST['name']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $phone    = trim($_POST['phone']    ?? '');
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        $errors = [];

        // reCAPTCHA v3 validation
        $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
        if (empty($recaptchaToken) || !verifyRecaptcha($recaptchaToken, 'register')) {
            $errors[] = 'Security check failed. Please ensure you are not a bot and try again.';
        }

        if (strlen($name) < 2)  $errors[] = 'Name is too short.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (strlen($phone) < 6) $errors[] = 'Please provide a valid phone number.';
        if (strlen($password) < 8)  $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
        if ($this->isDeveloperEmail($email) || $this->users->emailExists($email)) {
            $errors[] = 'Unable to register with this email address. Please try a different email or log in.';
        }

        if (!empty($errors)) {
            $_SESSION['register_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=register');
            return;
        }

        $userId = $this->users->create([
            'name'          => $name,
            'email'         => $email,
            'phone'         => $phone,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'role'          => ROLE_BUSINESS,
        ]);

        $user = $this->users->findById($userId);
        loginUser($user);
        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Account registered', ['uid' => $userId, 'email' => strtolower($email)]);
        }
        flash('Account created successfully!', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=dashboard');
    }

    // ── Show login form ──────────────────────────────────────
    public function showLogin(): void {
        if (isLoggedIn()) redirect(APP_URL . 'index.php?page=dashboard');
        include BASE_PATH . 'views/auth/login.php';
    }

    // ── Process login ────────────────────────────────────────
    public function handleLogin(): void {
        verifyCsrf();
        $email    = trim($_POST['email']    ?? '');
        $password = (string)($_POST['password'] ?? '');

        // reCAPTCHA v3 validation
        $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
        if (empty($recaptchaToken) || !verifyRecaptcha($recaptchaToken, 'login')) {
            flash('Security check failed. Please ensure you are not a bot and try again.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        // Rate Limiting (Check if blocked without incrementing counter on valid attempts)
        if (RateLimiter::isBlocked('login', 5, 900)) { // 5 failed attempts per 15 mins (900s)
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Login rate-limited', ['email' => strtolower($email)]);
            }
            flash('Too many failed login attempts. Please try again in 15 minutes.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        // Developer account enforces Google-only sign-in; reject password login silently with generic message
        if ($this->isDeveloperEmail($email)) {
            RateLimiter::hit('login');
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Blocked password login probe on Google-only developer email');
            }
            flash('Invalid email or password.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        $user = $this->users->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'] ?? '')) {
            // Increment rate limiter ONLY on failed credentials
            RateLimiter::hit('login');
            if (class_exists('Logger')) {
                Logger::auth('WARNING', 'Login failed: invalid credentials', ['email' => strtolower($email)]);
            }

            flash('Invalid email or password.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        // On successful credential check, clear failed attempts
        RateLimiter::clear('login');

        if (!$user['is_active']) {
            if (class_exists('Logger')) {
                Logger::auth('WARNING', 'Login blocked: account disabled', ['uid' => $user['user_id'] ?? null, 'email' => strtolower($email)]);
            }
            flash('Your account has been disabled. Contact support.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        // Link pending listing ONLY if order_id matches this session's verified pending_order_id
        $sessionOrderId = (string)($_SESSION['pending_order_id'] ?? '');
        $suppliedOrder  = trim((string)($_POST['order_id'] ?? $_GET['order_id'] ?? ''));
        if ($sessionOrderId !== '' && ($suppliedOrder === '' || hash_equals($sessionOrderId, $suppliedOrder))) {
            $this->finalizePendingListing((int)$user['user_id'], $sessionOrderId);
            unset($_SESSION['pending_order_id']);
        }

        loginUser($user);
        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Login success', ['uid' => $user['user_id'] ?? null, 'email' => strtolower($email), 'role' => $user['role'] ?? null]);
        }
        flash('Welcome back, ' . h($user['name']) . '!', FLASH_SUCCESS);
        $redirect = $_SESSION['intended_url'] ?? '';
        unset($_SESSION['intended_url']);
        if (!empty($redirect)) {
            if (preg_match('#^https?://#i', $redirect)) {
                if (!str_starts_with($redirect, APP_URL)) {
                    $redirect = '';
                }
            } elseif (!str_starts_with($redirect, '/')) {
                $redirect = '';
            }
        }
        redirect($redirect ?: APP_URL . 'index.php?page=' . ($user['role'] === ROLE_ADMIN ? 'admin' : 'dashboard'));
    }

    // ── Logout ───────────────────────────────────────────────
    public function handleLogout(): void {
        $uid = currentUser()['user_id'] ?? null;
        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Logout', ['uid' => $uid]);
        }
        logoutUser();
        flash('You have been logged out.', FLASH_INFO);
        redirect(APP_URL);
    }

    // ── Show forgot password form ────────────────────────────
    public function showForgotPassword(): void {
        if (isLoggedIn()) redirect(APP_URL . 'index.php?page=dashboard');
        include BASE_PATH . 'views/auth/forgot_password.php';
    }

    // ── Process forgot password request ───────────────────────
    public function handleForgotPassword(): void {
        verifyCsrf();

        // Rate limit: 5 requests per 15 minutes per IP
        if (!RateLimiter::check('forgot_pwd', 5, 900)) {
            flash('Too many password reset requests. Please try again in 15 minutes.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=forgot_password');
            return;
        }

        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Please enter a valid email address.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=forgot_password');
            return;
        }

        $user = $this->users->findByEmail($email);
        if ($user && !$this->isDeveloperEmail($email)) {
            $resetModel = new PasswordResetModel();
            $token = $resetModel->createToken($email);
            $resetLink = APP_URL . 'index.php?page=reset_password&token=' . urlencode($token);
            MailHelper::sendPasswordReset($email, $user['name'] ?? 'User', $resetLink);
            if (class_exists('Logger')) {
                Logger::auth('INFO', 'Password reset requested', ['uid' => $user['user_id'] ?? null, 'email' => strtolower($email)]);
            }
        } elseif ($this->isDeveloperEmail($email) && class_exists('Logger')) {
            Logger::security('WARNING', 'Blocked password reset probe on Google-only developer email');
        }

        // Always show the same friendly message to avoid user email enumeration
        flash('If that email is registered, we have sent a link to reset your password. Please check your inbox.', FLASH_INFO);
        redirect(APP_URL . 'index.php?page=forgot_password');
    }

    // ── Show reset password form ─────────────────────────────
    public function showResetPassword(): void {
        if (isLoggedIn()) redirect(APP_URL . 'index.php?page=dashboard');

        $token = trim($_GET['token'] ?? '');
        $resetModel = new PasswordResetModel();
        $record = $resetModel->verifyToken($token);

        if (!$record) {
            flash('This password reset link is invalid or has expired. Please request a new one.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=forgot_password');
            return;
        }

        $resetErrors = $_SESSION['reset_pwd_errors'] ?? [];
        unset($_SESSION['reset_pwd_errors']);

        include BASE_PATH . 'views/auth/reset_password.php';
    }

    // ── Process reset password submission ────────────────────
    public function handleResetPassword(): void {
        verifyCsrf();

        $token    = trim($_POST['token'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        $resetModel = new PasswordResetModel();
        $record = $resetModel->verifyToken($token);

        if (!$record) {
            flash('This password reset link is invalid or has expired. Please request a new one.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=forgot_password');
            return;
        }

        $errors = [];
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (!empty($errors)) {
            $_SESSION['reset_pwd_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=reset_password&token=' . urlencode($token));
            return;
        }

        // Find user by email from the verified record
        $user = $this->users->findByEmail($record['email']);
        if (!$user) {
            flash('Account could not be found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=forgot_password');
            return;
        }

        // Update password hash
        $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->users->update((int)$user['user_id'], ['password_hash' => $newHash]);

        // Consume and delete the token
        $resetModel->deleteToken($token);
        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Password reset completed', ['uid' => $user['user_id'] ?? null, 'email' => strtolower($record['email'] ?? '')]);
        }

        flash('Your password has been successfully reset! Please sign in with your new password.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=login');
    }

    // ── Google OAuth Initiate ────────────────────────────────
    public function googleRedirect(): void {
        // Clear any stale admin link or client onboarding nonces when initiating regular login OAuth
        unset($_SESSION['admin_google_link'], $_SESSION['client_onboard']);

        // Bind OAuth order linking ONLY to the verified session pending_order_id (never untrusted GET)
        $sessionOrderId = (string)($_SESSION['pending_order_id'] ?? '');
        $_SESSION['oauth_order_id'] = $sessionOrderId;

        // Dedicated single-use random state nonce with timestamp
        $state = bin2hex(random_bytes(32));
        $_SESSION['google_oauth_state'] = $state;
        $_SESSION['google_oauth_state_time'] = time();

        $params = http_build_query([
            'client_id'     => GOOGLE_CLIENT_ID,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'access_type'   => 'online',
            'state'         => $state,
        ]);
        redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    // ── Google OAuth Callback ────────────────────────────────
    public function googleCallback(): void {
        // ── Branch A: Explicit password-verified Admin Google Linking ──
        if (!empty($_SESSION['admin_google_link']) && is_array($_SESSION['admin_google_link'])) {
            $linkCtx = $_SESSION['admin_google_link'];
            unset($_SESSION['admin_google_link']);

            $returnedState = (string)($_GET['state'] ?? '');
            $expectedState = (string)($linkCtx['state'] ?? '');
            $linkUid       = (int)($linkCtx['uid'] ?? 0);
            $expires       = (int)($linkCtx['expires'] ?? 0);

            if (
                $expectedState === '' || $returnedState === '' ||
                !hash_equals($expectedState, $returnedState) ||
                time() > $expires ||
                !isLoggedIn() || !isAdmin() ||
                (int)(currentUser()['user_id'] ?? 0) !== $linkUid
            ) {
                if (class_exists('Logger')) {
                    Logger::security('WARNING', 'Admin Google link callback rejected: invalid state or session mismatch', ['link_uid' => $linkUid]);
                }
                flash('Google linking session expired or could not be verified. Please try again.', FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_change_password');
                return;
            }

            $code = (string)($_GET['code'] ?? '');
            if ($code === '') {
                flash('Google account linking was cancelled.', FLASH_WARNING);
                redirect(APP_URL . 'index.php?page=admin_change_password');
                return;
            }

            $tokenResp = $this->googleTokenExchange($code);
            if (!$tokenResp || empty($tokenResp['id_token'])) {
                flash('Failed to obtain Google verification token.', FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_change_password');
                return;
            }

            $profile = $this->verifyGoogleIdToken($tokenResp['id_token']);
            if (!$profile) {
                flash('Failed to verify Google account securely.', FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_change_password');
                return;
            }

            $emailVerified = ($profile['email_verified'] ?? false) === true || ($profile['email_verified'] ?? '') === 'true';
            if (!$emailVerified) {
                flash('Only a verified Google email address can be attached to an admin account.', FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_change_password');
                return;
            }

            $admin = $this->users->findById($linkUid);
            if (!$admin || ($admin['role'] ?? '') !== ROLE_ADMIN || !(int)($admin['is_active'] ?? 0)) {
                flash('Administrator account is not eligible for linking.', FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=login');
                return;
            }

            $googleId    = (string)$profile['sub'];
            $googleEmail = strtolower(trim((string)$profile['email']));
            $avatar      = $profile['picture'] ?? ($admin['avatar'] ?? null);

            // Prevent attaching a Google account already linked to any other user
            $existingOwner = $this->users->findByGoogleId($googleId);
            if ($existingOwner && (int)$existingOwner['user_id'] !== $linkUid) {
                if (class_exists('Logger')) {
                    Logger::security('WARNING', 'Admin Google link blocked: Google account already belongs to another user', [
                        'admin_uid' => $linkUid,
                        'other_uid' => (int)$existingOwner['user_id'],
                    ]);
                }
                flash('That Google account is already linked to a different account and cannot be reused.', FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_change_password');
                return;
            }

            $this->users->update($linkUid, [
                'google_id' => $googleId,
                'avatar'    => $avatar,
            ]);
            if (isset($_SESSION['user']) && (int)$_SESSION['user']['user_id'] === $linkUid) {
                $_SESSION['user']['avatar'] = $avatar;
            }
            if (class_exists('Logger')) {
                Logger::security('INFO', 'Admin linked Google account successfully', ['uid' => $linkUid, 'google_email' => $googleEmail]);
                Logger::admin('INFO', 'Admin Google sign-in attached', ['uid' => $linkUid, 'google_email' => $googleEmail]);
            }
            flash('Google account (' . h($googleEmail) . ') is now approved and linked for administrator sign-in.', FLASH_SUCCESS);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        // ── Branch C: Client Onboarding Explicit Google Consent ───────
        if (!empty($_SESSION['client_onboard']) && is_array($_SESSION['client_onboard'])) {
            $clientCtx = $_SESSION['client_onboard'];
            unset($_SESSION['client_onboard']);
            $this->handleClientOnboardingGoogleCallback($clientCtx);
            return;
        }

        // ── Branch B: Normal Google Sign-In ───────────────────────────
        // Verify state against single-use session nonce
        $storedState = $_SESSION['google_oauth_state'] ?? '';
        $stateTime   = (int)($_SESSION['google_oauth_state_time'] ?? 0);
        unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_state_time']);

        $returnedState = (string)($_GET['state'] ?? '');
        if (empty($storedState) || empty($returnedState) || !hash_equals($storedState, $returnedState) || (time() - $stateTime > 600)) {
            if (class_exists('Logger')) {
                Logger::auth('WARNING', 'Google OAuth state mismatch or expired');
            }
            flash('OAuth state mismatch or session expired. Please try again.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        $code = $_GET['code'] ?? '';
        if (!$code) { flash('Google auth failed.', FLASH_ERROR); redirect(APP_URL . 'index.php?page=login'); return; }

        // Exchange code for token
        $tokenResp = $this->googleTokenExchange($code);
        if (!$tokenResp || empty($tokenResp['id_token'])) { flash('Failed to get Google token.', FLASH_ERROR); redirect(APP_URL . 'index.php?page=login'); return; }

        $idToken = $tokenResp['id_token'];
        $profile = $this->verifyGoogleIdToken($idToken);
        if (!$profile) { flash('Failed to verify Google profile securely.', FLASH_ERROR); redirect(APP_URL . 'index.php?page=login'); return; }

        $googleId      = $profile['sub'];
        $email         = strtolower(trim((string)$profile['email']));
        $emailVerified = ($profile['email_verified'] ?? false) === true || ($profile['email_verified'] ?? '') === 'true';
        $name          = $profile['name']    ?? $email;
        $avatar        = $profile['picture'] ?? null;

        if (!$emailVerified) {
            flash('Your Google email address is not verified.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        // Find or create user
        if ($this->isDeveloperEmail($email)) {
            // Verified Google-only Developer authentication (zero password fallback)
            $devByGoogle = $this->users->findByGoogleId($googleId);
            if ($devByGoogle && !$this->isDeveloperEmail((string)($devByGoogle['email'] ?? ''))) {
                if (class_exists('Logger')) {
                    Logger::security('CRITICAL', 'Developer OAuth blocked: Google ID attached to another record');
                }
                flash('Authentication could not be completed.', FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=login');
                return;
            }
            $user = $devByGoogle ?: $this->users->findByEmail(DEVELOPER_EMAIL);
            if ($user) {
                if (!empty($user['google_id']) && !hash_equals((string)$user['google_id'], $googleId)) {
                    if (class_exists('Logger')) {
                        Logger::security('CRITICAL', 'Developer OAuth blocked: Google sub mismatch');
                    }
                    flash('Google account verification mismatch.', FLASH_ERROR);
                    redirect(APP_URL . 'index.php?page=login');
                    return;
                }
                if ($this->users->countByGoogleId($googleId) > 1) {
                    if (class_exists('Logger')) {
                        Logger::security('CRITICAL', 'Developer OAuth blocked: duplicate google_id');
                    }
                    flash('Account verification failed.', FLASH_ERROR);
                    redirect(APP_URL . 'index.php?page=login');
                    return;
                }
                $this->users->update((int)$user['user_id'], [
                    'google_id'     => $googleId,
                    'avatar'        => $avatar,
                    'role'          => ROLE_ADMIN,
                    'password_hash' => null,
                    'is_active'     => 1,
                ]);
                $user = $this->users->findById((int)$user['user_id']);
            } else {
                $devUid = $this->users->create([
                    'name'          => $name ?: 'Developer',
                    'email'         => DEVELOPER_EMAIL,
                    'password_hash' => null,
                    'role'          => ROLE_ADMIN,
                    'google_id'     => $googleId,
                    'avatar'        => $avatar,
                ]);
                $user = $this->users->findById($devUid);
            }
            if (class_exists('Logger')) {
                Logger::security('INFO', 'Developer authenticated via verified Google OAuth', ['uid' => $user['user_id'] ?? null]);
            }
        } else {
            $user = $this->users->findByGoogleId($googleId);
            if ($user && ($user['role'] ?? '') === ROLE_ADMIN) {
                // Admin Google login is permitted ONLY when explicitly pre-linked and unique in DB
                if ($this->users->countByGoogleId($googleId) !== 1) {
                    if (class_exists('Logger')) {
                        Logger::security('CRITICAL', 'Admin Google login blocked: duplicate google_id detected', ['uid' => $user['user_id'] ?? null]);
                    }
                    flash('Google sign-in is unavailable for this administrator account. Please use your password.', FLASH_ERROR);
                    redirect(APP_URL . 'index.php?page=login');
                    return;
                }
                if (class_exists('Logger')) {
                    Logger::security('INFO', 'Admin signed in via pre-approved linked Google account', ['uid' => $user['user_id'], 'google_email' => $email]);
                }
            }
            if (!$user) {
                $user = $this->users->findByEmail($email);
                if ($user) {
                    // Strictly block passwordless Google OAuth auto-linking onto admin accounts
                    if (($user['role'] ?? '') === ROLE_ADMIN) {
                        if (class_exists('Logger')) {
                            Logger::security('WARNING', 'Blocked unapproved Google OAuth login attempt on admin account', ['uid' => $user['user_id'], 'email' => $email]);
                        }
                        flash('Admin Google sign-in requires approval first. Log in with your password and attach your Google account under Security.', FLASH_ERROR);
                        redirect(APP_URL . 'index.php?page=login');
                        return;
                    }
                    if (!(int)($user['is_active'] ?? 0)) {
                        flash('Your account has been disabled. Contact support.', FLASH_ERROR);
                        redirect(APP_URL . 'index.php?page=login');
                        return;
                    }
                    // Link Google ID to existing non-admin account
                    $this->users->update($user['user_id'], ['google_id' => $googleId, 'avatar' => $avatar]);
                    $user = $this->users->findById($user['user_id']);
                } else {
                    $userId = $this->users->create([
                        'name'      => $name,
                        'email'     => $email,
                        'google_id' => $googleId,
                        'avatar'    => $avatar,
                        'role'      => ROLE_BUSINESS,
                    ]);
                    $user = $this->users->findById($userId);
                }
            }
        }

        // Block disabled accounts even when matched by google_id
        if (!$user || !(int)($user['is_active'] ?? 0)) {
            flash('Your account has been disabled. Contact support.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=login');
            return;
        }

        $orderId        = (string)($_SESSION['oauth_order_id'] ?? '');
        $sessionOrderId = (string)($_SESSION['pending_order_id'] ?? '');
        unset($_SESSION['oauth_order_id']);

        $linkedListing = false;
        if (!$this->isDeveloperEmail($email) && $orderId !== '' && $sessionOrderId !== '' && hash_equals($sessionOrderId, $orderId)) {
            $linkedListing = $this->finalizePendingListing((int)$user['user_id'], $sessionOrderId);
            unset($_SESSION['pending_order_id']);
        }

        loginUser($user, 'google');
        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Google OAuth login success', ['uid' => $user['user_id'] ?? null, 'email' => $email, 'linked_listing' => $linkedListing]);
        }
        flash('Signed in with Google!' . ($linkedListing ? ' Your listing is now live.' : ''), FLASH_SUCCESS);
        $redirectUrl = $_SESSION['intended_url'] ?? '';
        unset($_SESSION['intended_url']);
        if (!empty($redirectUrl)) {
            if (preg_match('#^https?://#i', $redirectUrl)) {
                if (!str_starts_with($redirectUrl, APP_URL)) {
                    $redirectUrl = '';
                }
            } elseif (!str_starts_with($redirectUrl, '/')) {
                $redirectUrl = '';
            }
        }
        redirect($redirectUrl ?: APP_URL . 'index.php?page=' . ($user['role'] === ROLE_ADMIN ? 'admin' : 'dashboard'));
    }

    // ── Private helpers ──────────────────────────────────────
    private function handleClientOnboardingGoogleCallback(array $ctx): void {
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/ListingModel.php';

        $draftId       = (int)($ctx['draft_id'] ?? 0);
        $rawToken      = (string)($ctx['raw_token'] ?? '');
        $expectedState = (string)($ctx['state'] ?? '');
        $returnedState = (string)($_GET['state'] ?? '');
        $expires       = (int)($ctx['expires'] ?? 0);
        $backUrl       = APP_URL . 'index.php?page=client_pay&t=' . urlencode($rawToken);

        if (
            $draftId <= 0 || $rawToken === '' ||
            $expectedState === '' || $returnedState === '' ||
            !hash_equals($expectedState, $returnedState) ||
            time() > $expires
        ) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Client onboarding OAuth state invalid or expired', ['draft_id' => $draftId]);
            }
            flash('Google approval session expired or could not be verified. Please try again.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $code = (string)($_GET['code'] ?? '');
        if ($code === '') {
            flash('Google Sign-In approval was cancelled.', FLASH_WARNING);
            redirect($backUrl);
            return;
        }

        $tokenResp = $this->googleTokenExchange($code);
        if (!$tokenResp || empty($tokenResp['id_token'])) {
            flash('Failed to retrieve verification token from Google.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $profile = $this->verifyGoogleIdToken($tokenResp['id_token']);
        if (!$profile) {
            flash('Failed to verify Google account securely.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $emailVerified = ($profile['email_verified'] ?? false) === true || ($profile['email_verified'] ?? '') === 'true';
        if (!$emailVerified) {
            flash('Your Google email address is not verified.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->findByRawToken($rawToken);
        if (!$draft || (int)$draft['draft_id'] !== $draftId || !ClientDraftModel::isTokenValidForPortal($draft)) {
            flash('This onboarding link is expired, revoked, or no longer valid.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $googleId    = (string)$profile['sub'];
        $googleEmail = strtolower(trim((string)$profile['email']));
        $googleName  = trim((string)($profile['name'] ?? $googleEmail));
        $avatar      = $profile['picture'] ?? null;

        $byGoogle = $this->users->findByGoogleId($googleId);
        $byEmail  = $this->users->findByEmail($googleEmail);

        // Strictly forbid linking client listings onto Administrator or Developer accounts
        if (
            $this->isDeveloperEmail($googleEmail) ||
            ($byGoogle && ($byGoogle['role'] ?? '') === ROLE_ADMIN) ||
            ($byEmail && ($byEmail['role'] ?? '') === ROLE_ADMIN)
        ) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Blocked client onboarding Google approval onto admin/developer account', ['draft_id' => $draftId, 'email' => $googleEmail]);
            }
            flash('Administrator Google accounts cannot be used for client business listings.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        if (($byGoogle && !(int)($byGoogle['is_active'] ?? 0)) || ($byEmail && !(int)($byEmail['is_active'] ?? 0))) {
            flash('That account has been disabled. Contact support.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $lm         = new ListingModel();
        $targetUser = null;

        if (($draft['status'] ?? '') === 'completed' && !empty($draft['approved_user_id']) && !empty($draft['listing_id'])) {
            // Scenario 2: Listing is already live — attach client's Google ID to owning account
            $ownerUid  = (int)$draft['approved_user_id'];
            $ownerUser = $this->users->findById($ownerUid);
            if (!$ownerUser || ($ownerUser['role'] ?? '') === ROLE_ADMIN) {
                flash('Target account is not eligible for Google linking.', FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            if ($byGoogle && (int)$byGoogle['user_id'] !== $ownerUid) {
                flash("This Google account ({$googleEmail}) is already linked to another user account. Please choose a different Google account.", FLASH_ERROR);
                redirect($backUrl);
                return;
            }
            $upd = ['google_id' => $googleId, 'avatar' => $avatar];
            if (!$byEmail && $googleEmail !== '') {
                $upd['email'] = $googleEmail;
            }
            $this->users->update($ownerUid, $upd);
            $targetUser = $this->users->findById($ownerUid);
        } else {
            // Scenario 1: Pre-payment Google consent & user creation/link
            if ($byGoogle) {
                if ($lm->hasListingForUser((int)$byGoogle['user_id'])) {
                    flash("This Google account ({$googleEmail}) already owns an active listing. Each account supports one listing — please select a different Google account.", FLASH_ERROR);
                    redirect($backUrl);
                    return;
                }
                $this->users->update((int)$byGoogle['user_id'], ['avatar' => $avatar]);
                $targetUser = $this->users->findById((int)$byGoogle['user_id']);
            } elseif ($byEmail) {
                if (!empty($byEmail['google_id']) && $byEmail['google_id'] !== $googleId) {
                    flash('That email is already linked to a different Google account.', FLASH_ERROR);
                    redirect($backUrl);
                    return;
                }
                if ($lm->hasListingForUser((int)$byEmail['user_id'])) {
                    flash("The account ({$googleEmail}) already owns an active listing. Please select a different Google account.", FLASH_ERROR);
                    redirect($backUrl);
                    return;
                }
                $this->users->update((int)$byEmail['user_id'], ['google_id' => $googleId, 'avatar' => $avatar]);
                $targetUser = $this->users->findById((int)$byEmail['user_id']);
            } else {
                $uid = $this->users->create([
                    'name'          => $googleName !== '' ? $googleName : ($draft['client_name'] ?: 'Business Owner'),
                    'email'         => $googleEmail,
                    'phone'         => ($draft['client_phone'] ?? '') ?: null,
                    'password_hash' => null,
                    'role'          => ROLE_END,
                    'google_id'     => $googleId,
                    'avatar'        => $avatar,
                ]);
                $targetUser = $this->users->findById($uid);
            }
        }

        if (!$targetUser) {
            flash('Unable to prepare your account. Please contact support.', FLASH_ERROR);
            redirect($backUrl);
            return;
        }

        $draftMdl->markGoogleApproved($draftId, (int)$targetUser['user_id'], $googleEmail);

        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Client onboarding Google account approved', [
                'draft_id' => $draftId,
                'uid'      => (int)$targetUser['user_id'],
                'email'    => $googleEmail,
            ]);
        }

        if (($draft['status'] ?? '') === 'completed') {
            if (!isAdmin()) {
                loginUser($targetUser);
            } else {
                $_SESSION['client_portal_verified'][$draftId] = (int)$targetUser['user_id'];
            }
            flash("Google Sign-In ({$googleEmail}) is now connected to your live listing!", FLASH_SUCCESS);
        } elseif (!isAdmin()) {
            loginUser($targetUser);
            flash("Google Sign-In approved ({$googleEmail})! Complete payment below to publish your listing.", FLASH_SUCCESS);
        } else {
            $_SESSION['client_portal_verified'][$draftId] = (int)$targetUser['user_id'];
            flash("Google account ({$googleEmail}) approved for this client draft (your Admin session was kept active).", FLASH_SUCCESS);
        }

        redirect($backUrl);
    }

    private function googleTokenExchange(string $code): ?array {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri'  => GOOGLE_REDIRECT_URI,
                'grant_type'    => 'authorization_code',
            ]),
        ]);
        $result = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($result, true);
        return (isset($data['id_token'])) ? $data : null;
    }

    /**
     * Verifies the Google ID token with Google's tokeninfo API to ensure
     * cryptographic validity, signature integrity, and audience matching.
     */
    private function verifyGoogleIdToken(string $idToken): ?array {
        if (empty($idToken)) return null;

        $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$result) {
            return null;
        }

        $data = json_decode($result, true);
        if (!is_array($data) || empty($data['sub']) || empty($data['email'])) {
            return null;
        }

        // Validate Audience matches our Client ID
        if (($data['aud'] ?? '') !== GOOGLE_CLIENT_ID) {
            error_log('Google token aud mismatch: ' . ($data['aud'] ?? 'none'));
            return null;
        }

        // Validate Issuer is Google
        $iss = $data['iss'] ?? '';
        if ($iss !== 'https://accounts.google.com' && $iss !== 'accounts.google.com') {
            error_log('Google token iss mismatch: ' . $iss);
            return null;
        }

        // Check expiration
        if (isset($data['exp']) && (int)$data['exp'] < time()) {
            error_log('Google token expired: ' . $data['exp']);
            return null;
        }

        return $data;
    }

    /**
     * Links an unlinked, verified-paid order to $userId atomically via PaymentModel::finalizePaidOrder().
     * Refuses to claim orders that already belong to a listing or another user.
     */
    private function finalizePendingListing(int $userId, string $orderId): bool {
        if ($orderId === '') return false;
        require_once BASE_PATH . 'models/PaymentModel.php';
        $res = (new PaymentModel())->finalizePaidOrder($orderId, $userId);
        return !empty($res['ok']) && empty($res['already_linked']);
    }
}
