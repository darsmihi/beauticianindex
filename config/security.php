<?php
// ============================================================
// config/security.php – Security & Traffic Handling
// ============================================================

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
}

/**
 * Accurately gets the client's real IP address.
 * Proxy headers (CF-Connecting-IP, X-Forwarded-For) are ONLY trusted when
 * BI_TRUST_PROXY_HEADERS=1 or REMOTE_ADDR is verified inside known Cloudflare IPv4 ranges.
 * This prevents clients from spoofing arbitrary IPs to bypass rate limiting.
 */
function getRealIpAddr(): string {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if (!filter_var($remote, FILTER_VALIDATE_IP)) {
        $remote = '127.0.0.1';
    }

    $trustProxy = filter_var(getenv('BI_TRUST_PROXY_HEADERS') ?: false, FILTER_VALIDATE_BOOLEAN);

    // Automatically trust Cloudflare connecting IP only if REMOTE_ADDR is a known Cloudflare CIDR
    if (!$trustProxy && filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $cfCidrs = [
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
            '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
            '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
            '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        ];
        $remoteLong = ip2long($remote);
        foreach ($cfCidrs as $cidr) {
            [$subnet, $bits] = explode('/', $cidr);
            $subnetLong = ip2long($subnet);
            $mask = -1 << (32 - (int)$bits);
            if (($remoteLong & $mask) === ($subnetLong & $mask)) {
                $trustProxy = true;
                break;
            }
        }
    }

    if ($trustProxy) {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $cfIp = trim($_SERVER['HTTP_CF_CONNECTING_IP']);
            if (filter_var($cfIp, FILTER_VALIDATE_IP)) {
                return $cfIp;
            }
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $firstIp = trim($ips[0]);
            if (filter_var($firstIp, FILTER_VALIDATE_IP)) {
                return $firstIp;
            }
        }
    }

    return $remote;
}

/**
 * Zero-configuration SQLite-based Rate Limiter.
 * Extremely fast, creates the DB file automatically if missing.
 */
class RateLimiter {
    private static ?PDO $sqlite = null;

    private static function init(): void {
        if (self::$sqlite === null) {
            $dbPath = BASE_PATH . 'database/rate_limits.sqlite';
            // Use sqlite to avoid connection overhead on the main MySQL DB.
            $dsn = 'sqlite:' . $dbPath;
            self::$sqlite = new PDO($dsn);
            self::$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Create table if it doesn't exist (Runs once seamlessly)
            self::$sqlite->exec("
                CREATE TABLE IF NOT EXISTS rate_limits (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    action TEXT NOT NULL,
                    ip TEXT NOT NULL,
                    created_at INTEGER NOT NULL
                );
                CREATE INDEX IF NOT EXISTS idx_action_ip ON rate_limits (action, ip);
                CREATE INDEX IF NOT EXISTS idx_created_at ON rate_limits (created_at);
            ");
        }
    }

    /**
     * Checks if the IP is currently blocked (has exceeded max attempts within the time window).
     * Does NOT increment the counter.
     */
    public static function isBlocked(string $action, int $maxLimit, int $seconds, ?string $ip = null): bool {
        self::init();
        $ip = $ip ?: getRealIpAddr();
        $cutoff = time() - $seconds;

        try {
            $stmt = self::$sqlite->prepare("SELECT COUNT(*) FROM rate_limits WHERE action = ? AND ip = ? AND created_at >= ?");
            $stmt->execute([$action, $ip, $cutoff]);
            $attempts = (int)$stmt->fetchColumn();
            return $attempts >= $maxLimit;
        } catch (Exception $e) {
            error_log("RateLimiter isBlocked Error: " . $e->getMessage());
            return false; // Fail open
        }
    }

    /**
     * Records a hit / attempt for the given action and IP.
     */
    public static function hit(string $action, ?string $ip = null): void {
        self::init();
        $ip = $ip ?: getRealIpAddr();
        $now = time();

        try {
            // Clean up old records periodically (~10% chance)
            if (random_int(1, 100) <= 10) {
                $cutoff = $now - 86400; // prune records older than 24h
                $stmt = self::$sqlite->prepare("DELETE FROM rate_limits WHERE created_at < ?");
                $stmt->execute([$cutoff]);
            }

            $stmt = self::$sqlite->prepare("INSERT INTO rate_limits (action, ip, created_at) VALUES (?, ?, ?)");
            $stmt->execute([$action, $ip, $now]);
        } catch (Exception $e) {
            error_log("RateLimiter hit Error: " . $e->getMessage());
        }
    }

    /**
     * Clears all recorded attempts for the given action and IP (e.g. after successful login).
     */
    public static function clear(string $action, ?string $ip = null): void {
        self::init();
        $ip = $ip ?: getRealIpAddr();

        try {
            $stmt = self::$sqlite->prepare("DELETE FROM rate_limits WHERE action = ? AND ip = ?");
            $stmt->execute([$action, $ip]);
        } catch (Exception $e) {
            error_log("RateLimiter clear Error: " . $e->getMessage());
        }
    }

    /**
     * Atomic check-and-increment. Returns true if allowed, false if blocked.
     * Useful for general endpoint throttling (coupons, search, signup).
     */
    public static function check(string $action, int $maxLimit, int $seconds, ?string $ip = null): bool {
        if (self::isBlocked($action, $maxLimit, $seconds, $ip)) {
            return false;
        }
        self::hit($action, $ip);
        return true;
    }
}

/**
 * Strict server-side verification for the local development payment bypass.
 * 
 * Fails closed (returns false) if:
 * 1. LOCAL_PAYMENT_BYPASS is not enabled or not defined.
 * 2. Host is a production domain (e.g. beauticianindex.com).
 * 3. Client IP (REMOTE_ADDR) is not loopback or private network.
 * 4. Filesystem path indicates live hosting environment (/home/u194459539/...).
 * 5. Any uncertainty occurs.
 */
function isEligibleForLocalPaymentBypass(): bool {
    try {
        // 1. Explicit configuration flag check
        if (!defined('LOCAL_PAYMENT_BYPASS') || LOCAL_PAYMENT_BYPASS !== true) {
            return false;
        }

        // 2. Reject CLI calls or missing HTTP environment
        if (php_sapi_name() === 'cli') {
            return false;
        }

        // 3. HTTP Host inspection
        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $hostWithoutPort = preg_replace('/:\d+$/', '', $host);

        // Strict rejection for production domains and subdomains
        if (empty($hostWithoutPort) || str_contains($hostWithoutPort, 'beauticianindex.com')) {
            return false;
        }

        $validLocalHosts = ['localhost', '127.0.0.1', '::1'];
        $isLocalHostName = in_array($hostWithoutPort, $validLocalHosts, true)
            || (function_exists('str_ends_with') && (
                str_ends_with($hostWithoutPort, '.local') ||
                str_ends_with($hostWithoutPort, '.test') ||
                str_ends_with($hostWithoutPort, '.localhost')
            ))
            || preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $hostWithoutPort);

        if (!$isLocalHostName) {
            return false;
        }

        // 4. Client IP (REMOTE_ADDR) check: must be strictly loopback or RFC1918 private network
        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
        if (empty($remoteIp)) {
            return false;
        }

        $isLoopback = in_array($remoteIp, ['127.0.0.1', '::1'], true);
        $isPrivateRange = preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $remoteIp);

        if (!$isLoopback && !$isPrivateRange) {
            return false;
        }

        // 5. Host server path verification (reject if running in production hosting directory)
        $base = defined('BASE_PATH') ? str_replace('\\', '/', BASE_PATH) : '';
        if (str_contains($base, '/home/u194459539') || str_contains($base, 'domains/beauticianindex.com')) {
            return false;
        }

        return true;
    } catch (\Throwable $e) {
        // Critical acceptance condition: Fail closed on any exception
        return false;
    }
}

/**
 * Safely deletes an uploaded file relative to UPLOAD_PATH.
 * Rejects directory traversal and ensures resolved path stays inside UPLOAD_PATH.
 */
function deleteUploadFile(?string $relativePath): bool {
    if ($relativePath === null) {
        return false;
    }
    $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
    if ($clean === '' || str_contains($clean, "\0") || str_contains($clean, '..')) {
        return false;
    }

    $uploadRoot = realpath(UPLOAD_PATH);
    if ($uploadRoot === false) {
        return false;
    }

    $target = realpath($uploadRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean));
    if ($target === false || !is_file($target)) {
        return false;
    }

    $rootPrefix = rtrim($uploadRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (!str_starts_with($target, $rootPrefix)) {
        return false;
    }

    return @unlink($target);
}

/**
 * Verifies a Google reCAPTCHA v3 token against Google's siteverify API.
 * Enforces action binding and score >= 0.5 when keys are configured.
 */
function verifyRecaptcha(string $token, string $action = ''): bool {
    $siteKey   = defined('RECAPTCHA_SITE_KEY') ? trim((string)RECAPTCHA_SITE_KEY) : '';
    $secretKey = defined('RECAPTCHA_SECRET_KEY') ? trim((string)RECAPTCHA_SECRET_KEY) : '';

    // Allow local dev environments when reCAPTCHA keys are intentionally unconfigured
    if ($siteKey === '' || $secretKey === '') {
        $base = defined('BASE_PATH') ? str_replace('\\', '/', BASE_PATH) : '';
        $isProd = str_contains($base, '/home/u194459539') || str_contains($base, 'domains/beauticianindex.com');
        return !$isProd;
    }

    $cleanTok = trim($token);
    if ($cleanTok === '' || in_array($cleanTok, ['error', 'unavailable', 'timeout'], true)) {
        return false;
    }

    $postData = http_build_query([
        'secret'   => $secretKey,
        'response' => $cleanTok,
        'remoteip' => getRealIpAddr(),
    ]);

    $result = false;
    if (function_exists('curl_init')) {
        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $result = curl_exec($ch);
        curl_close($ch);
    }

    if (!$result) {
        $result = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false,
            stream_context_create(['http' => [
                'method'  => 'POST',
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'content' => $postData,
                'timeout' => 5,
            ]])
        );
    }

    if (!$result) {
        error_log('reCAPTCHA: could not reach Google verification API');
        return false;
    }

    $json = json_decode($result, true);
    if (!is_array($json) || empty($json['success'])) {
        return false;
    }
    if ($action !== '' && !empty($json['action']) && $json['action'] !== $action) {
        return false;
    }
    if (isset($json['score']) && (float)$json['score'] < 0.5) {
        return false;
    }
    return true;
}

/**
 * Generates an HMAC-signed timestamp proving the visitor opened the review page.
 */
function reviewFormToken(int $listingId): array {
    $ts  = time();
    $key = (function_exists('csrfToken') ? csrfToken() : '') . '|' . (defined('DB_PASS') ? DB_PASS : 'bi_rev_salt');
    $sig = hash_hmac('sha256', 'review|' . $listingId . '|' . $ts, $key);
    return ['ts' => $ts, 'sig' => $sig];
}

/**
 * Verifies the review form timestamp signature and rejects instant bot submissions (< minSeconds).
 */
function verifyReviewFormTiming(int $listingId, int $ts, string $sig, int $minSeconds = 2, int $maxSeconds = 7200): bool {
    if ($listingId <= 0 || $ts <= 0 || $sig === '') {
        return false;
    }
    $key = (function_exists('csrfToken') ? csrfToken() : '') . '|' . (defined('DB_PASS') ? DB_PASS : 'bi_rev_salt');
    $expected = hash_hmac('sha256', 'review|' . $listingId . '|' . $ts, $key);
    if (!hash_equals($expected, $sig)) {
        return false;
    }
    $elapsed = time() - $ts;
    return $elapsed >= $minSeconds && $elapsed <= $maxSeconds;
}

