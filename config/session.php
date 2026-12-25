<?php
// ============================================================
// config/session.php – Session management & auth helpers
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? 80) == 443)
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ── Session Timeout Enforcement (2h idle, 24h absolute) ──────
(function (): void {
    if (empty($_SESSION['user'])) {
        return;
    }
    $now = time();
    $idleLimit = 7200;     // 2 hours
    $maxLimit  = 86400;    // 24 hours

    $createdAt    = (int)($_SESSION['_session_created_at'] ?? $now);
    $lastActivity = (int)($_SESSION['_last_activity'] ?? $now);

    if (($now - $lastActivity) > $idleLimit || ($now - $createdAt) > $maxLimit) {
        if (class_exists('Logger')) {
            Logger::auth('INFO', 'Session expired', ['uid' => $_SESSION['user']['user_id'] ?? null, 'reason' => ($now - $lastActivity) > $idleLimit ? 'idle' : 'max_age']);
        }
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = ['message' => 'Your session has expired. Please log in again.', 'type' => 'warning'];
        return;
    }
    $_SESSION['_last_activity'] = $now;
    if (!isset($_SESSION['_session_created_at'])) {
        $_SESSION['_session_created_at'] = $createdAt;
    }
})();

// ── CSRF ─────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function rotateCsrfToken(): string {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function csrfInput(): string {
    return csrfField();
}

function verifyCsrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        flash('Invalid request method. Please try again.', FLASH_ERROR);
        redirect(APP_URL);
    }
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals(csrfToken(), $token)) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'CSRF verification failed', ['page' => $_GET['page'] ?? ($GLOBALS['currentPage'] ?? '')]);
        }
        http_response_code(403);
        flash('Invalid security token. Please try again.', FLASH_ERROR);
        redirect(APP_URL);
    }
}

/**
 * Verifies CSRF token for JSON/AJAX endpoints without redirecting.
 */
function verifyCsrfJson(string $providedToken = ''): bool {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        return false;
    }
    $token = $providedToken !== ''
        ? $providedToken
        : ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || $token === '' || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        return false;
    }
    return true;
}

// ── Flash Messages ───────────────────────────────────────────
function flash(string $message, string $type = FLASH_SUCCESS): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ── Auth Helpers ─────────────────────────────────────────────
function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return !empty($_SESSION['user']);
}

function isAdmin(): bool {
    return (currentUser()['role'] ?? '') === ROLE_ADMIN;
}

function isDeveloper(): bool {
    if (!isLoggedIn() || DEVELOPER_EMAIL === '') {
        return false;
    }
    $u = currentUser();
    $email = strtolower(trim((string)($u['email'] ?? '')));
    return hash_equals(DEVELOPER_EMAIL, $email)
        && ($u['auth_method'] ?? '') === 'google'
        && ($u['role'] ?? '') === ROLE_ADMIN;
}

function effectiveUserId(): int {
    if (isDeveloper() && !empty($_SESSION['dev_view_as_uid'])) {
        return (int)$_SESSION['dev_view_as_uid'];
    }
    return (int)(currentUser()['user_id'] ?? 0);
}

function isBusiness(): bool {
    return (currentUser()['role'] ?? '') === ROLE_BUSINESS;
}

function passwordFingerprint(?string $passwordHash): string {
    return substr(hash('sha256', (string)($passwordHash ?? '')), 0, 16);
}

function loginUser(array $user, string $authMethod = 'password'): void {
    session_regenerate_id(true);
    rotateCsrfToken();
    $now = time();
    $_SESSION['_session_created_at'] = $now;
    $_SESSION['_last_activity']      = $now;
    unset($_SESSION['dev_view_as_uid']);
    $_SESSION['user'] = [
        'user_id'     => $user['user_id'],
        'name'        => $user['name'],
        'email'       => $user['email'],
        'role'        => $user['role'],
        'avatar'      => $user['avatar'] ?? null,
        'auth_method' => $authMethod,
        'pw_fp'       => passwordFingerprint($user['password_hash'] ?? ''),
    ];
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?: '/',
            $params['domain'] ?: '',
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }
    session_regenerate_id(true);
    rotateCsrfToken();
}

function requireLogin(string $intendedUrl = ''): void {
    if (!isLoggedIn()) {
        if (!empty($intendedUrl)) {
            $_SESSION['intended_url'] = str_starts_with($intendedUrl, 'http') ? $intendedUrl : APP_URL . ltrim($intendedUrl, '/');
        } elseif (!empty($_SERVER['REQUEST_URI']) && empty($_SESSION['intended_url'])) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
            }
        }
        flash('Please log in to continue.', FLASH_WARNING);
        redirect(APP_URL . 'index.php?page=login');
    }

    // Re-validate account active status, role & password fingerprint once per request
    // (No DB schema change required — uses existing users_tbl columns.)
    static $revalidated = false;
    if (!$revalidated) {
        $revalidated = true;
        $sessionUser = $_SESSION['user'];
        $uid = (int)($sessionUser['user_id'] ?? 0);
        if ($uid > 0) {
            try {
                require_once BASE_PATH . 'models/UserModel.php';
                $fresh = (new UserModel())->findById($uid);
                $fpMismatch = isset($sessionUser['pw_fp'])
                    && !hash_equals((string)$sessionUser['pw_fp'], passwordFingerprint($fresh['password_hash'] ?? ''));

                if (!$fresh || !(int)($fresh['is_active'] ?? 0) || $fpMismatch) {
                    logoutUser();
                    flash('Your session is no longer valid. Please log in again.', FLASH_WARNING);
                    redirect(APP_URL . 'index.php?page=login');
                }
                // Developer account strict security invariant: verified Google-only session, passwordless, ROLE_ADMIN
                $freshEmail = strtolower(trim((string)($fresh['email'] ?? '')));
                if (DEVELOPER_EMAIL !== '' && hash_equals(DEVELOPER_EMAIL, $freshEmail)) {
                    $devInvalid = empty($fresh['google_id'])
                        || ($fresh['role'] ?? '') !== ROLE_ADMIN
                        || !empty($fresh['password_hash'])
                        || ($sessionUser['auth_method'] ?? '') !== 'google';
                    if ($devInvalid) {
                        if (class_exists('Logger')) {
                            Logger::security('CRITICAL', 'Developer session invalidated: Google-only invariant failed', ['uid' => $uid]);
                        }
                        logoutUser();
                        flash('Your session is no longer valid. Please sign in with Google.', FLASH_WARNING);
                        redirect(APP_URL . 'index.php?page=login');
                    }
                }

                // Sync latest role/name/avatar in session while preserving auth_method
                $_SESSION['user']['role']   = $fresh['role'];
                $_SESSION['user']['name']   = $fresh['name'];
                $_SESSION['user']['email']  = $fresh['email'];
                $_SESSION['user']['avatar'] = $fresh['avatar'] ?? null;
                $_SESSION['user']['pw_fp']  = passwordFingerprint($fresh['password_hash'] ?? '');
                if (!isDeveloper()) {
                    unset($_SESSION['dev_view_as_uid']);
                }
            } catch (\Throwable $e) {
                error_log('Session revalidation failed: ' . $e->getMessage());
            }
        }
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'Unauthorized admin access attempt', ['uid' => currentUser()['user_id'] ?? null, 'role' => currentUser()['role'] ?? null]);
        }
        flash('Access denied.', FLASH_ERROR);
        redirect(APP_URL);
    }
}

function requireDeveloper(): void {
    requireAdmin();
    if (!isDeveloper()) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'Non-developer admin blocked from developer route', ['uid' => currentUser()['user_id'] ?? null]);
        }
        flash('Access denied.', FLASH_ERROR);
        redirect(APP_URL . 'index.php?page=admin');
    }
}

function requireBusiness(): void {
    requireLogin();
    if (!isBusiness() && !isAdmin()) {
        flash('List your business to access the business dashboard.', FLASH_INFO);
        redirect(APP_URL . 'index.php?page=add_listing');
    }
}

// ── Redirect Helper ──────────────────────────────────────────
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// ── URL / String Helpers ─────────────────────────────────────
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function slugify(string $text): string {
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s\-]/', '', $text);
    $text = preg_replace('/[\s\-]+/', '-', $text);
    return trim($text, '-');
}

function activeTab(string $page): string {
    $current = $GLOBALS['currentPage'] ?? ($_GET['page'] ?? 'home');
    if ($current === '') $current = 'home';

    if ($page === 'shop') {
        if ($current === 'shop' || ($current === 'search' && (int)($_GET['cat'] ?? 0) === 4)) {
            return 'active';
        }
        return '';
    }
    if ($page === 'search' && (int)($_GET['cat'] ?? 0) === 4) {
        return '';
    }

    return ($current === $page) ? 'active' : '';
}

/**
 * Safely sanitizes external URLs to prevent XSS (javascript:, vbscript:, data: URIs).
 * Only http, https, tel, and mailto schemes are allowed.
 */
function safeUrl(?string $url): string {
    if ($url === null) return '';
    $url = trim($url);
    if ($url === '') return '';

    // Relative URLs (starting with / but not protocol-relative //)
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    }

    // Auto-prefix domains without protocol like "example.com"
    if (!preg_match('#^[a-zA-Z][a-zA-Z0-9+\-.]*://#', $url) && !str_starts_with($url, 'tel:') && !str_starts_with($url, 'mailto:')) {
        if (preg_match('/^[a-zA-Z0-9.\-_]+\.[a-zA-Z]{2,}/', $url)) {
            $url = 'https://' . $url;
        } else {
            return '#';
        }
    }

    $scheme = parse_url($url, PHP_URL_SCHEME);
    if (!$scheme) return '#';

    $allowedSchemes = ['http', 'https', 'tel', 'mailto'];
    if (!in_array(strtolower($scheme), $allowedSchemes, true)) {
        return '#';
    }

    return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
}

/**
 * Normalizes phone numbers to standard WhatsApp wa.me links.
 * Avoids duplicate country code (e.g. 9191...).
 */
function formatWhatsAppUrl(?string $phone): string {
    if (!$phone) return '';
    $digits = preg_replace('/[^0-9]/', '', $phone);
    if (empty($digits)) return '';

    // If 10-digit Indian mobile number, prefix with 91
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        // e.g. 09876543210 -> 919876543210
        $digits = '91' . substr($digits, 1);
    }
    return 'https://wa.me/' . $digits;
}

/**
 * Classifies a listing cover image for consistent cross-device 16:9 framing.
 * Square, portrait, 4:3, and ultra-wide images use "stage" mode (contain + ambient backdrop)
 * so logos, taglines, and faces never crop differently across mobile, tablet, and desktop.
 */
function biCoverFrameData(?string $relPath): array {
    static $cache = [];

    $raw = trim((string)($relPath ?? ''));
    if ($raw === '' || str_contains($raw, '..')) {
        $src = APP_URL . 'assets/images/placeholder.jpg';
        $fullPath = BASE_PATH . 'assets/images/placeholder.jpg';
    } elseif (preg_match('#^https?://#i', $raw)) {
        return [
            'src'    => $raw,
            'width'  => 0,
            'height' => 0,
            'ratio'  => 0.0,
            'mode'   => 'landscape',
        ];
    } else {
        $clean = ltrim(str_replace('\\', '/', $raw), '/');
        $src = UPLOAD_URL . $clean;
        $uploadRoot = defined('UPLOAD_PATH')
            ? rtrim(str_replace('\\', '/', UPLOAD_PATH), '/') . '/'
            : BASE_PATH . 'uploads/';
        $fullPath = $uploadRoot . $clean;
    }

    if (isset($cache[$src])) {
        return $cache[$src];
    }

    $w = 0;
    $h = 0;
    $ratio = 0.0;
    $mode = 'landscape';

    if ($fullPath !== '' && is_file($fullPath)) {
        $info = @getimagesize($fullPath);
        if (is_array($info) && !empty($info[0]) && !empty($info[1])) {
            $w = (int)$info[0];
            $h = (int)$info[1];
            if ($h > 0) {
                $ratio = $w / $h;
                if ($ratio < 1.42 || $ratio > 2.45) {
                    $mode = 'stage';
                }
            }
        }
    }

    return $cache[$src] = [
        'src'    => $src,
        'width'  => $w,
        'height' => $h,
        'ratio'  => round($ratio, 3),
        'mode'   => $mode,
    ];
}

