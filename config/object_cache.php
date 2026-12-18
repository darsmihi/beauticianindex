<?php
// ============================================================
// config/object_cache.php – File-based Application & HTML Cache
// ============================================================

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
}

/**
 * Retrieves data from the object cache.
 * Uses safe JSON decoding instead of vulnerable unserialize().
 * 
 * @param string $key Cache key
 * @param int $ttl Time to live in seconds
 * @return mixed|null Returns the cached data, or null if missing/expired
 */
function cacheGet(string $key, int $ttl = 300) {
    $debugSecret = getenv('BI_DEBUG_SECRET') ?: '';
    $isDebugBypass = !empty($debugSecret) && hash_equals($debugSecret, (string)($_GET['debug'] ?? ''));
    if ($isDebugBypass) {
        return null; // Skip cache only with configured debug secret
    }

    $file = BASE_PATH . 'cache/obj_' . md5($key) . '.dat';
    if (file_exists($file) && (time() - filemtime($file)) < $ttl) {
        $content = @file_get_contents($file);
        if ($content !== false && $content !== '') {
            $data = json_decode($content, true);
            if ($data !== null || $content === 'null') {
                return $data;
            }
        }
    }
    return null;
}

/**
 * Saves data into the object cache using JSON.
 * 
 * @param string $key Cache key
 * @param mixed $data Data to store (JSON serializable)
 */
function cacheSet(string $key, $data): void {
    $dir = BASE_PATH . 'cache/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . 'obj_' . md5($key) . '.dat';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json !== false) {
        @file_put_contents($file, $json, LOCK_EX);
    }
}

/**
 * Deletes a single object cache entry by key.
 */
function cacheDelete(string $key): void {
    $file = BASE_PATH . 'cache/obj_' . md5($key) . '.dat';
    if (file_exists($file)) {
        @unlink($file);
    }
}

/**
 * Purges all HTML page caches (home and search pages).
 */
function cacheInvalidatePageCache(): void {
    $dir = BASE_PATH . 'cache/';
    if (!is_dir($dir)) return;

    $files = glob($dir . '{home,search}_*.html', GLOB_BRACE);
    if ($files) {
        foreach ($files as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
}

/**
 * Central cache invalidation: Purges ALL object and page cache files.
 * Call this whenever listings, categories, ads, popups, or reviews are updated.
 */
function cacheInvalidateAll(): void {
    $dir = BASE_PATH . 'cache/';
    if (!is_dir($dir)) return;

    $files = glob($dir . '*');
    if ($files) {
        foreach ($files as $f) {
            $base = basename($f);
            // Protect critical configuration files
            if ($base === '.gitignore' || $base === '.htaccess') {
                continue;
            }
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }
}
