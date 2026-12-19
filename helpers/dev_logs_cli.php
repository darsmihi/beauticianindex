<?php
// ============================================================
// helpers/dev_logs_cli.php – SSH / CLI Private Log Reader
// ============================================================
// Usage:
//   php helpers/dev_logs_cli.php errors --tail=50
//   php helpers/dev_logs_cli.php auth --date=2026-12-19 --grep=failed
//   php helpers/dev_logs_cli.php req REQ-9F3A21C4
//   php helpers/dev_logs_cli.php prune --days=60
// ============================================================

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
require_once BASE_PATH . 'config/env_loader.php';
require_once BASE_PATH . 'helpers/Logger.php';

$args = array_slice($argv, 1);
$cmd = strtolower((string)($args[0] ?? 'errors'));

$opts = [
    'date'  => null,
    'tail'  => 50,
    'grep'  => '',
    'level' => '',
    'days'  => Logger::retentionDays(),
];

$positional = [];
foreach (array_slice($args, 1) as $a) {
    if (str_starts_with($a, '--date=')) {
        $opts['date'] = substr($a, 7);
    } elseif (str_starts_with($a, '--tail=')) {
        $opts['tail'] = max(1, min(1000, (int)substr($a, 7)));
    } elseif (str_starts_with($a, '--grep=')) {
        $opts['grep'] = substr($a, 7);
    } elseif (str_starts_with($a, '--level=')) {
        $opts['level'] = strtoupper(substr($a, 8));
    } elseif (str_starts_with($a, '--days=')) {
        $opts['days'] = max(1, (int)substr($a, 7));
    } else {
        $positional[] = $a;
    }
}

function printEntry(array $r): void {
    $ts    = $r['ts'] ?? '';
    $lv    = str_pad((string)($r['level'] ?? 'INFO'), 8);
    $st    = str_pad((string)($r['stream'] ?? ''), 8);
    $rid   = $r['req_id'] ?? '-';
    $ip    = $r['ip'] ?? '-';
    $msg   = $r['msg'] ?? '';
    echo "[{$ts}] {$lv} {$st} {$rid} ({$ip}) {$msg}\n";
    if (!empty($r['ctx'])) {
        echo "  ctx: " . json_encode($r['ctx'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    }
}

if ($cmd === 'help' || $cmd === '-h' || $cmd === '--help') {
    echo "Log directory: " . Logger::logDir() . "\n";
    echo "Usage:\n";
    echo "  php helpers/dev_logs_cli.php <errors|auth|security|payments|admin> [--date=YYYY-MM-DD] [--tail=50] [--level=ERROR] [--grep=text]\n";
    echo "  php helpers/dev_logs_cli.php req <REQ-XXXXXXXX>\n";
    echo "  php helpers/dev_logs_cli.php prune [--days=60]\n";
    exit(0);
}

if ($cmd === 'prune') {
    $deleted = Logger::pruneOldLogs($opts['days']);
    echo "Pruned {$deleted} log file(s) older than {$opts['days']} days from " . Logger::logDir() . "\n";
    exit(0);
}

if ($cmd === 'req') {
    $rid = $positional[0] ?? '';
    if ($rid === '') {
        fwrite(STDERR, "Usage: php helpers/dev_logs_cli.php req <REQ-XXXXXXXX>\n");
        exit(1);
    }
    $hits = Logger::searchReqId($rid);
    if (empty($hits)) {
        echo "No entries found for {$rid} in " . Logger::logDir() . "\n";
        exit(0);
    }
    foreach ($hits as $h) {
        printEntry($h);
    }
    exit(0);
}

if (!in_array($cmd, Logger::STREAMS, true)) {
    fwrite(STDERR, "Unknown stream '{$cmd}'. Use one of: " . implode(', ', Logger::STREAMS) . ", req, prune\n");
    exit(1);
}

$dates = Logger::availableDates($cmd);
$date  = $opts['date'] ?: ($dates[0] ?? date('Y-m-d'));
$rows  = Logger::readStream($cmd, $date, $opts['grep'], $opts['level'], $opts['tail']);

echo "Stream: {$cmd} | Date: {$date} | Dir: " . Logger::logDir() . " | Matches: " . count($rows) . "\n";
echo str_repeat('-', 90) . "\n";
foreach ($rows as $r) {
    printEntry($r);
}
