<?php
// helpers/cleanup_orphans.php
// Cleans up orphaned uploaded files older than 24 hours (H-04)

if (php_sapi_name() !== 'cli') {
    require_once dirname(__DIR__) . '/config/env_loader.php';
    require_once dirname(__DIR__) . '/config/session.php';
    $cronKey = getenv('BI_CRON_KEY') ?: '';
    $providedKey = (string)($_GET['key'] ?? '');
    $validCronKey = $cronKey !== '' && $providedKey !== '' && hash_equals($cronKey, $providedKey);
    if (!isAdmin() && !$validCronKey) {
        http_response_code(403);
        die('Forbidden.');
    }
}

require_once dirname(__DIR__) . '/config/db_config.php';
$pdo = getDB();

$uploadBase = rtrim(UPLOAD_PATH, '/\\');
$dirsToScan = [
    $uploadBase . '/listings',
    $uploadBase . '/logos',
    $uploadBase . '/videos',
    $uploadBase . '/gallery',
    $uploadBase . '/work_photos',
];

$cutoff = time() - 86400; // 24 hours ago
$deletedCount = 0;
$scannedCount = 0;

// Fetch all referenced files from DB
$referenced = [];

try {
    $rows = $pdo->query("SELECT image, logo, video_path, gallery FROM listings_tbl")->fetchAll();
    foreach ($rows as $r) {
        if (!empty($r['image']))      $referenced[basename($r['image'])] = true;
        if (!empty($r['logo']))       $referenced[basename($r['logo'])] = true;
        if (!empty($r['video_path'])) $referenced[basename($r['video_path'])] = true;
        if (!empty($r['gallery'])) {
            $gal = json_decode($r['gallery'], true);
            if (is_array($gal)) {
                foreach ($gal as $img) {
                    if (!empty($img)) $referenced[basename($img)] = true;
                }
            }
        }
    }

    $avatars = $pdo->query("SELECT avatar FROM users_tbl WHERE avatar IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($avatars as $av) {
        if (!empty($av)) $referenced[basename($av)] = true;
    }

    // Protect files still referenced by pending/unlinked payment snapshots
    $pendingSnaps = $pdo->query("SELECT temp_listing_data FROM payments_tbl WHERE listing_id IS NULL AND temp_listing_data IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($pendingSnaps as $snapJson) {
        $snap = json_decode($snapJson, true);
        if (!is_array($snap)) continue;
        foreach (['image', 'logo', 'logo_path', 'video_path'] as $k) {
            if (!empty($snap[$k]) && is_string($snap[$k])) $referenced[basename($snap[$k])] = true;
        }
        foreach (['work_photos', 'gallery'] as $gk) {
            if (!empty($snap[$gk]) && is_array($snap[$gk])) {
                foreach ($snap[$gk] as $img) {
                    if (!empty($img) && is_string($img)) $referenced[basename($img)] = true;
                }
            }
        }
    }

    // Protect files referenced by active/pending Admin Client Onboarding drafts
    if ($pdo->query("SHOW TABLES LIKE 'admin_client_drafts_tbl'")->fetchColumn() !== false) {
        $draftPayloads = $pdo->query("
            SELECT listing_payload
            FROM admin_client_drafts_tbl
            WHERE status IN ('draft','awaiting_client','awaiting_payment')
              AND listing_payload IS NOT NULL
        ")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($draftPayloads as $dJson) {
            $snap = json_decode($dJson, true);
            if (!is_array($snap)) continue;
            foreach (['image', 'logo', 'logo_path', 'video_path'] as $k) {
                if (!empty($snap[$k]) && is_string($snap[$k])) $referenced[basename($snap[$k])] = true;
            }
            foreach (['work_photos', 'gallery'] as $gk) {
                if (!empty($snap[$gk]) && is_array($snap[$gk])) {
                    foreach ($snap[$gk] as $img) {
                        if (!empty($img) && is_string($img)) $referenced[basename($img)] = true;
                    }
                }
            }
        }
    }

    foreach ($dirsToScan as $dir) {
        if (!is_dir($dir)) continue;

        $files = scandir($dir);
        if ($files === false) continue;

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === '.gitkeep' || $file === 'index.html') {
                continue;
            }

            $filePath = $dir . DIRECTORY_SEPARATOR . $file;
            if (!is_file($filePath)) continue;

            $scannedCount++;
            $mtime = filemtime($filePath);

            if ($mtime < $cutoff) {
                // If not referenced in database, delete
                if (!isset($referenced[$file])) {
                    if (@unlink($filePath)) {
                        $deletedCount++;
                    }
                }
            }
        }
    }

    $msg = "Cleanup complete. Scanned: $scannedCount files. Removed: $deletedCount orphaned files older than 24h.\n";
    if (php_sapi_name() === 'cli') {
        echo $msg;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'scanned' => $scannedCount, 'deleted' => $deletedCount]);
    }
} catch (Exception $e) {
    if (php_sapi_name() === 'cli') {
        echo "Error during cleanup: " . $e->getMessage() . "\n";
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
