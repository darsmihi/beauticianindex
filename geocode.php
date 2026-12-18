<?php
/**
 * geocode.php – Server-side proxy for Nominatim reverse geocoding.
 *
 * Uses cURL (primary) with file_get_contents fallback.
 * Hostinger shared hosting blocks file_get_contents for external URLs,
 * but cURL is always enabled.
 *
 * Usage:  GET /index.php?page=geocode&lat=10.123&lon=76.456
 * Returns: JSON  { "district": "Kozhikode" }  or  { "error": "..." }
 */

if (!defined('BASE_PATH')) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Direct access forbidden']);
    exit;
}

header('Content-Type: application/json');
header('Cache-Control: no-store');

// Only allow GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Rate limit reverse-geocoding proxy (max 30 requests/min per IP)
if (class_exists('RateLimiter') && !RateLimiter::check('geocode', 30, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many location requests. Please try again shortly.']);
    exit;
}

$lat = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$lon = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);

if ($lat === false || $lat === null || $lon === false || $lon === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid lat/lon']);
    exit;
}

if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
    http_response_code(400);
    echo json_encode(['error' => 'Coordinates out of range']);
    exit;
}

$url = sprintf(
    'https://nominatim.openstreetmap.org/reverse?format=json&lat=%s&lon=%s&zoom=8&addressdetails=1',
    urlencode($lat),
    urlencode($lon)
);

$userAgent = 'BeauticianIndex/1.0 (https://beauticianindex.com; contact@beauticianindex.com)';
$raw       = false;

// ── Primary: cURL (works even when allow_url_fopen is disabled) ──
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_USERAGENT      => $userAgent,
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Accept-Language: en'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
    ]);
    $raw    = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $curlErr !== '' || $httpCode !== 200) {
        $raw = false; // fall through to file_get_contents
    }
}

// ── Fallback: file_get_contents (may be disabled on some hosts) ──
if ($raw === false) {
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => 10,
            'header'  => "User-Agent: $userAgent\r\nAccept: application/json\r\nAccept-Language: en",
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
}

if ($raw === false || $raw === '') {
    http_response_code(502);
    echo json_encode(['error' => 'Could not reach geocoding service. Please type your district manually.']);
    exit;
}

$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(502);
    echo json_encode(['error' => 'Invalid geocoding response.']);
    exit;
}

$a        = $data['address'] ?? [];
$rawDist  = $a['state_district'] ?? $a['district'] ?? $a['county'] ??
            $a['city_district'] ?? $a['city'] ?? $a['town'] ?? $a['village'] ?? '';
$rawState = $a['state'] ?? '';

// Strip common Indian district suffixes Nominatim appends
$district = preg_replace('/\s+(district|dist\.?|taluk|mandal)$/i', '', trim($rawDist));
$state    = trim($rawState);

if ($district === '') {
    echo json_encode(['error' => 'District not found. Please type manually.']);
} else {
    echo json_encode(['district' => $district, 'state' => $state]);
}
