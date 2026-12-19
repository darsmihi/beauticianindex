<?php
// ============================================================
// helpers/UploadHelper.php
// Reusable, secure file-upload logic for all controllers.
// ============================================================

// ── Allowed sets (reused everywhere) ────────────────────────
const MIME_IMAGES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
const EXT_IMAGES  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
const MIME_VIDEOS = ['video/mp4', 'video/quicktime', 'video/x-msvideo', 'video/mpeg', 'video/webm'];
const EXT_VIDEOS  = ['mp4', 'mov', 'avi', 'mpeg', 'webm'];

const MAX_IMAGE_BYTES = 5 * 1024 * 1024;   // 5 MB for cover/logo/ads
const MAX_VIDEO_BYTES = 20 * 1024 * 1024;  // 20 MB for video (matches php.ini upload_max_filesize)
const MAX_PHOTO_BYTES = 3 * 1024 * 1024;   // 3 MB per work photo

/**
 * Upload a single file with full server-side validation.
 *
 * @param array  $file          $_FILES[...] element
 * @param string $folder        Sub-folder under UPLOAD_PATH (e.g. 'listings', 'ads')
 * @param array  $allowedMimes  e.g. MIME_IMAGES
 * @param array  $allowedExts   e.g. EXT_IMAGES
 * @param int    $maxBytes      Max file size in bytes
 * @param string $prefix        Filename prefix (e.g. 'img_', 'logo_', 'ad_')
 * @return array{ok:bool, path:?string, error:?string}
 */
function uploadFile(
    array  $file,
    string $folder,
    array  $allowedMimes = MIME_IMAGES,
    array  $allowedExts  = EXT_IMAGES,
    int    $maxBytes     = MAX_IMAGE_BYTES,
    string $prefix       = 'f_'
): array {
    // ── 1. Upload-error code check ───────────────────────────
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $msg = match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                'File too large (server limit exceeded).',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Try again.',
            default            => 'Upload error (code ' . $errorCode . ').',
        };
        return ['ok' => false, 'path' => null, 'error' => $msg];
    }

    // Ensure temp file exists and was uploaded via HTTP POST
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'path' => null, 'error' => 'Invalid upload request.'];
    }

    // ── 2. Server-side MIME type check (not trusting browser) ─
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!$realMime || !in_array($realMime, $allowedMimes, true)) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'Upload rejected: disallowed MIME type', ['folder' => $folder, 'mime' => $realMime ?: 'unknown', 'orig_name' => (string)($file['name'] ?? '')]);
        }
        return [
            'ok'    => false,
            'path'  => null,
            'error' => 'File type (' . htmlspecialchars($realMime ?: 'unknown') . ') not allowed.',
        ];
    }

    // ── 3. Extension check ───────────────────────────────────
    $origName = $file['name'] ?? '';
    // Block multiple extensions / null bytes
    if (str_contains($origName, "\0") || preg_match('/\.(php|phtml|phar|cgi|pl|sh|exe|jsp|asp|htaccess)/i', $origName)) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'Upload rejected: dangerous filename/extension', ['folder' => $folder, 'orig_name' => $origName]);
        }
        return ['ok' => false, 'path' => null, 'error' => 'Disallowed file name or extension.'];
    }

    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'Upload rejected: disallowed extension', ['folder' => $folder, 'ext' => $ext, 'orig_name' => $origName]);
        }
        return [
            'ok'    => false,
            'path'  => null,
            'error' => 'Extension .' . htmlspecialchars($ext) . ' not allowed.',
        ];
    }

    // Additional check: Ensure mime and extension are compatible
    if (str_starts_with($realMime, 'image/') && in_array($ext, EXT_VIDEOS, true)) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'Upload rejected: image MIME with video extension', ['folder' => $folder, 'mime' => $realMime, 'ext' => $ext]);
        }
        return ['ok' => false, 'path' => null, 'error' => 'MIME type does not match extension.'];
    }
    if (str_starts_with($realMime, 'video/') && in_array($ext, EXT_IMAGES, true)) {
        if (class_exists('Logger')) {
            Logger::security('WARNING', 'Upload rejected: video MIME with image extension', ['folder' => $folder, 'mime' => $realMime, 'ext' => $ext]);
        }
        return ['ok' => false, 'path' => null, 'error' => 'MIME type does not match extension.'];
    }

    // Verify image binary dimensions/signature for image uploads
    if (str_starts_with($realMime, 'image/') && $realMime !== 'image/svg+xml') {
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Upload rejected: invalid image binary', ['folder' => $folder, 'mime' => $realMime, 'orig_name' => $origName]);
            }
            return ['ok' => false, 'path' => null, 'error' => 'Uploaded file is not a valid image.'];
        }
    }

    // ── 4. File size check ───────────────────────────────────
    if (($file['size'] ?? 0) > $maxBytes) {
        $mb = round($maxBytes / 1048576, 1);
        return [
            'ok'    => false,
            'path'  => null,
            'error' => 'File exceeds ' . $mb . ' MB limit.',
        ];
    }

    // ── 5. Sanitize folder & Destination ─────────────────────
    $cleanFolder = trim(str_replace(['../', '..\\', '..'], '', $folder), '/\\');
    $destDir = UPLOAD_PATH . $cleanFolder . '/';
    if (!is_dir($destDir)) {
        if (!mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            return ['ok' => false, 'path' => null, 'error' => 'Could not create upload directory.'];
        }
    }

    // Cryptographically secure random filename
    $randomHex = bin2hex(random_bytes(12));
    $cleanPrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '', $prefix);
    $filename = $cleanPrefix . $randomHex . '.' . $ext;
    $targetPath = $destDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not save file. Check server permissions.'];
    }

    return ['ok' => true, 'path' => $cleanFolder . '/' . $filename, 'error' => null];
}
