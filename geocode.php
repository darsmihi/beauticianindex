<?php
/**
 * geocode.php – Fast cached server-side reverse geocoding & SSRF-safe Google Maps link resolver.
 *
 * Endpoints via index.php?page=geocode:
 *   1) GET ?lat=11.2588&lon=75.7804
 *      -> { "district": "Kozhikode", "state": "Kerala", "locality": "Kozhikode", "source": "bigdatacloud", "cached": false }
 *   2) GET ?map_url=https%3A%2F%2Fmaps.app.goo.gl%2F...
 *      -> { "lat": 11.2588, "lon": 75.7804, "canonical_url": "...", "district": "Kozhikode", "state": "Kerala", ... }
 */

if (!defined('BASE_PATH')) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Direct access forbidden']);
    exit;
}

if (!function_exists('cacheGet') && file_exists(BASE_PATH . 'config/object_cache.php')) {
    require_once BASE_PATH . 'config/object_cache.php';
}

/**
 * Strip Indian administrative suffixes commonly appended by geocoders.
 */
function biGeoCleanDistrict(string $raw): string
{
    $clean = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
    $clean = preg_replace('/\s+(?:district|dist\.?|taluk|taluka|tehsil|mandal|sub-?division|division)$/i', '', $clean) ?? $clean;
    return trim($clean);
}

/**
 * Clean state name returned by geocoding providers.
 */
function biGeoCleanState(string $raw): string
{
    $clean = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
    $clean = preg_replace('/\s+state$/i', '', $clean) ?? $clean;
    return trim($clean);
}

/**
 * Perform a fast HTTPS GET request (connect timeout 2s, total timeout 4s, max 64KB body).
 * Strictly enforces TLS certificate verification on every host.
 */
function biGeoHttpGet(string $url, int $connectTimeout = 2, int $timeout = 4, ?array $resolveList = null): ?string
{
    $userAgent = 'BeauticianIndex/1.0 (https://beauticianindex.com; contact@beauticianindex.com)';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => $userAgent,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Accept-Language: en'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ];
        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        }
        if (defined('CURLOPT_RESOLVE') && !empty($resolveList)) {
            $opts[CURLOPT_RESOLVE] = $resolveList;
        }

        // Cap body size at 64KB in case a third-party page returns a large payload
        $body = '';
        $opts[CURLOPT_WRITEFUNCTION] = static function ($chHandle, string $chunk) use (&$body): int {
            $remaining = 65536 - strlen($body);
            if ($remaining <= 0) {
                return 0;
            }
            $body .= substr($chunk, 0, $remaining);
            return strlen($chunk);
        };

        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErr === '' && $httpCode === 200 && $body !== '') {
            return $body;
        }
        return null;
    }

    $ctx = stream_context_create([
        'http' => [
            'method'          => 'GET',
            'timeout'         => $timeout,
            'follow_location' => 0,
            'header'          => "User-Agent: {$userAgent}\r\nAccept: application/json\r\nAccept-Language: en",
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $raw = @file_get_contents($url, false, $ctx, 0, 65536);
    return ($raw !== false && $raw !== '') ? $raw : null;
}

/**
 * Parse Google Maps Geocoding API JSON payload.
 *
 * @return array{district:string,state:string,locality:string}|null
 */
function biGeoParseGoogleGeocoding(array $data): ?array
{
    if (($data['status'] ?? '') !== 'OK' || empty($data['results']) || !is_array($data['results'])) {
        return null;
    }

    $state    = '';
    $district = '';
    $locality = '';

    foreach ($data['results'] as $res) {
        foreach ($res['address_components'] ?? [] as $comp) {
            $types = $comp['types'] ?? [];
            $long  = trim((string) ($comp['long_name'] ?? ''));
            if ($long === '') {
                continue;
            }
            if ($district === '' && in_array('administrative_area_level_2', $types, true)) {
                $district = biGeoCleanDistrict($long);
            }
            if ($state === '' && in_array('administrative_area_level_1', $types, true)) {
                $state = biGeoCleanState($long);
            }
            if ($locality === '' && (in_array('locality', $types, true) || in_array('sublocality_level_1', $types, true))) {
                $locality = trim($long);
            }
        }
        if ($district !== '' && $state !== '') {
            break;
        }
    }

    if ($district === '' && $locality !== '') {
        $district = biGeoCleanDistrict($locality);
    }

    if ($district === '') {
        return null;
    }

    return [
        'district' => $district,
        'state'    => $state,
        'locality' => $locality !== '' ? $locality : $district,
    ];
}

/**
 * Parse BigDataCloud reverse-geocode JSON payload.
 *
 * @return array{district:string,state:string,locality:string}|null
 */
function biGeoParseBigDataCloud(array $data): ?array
{
    $state    = biGeoCleanState((string) ($data['principalSubdivision'] ?? ''));
    $city     = trim((string) ($data['city'] ?? ''));
    $locality = trim((string) ($data['locality'] ?? ''));
    $place    = $city !== '' ? $city : $locality;

    $adminDist = '';
    $descDist  = '';
    $admins    = $data['localityInfo']['administrative'] ?? [];
    if (is_array($admins)) {
        foreach ($admins as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $level = (int) ($item['adminLevel'] ?? 0);
            $desc  = (string) ($item['description'] ?? '');
            if ($adminDist === '' && $level === 5) {
                $adminDist = biGeoCleanDistrict($name);
            }
            if ($descDist === '' && (stripos($desc, 'district') !== false || preg_match('/\bdistrict$/i', $name))) {
                $descDist = biGeoCleanDistrict($name);
            }
        }
    }

    $district = $adminDist !== '' ? $adminDist : ($descDist !== '' ? $descDist : biGeoCleanDistrict($place));
    if ($district === '') {
        return null;
    }

    return [
        'district' => $district,
        'state'    => $state,
        'locality' => $place !== '' ? $place : $district,
    ];
}

/**
 * Parse OpenStreetMap Nominatim JSON payload.
 *
 * @return array{district:string,state:string,locality:string}|null
 */
function biGeoParseNominatim(array $data): ?array
{
    $a = $data['address'] ?? [];
    if (!is_array($a) || empty($a)) {
        return null;
    }

    $rawDist = $a['state_district'] ?? $a['district'] ?? $a['county'] ??
               $a['city_district'] ?? $a['city'] ?? $a['town'] ?? $a['village'] ?? '';
    $district = biGeoCleanDistrict((string) $rawDist);
    $state    = biGeoCleanState((string) ($a['state'] ?? $a['state_district'] ?? ''));
    $locality = trim((string) ($a['city'] ?? $a['town'] ?? $a['suburb'] ?? $a['village'] ?? $district));

    if ($district === '') {
        return null;
    }

    return [
        'district' => $district,
        'state'    => $state,
        'locality' => $locality !== '' ? $locality : $district,
    ];
}

/**
 * Reverse geocode coordinates using coordinate-grid cache + fast provider chain.
 * Order: Cache (7 days, ~110m grid) -> Optional Google Geocoding API -> BigDataCloud -> Nominatim (zoom=10).
 *
 * @return array{district:string,state:string,locality:string,source:string,cached:bool}|null
 */
function biGeoReverseGeocode(float $lat, float $lon): ?array
{
    $cacheKey = 'geo_rev_' . sprintf('%.3f,%.3f', round($lat, 3), round($lon, 3));
    if (function_exists('cacheGet')) {
        $cached = cacheGet($cacheKey, 604800);
        if (is_array($cached) && !empty($cached['district'])) {
            $cached['cached'] = true;
            return $cached;
        }
    }

    $result = null;
    $source = '';

    // 1. Optional Google Maps Geocoding API (if configured via .env)
    $googleKey = trim((string) (getenv('BI_GOOGLE_MAPS_API_KEY') ?: ''));
    if ($googleKey !== '') {
        $gUrl = sprintf(
            'https://maps.googleapis.com/maps/api/geocode/json?latlng=%s,%s&result_type=administrative_area_level_2|administrative_area_level_1|locality&language=en&key=%s',
            urlencode(sprintf('%.6f', $lat)),
            urlencode(sprintf('%.6f', $lon)),
            urlencode($googleKey)
        );
        $raw = biGeoHttpGet($gUrl, 2, 4);
        if ($raw !== null) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $result = biGeoParseGoogleGeocoding($decoded);
                if ($result !== null) {
                    $source = 'google';
                }
            }
        }
    }

    // 2. Primary free provider: BigDataCloud CDN (~40-275ms, no shared-IP rate throttling)
    if ($result === null) {
        $bUrl = sprintf(
            'https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=%s&longitude=%s&localityLanguage=en',
            urlencode(sprintf('%.6f', $lat)),
            urlencode(sprintf('%.6f', $lon))
        );
        $raw = biGeoHttpGet($bUrl, 2, 4);
        if ($raw !== null) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $result = biGeoParseBigDataCloud($decoded);
                if ($result !== null) {
                    $source = 'bigdatacloud';
                }
            }
        }
    }

    // 3. Fallback provider: OpenStreetMap Nominatim (zoom=10)
    if ($result === null) {
        $nUrl = sprintf(
            'https://nominatim.openstreetmap.org/reverse?format=json&lat=%s&lon=%s&zoom=10&addressdetails=1',
            urlencode(sprintf('%.6f', $lat)),
            urlencode(sprintf('%.6f', $lon))
        );
        $raw = biGeoHttpGet($nUrl, 2, 4);
        if ($raw !== null) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $result = biGeoParseNominatim($decoded);
                if ($result !== null) {
                    $source = 'nominatim';
                }
            }
        }
    }

    if ($result === null) {
        return null;
    }

    $payload = [
        'district' => $result['district'],
        'state'    => $result['state'],
        'locality' => $result['locality'],
        'source'   => $source,
        'cached'   => false,
    ];

    if (function_exists('cacheSet')) {
        cacheSet($cacheKey, $payload);
    }

    return $payload;
}

/**
 * Strict SSRF allowlist validation for Google Maps URLs.
 */
function biGeoIsAllowedMapsUrl(string $url): bool
{
    if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x1F\x7F\s]/', $url)) {
        return false;
    }

    $parts = @parse_url($url);
    if (!is_array($parts)) {
        return false;
    }

    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'https') {
        return false;
    }

    if (isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }

    if (isset($parts['port']) && (int) $parts['port'] !== 443) {
        return false;
    }

    $host = strtolower(trim((string) ($parts['host'] ?? ''), '.'));
    if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return false;
    }

    $allowedHosts = [
        'maps.app.goo.gl',
        'goo.gl',
        'www.google.com',
        'maps.google.com',
        'google.com',
        'www.google.co.in',
        'maps.google.co.in',
    ];
    if (!in_array($host, $allowedHosts, true)) {
        return false;
    }

    $path = (string) ($parts['path'] ?? '/');
    if ($host === 'goo.gl' && !preg_match('#^/maps(?:/|$)#', $path)) {
        return false;
    }
    if (in_array($host, ['www.google.com', 'google.com', 'www.google.co.in'], true) && !preg_match('#^/maps(?:/|$)#', $path)) {
        return false;
    }

    return true;
}

/**
 * Verify resolved host maps strictly to public IP(s) and return curl --resolve entries.
 * Blocks DNS rebinding to loopback, link-local, or private RFC1918 networks.
 *
 * @return string[]|null Array of "host:443:ip" entries, or null if disallowed/unresolvable
 */
function biGeoResolvePublicIps(string $host): ?array
{
    $ips = @gethostbynamel($host);
    if (!is_array($ips) || empty($ips)) {
        return null;
    }

    $resolve = [];
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
        $resolve[] = "{$host}:443:{$ip}";
    }

    return $resolve;
}

/**
 * Validate numeric latitude / longitude bounds.
 */
function biGeoValidateCoords(float $lat, float $lon): bool
{
    if (!is_finite($lat) || !is_finite($lon)) {
        return false;
    }
    if ($lat < -90.0 || $lat > 90.0 || $lon < -180.0 || $lon > 180.0) {
        return false;
    }
    if (abs($lat) < 0.00001 && abs($lon) < 0.00001) {
        return false;
    }
    return true;
}

/**
 * Extract coordinates from a Google Maps URL or canonical page snippet.
 * Priority: exact pin (!3d...!4d...) > viewport (@lat,lon) > query params (q/query/ll/center).
 *
 * @return array{lat:float,lon:float}|null
 */
function biGeoExtractCoordsFromMapsUrl(string $text): ?array
{
    $decoded = rawurldecode($text);

    // 1. Exact dropped pin / place coordinates inside Google Maps data protobuf parameters
    if (preg_match('/!3d(-?\d{1,3}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/', $decoded, $m)) {
        $lat = (float) $m[1];
        $lon = (float) $m[2];
        if (biGeoValidateCoords($lat, $lon)) {
            return ['lat' => $lat, 'lon' => $lon];
        }
    }

    // 2. Map center coordinates @lat,lon
    if (preg_match('/@(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)/', $decoded, $m)) {
        $lat = (float) $m[1];
        $lon = (float) $m[2];
        if (biGeoValidateCoords($lat, $lon)) {
            return ['lat' => $lat, 'lon' => $lon];
        }
    }

    // 3. Query string parameters (?q=lat,lon, ?query=lat,lon, &ll=lat,lon, &center=lat,lon)
    if (preg_match('/[?&](?:q|query|ll|center|sll|destination)=(-?\d{1,3}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)/', $decoded, $m)) {
        $lat = (float) $m[1];
        $lon = (float) $m[2];
        if (biGeoValidateCoords($lat, $lon)) {
            return ['lat' => $lat, 'lon' => $lon];
        }
    }

    return null;
}

/**
 * Safely resolve a Google Maps URL (including short links like maps.app.goo.gl) up to 3 hops.
 *
 * @return array{canonical_url:string,lat:?float,lon:?float}|null
 */
function biGeoResolveGoogleMapsUrl(string $rawUrl): ?array
{
    $url = trim($rawUrl);
    if (!biGeoIsAllowedMapsUrl($url)) {
        return null;
    }

    // Fast path: coordinates already present directly inside URL
    $coords = biGeoExtractCoordsFromMapsUrl($url);
    if ($coords !== null) {
        return [
            'canonical_url' => $url,
            'lat'           => $coords['lat'],
            'lon'           => $coords['lon'],
        ];
    }

    $cacheKey = 'geo_url_' . md5($url);
    if (function_exists('cacheGet')) {
        $cached = cacheGet($cacheKey, 86400);
        if (is_array($cached) && !empty($cached['canonical_url'])) {
            return $cached;
        }
    }

    $currentUrl = $url;
    $resolved   = ['canonical_url' => $currentUrl, 'lat' => null, 'lon' => null];

    if (!function_exists('curl_init')) {
        return $resolved;
    }

    for ($hop = 0; $hop < 3; $hop++) {
        $host = strtolower(trim((string) parse_url($currentUrl, PHP_URL_HOST), '.'));
        $resolveList = biGeoResolvePublicIps($host);
        if ($resolveList === null) {
            break;
        }

        $ch = curl_init($currentUrl);
        $rawBody = '';
        $opts = [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_RESOLVE        => $resolveList,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_WRITEFUNCTION  => static function ($chHandle, string $chunk) use (&$rawBody): int {
                $remaining = 49152 - strlen($rawBody);
                if ($remaining <= 0) {
                    return 0;
                }
                $rawBody .= substr($chunk, 0, $remaining);
                return strlen($chunk);
            },
        ];
        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        }
        curl_setopt_array($ch, $opts);
        curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hdrSize  = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $headers = substr($rawBody, 0, $hdrSize);
        $body    = substr($rawBody, $hdrSize);

        if ($httpCode >= 300 && $httpCode < 400 && preg_match('/^Location:\s*([^\r\n]+)/im', $headers, $m)) {
            $location = trim($m[1]);
            if (strpos($location, '/') === 0) {
                $location = 'https://' . $host . $location;
            }
            if (!biGeoIsAllowedMapsUrl($location)) {
                break;
            }
            $currentUrl = $location;
            $resolved['canonical_url'] = $currentUrl;
            $hopCoords = biGeoExtractCoordsFromMapsUrl($currentUrl);
            if ($hopCoords !== null) {
                $resolved['lat'] = $hopCoords['lat'];
                $resolved['lon'] = $hopCoords['lon'];
                break;
            }
            continue;
        }

        if ($httpCode >= 200 && $httpCode < 300 && $body !== '') {
            $bodyCoords = biGeoExtractCoordsFromMapsUrl($body);
            if ($bodyCoords !== null) {
                $resolved['lat'] = $bodyCoords['lat'];
                $resolved['lon'] = $bodyCoords['lon'];
            }
        }
        break;
    }

    if ($resolved['lat'] !== null && function_exists('cacheSet')) {
        cacheSet($cacheKey, $resolved);
    }

    return $resolved;
}

/**
 * Dispatch HTTP request for ?page=geocode.
 */
function biGeoHandleRequest(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        return;
    }

    if (class_exists('RateLimiter') && !RateLimiter::check('geocode', 30, 60)) {
        http_response_code(429);
        echo json_encode(['error' => 'Too many location requests. Please try again shortly.']);
        return;
    }

    // Mode 1: Resolve Google Maps URL (?map_url=...) and auto-geocode its coordinates
    $mapUrl = isset($_GET['map_url']) ? trim((string) $_GET['map_url']) : '';
    if ($mapUrl !== '') {
        if (!biGeoIsAllowedMapsUrl($mapUrl)) {
            http_response_code(400);
            echo json_encode(['error' => 'Please enter a valid Google Maps HTTPS link.']);
            return;
        }

        $resolved = biGeoResolveGoogleMapsUrl($mapUrl);
        if ($resolved === null || $resolved['lat'] === null || $resolved['lon'] === null) {
            echo json_encode([
                'lat'           => null,
                'lon'           => null,
                'canonical_url' => $resolved['canonical_url'] ?? $mapUrl,
                'error'         => 'Could not extract pin coordinates from this link. Try opening the pin in Google Maps and copying the full link, or click My Location.',
            ]);
            return;
        }

        $geo = biGeoReverseGeocode($resolved['lat'], $resolved['lon']);
        echo json_encode([
            'lat'           => round($resolved['lat'], 7),
            'lon'           => round($resolved['lon'], 7),
            'canonical_url' => $resolved['canonical_url'],
            'district'      => $geo['district'] ?? '',
            'state'         => $geo['state'] ?? '',
            'locality'      => $geo['locality'] ?? '',
            'source'        => $geo['source'] ?? '',
            'cached'        => $geo['cached'] ?? false,
        ]);
        return;
    }

    // Mode 2: Reverse-geocode numeric coordinates (?lat=...&lon=...)
    $lat = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
    $lon = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);

    if ($lat === false || $lat === null || $lon === false || $lon === null) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid lat/lon']);
        return;
    }

    if (!biGeoValidateCoords((float) $lat, (float) $lon)) {
        http_response_code(400);
        echo json_encode(['error' => 'Coordinates out of range']);
        return;
    }

    $geo = biGeoReverseGeocode((float) $lat, (float) $lon);
    if ($geo === null || $geo['district'] === '') {
        http_response_code(502);
        echo json_encode(['error' => 'Could not reach geocoding service. Please type or choose your district manually.']);
        return;
    }

    echo json_encode($geo);
}

if (!defined('BI_GEO_HELPERS_ONLY')) {
    biGeoHandleRequest();
}
