<?php
// ============================================================
// helpers/Logger.php – Private Developer-Only Rotating Logger
// ============================================================
// Writes structured daily JSONL streams isolated outside webroot
// (BI_LOG_DIR) or fallback storage/logs/ (blocked by .htaccess).
// Never throws and never exposes internal details to end users.
// ============================================================

class Logger {
    public const STREAMS = ['errors', 'auth', 'security', 'payments', 'admin'];
    public const LEVELS  = ['DEBUG', 'INFO', 'WARNING', 'ERROR', 'CRITICAL'];

    private static ?string $requestId = null;
    private static bool $handlersRegistered = false;
    private static bool $handlingFatal = false;
    private static ?string $resolvedDir = null;

    private const REDACT_KEY_REGEX = '/(password|pwd|pass|secret|token|csrf|signature|pmt_sig|authorization|cookie|api[_-]?key|key[_-]?secret|credit[_-]?card|card[_-]?number|cvv|otp)/i';
    private const SENSITIVE_QUERY_KEYS = ['token', 'reset_token', 'key', 'secret', 'debug', 'code', 'state', 'password', 'csrf_token', 'razorpay_signature'];

    /**
     * Returns the unique request correlation ID for the current request.
     */
    public static function reqId(): string {
        if (self::$requestId === null) {
            try {
                self::$requestId = 'REQ-' . strtoupper(bin2hex(random_bytes(4)));
            } catch (\Throwable $e) {
                self::$requestId = 'REQ-' . strtoupper(substr(md5(uniqid('', true)), 0, 8));
            }
        }
        return self::$requestId;
    }

    /**
     * Resolves and ensures the private log directory exists.
     */
    public static function logDir(): string {
        if (self::$resolvedDir !== null) {
            return self::$resolvedDir;
        }

        $base = defined('BASE_PATH')
            ? rtrim(BASE_PATH, '/\\') . DIRECTORY_SEPARATOR
            : dirname(__DIR__) . DIRECTORY_SEPARATOR;

        $candidates = [];
        $envDir = trim((string)(getenv('BI_LOG_DIR') ?: ''));
        if ($envDir !== '') {
            $candidates[] = rtrim($envDir, '/\\') . DIRECTORY_SEPARATOR;
        }
        $candidates[] = $base . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;

        foreach ($candidates as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0700, true);
            }
            if (is_dir($dir) && is_writable($dir)) {
                self::$resolvedDir = $dir;
                return $dir;
            }
        }

        // Last-resort fallback (write() will silently no-op if unwritable)
        self::$resolvedDir = $candidates[count($candidates) - 1];
        return self::$resolvedDir;
    }

    /**
     * Configured retention period in days (default: 60).
     */
    public static function retentionDays(): int {
        $raw = getenv('BI_LOG_RETENTION_DAYS');
        if ($raw === false || trim((string)$raw) === '') {
            return 60;
        }
        $days = (int)$raw;
        return max(7, min(365, $days));
    }

    /**
     * Core structured JSONL writer. Never throws.
     */
    public static function write(string $stream, string $level, string $message, array $context = []): void {
        try {
            $stream = in_array($stream, self::STREAMS, true) ? $stream : 'errors';
            $level  = strtoupper($level);
            if (!in_array($level, self::LEVELS, true)) {
                $level = 'INFO';
            }

            $dir = self::logDir();
            if (!is_dir($dir) || !is_writable($dir)) {
                return;
            }

            $date = date('Y-m-d');
            $file = $dir . $stream . '-' . $date . '.jsonl';
            $isNew = !file_exists($file);

            $userId   = null;
            $userRole = null;
            if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user'])) {
                $userId   = $_SESSION['user']['user_id'] ?? null;
                $userRole = $_SESSION['user']['role'] ?? null;
            }

            $ip = self::clientIp();
            $method = php_sapi_name() === 'cli' ? 'CLI' : (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
            $uri = self::sanitizedUri();
            $ua = php_sapi_name() === 'cli'
                ? 'cli'
                : self::truncate((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 240);

            $record = [
                'ts'     => date('Y-m-d\TH:i:sP'),
                'req_id' => self::reqId(),
                'level'  => $level,
                'stream' => $stream,
                'msg'    => self::truncate($message, 1500),
                'ip'     => $ip,
                'method' => $method,
                'uri'    => $uri,
                'uid'    => $userId,
                'role'   => $userRole,
                'ua'     => $ua,
            ];

            if (!empty($context)) {
                $record['ctx'] = self::sanitize($context);
            }

            $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            if ($json === false) {
                return;
            }

            @file_put_contents($file, $json . "\n", FILE_APPEND | LOCK_EX);
            if ($isNew && file_exists($file)) {
                @chmod($file, 0600);
            }

            // Probabilistic daily retention pruning (~0.5% of writes)
            if (random_int(1, 200) === 1) {
                self::pruneOldLogs(self::retentionDays());
            }
        } catch (\Throwable $e) {
            // Never let logging break application flow
        }
    }

    // ── Convenience Stream Methods ────────────────────────────
    public static function critical(string $message, array $context = []): void {
        self::write('errors', 'CRITICAL', $message, $context);
    }

    public static function error(string $message, array $context = []): void {
        self::write('errors', 'ERROR', $message, $context);
    }

    public static function warning(string $message, array $context = []): void {
        self::write('errors', 'WARNING', $message, $context);
    }

    public static function info(string $message, array $context = []): void {
        self::write('errors', 'INFO', $message, $context);
    }

    public static function auth(string $level, string $message, array $context = []): void {
        self::write('auth', $level, $message, $context);
    }

    public static function security(string $level, string $message, array $context = []): void {
        self::write('security', $level, $message, $context);
    }

    public static function payment(string $level, string $message, array $context = []): void {
        self::write('payments', $level, $message, $context);
    }

    public static function admin(string $level, string $message, array $context = []): void {
        self::write('admin', $level, $message, $context);
    }

    public static function logThrowable(\Throwable $e, string $level = 'ERROR', array $context = []): void {
        $ctx = array_merge([
            'exception' => get_class($e),
            'code'      => $e->getCode(),
            'file'      => self::relativePath($e->getFile()),
            'line'      => $e->getLine(),
            'trace'     => self::truncate($e->getTraceAsString(), 3500),
        ], $context);
        self::write('errors', $level, $e->getMessage(), $ctx);
    }

    /**
     * Registers PHP error, uncaught exception, and fatal shutdown handlers.
     */
    public static function registerHandlers(bool $debugEnabled = false): void {
        if (self::$handlersRegistered) {
            return;
        }
        self::$handlersRegistered = true;

        set_error_handler(static function (int $severity, string $message, string $file = '', int $line = 0): bool {
            // Respect @ error suppression
            if (!(error_reporting() & $severity) && $severity !== E_USER_ERROR) {
                return false;
            }
            $level = match ($severity) {
                E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR => 'ERROR',
                E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING => 'WARNING',
                default => 'INFO',
            };
            self::write('errors', $level, $message, [
                'php_errno' => $severity,
                'file'      => self::relativePath($file),
                'line'      => $line,
            ]);
            // Return false so PHP still handles display_errors when debug is enabled
            return false;
        });

        set_exception_handler(static function (\Throwable $e) use ($debugEnabled): void {
            self::$handlingFatal = true;
            self::logThrowable($e, 'CRITICAL');
            self::renderSafeError($e, $debugEnabled);
        });

        register_shutdown_function(static function () use ($debugEnabled): void {
            if (self::$handlingFatal) {
                return;
            }
            $err = error_get_last();
            if ($err === null) {
                return;
            }
            $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
            if (!in_array($err['type'], $fatalTypes, true)) {
                return;
            }
            self::$handlingFatal = true;
            self::write('errors', 'CRITICAL', $err['message'], [
                'fatal' => true,
                'errno' => $err['type'],
                'file'  => self::relativePath($err['file']),
                'line'  => $err['line'],
            ]);
            if (php_sapi_name() !== 'cli' && !headers_sent()) {
                self::renderSafeError(null, $debugEnabled);
            }
        });
    }

    /**
     * Renders either full trace (strictly local debug) or safe generic 500 with Reference ID.
     */
    private static function renderSafeError(?\Throwable $e, bool $debugEnabled): void {
        if (php_sapi_name() === 'cli') {
            fwrite(STDERR, '[' . self::reqId() . '] ' . ($e ? $e->getMessage() : 'Fatal error') . "\n");
            exit(1);
        }

        $ref = htmlspecialchars(self::reqId(), ENT_QUOTES, 'UTF-8');
        if ($debugEnabled && $e !== null) {
            if (!headers_sent()) {
                http_response_code(500);
            }
            echo '<pre style="padding:20px;background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;">';
            echo '<b>Fatal Error (' . $ref . '):</b> ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "\n\n";
            echo htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8');
            echo '</pre>';
            exit;
        }

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>500 Internal Error</title>';
        echo '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8f9fa;color:#212529;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px}'
           . '.box{background:#fff;padding:2rem 2.5rem;border-radius:14px;box-shadow:0 4px 20px rgba(0,0,0,0.08);text-align:center;max-width:440px}'
           . 'h1{color:#b91c1c;margin:0 0 .6rem;font-size:1.5rem}p{color:#4b5563;margin:.4rem 0;line-height:1.5}'
           . '.ref{display:inline-block;margin-top:.9rem;padding:.35rem .75rem;background:#f3f4f6;border:1px solid #e5e7eb;border-radius:6px;font-family:monospace;font-size:.85rem;color:#374151}'
           . 'a{display:inline-block;margin-top:1.1rem;color:#9d174d;text-decoration:none;font-weight:600}</style></head>';
        echo '<body><div class="box"><h1>Something went wrong</h1>'
           . '<p>We encountered an unexpected issue on our end. Our team has recorded the details automatically.</p>'
           . '<div class="ref">Reference: ' . $ref . '</div><br>'
           . '<a href="' . (defined('APP_URL') ? htmlspecialchars(APP_URL, ENT_QUOTES, 'UTF-8') : '/') . '">Return to Homepage</a>'
           . '</div></body></html>';
        exit;
    }

    /**
     * Recursively redacts sensitive keys and truncates oversized values.
     */
    public static function sanitize(mixed $data, int $depth = 0): mixed {
        if ($depth > 6) {
            return '[MAX_DEPTH]';
        }
        if (is_array($data)) {
            $out = [];
            $count = 0;
            foreach ($data as $k => $v) {
                if (++$count > 50) {
                    $out['__truncated__'] = 'array limit reached';
                    break;
                }
                if (is_string($k) && preg_match(self::REDACT_KEY_REGEX, $k)) {
                    $out[$k] = '[REDACTED]';
                } else {
                    $out[$k] = self::sanitize($v, $depth + 1);
                }
            }
            return $out;
        }
        if (is_string($data)) {
            return self::truncate($data, 2000);
        }
        if (is_scalar($data) || $data === null) {
            return $data;
        }
        if ($data instanceof \Throwable) {
            return [
                'exception' => get_class($data),
                'msg'       => self::truncate($data->getMessage(), 500),
                'file'      => self::relativePath($data->getFile()),
                'line'      => $data->getLine(),
            ];
        }
        return '[object:' . get_class($data) . ']';
    }

    /**
     * Deletes JSONL log files older than $days. Returns count of deleted files.
     */
    public static function pruneOldLogs(?int $days = null): int {
        $days = $days ?? self::retentionDays();
        $days = max(1, $days);
        $cutoff = time() - ($days * 86400);
        $dir = self::logDir();
        if (!is_dir($dir)) {
            return 0;
        }

        $deleted = 0;
        $files = @glob($dir . '*.jsonl') ?: [];
        foreach ($files as $file) {
            $base = basename($file);
            if (!preg_match('/^(errors|auth|security|payments|admin)-(\d{4}-\d{2}-\d{2})\.jsonl$/', $base, $m)) {
                continue;
            }
            $fileTs = strtotime($m[2] . ' 23:59:59');
            if ($fileTs !== false && $fileTs < $cutoff) {
                if (@unlink($file)) {
                    $deleted++;
                }
            }
        }
        return $deleted;
    }

    /**
     * Lists available YYYY-MM-DD dates for a stream (or across all streams), newest first.
     */
    public static function availableDates(string $stream = ''): array {
        $dir = self::logDir();
        if (!is_dir($dir)) {
            return [];
        }
        $pattern = ($stream !== '' && in_array($stream, self::STREAMS, true))
            ? $dir . $stream . '-*.jsonl'
            : $dir . '*.jsonl';
        $dates = [];
        foreach (@glob($pattern) ?: [] as $file) {
            if (preg_match('/^(errors|auth|security|payments|admin)-(\d{4}-\d{2}-\d{2})\.jsonl$/', basename($file), $m)) {
                $dates[$m[2]] = true;
            }
        }
        $list = array_keys($dates);
        rsort($list);
        return $list;
    }

    /**
     * Reads and filters entries from a daily JSONL stream (newest first).
     */
    public static function readStream(
        string $stream,
        string $date,
        string $search = '',
        string $level = '',
        int $limit = 300
    ): array {
        if (!in_array($stream, self::STREAMS, true) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }
        $file = self::logDir() . $stream . '-' . $date . '.jsonl';
        if (!is_file($file) || !is_readable($file)) {
            return [];
        }

        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) {
            return [];
        }

        $searchLower = mb_strtolower(trim($search));
        $levelUpper  = strtoupper(trim($level));
        $results = [];

        for ($i = count($lines) - 1; $i >= 0; $i--) {
            $raw = $lines[$i];
            if ($searchLower !== '' && mb_stripos($raw, $searchLower) === false) {
                continue;
            }
            $row = json_decode($raw, true);
            if (!is_array($row)) {
                continue;
            }
            if ($levelUpper !== '' && strtoupper((string)($row['level'] ?? '')) !== $levelUpper) {
                continue;
            }
            $results[] = $row;
            if (count($results) >= $limit) {
                break;
            }
        }
        return $results;
    }

    /**
     * Searches all streams/dates (up to 30 recent dates) for a given Request ID.
     */
    public static function searchReqId(string $reqId): array {
        $reqId = trim($reqId);
        if ($reqId === '') {
            return [];
        }
        $dates = array_slice(self::availableDates(), 0, 30);
        $hits = [];
        foreach ($dates as $date) {
            foreach (self::STREAMS as $stream) {
                $rows = self::readStream($stream, $date, $reqId, '', 200);
                foreach ($rows as $r) {
                    if (strcasecmp((string)($r['req_id'] ?? ''), $reqId) === 0) {
                        $hits[] = $r;
                    }
                }
            }
        }
        usort($hits, static fn($a, $b) => strcmp((string)($a['ts'] ?? ''), (string)($b['ts'] ?? '')));
        return $hits;
    }

    /**
     * Returns the full path to a validated stream/date log file if it exists.
     */
    public static function streamFilePath(string $stream, string $date): ?string {
        if (!in_array($stream, self::STREAMS, true) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        $file = self::logDir() . $stream . '-' . $date . '.jsonl';
        return is_file($file) ? $file : null;
    }

    private static function clientIp(): string {
        if (function_exists('getRealIpAddr')) {
            return getRealIpAddr();
        }
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        return $ip !== '' ? $ip : 'cli';
    }

    private static function sanitizedUri(): string {
        if (php_sapi_name() === 'cli') {
            global $argv;
            return isset($argv) ? self::truncate(implode(' ', $argv), 250) : 'cli';
        }
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $parts = parse_url($uri);
        if (!is_array($parts)) {
            return self::truncate($uri, 250);
        }
        $path = $parts['path'] ?? '/';
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $qs);
            foreach (self::SENSITIVE_QUERY_KEYS as $sk) {
                if (array_key_exists($sk, $qs)) {
                    $qs[$sk] = '[REDACTED]';
                }
            }
            $query = http_build_query($qs);
            return self::truncate($path . ($query !== '' ? '?' . $query : ''), 300);
        }
        return self::truncate($path, 300);
    }

    private static function relativePath(string $path): string {
        $norm = str_replace('\\', '/', $path);
        if (defined('BASE_PATH')) {
            $base = rtrim(str_replace('\\', '/', BASE_PATH), '/') . '/';
            if (str_starts_with($norm, $base)) {
                return substr($norm, strlen($base));
            }
        }
        return $norm;
    }

    private static function truncate(string $text, int $max): string {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return mb_substr($text, 0, $max) . '…[truncated]';
    }
}
