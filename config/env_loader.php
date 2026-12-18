<?php
// ============================================================
// config/env_loader.php – Lightweight .env File Loader
// ============================================================

if (!function_exists('loadEnvFile')) {
    function loadEnvFile(string $filePath): void {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                continue;
            }

            if (str_contains($line, '=')) {
                [$key, $val] = explode('=', $line, 2);
                $key = trim($key);
                $val = trim($val);

                // Strip surrounding quotes
                if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                    (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                    $val = substr($val, 1, -1);
                }

                // Populate only if not already set by system environment
                if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
                    putenv("$key=$val");
                    $_ENV[$key] = $val;
                    $_SERVER[$key] = $val;
                }
            }
        }
    }

    // Auto-load .env: prefer one directory above webroot (outside public_html),
    // then fall back to project root .env (protected by .htaccess).
    $parentEnv = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
    $rootEnv   = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (file_exists($parentEnv) && is_readable($parentEnv)) {
        loadEnvFile($parentEnv);
    }
    loadEnvFile($rootEnv);
}
