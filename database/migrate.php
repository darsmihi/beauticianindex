<?php
// =============================================================================
// database/migrate.php
// Version-controlled, checksum-verified MySQL migration runner.
//
// Usage (CLI / SSH):
//   php database/migrate.php            # Apply pending migrations
//   php database/migrate.php --dry-run  # Preview pending migrations only
//   php database/migrate.php --status   # Show applied vs pending status
//
// Never modifies or drops existing rows automatically.
// Never runs database/seeds/*.sql.
// =============================================================================

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden: migrations must be run from CLI/SSH.');
}

define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
require_once BASE_PATH . 'config/db_config.php';

$args   = array_slice($argv ?? [], 1);
$dryRun = in_array('--dry-run', $args, true);
$status = in_array('--status', $args, true);

$migrationsDir = __DIR__ . DIRECTORY_SEPARATOR . 'migrations';
if (!is_dir($migrationsDir)) {
    fwrite(STDERR, "Migrations directory not found: {$migrationsDir}\n");
    exit(1);
}

$pdo = getDb();

// Ensure migration history table exists
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `schema_migrations_tbl` (
      `migration_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      `version`      VARCHAR(100) NOT NULL UNIQUE,
      `description`  VARCHAR(255) NOT NULL,
      `checksum`     CHAR(64)     NOT NULL,
      `applied_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// Load applied migrations
$applied = [];
$rows = $pdo->query("SELECT version, checksum, applied_at FROM `schema_migrations_tbl` ORDER BY version ASC")->fetchAll();
foreach ($rows as $row) {
    $applied[$row['version']] = $row;
}

// Discover *.sql migration files sorted by version
$files = glob($migrationsDir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
sort($files, SORT_STRING);

if (empty($files)) {
    echo "No migration files found.\n";
    exit(0);
}

/**
 * Split a SQL script into executable statements, stripping line comments safely.
 */
function splitSqlStatements(string $sql): array {
    $lines = preg_split('/\r\n|\r|\n/', $sql);
    $cleanLines = [];
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $cleanLines[] = $line;
    }
    $clean = implode("\n", $cleanLines);
    $parts = explode(';', $clean);
    $statements = [];
    foreach ($parts as $part) {
        $stmt = trim($part);
        if ($stmt !== '') {
            $statements[] = $stmt;
        }
    }
    return $statements;
}

$pendingCount = 0;
$appliedCount = 0;

foreach ($files as $file) {
    $filename    = basename($file);
    $version     = pathinfo($filename, PATHINFO_FILENAME);
    $description = str_replace('_', ' ', preg_replace('/^\d+_/', '', $version));
    $sql         = file_get_contents($file);
    $checksum    = hash('sha256', $sql);

    if (isset($applied[$version])) {
        $appliedCount++;
        if ($applied[$version]['checksum'] !== $checksum) {
            fwrite(STDERR, "ERROR: Checksum mismatch for already-applied migration '{$version}'.\n");
            fwrite(STDERR, "  Recorded: {$applied[$version]['checksum']}\n");
            fwrite(STDERR, "  On disk : {$checksum}\n");
            fwrite(STDERR, "Never edit an applied migration — create a new numbered migration instead.\n");
            exit(2);
        }
        if ($status) {
            echo "[APPLIED] {$version} ({$applied[$version]['applied_at']})\n";
        }
        continue;
    }

    $pendingCount++;
    if ($status || $dryRun) {
        echo "[PENDING] {$version} — {$description}\n";
        continue;
    }

    echo "Applying {$version} ({$description}) ... ";
    $statements = splitSqlStatements($sql);
    try {
        foreach ($statements as $stmt) {
            $pdo->exec($stmt);
        }
        $ins = $pdo->prepare(
            "INSERT INTO `schema_migrations_tbl` (`version`, `description`, `checksum`) VALUES (?, ?, ?)"
        );
        $ins->execute([$version, $description, $checksum]);
        echo "OK (" . count($statements) . " statements)\n";
    } catch (Throwable $e) {
        echo "FAILED\n";
        fwrite(STDERR, "Migration '{$version}' failed: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Done. Applied: {$appliedCount}, Pending: {$pendingCount}.\n";
