<?php
// ============================================================
// controllers/DevLogController.php
// Stealth Developer-Only Private Log Viewer
// ============================================================
// Security invariants:
// - Disabled completely (returns plain 404) if BI_DEV_LOG_KEY is empty.
// - Enforces optional BI_DEV_LOG_IPS allowlist (returns plain 404).
// - Uses its own $_SESSION['dev_log_auth'] flag (independent of ROLE_ADMIN).
// - Rate-limited passcode verification with hash_equals / password_verify.
// - Never linked from any public, business, or admin UI.
// ============================================================

require_once BASE_PATH . 'helpers/Logger.php';

class DevLogController {
    private const SESSION_AUTH = 'dev_log_auth';
    private const SESSION_LAST = 'dev_log_last';
    private const IDLE_TIMEOUT = 1800; // 30 minutes

    public function handle(): void {
        $configuredKey = trim((string)(getenv('BI_DEV_LOG_KEY') ?: ''));
        $ip = function_exists('getRealIpAddr') ? getRealIpAddr() : ($_SERVER['REMOTE_ADDR'] ?? '');

        // Gate 1: Viewer disabled unless BI_DEV_LOG_KEY is explicitly configured (min 16 chars; recommend 32+)
        if ($configuredKey === '' || strlen($configuredKey) < 16) {
            $this->stealthNotFound();
        }

        // Gate 2: Optional IP allowlist
        $allowRaw = trim((string)(getenv('BI_DEV_LOG_IPS') ?: ''));
        if ($allowRaw !== '') {
            $allowed = array_filter(array_map('trim', explode(',', $allowRaw)));
            if (!in_array($ip, $allowed, true)) {
                Logger::security('WARNING', 'Dev log access blocked by IP allowlist', ['ip' => $ip]);
                $this->stealthNotFound();
            }
        }

        // Strict no-cache & no-index headers for every viewer response
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            header('Pragma: no-cache');
            header('X-Robots-Tag: noindex, nofollow, noarchive');
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $action = (string)($_POST['action'] ?? $_GET['action'] ?? '');

        // Session idle timeout check
        if (!empty($_SESSION[self::SESSION_AUTH])) {
            $last = (int)($_SESSION[self::SESSION_LAST] ?? 0);
            if ($last > 0 && (time() - $last) > self::IDLE_TIMEOUT) {
                unset($_SESSION[self::SESSION_AUTH], $_SESSION[self::SESSION_LAST]);
                Logger::security('INFO', 'Dev log viewer session expired');
            } else {
                $_SESSION[self::SESSION_LAST] = time();
            }
        }

        // Handle POST login
        if ($method === 'POST' && $action === 'login') {
            verifyCsrf();
            if (RateLimiter::isBlocked('dev_log_login', 5, 900, $ip)) {
                Logger::security('WARNING', 'Dev log login rate-limited', ['ip' => $ip]);
                $loginError = 'Too many failed attempts. Please wait 15 minutes.';
                $this->renderLogin($loginError);
                return;
            }

            $submitted = (string)($_POST['dev_key'] ?? '');
            $ok = false;
            if (str_starts_with($configuredKey, '$2y$') || str_starts_with($configuredKey, '$argon2')) {
                $ok = password_verify($submitted, $configuredKey);
            } else {
                $ok = ($submitted !== '' && hash_equals($configuredKey, $submitted));
            }

            if (!$ok) {
                RateLimiter::hit('dev_log_login', $ip);
                Logger::security('WARNING', 'Dev log viewer invalid key attempt', ['ip' => $ip]);
                $loginError = 'Invalid access key.';
                $this->renderLogin($loginError);
                return;
            }

            RateLimiter::clear('dev_log_login', $ip);
            session_regenerate_id(true);
            rotateCsrfToken();
            $_SESSION[self::SESSION_AUTH] = true;
            $_SESSION[self::SESSION_LAST] = time();
            Logger::security('INFO', 'Dev log viewer authenticated', ['ip' => $ip]);
            redirect($this->viewerUrl());
        }

        // Not authenticated -> render minimal standalone passcode prompt
        if (empty($_SESSION[self::SESSION_AUTH])) {
            $this->renderLogin('');
            return;
        }

        // Authenticated POST actions
        if ($method === 'POST') {
            verifyCsrf();
            if ($action === 'logout') {
                unset($_SESSION[self::SESSION_AUTH], $_SESSION[self::SESSION_LAST]);
                Logger::security('INFO', 'Dev log viewer logged out');
                redirect(APP_URL);
            }

            if ($action === 'download') {
                $dlStream = (string)($_POST['stream'] ?? 'errors');
                $dlDate   = (string)($_POST['date'] ?? date('Y-m-d'));
                $file = Logger::streamFilePath($dlStream, $dlDate);
                if ($file === null) {
                    redirect($this->viewerUrl(['stream' => $dlStream, 'date' => $dlDate]));
                }
                Logger::security('INFO', 'Dev log file downloaded', ['stream' => $dlStream, 'date' => $dlDate]);
                header('Content-Type: application/x-ndjson; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . basename($file) . '"');
                header('Content-Length: ' . filesize($file));
                readfile($file);
                exit;
            }

            if ($action === 'prune') {
                $days = max(7, min(365, (int)($_POST['days'] ?? 30)));
                $deleted = Logger::pruneOldLogs($days);
                Logger::security('INFO', 'Dev log manual prune executed', ['days' => $days, 'deleted' => $deleted]);
                $_SESSION['dev_log_notice'] = "Pruned {$deleted} log file(s) older than {$days} days.";
                redirect($this->viewerUrl([
                    'stream' => (string)($_POST['stream'] ?? 'errors'),
                    'date'   => (string)($_POST['date'] ?? date('Y-m-d')),
                ]));
            }
        }

        // Authenticated GET view
        $stream = (string)($_GET['stream'] ?? 'errors');
        if (!in_array($stream, Logger::STREAMS, true)) {
            $stream = 'errors';
        }

        $dates = Logger::availableDates($stream);
        $date = (string)($_GET['date'] ?? ($dates[0] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = $dates[0] ?? date('Y-m-d');
        }
        $search = trim((string)($_GET['q'] ?? ''));
        $level  = strtoupper(trim((string)($_GET['level'] ?? '')));
        if ($level !== '' && !in_array($level, Logger::LEVELS, true)) {
            $level = '';
        }

        $entries = ($search !== '' && preg_match('/^REQ-[A-F0-9]{8}$/i', $search))
            ? Logger::searchReqId($search)
            : Logger::readStream($stream, $date, $search, $level, 300);

        $notice = $_SESSION['dev_log_notice'] ?? '';
        unset($_SESSION['dev_log_notice']);

        $logDir        = Logger::logDir();
        $retentionDays = Logger::retentionDays();
        $isOutsideRoot = !str_starts_with(
            str_replace('\\', '/', $logDir),
            str_replace('\\', '/', BASE_PATH)
        );
        $viewerBaseUrl = $this->viewerUrl();

        include BASE_PATH . 'views/dev/logs.php';
    }

    private function renderLogin(string $error): void {
        $viewerBaseUrl = $this->viewerUrl();
        $authMode = 'login';
        $loginError = $error;
        include BASE_PATH . 'views/dev/logs.php';
    }

    private function viewerUrl(array $params = []): string {
        $slug = trim((string)(getenv('BI_DEV_LOG_SLUG') ?: 'dev_logs'));
        $query = array_merge(['page' => $slug], $params);
        return APP_URL . 'index.php?' . http_build_query($query);
    }

    private function stealthNotFound(): never {
        http_response_code(404);
        include BASE_PATH . 'views/404.php';
        exit;
    }
}
