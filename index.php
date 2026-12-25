<?php
// ============================================================
// index.php – Front Controller
// ============================================================

define('BASE_PATH', __DIR__ . '/');

require_once BASE_PATH . 'config/env_loader.php';

// ── Environment & Debug mode ──────────────────────────────────
$reqHost    = strtolower($_SERVER['HTTP_HOST'] ?? '');
$hostNoPort = preg_replace('/:\d+$/', '', $reqHost);
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$baseNorm   = str_replace('\\', '/', BASE_PATH);
$isProdHost = str_contains($baseNorm, '/home/u194459539')
           || str_contains($baseNorm, 'domains/beauticianindex.com')
           || str_contains($hostNoPort, 'beauticianindex.com');
$isLoopback = in_array($remoteAddr, ['127.0.0.1', '::1'], true)
           || (bool)preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $remoteAddr);

$isLocalDev = !$isProdHost
    && $isLoopback
    && (empty($hostNoPort)
        || in_array($hostNoPort, ['localhost', '127.0.0.1', '::1'], true)
        || (function_exists('str_ends_with') ? (str_ends_with($hostNoPort, '.local') || str_ends_with($hostNoPort, '.test') || str_ends_with($hostNoPort, '.localhost')) : false)
        || (bool)preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $hostNoPort));

$debugSecret  = getenv('BI_DEBUG_SECRET') ?: '';
$debugEnabled = filter_var(getenv('BI_DEBUG_ENABLED') ?: false, FILTER_VALIDATE_BOOLEAN)
    || ($isLocalDev && isset($_GET['debug']))
    || (!empty($debugSecret) && hash_equals($debugSecret, (string)($_GET['debug'] ?? '')));

if ($debugEnabled) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    // Keep reporting all errors internally so Logger captures them privately
    error_reporting(E_ALL);
}

// ── Private Developer-Only Logger & Global Handlers ───────────
require_once BASE_PATH . 'helpers/Logger.php';
Logger::registerHandlers($debugEnabled);

// ── Auto-detect APP_URL (with Host header allowlist) ─────────
// Prefers BI_APP_URL from .env when set; otherwise validates HTTP_HOST.
(function () use ($isLocalDev, $hostNoPort) {
    $envAppUrl = trim((string)(getenv('BI_APP_URL') ?: ''));
    if ($envAppUrl !== '' && filter_var($envAppUrl, FILTER_VALIDATE_URL)) {
        define('APP_URL', rtrim($envAppUrl, '/') . '/');
        return;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
              || (($_SERVER['SERVER_PORT'] ?? 80) == 443)
              || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        ? 'https' : 'http';

    $allowedRaw = (string)(getenv('BI_ALLOWED_HOSTS') ?: 'beauticianindex.com,www.beauticianindex.com');
    $allowedHosts = array_filter(array_map('strtolower', array_map('trim', explode(',', $allowedRaw))));

    $rawHost = trim((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $isValidHost = preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $rawHost)
        && ($isLocalDev || in_array($hostNoPort, $allowedHosts, true));

    if (!$isValidHost) {
        $rawHost = $allowedHosts[0] ?? 'beauticianindex.com';
        $scheme  = 'https';
    }

    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    $url = $scheme . '://' . $rawHost . ($dir !== '' ? $dir . '/' : '/');
    define('APP_URL', $url);
})();

require_once BASE_PATH . 'config/constants.php';
require_once BASE_PATH . 'config/security.php';
require_once BASE_PATH . 'config/session.php';
require_once BASE_PATH . 'config/db_config.php';
require_once BASE_PATH . 'config/object_cache.php';


// ── Clean RESTful & Query URL Router ──────────────────────────
$requestUri  = $_SERVER['REQUEST_URI'] ?? '/';
$scriptName  = $_SERVER['SCRIPT_NAME'] ?? '';
$scriptDir   = str_replace('\\', '/', dirname($scriptName));

// Extract path without query string
$requestPath = parse_url($requestUri, PHP_URL_PATH) ?? '/';

// Strip base directory prefix (supports both domain root and subfolders like /beauty/)
if ($scriptDir !== '/' && $scriptDir !== '.' && $scriptDir !== '') {
    if (str_starts_with($requestPath, $scriptDir)) {
        $requestPath = substr($requestPath, strlen($scriptDir));
    }
}
$requestPath = trim($requestPath, '/');
if ($requestPath === 'index.php') {
    $requestPath = '';
}

// 1. Explicit query parameter has highest priority for 100% backward compatibility
if (isset($_GET['page']) && trim($_GET['page']) !== '') {
    $page = trim($_GET['page']);
} elseif ($requestPath === '') {
    $page = 'home';
} else {
    // 2. Parse clean RESTful URL segments
    $segments = explode('/', $requestPath);
    $seg0 = strtolower($segments[0]);

    // Normalize kebab-case URL aliases
    $aliases = [
        'add-listing'           => 'add_listing',
        'create-account'        => 'create_account',
        'reset-listing'         => 'reset_listing_form',
        'privacy-policy'        => 'privacy',
        'terms-and-conditions'  => 'terms',
        'terms-conditions'      => 'terms',
        'refund-policy'         => 'refund',
        'advertising-policy'    => 'advertising_policy',
        'subscription-info'     => 'subscription_info',
        'google-auth'           => 'google_auth',
        'google-callback'       => 'google_callback',
        'my-dashboard'          => 'dashboard',
    ];
    if (isset($aliases[$seg0])) {
        $seg0 = $aliases[$seg0];
    }

    // Dynamic RESTful parameters
    if ($seg0 === 'listing') {
        $page = 'listing';
        if (!empty($segments[1])) {
            $_GET['slug'] = $segments[1];
        }
    } elseif ($seg0 === 'category') {
        $page = 'search';
        if (!empty($segments[1])) {
            $_GET['cat_slug'] = $segments[1];
        }
    } elseif ($seg0 === 'browse') {
        $page = 'search';
    } else {
        $page = $seg0;
    }
}

// Expose resolved route globally
$GLOBALS['currentPage'] = $page;
$method = $_SERVER['REQUEST_METHOD'];

// Detect oversized POST bodies wiped by PHP post_max_size before CSRF check runs
if ($method === 'POST' && empty($_POST) && empty($_FILES) && !empty($_SERVER['CONTENT_LENGTH'])) {
    $parseIniBytes = static function (string $val): int {
        $val = trim($val);
        if ($val === '') return 0;
        $unit = strtolower(substr($val, -1));
        $num  = (int)$val;
        return match ($unit) {
            'g'     => $num * 1024 * 1024 * 1024,
            'm'     => $num * 1024 * 1024,
            'k'     => $num * 1024,
            default => $num,
        };
    };
    $maxPostBytes = $parseIniBytes((string)ini_get('post_max_size'));
    if ($maxPostBytes > 0 && (int)$_SERVER['CONTENT_LENGTH'] > $maxPostBytes) {
        $limitMb = round($maxPostBytes / 1048576, 1);
        flash("Upload too large. Total request size must be under {$limitMb} MB.", FLASH_ERROR);
        $referer = $_SERVER['HTTP_REFERER'] ?? APP_URL;
        $refHost = parse_url($referer, PHP_URL_HOST);
        $appHost = parse_url(APP_URL, PHP_URL_HOST);
        redirect(($refHost && $appHost && strcasecmp($refHost, $appHost) === 0) ? $referer : APP_URL);
        exit;
    }
}

// ── Route table ──────────────────────────────────────────────
switch ($page) {

    // ── Home ─────────────────────────────────────────────────
    case 'home':
    case '':
        require_once BASE_PATH . 'controllers/HomeController.php';
        (new HomeController())->index();
        break;

    // ── Search ───────────────────────────────────────────────
    case 'search':
        $allowedParams = [
            'q'        => $_GET['q'] ?? '',
            'city'     => $_GET['city'] ?? '',
            'cat'      => $_GET['cat'] ?? '',
            'cat_slug' => $_GET['cat_slug'] ?? '',
            'featured' => $_GET['featured'] ?? '',
            'sort'     => $_GET['sort'] ?? '',
            'p'        => $_GET['p'] ?? 1
        ];
        
        // Save user's searched city context globally (clamped to 80 chars to avoid cookie bloat)
        if (isset($_GET['city'])) {
            $userCity = mb_substr(trim((string)$_GET['city']), 0, 80);
            $isCookieSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? 80) == 443)
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            setcookie('user_city', $userCity, [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'secure'   => $isCookieSecure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['user_city'] = $userCity; 
        }

        $qHash     = md5(json_encode($allowedParams));
        $cacheFile = BASE_PATH . 'cache/search_' . $qHash . '.html';
        $cacheTime = 300; // 5 mins
        // Only cache clean public browse pages (prevents flash leaks & unbounded random-query disk fill)
        $isCacheable = !isLoggedIn()
            && empty($_SESSION['flash'])
            && trim((string)$allowedParams['q']) === ''
            && trim((string)$allowedParams['city']) === '';

        if ($isCacheable && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
            readfile($cacheFile);
            break;
        }

        // Search rate limiting (Anti-scraping: 30 searches per minute)
        if (!RateLimiter::check('search', 30, 60)) {
            http_response_code(429);
            echo "Too Many Requests. Please slow down your searches.";
            break;
        }

        if ($isCacheable) {
            ob_start();
        }

        require_once BASE_PATH . 'controllers/ListingController.php';
        (new ListingController())->search();

        if ($isCacheable) {
            $html = ob_get_contents();
            ob_end_flush();
            if (http_response_code() === 200 && empty($_SESSION['flash'])) {
                @file_put_contents($cacheFile, $html, LOCK_EX);
            }
        }
        break;

    // ── Search Autocomplete (JSON) ───────────────────────────
    case 'autocomplete':
        require_once BASE_PATH . 'controllers/ListingController.php';
        (new ListingController())->autocomplete();
        break;

    // ── Listing Detail ────────────────────────────────────────
    case 'listing':
        require_once BASE_PATH . 'controllers/ListingController.php';
        $slug = $_GET['slug'] ?? '';
        (new ListingController())->show($slug);
        break;

    case 'submit_review':
        require_once BASE_PATH . 'controllers/ListingController.php';
        (new ListingController())->submitReview((int)($_POST['listing_id'] ?? 0));
        break;

    case 'reply_review':
        require_once BASE_PATH . 'controllers/ListingController.php';
        (new ListingController())->replyReview();
        break;

    case 'delete_review_reply':
        require_once BASE_PATH . 'controllers/ListingController.php';
        (new ListingController())->deleteReviewReply();
        break;

    case 'review_helpful':
        require_once BASE_PATH . 'controllers/ListingController.php';
        (new ListingController())->markReviewHelpful();
        break;

    // ── Anonymized Lead Click Beacon (POST, non-blocking) ────
    case 'track_lead':
        if ($method !== 'POST') {
            http_response_code(405);
            break;
        }
        // Reject obvious cross-site abuse when Origin/Referer is present
        $appHost = parse_url(APP_URL, PHP_URL_HOST) ?: '';
        $origin  = (string)($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
        if ($origin !== '' && $appHost !== '') {
            $origHost = parse_url($origin, PHP_URL_HOST) ?: '';
            if ($origHost !== '' && strcasecmp($origHost, $appHost) !== 0) {
                http_response_code(403);
                break;
            }
        }
        if (RateLimiter::check('track_lead', 60, 60)) {
            $lid     = (int)($_POST['listing_id'] ?? 0);
            $channel = strtolower(trim((string)($_POST['channel'] ?? '')));
            if ($lid > 0 && $channel !== '') {
                require_once BASE_PATH . 'models/LeadModel.php';
                (new LeadModel())->recordClick($lid, $channel);
            }
        }
        http_response_code(204);
        break;

    // ── Auth ─────────────────────────────────────────────────
    case 'login':
        require_once BASE_PATH . 'controllers/AuthController.php';
        $ctrl = new AuthController();
        ($method === 'POST') ? $ctrl->handleLogin() : $ctrl->showLogin();
        break;

    case 'forgot_password':
        require_once BASE_PATH . 'controllers/AuthController.php';
        $ctrl = new AuthController();
        ($method === 'POST') ? $ctrl->handleForgotPassword() : $ctrl->showForgotPassword();
        break;

    case 'reset_password':
        require_once BASE_PATH . 'controllers/AuthController.php';
        $ctrl = new AuthController();
        ($method === 'POST') ? $ctrl->handleResetPassword() : $ctrl->showResetPassword();
        break;

    // ── Dev Login (explicitly opted-in loopback localhost only) ──
    case 'dev_login':
        $devIp = $_SERVER['REMOTE_ADDR'] ?? '';
        $isDevIpLoopback = in_array($devIp, ['127.0.0.1', '::1'], true)
            || (bool)preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $devIp);
        if (!defined('LOCAL_DEV_LOGIN') || LOCAL_DEV_LOGIN !== true || !$isDevIpLoopback || $isProdHost) {
            Logger::security('WARNING', 'Blocked dev_login probe', ['ip' => $devIp]);
            http_response_code(403);
            flash('Dev login is not available in this environment.', FLASH_ERROR);
            redirect(APP_URL);
            break;
        }

        $devRole = ($_GET['role'] ?? 'admin') === 'business' ? ROLE_BUSINESS : ROLE_ADMIN;
        $devEmail = $devRole === ROLE_ADMIN ? 'dev-admin@localhost.test' : 'dev-business@localhost.test';
        $devName  = $devRole === ROLE_ADMIN ? 'Dev Admin' : 'Dev Business';

        require_once BASE_PATH . 'models/UserModel.php';
        $userModel = new UserModel();
        $devUser = $userModel->findByEmail($devEmail);

        if (!$devUser) {
            // Auto-create the dev user in the database
            $userId = $userModel->create([
                'name'          => $devName,
                'email'         => $devEmail,
                'phone'         => '0000000000',
                'password_hash' => password_hash('dev_password_localhost', PASSWORD_BCRYPT, ['cost' => 10]),
                'role'          => $devRole,
            ]);
            $devUser = $userModel->findById($userId);
        }

        loginUser($devUser);
        flash('🛠️ Dev login active as ' . h($devName) . ' (' . $devRole . ')', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=' . ($devRole === ROLE_ADMIN ? 'admin' : 'dashboard'));
        break;

    case 'logout':
        if ($method !== 'POST') {
            http_response_code(405);
            redirect(APP_URL);
            break;
        }
        verifyCsrf();
        require_once BASE_PATH . 'controllers/AuthController.php';
        (new AuthController())->handleLogout();
        break;

    case 'register':
        require_once BASE_PATH . 'controllers/AuthController.php';
        $ctrl = new AuthController();
        ($method === 'POST') ? $ctrl->handleRegister() : $ctrl->showRegister();
        break;

    // ── Account creation page (post-payment) ──────────────────
    case 'create_account':
        require_once BASE_PATH . 'controllers/AuthController.php';
        $ctrl    = new AuthController();
        $orderId = $_GET['order_id'] ?? ($_SESSION['pending_order_id'] ?? '');
        if ($method === 'POST') {
            $ctrl->handleSignup();
        } else {
            $errors = $_SESSION['signup_errors'] ?? [];
            unset($_SESSION['signup_errors']);
            include BASE_PATH . 'views/auth/create_account.php';
        }
        break;

    // ── Google OAuth ──────────────────────────────────────────
    case 'google_auth':
        require_once BASE_PATH . 'controllers/AuthController.php';
        (new AuthController())->googleRedirect();
        break;

    case 'google_callback':
        require_once BASE_PATH . 'controllers/AuthController.php';
        (new AuthController())->googleCallback();
        break;

    // ── Add Listing (multi-step wizard) ───────────────────────
    case 'add_listing':
        require_once BASE_PATH . 'controllers/AddListingController.php';
        $ctrl = new AddListingController();
        $step = (int)($_GET['step'] ?? 1);
        ($method === 'POST') ? $ctrl->process($step) : $ctrl->show($step);
        break;

    case 'reset_listing_form':
        if ($method !== 'POST') {
            redirect(APP_URL . 'index.php?page=add_listing&step=1');
            break;
        }
        verifyCsrf();
        requireLogin();
        require_once BASE_PATH . 'controllers/AddListingController.php';
        (new AddListingController())->reset();
        break;

    // ── Payment ───────────────────────────────────────────────
    case 'payment_verify':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->verifyPayment();
        break;

    case 'payment_failed':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->paymentFailed();
        break;

    // ── Business Dashboard ────────────────────────────────────
    case 'dashboard':
        require_once BASE_PATH . 'controllers/DashboardController.php';
        (new DashboardController())->index();
        break;

    case 'edit_listing':
        require_once BASE_PATH . 'controllers/DashboardController.php';
        $ctrl = new DashboardController();
        $id   = (int)($_GET['id'] ?? 0);
        ($method === 'POST') ? $ctrl->update($id) : $ctrl->showEdit($id);
        break;

    case 'delete_listing':
        require_once BASE_PATH . 'controllers/DashboardController.php';
        (new DashboardController())->delete((int)($_POST['listing_id'] ?? 0));
        break;

    case 'renew_listing':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->showRenewal((int)($_GET['id'] ?? 0));
        break;

    case 'renew_checkout':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->createRenewalOrder((int)($_POST['listing_id'] ?? 0));
        break;

    // ── Admin ─────────────────────────────────────────────────
    case 'admin':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->index();
        break;

    case 'admin_users':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->users();
        break;

    case 'dev_switch_user':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->devSwitchUser();
        break;

    case 'admin_listings':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->listings();
        break;

    case 'admin_toggle_featured':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleFeatured((int)($_POST['id'] ?? 0));
        break;

    case 'admin_toggle_status':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleStatus((int)($_POST['id'] ?? 0));
        break;

    case 'admin_delete_listing':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteListing((int)($_POST['id'] ?? 0));
        break;

    case 'admin_add_listing':
        require_once BASE_PATH . 'controllers/AdminController.php';
        $ctrl = new AdminController();
        ($method === 'POST') ? $ctrl->addListing() : $ctrl->showAddListing();
        break;

    case 'admin_edit_listing':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->showEditListing((int)($_GET['id'] ?? 0));
        break;

    case 'admin_update_listing':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->updateListing((int)($_GET['id'] ?? 0));
        break;

    case 'admin_categories':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->categories();
        break;

    case 'admin_add_category':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->addCategory();
        break;

    case 'admin_delete_category':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteCategory((int)($_POST['id'] ?? 0));
        break;

    case 'admin_reviews':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->reviews();
        break;

    case 'admin_delete_review':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteReview((int)($_POST['id'] ?? 0));
        break;

    case 'admin_purge_spam_reviews':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->purgeSpamReviews();
        break;

    case 'admin_approve_review':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->approveReview((int)($_POST['id'] ?? 0));
        break;

    case 'admin_ads':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->ads();
        break;

    // ── Admin: Products / Shop ─────────────────────────────────
    case 'admin_products':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->products();
        break;

    case 'admin_add_product':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->showAddProduct();
        break;

    case 'admin_store_product':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->storeProduct();
        break;

    case 'admin_edit_product':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->showEditProduct((int)($_GET['id'] ?? 0));
        break;

    case 'admin_update_product':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->updateProduct((int)($_GET['id'] ?? 0));
        break;

    case 'admin_toggle_product':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleProduct((int)($_POST['id'] ?? 0));
        break;

    case 'admin_delete_product':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteProduct((int)($_POST['id'] ?? 0));
        break;

    case 'admin_add_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->addAd();
        break;

    case 'admin_delete_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteAd((int)($_POST['id'] ?? 0));
        break;

    case 'admin_toggle_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleAd((int)($_POST['id'] ?? 0));
        break;

    case 'admin_toggle_carousel':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleCarousel();
        break;

    case 'admin_edit_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->editAd((int)($_GET['id'] ?? 0));
        break;

    case 'admin_save_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->saveAd((int)($_POST['id'] ?? 0));
        break;

    case 'admin_update_ad_order':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->updateAdOrder();
        break;

    // ── Admin: Advanced Ads (Ad Carousel) ─────────────────────────
    case 'admin_advanced_ads':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->advancedAds();
        break;

    case 'admin_add_advanced_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->addAdvancedAd();
        break;

    case 'admin_delete_advanced_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteAdvancedAd((int)($_POST['id'] ?? 0));
        break;

    case 'admin_toggle_advanced_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleAdvancedAd((int)($_POST['id'] ?? 0));
        break;

    case 'admin_edit_advanced_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->editAdvancedAd((int)($_GET['id'] ?? 0));
        break;

    case 'admin_save_advanced_ad':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->saveAdvancedAd((int)($_POST['id'] ?? 0));
        break;

    // ── Pricing & Offers ──────────────────────────────────────
    case 'admin_pricing':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->pricing();
        break;

    case 'admin_save_pricing':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->savePricing();
        break;

    case 'admin_promotions':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->promotions();
        break;

    case 'admin_save_promotion':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->savePromotion();
        break;

    case 'admin_delete_promotion':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deletePromotion((int)($_POST['id'] ?? 0));
        break;

    case 'admin_coupons':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->coupons();
        break;

    case 'admin_save_coupon':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->saveCoupon();
        break;

    case 'admin_delete_coupon':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteCoupon((int)($_POST['id'] ?? 0));
        break;

    // ── Pop Ups ──────────────────────────────────────────────
    case 'admin_popups':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->popups();
        break;

    case 'admin_popups_action':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->handlePopupAction();
        break;

    // ── Admin Events ─────────────────────────────────────────
    case 'admin_events':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->events();
        break;

    case 'admin_add_event':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->addEvent();
        break;

    case 'admin_edit_event':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->showEditEvent((int)($_GET['id'] ?? 0));
        break;

    case 'admin_update_event':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->updateEvent((int)($_GET['id'] ?? 0));
        break;

    case 'admin_toggle_event':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleEvent((int)($_POST['id'] ?? 0));
        break;

    case 'admin_toggle_home_events':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->toggleHomeEvents();
        break;

    case 'admin_delete_event':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteEvent((int)($_POST['id'] ?? 0));
        break;

    case 'admin_payment_report':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->paymentReport();
        break;

    // ── Coupon Sales Tracker ─────────────────────────────────
    case 'admin_coupon_sales':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->couponSales();
        break;

    case 'admin_save_coupon_sale':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->saveCouponSale();
        break;



    case 'admin_export_coupon_sales':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->exportCouponSalesCsv();
        break;

    case 'admin_add_coupon_field':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->addCouponField();
        break;

    case 'admin_delete_coupon_field':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->deleteCouponField();
        break;

    case 'admin_change_password':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->showChangePassword();
        break;

    case 'admin_update_password':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->updatePassword();
        break;

    case 'admin_link_google':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->linkGoogle();
        break;

    case 'admin_unlink_google':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->unlinkGoogle();
        break;

    // ── Admin: Client Onboarding & Payment Links ──────────────
    case 'admin_client_listings':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboarding();
        break;

    case 'admin_client_step':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboardingStep();
        break;

    case 'admin_client_finalize':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboardingFinalize();
        break;

    case 'admin_client_regen':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboardingRegenerate();
        break;

    case 'admin_client_email':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboardingEmail();
        break;

    case 'admin_client_revoke':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboardingRevoke();
        break;

    case 'admin_client_sync_payment':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboardingSyncPayment();
        break;

    case 'admin_client_delete':
        require_once BASE_PATH . 'controllers/AdminController.php';
        (new AdminController())->clientOnboardingDelete();
        break;

    // ── Client Onboarding Private Portal ──────────────────────
    case 'client_pay':
        require_once BASE_PATH . 'controllers/ClientOnboardingController.php';
        (new ClientOnboardingController())->showPortal();
        break;

    case 'client_pay_google':
        require_once BASE_PATH . 'controllers/ClientOnboardingController.php';
        (new ClientOnboardingController())->initiateGoogleApproval();
        break;

    case 'client_pay_password':
        require_once BASE_PATH . 'controllers/ClientOnboardingController.php';
        (new ClientOnboardingController())->handlePasswordSetup();
        break;

    case 'client_pay_checkout':
        require_once BASE_PATH . 'controllers/ClientOnboardingController.php';
        (new ClientOnboardingController())->startCheckout();
        break;

    // ── Public Events page ────────────────────────────────────
    case 'events':
        require_once BASE_PATH . 'models/EventModel.php';
        $events = (new EventModel())->getActive();
        include BASE_PATH . 'views/events.php';
        break;

    // ── Public Shop page ──────────────────────────────────────
    case 'shop':
        $_GET['cat'] = 4;
        require_once BASE_PATH . 'controllers/ListingController.php';
        (new ListingController())->search();
        break;

    // ── Apply Coupon (AJAX) ───────────────────────────────────
    case 'apply_coupon':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->applyCoupon();
        break;

    // ── Payment (clean URLs – bypasses Cloudflare WAF on add_listing/payment_verify)
    case 'checkout':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->createOrder();
        break;

    case 'pay_done':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->verifyPayment();
        break;

    case 'pay_fail':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->paymentFailed();
        break;

    case 'razorpay_webhook':
        require_once BASE_PATH . 'controllers/PaymentController.php';
        (new PaymentController())->handleWebhook();
        break;

    // ── Geocode proxy (server-side Nominatim call) ────────────
    case 'geocode':
        include BASE_PATH . 'geocode.php';
        break;

    // ── Dynamic XML Sitemap (SEO) ─────────────────────────────
    case 'sitemap':
        header('Content-Type: application/xml; charset=utf-8');
        $sitemapCache = BASE_PATH . 'cache/sitemap.xml';
        if (file_exists($sitemapCache) && (time() - filemtime($sitemapCache)) < 3600) {
            readfile($sitemapCache);
            break;
        }
        require_once BASE_PATH . 'models/CategoryModel.php';
        require_once BASE_PATH . 'models/ListingModel.php';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $addUrl = static function (string $loc, string $freq = 'weekly', string $prio = '0.7', string $lastmod = '') use (&$xml): void {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
            if ($lastmod !== '') {
                $xml .= '    <lastmod>' . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
            }
            $xml .= "    <changefreq>{$freq}</changefreq>\n";
            $xml .= "    <priority>{$prio}</priority>\n";
            $xml .= "  </url>\n";
        };
        $addUrl(APP_URL, 'daily', '1.0');
        $addUrl(APP_URL . 'index.php?page=search', 'daily', '0.9');
        $addUrl(APP_URL . 'index.php?page=events', 'weekly', '0.8');
        $addUrl(APP_URL . 'index.php?page=shop', 'weekly', '0.8');
        foreach (['privacy', 'terms', 'refund', 'advertising_policy', 'subscription_info'] as $lp) {
            $addUrl(APP_URL . 'index.php?page=' . $lp, 'monthly', '0.3');
        }
        try {
            foreach ((new CategoryModel())->getAll() as $cat) {
                if (!empty($cat['slug'])) {
                    $addUrl(APP_URL . 'index.php?page=search&cat_slug=' . urlencode($cat['slug']), 'daily', '0.8');
                }
            }
            $stmt = getDB()->query("SELECT slug, updated_at FROM listings_tbl WHERE status = 'active' AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY updated_at DESC LIMIT 2000");
            foreach ($stmt->fetchAll() as $row) {
                if (!empty($row['slug'])) {
                    $mod = !empty($row['updated_at']) ? date('Y-m-d', strtotime((string)$row['updated_at'])) : '';
                    $addUrl(APP_URL . 'index.php?page=listing&slug=' . urlencode($row['slug']), 'weekly', '0.8', $mod);
                }
            }
        } catch (\Throwable $e) {
            if (class_exists('Logger')) {
                Logger::logThrowable($e, 'WARNING', ['route' => 'sitemap']);
            }
        }
        $xml .= "</urlset>\n";
        @file_put_contents($sitemapCache, $xml, LOCK_EX);
        echo $xml;
        break;

    // ── Legal pages ───────────────────────────────────────────
    case 'privacy':
        include BASE_PATH . 'views/legal/privacy.php';
        break;

    case 'terms':
        include BASE_PATH . 'views/legal/terms.php';
        break;

    case 'refund':
        include BASE_PATH . 'views/legal/refund.php';
        break;

    case 'advertising_policy':
        include BASE_PATH . 'views/legal/advertising.php';
        break;

    case 'subscription_info':
        include BASE_PATH . 'views/legal/subscription.php';
        break;

    // ── 404 (or stealth developer-only log viewer) ────────────
    default:
        $devLogSlug = trim((string)(getenv('BI_DEV_LOG_SLUG') ?: 'dev_logs'));
        if ($devLogSlug !== '' && hash_equals($devLogSlug, $page)) {
            require_once BASE_PATH . 'controllers/DevLogController.php';
            (new DevLogController())->handle();
            break;
        }
        http_response_code(404);
        include BASE_PATH . 'views/404.php';
}
