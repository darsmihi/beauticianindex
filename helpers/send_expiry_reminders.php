<?php
// ============================================================
// helpers/send_expiry_reminders.php
// Idempotent daily cron job sending 14-day, 3-day, and expired
// subscription reminder emails to listing owners.
//
// CLI usage:
//   php helpers/send_expiry_reminders.php --dry-run
//   php helpers/send_expiry_reminders.php
//
// HTTP usage (requires BI_CRON_KEY):
//   GET /helpers/send_expiry_reminders.php?key=<BI_CRON_KEY>[&dry_run=1]
// ============================================================

define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
require_once BASE_PATH . 'config/env_loader.php';

$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    require_once BASE_PATH . 'config/session.php';
    $cronKey = trim((string)(getenv('BI_CRON_KEY') ?: ''));
    $providedKey = (string)($_GET['key'] ?? '');
    $validCronKey = $cronKey !== '' && $providedKey !== '' && hash_equals($cronKey, $providedKey);
    if (!isAdmin() && !$validCronKey) {
        http_response_code(403);
        exit('Forbidden.');
    }
}

$dryRun = $isCli
    ? in_array('--dry-run', $argv ?? [], true)
    : !empty($_GET['dry_run']);

if (!defined('APP_URL')) {
    $envUrl = trim((string)(getenv('BI_APP_URL') ?: 'https://beauticianindex.com/'));
    define('APP_URL', rtrim($envUrl, '/') . '/');
}

require_once BASE_PATH . 'config/constants.php';
require_once BASE_PATH . 'config/db_config.php';
require_once BASE_PATH . 'helpers/Logger.php';
require_once BASE_PATH . 'helpers/MailHelper.php';

$pdo = getDB();
$summary = ['dry_run' => $dryRun, 'checked' => 0, 'sent' => 0, 'skipped' => 0, 'failed' => 0, 'details' => []];

try {
    // Check migration 0003 table exists
    $hasTable = (bool)$pdo->query("SHOW TABLES LIKE 'expiry_reminders_tbl'")->fetchColumn();
    if (!$hasTable) {
        $msg = 'expiry_reminders_tbl does not exist yet. Run: php database/migrate.php';
        if ($isCli) {
            fwrite(STDERR, $msg . "\n");
            exit(1);
        }
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => $msg]);
        exit;
    }

    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT l.listing_id, l.name, l.end_date, u.name AS owner_name, u.email AS owner_email,
               DATEDIFF(l.end_date, :today) AS days_left
        FROM listings_tbl l
        INNER JOIN users_tbl u ON l.user_id = u.user_id
        WHERE l.status = :status
          AND l.end_date IS NOT NULL
          AND u.is_active = 1
          AND u.email IS NOT NULL AND u.email != ''
          AND DATEDIFF(l.end_date, :today2) BETWEEN -2 AND 14
        ORDER BY l.end_date ASC
    ");
    $stmt->execute([':today' => $today, ':today2' => $today, ':status' => STATUS_ACTIVE]);
    $rows = $stmt->fetchAll();

    $checkStmt = $pdo->prepare(
        'SELECT 1 FROM expiry_reminders_tbl WHERE listing_id = ? AND end_date = ? AND reminder_type = ? LIMIT 1'
    );
    $insertStmt = $pdo->prepare(
        'INSERT IGNORE INTO expiry_reminders_tbl (listing_id, end_date, reminder_type) VALUES (?, ?, ?)'
    );

    foreach ($rows as $row) {
        $daysLeft = (int)$row['days_left'];
        $reminderType = null;
        if ($daysLeft <= 0 && $daysLeft >= -2) {
            $reminderType = 'expired';
        } elseif ($daysLeft <= 3) {
            $reminderType = '3d';
        } elseif ($daysLeft <= 14) {
            $reminderType = '14d';
        }
        if ($reminderType === null) {
            continue;
        }

        $summary['checked']++;
        $lid     = (int)$row['listing_id'];
        $endDate = (string)$row['end_date'];

        $checkStmt->execute([$lid, $endDate, $reminderType]);
        if ($checkStmt->fetchColumn()) {
            $summary['skipped']++;
            continue;
        }

        $renewUrl = APP_URL . 'index.php?page=renew_listing&id=' . $lid;
        if ($dryRun) {
            $summary['sent']++;
            $summary['details'][] = [
                'listing_id' => $lid,
                'name'       => $row['name'],
                'email'      => $row['owner_email'],
                'end_date'   => $endDate,
                'type'       => $reminderType,
                'action'     => 'would_send',
            ];
            continue;
        }

        $ok = MailHelper::sendExpiryReminder(
            (string)$row['owner_email'],
            (string)($row['owner_name'] ?: 'Business Owner'),
            (string)$row['name'],
            $endDate,
            $daysLeft,
            $renewUrl
        );

        if ($ok) {
            $insertStmt->execute([$lid, $endDate, $reminderType]);
            $summary['sent']++;
        } else {
            $summary['failed']++;
            Logger::error('Expiry reminder email failed', ['listing_id' => $lid, 'type' => $reminderType]);
        }
    }

    if (!$dryRun && ($summary['sent'] > 0 || $summary['failed'] > 0)) {
        Logger::info('Expiry reminders cron completed', [
            'checked' => $summary['checked'],
            'sent'    => $summary['sent'],
            'skipped' => $summary['skipped'],
            'failed'  => $summary['failed'],
        ]);
    }

    if ($isCli) {
        echo ($dryRun ? '[DRY RUN] ' : '')
            . "Checked: {$summary['checked']} | Sent: {$summary['sent']} | Skipped: {$summary['skipped']} | Failed: {$summary['failed']}\n";
        foreach ($summary['details'] as $d) {
            echo "  - #{$d['listing_id']} {$d['name']} ({$d['email']}) [{$d['type']}] ends {$d['end_date']}\n";
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true] + $summary);
    }
} catch (\Throwable $e) {
    Logger::logThrowable($e, 'ERROR', ['script' => 'send_expiry_reminders']);
    if ($isCli) {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => 'Internal error']);
}
