<?php
// ============================================================
// config/db_config.php – Database & API Configuration
// ============================================================
// On production (beauticianindex.com), set these as environment
// variables in your hosting control panel / .env or php.ini:
//
//   BI_DB_HOST   BI_DB_NAME   BI_DB_USER   BI_DB_PASS
//   BI_RZP_KEY   BI_RZP_SECRET
//   BI_GOOGLE_CLIENT_ID   BI_GOOGLE_CLIENT_SECRET
//
// On localhost WAMP the empty defaults below work as-is.
// ============================================================
date_default_timezone_set('Asia/Kolkata');

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
}
require_once BASE_PATH . 'config/env_loader.php';
if (!defined('APP_URL')) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('APP_URL', $host === 'localhost' ? 'http://localhost/beauty/' : $scheme . '://' . $host . '/');
}

// ── Database & Environment Detection ─────────────────────────
// Never rely solely on HTTP_HOST for sensitive dev bypasses.
$httpHost        = strtolower($_SERVER['HTTP_HOST'] ?? '');
$hostWithoutPort = preg_replace('/:\d+$/', '', $httpHost);
$remoteAddr      = $_SERVER['REMOTE_ADDR'] ?? '';
$baseNormalized  = str_replace('\\', '/', BASE_PATH);
$isProdHosting   = str_contains($baseNormalized, '/home/u194459539')
                || str_contains($baseNormalized, 'domains/beauticianindex.com')
                || str_contains($hostWithoutPort, 'beauticianindex.com');

$isLoopbackIp    = in_array($remoteAddr, ['127.0.0.1', '::1'], true)
                || (bool)preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $remoteAddr);

$isLocalhost = !$isProdHosting
    && ($remoteAddr === '' && php_sapi_name() === 'cli' || $isLoopbackIp)
    && (empty($hostWithoutPort)
        || in_array($hostWithoutPort, ['localhost', '127.0.0.1', '::1'], true)
        || (function_exists('str_ends_with') && (
            str_ends_with($hostWithoutPort, '.local') ||
            str_ends_with($hostWithoutPort, '.test') ||
            str_ends_with($hostWithoutPort, '.localhost')
        ))
        || (bool)preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $hostWithoutPort));

// Production credentials MUST come from .env / server environment variables (no hardcoded prod secrets).
define('DB_HOST',    getenv('BI_DB_HOST')    !== false ? getenv('BI_DB_HOST') : ($isLocalhost ? '127.0.0.1' : 'localhost'));
define('DB_PORT',    getenv('BI_DB_PORT')    !== false ? getenv('BI_DB_PORT') : 3306);
define('DB_NAME',    getenv('BI_DB_NAME')    !== false ? getenv('BI_DB_NAME') : ($isLocalhost ? 'beautician_index_db' : ''));
define('DB_USER',    getenv('BI_DB_USER')    !== false ? getenv('BI_DB_USER') : ($isLocalhost ? 'root' : ''));
define('DB_PASS',    getenv('BI_DB_PASS')    !== false ? getenv('BI_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// ── Razorpay (configured strictly via .env) ──────────────────
// Get your keys from dashboard.razorpay.com → Settings → API Keys
define('RAZORPAY_KEY_ID',         getenv('BI_RZP_KEY')            ?: '');
define('RAZORPAY_KEY_SECRET',     getenv('BI_RZP_SECRET')         ?: '');
define('RAZORPAY_WEBHOOK_SECRET', getenv('BI_RZP_WEBHOOK_SECRET') ?: '');
define('LISTING_FEE_PAISE',       299900);      // Fallback default in paise (₹2999)
define('LISTING_FEE_DISPLAY',     '₹2999');

// ── Local Development Payment Bypass Flag ───────────────────
// Explicit opt-in only. Defaults to false unless explicitly enabled via .env on verified local env.
$envBypass = getenv('BI_LOCAL_PAYMENT_BYPASS');
define('LOCAL_PAYMENT_BYPASS', $isLocalhost && $envBypass !== false && filter_var($envBypass, FILTER_VALIDATE_BOOLEAN));

// ── Local Development Auto-Login ────────────────────────────
// Explicit opt-in only. Defaults to false even on localhost unless BI_LOCAL_DEV_LOGIN=1.
// NEVER active on production.
$envDevLogin = getenv('BI_LOCAL_DEV_LOGIN');
define('LOCAL_DEV_LOGIN', $isLocalhost && $envDevLogin !== false && filter_var($envDevLogin, FILTER_VALIDATE_BOOLEAN));

// ── Google OAuth (configured strictly via .env) ──────────────
// Create at console.cloud.google.com → APIs & Services → Credentials
// Authorised redirect URI → https://beauticianindex.com/index.php?page=google_callback
define('GOOGLE_CLIENT_ID',     getenv('BI_GOOGLE_CLIENT_ID')     ?: '');
define('GOOGLE_CLIENT_SECRET', getenv('BI_GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI',  APP_URL . 'index.php?page=google_callback');

// ── File Uploads ─────────────────────────────────────────────
define('UPLOAD_PATH',     BASE_PATH . 'uploads/');
define('UPLOAD_URL',      APP_URL   . 'uploads/');
define('MAX_UPLOAD_SIZE', 20 * 1024 * 1024); // 20 MB (matches .htaccess)

/**
 * Returns a singleton PDO connection (new name).
 */
if (!function_exists('getDb')) {
    function getDb(): PDO {
        global $isLocalhost;
        static $pdo = null;
        if ($pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST
                 . ';port=' . DB_PORT
                 . ';dbname=' . DB_NAME
                 . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => (bool)(getenv('BI_DB_PERSISTENT') ?: false),
            ];
            try {
                try {
                    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                } catch (PDOException $connEx) {
                    // Only on verified local dev environment, try alternate local DB name if DB_NAME is missing
                    if ($isLocalhost && ($connEx->getCode() == 1049 || stripos($connEx->getMessage(), 'Unknown database') !== false)) {
                        $altDb = (DB_NAME === 'beautician_index_db') ? 'u194459539_beautician' : 'beautician_index_db';
                        $altDsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . $altDb . ';charset=' . DB_CHARSET;
                        $pdo = new PDO($altDsn, DB_USER, DB_PASS, $options);
                    } else {
                        throw $connEx;
                    }
                }

                // Schema migrations are now version-controlled under database/migrations/
                // Run via CLI: php database/migrate.php

            } catch (PDOException $e) {
                // Let the global exception handler in index.php catch this.
                // Re-throw it so it logs properly securely without exposing raw DB creds/errors explicitly on screen natively.
                throw $e;
            }
        }
        return $pdo;
    }
}

// Alias – old controllers call getDB() (capital B)
if (!function_exists('getDB')) {
    function getDB(): PDO { return getDb(); }
}
