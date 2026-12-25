<?php
// ============================================================
// controllers/AddListingController.php
// ============================================================

require_once BASE_PATH . 'models/CategoryModel.php';
require_once BASE_PATH . 'models/ListingModel.php';
require_once BASE_PATH . 'helpers/UploadHelper.php';

// Slugs visible to end-users (Shops & Events are admin-only)
if (!defined('USER_CAT_SLUGS')) {
    define('USER_CAT_SLUGS', ['beauty-parlour', 'makeup-artist', 'beauty-academy']);
    define('CAT_NAMES', [
        'beauty-parlour' => 'Beauty Parlour',
        'makeup-artist'  => 'Makeup Artist',
        'beauty-academy' => 'Beauty Academy',
    ]);
}

class AddListingController {

    // ── Show wizard step ─────────────────────────────────────
    public function show(int $step = 1): void {
        requireLogin('index.php?page=add_listing');

        // 1-listing-per-user guard (Developers bypass when inspecting the public wizard cleanly)
        $userId = effectiveUserId();
        if (!isDeveloper() && (new ListingModel())->hasListingForUser($userId)) {
            flash('You already have an active listing. You can edit it from your dashboard.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }

        $step       = max(1, min(LISTING_STEPS, $step));
        $categories = (new CategoryModel())->getAll();
        $pending    = $_SESSION['pending_listing'] ?? [];
        $errors     = $_SESSION['form_errors']     ?? [];
        unset($_SESSION['form_errors']);

        // Prevent accessing steps 2-5 without a chosen category
        if ($step > 1 && empty($pending['cat_slug'])) {
            redirect(APP_URL . 'index.php?page=add_listing&step=1');
            return;
        }

        include BASE_PATH . 'views/add_listing/wizard.php';
    }

    // ── Process a step ───────────────────────────────────────
    public function process(int $step): void {
        requireLogin('index.php?page=add_listing');

        // Block submission if listing already exists
        $userId = effectiveUserId();
        if (!isDeveloper() && (new ListingModel())->hasListingForUser($userId)) {
            flash('You already have an active listing.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }

        verifyCsrf();
        $pending = is_array($_SESSION['pending_listing'] ?? null) ? $_SESSION['pending_listing'] : [];

        if ($step === 5) {
            // Step 5 review page submits directly to page=checkout.
            // If submitted here by mistake, redirect to Step 5 review page.
            redirect(APP_URL . 'index.php?page=add_listing&step=5');
            return;
        }

        $res = self::validateAndBuildStep($step, $pending, $_POST, $_FILES);
        $_SESSION['pending_listing'] = $res['pending'];
        $errors = $res['errors'];

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=add_listing&step=' . $step);
        } else {
            redirect(APP_URL . 'index.php?page=add_listing&step=' . ($step + 1));
        }
    }

    /**
     * Shared stateless step validator & builder reused by both the public
     * listing wizard and the Admin Client Onboarding wizard.
     *
     * @return array{pending: array, errors: array}
     */
    public static function validateAndBuildStep(int $step, array $pending, array $post, array $files): array {
        switch ($step) {
            case 1: return self::buildStep1($pending, $post);
            case 2: return self::buildStep2($pending, $post);
            case 3: return self::buildStep3($pending, $post);
            case 4: return self::buildStep4($pending, $post, $files);
            default:
                return ['pending' => $pending, 'errors' => []];
        }
    }

    // ── Step 1: Category selection ───────────────────────────
    private static function buildStep1(array $existing, array $post): array {
        $slug = trim((string)($post['cat_slug'] ?? ''));
        if (!in_array($slug, USER_CAT_SLUGS, true)) {
            return ['pending' => $existing, 'errors' => ['Please select a valid listing type.']];
        }

        // Preserve already-entered details/media when switching categories
        $existing['cat_slug'] = $slug;
        $existing['cat_name'] = CAT_NAMES[$slug];

        // Resolve category_id from DB
        $cats = (new CategoryModel())->getAll();
        foreach ($cats as $cat) {
            if ($cat['slug'] === $slug) {
                $existing['category_id'] = $cat['category_id'];
                break;
            }
        }
        return ['pending' => $existing, 'errors' => []];
    }

    // ── Step 2: Basic Details ────────────────────────────────
    private static function buildStep2(array $existing, array $post): array {
        $errors  = [];
        $slug    = $existing['cat_slug'] ?? '';
        $address = trim((string)($post['address']        ?? ''));
        $city    = trim((string)($post['city']           ?? ''));
        $state   = trim((string)($post['state']          ?? ''));
        $ownerPh = trim((string)($post['owner_phone']    ?? ''));
        $display = trim((string)($post['display_name']   ?? ''));
        $appName = trim((string)($post['applicant_name'] ?? ''));
        $spec    = trim((string)($post['specialization'] ?? ''));
        $email   = trim((string)($post['business_email'] ?? ''));
        $mapUrl  = trim((string)($post['map_url']        ?? ''));
        $rawLat  = trim((string)($post['lat'] ?? ''));
        $rawLng  = trim((string)($post['lng'] ?? ''));

        // Validate coordinates safely (never turn invalid text into 0.0)
        $lat = null;
        $lng = null;
        if ($rawLat !== '') {
            if (!is_numeric($rawLat) || (float)$rawLat < -90 || (float)$rawLat > 90) {
                $errors[] = 'Latitude must be a valid number between -90 and 90.';
            } else {
                $lat = (float)$rawLat;
            }
        }
        if ($rawLng !== '') {
            if (!is_numeric($rawLng) || (float)$rawLng < -180 || (float)$rawLng > 180) {
                $errors[] = 'Longitude must be a valid number between -180 and 180.';
            } else {
                $lng = (float)$rawLng;
            }
        }

        // Common validations
        if (empty($display))  $errors[] = 'Display name is required.';
        if (empty($appName))  $errors[] = 'Applicant name is required.';
        if (empty($address))  $errors[] = 'Address is required.';
        if (empty($city))     $errors[] = 'District is required.';
        if (empty($state))    $errors[] = 'State is required.';
        if (empty($ownerPh))  $errors[] = 'Owner mobile number is required.';
        if ($slug === 'makeup-artist'  && empty($spec)) $errors[] = 'Specialization is required.';
        if ($slug === 'beauty-academy' && empty($spec)) $errors[] = 'Academy subject details are required.';
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (!empty($ownerPh) && !preg_match('/^[\d\+\-\s]+$/', $ownerPh)) $errors[] = 'Invalid owner phone format.';
        if ($mapUrl !== '' && !preg_match('#^https?://#i', $mapUrl)) $errors[] = 'Google Maps URL must start with http:// or https://.';

        // Listing name logic
        $listingName = trim((string)($post['listing_name'] ?? ''));
        if ($slug === 'makeup-artist') {
            $listingName = $display; // MUA listing name = display name
        } elseif (empty($listingName)) {
            $errors[] = ($slug === 'beauty-academy' ? 'Academy' : 'Parlour') . ' name is required.';
        }

        // Always persist entered values so users never lose typed data on validation errors
        $updated = array_merge($existing, [
            'name'           => $listingName,
            'display_name'   => $display,
            'applicant_name' => $appName,
            'specialization' => $spec,
            'address'        => $address,
            'city'           => $city,
            'state'          => $state,
            'owner_phone'    => $ownerPh,
            'email'          => $email,
            'map_url'        => $mapUrl,
            'lat'            => $lat,
            'lng'            => $lng,
        ]);
        return ['pending' => $updated, 'errors' => $errors];
    }

    // ── Step 3: Contact & Social ─────────────────────────────
    private static function buildStep3(array $existing, array $post): array {
        $errors = [];
        $slug   = $existing['cat_slug'] ?? '';
        $wa     = trim((string)($post['whatsapp'] ?? ''));

        // Public phone required for parlour and academy
        $phone = trim((string)($post['phone'] ?? ''));
        if ($slug !== 'makeup-artist' && empty($phone)) {
            $errors[] = 'Public phone number is required.';
        }
        if ($slug === 'makeup-artist') {
            $phone = $existing['owner_phone'] ?? '';
        }

        if (!empty($phone) && !preg_match('/^[\d\+\-\s]+$/', $phone)) $errors[] = 'Invalid phone number format.';
        if (!empty($wa) && !preg_match('/^[\d\+\-\s]+$/', $wa)) $errors[] = 'Invalid WhatsApp format.';

        $instagram     = ltrim(trim((string)($post['instagram'] ?? '')), '@');
        $facebook      = ltrim(trim((string)($post['facebook']  ?? '')), '@');
        $telegram      = ltrim(trim((string)($post['telegram']  ?? '')), '@');
        $youtube       = trim((string)($post['youtube']         ?? ''));
        $working_hours = trim((string)($post['working_hours']   ?? ''));

        if ($youtube !== '' && !preg_match('#^https?://#i', $youtube)) {
            $errors[] = 'YouTube URL must start with http:// or https://.';
        }

        // Always persist entered values so users never lose typed data on validation errors
        $updated = array_merge($existing, [
            'phone'         => $phone,
            'whatsapp'      => $wa,
            'instagram'     => $instagram,
            'facebook'      => $facebook,
            'telegram'      => $telegram,
            'youtube'       => $youtube,
            'working_hours' => $working_hours,
        ]);
        return ['pending' => $updated, 'errors' => $errors];
    }

    // ── Step 4: Services & Media (file uploads) ───────────────
    private static function buildStep4(array $existing, array $post, array $files): array {
        $errors  = [];
        $slug    = $existing['cat_slug'] ?? '';
        $maxPics = ($slug === 'beauty-academy') ? 3 : 5;
        $deferDeleteOld = !empty($existing['_draft_id']);

        /* ── Services (Parlour only) ── */
        if ($slug === 'beauty-parlour') {
            $svcNames = $post['service_name'] ?? [];
            $services = [];
            foreach ($svcNames as $n) {
                $n = trim((string)$n);
                if ($n !== '') $services[] = ['name' => $n, 'price' => null];
            }
            $existing['services'] = $services;
            if (empty($services)) $errors[] = 'Please add at least one service.';
        }

        /* ── Cover Image (required if not already uploaded) ── */
        $coverPath = $existing['image'] ?? null;
        if (!empty($files['cover_image']['name']) && ($files['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFile($files['cover_image'], 'listings', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'img_');
            if (!$res['ok']) $errors[] = 'Cover image: ' . $res['error'];
            else {
                if (!$deferDeleteOld && !empty($coverPath) && $coverPath !== $res['path']) deleteUploadFile($coverPath);
                $coverPath = $res['path'];
            }
        } elseif (empty($coverPath)) {
            $errors[] = 'Cover image is required.';
        }

        /* ── Logo / Artist Square Image (required if not already uploaded) ── */
        $logoPath = $existing['logo_path'] ?? null;
        if (!empty($files['logo_image']['name']) && ($files['logo_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFile($files['logo_image'], 'logos', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'logo_');
            if (!$res['ok']) $errors[] = 'Logo image: ' . $res['error'];
            else {
                if (!$deferDeleteOld && !empty($logoPath) && $logoPath !== $res['path']) deleteUploadFile($logoPath);
                $logoPath = $res['path'];
            }
        } elseif (empty($logoPath)) {
            $errors[] = ($slug === 'makeup-artist' ? 'Artist square photo' : 'Logo') . ' is required.';
        }

        /* ── Work Photos: remove marked pending photos first, then append up to $maxPics ── */
        $workPhotos = $existing['work_photos'] ?? [];
        if (!is_array($workPhotos)) $workPhotos = [];

        $removePending = $post['remove_pending_photos'] ?? [];
        if (!empty($removePending) && is_array($removePending)) {
            $validRemovals = array_values(array_intersect($removePending, $workPhotos));
            $workPhotos    = array_values(array_diff($workPhotos, $validRemovals));
            if (!$deferDeleteOld) {
                foreach ($validRemovals as $rp) {
                    deleteUploadFile($rp);
                }
            }
        }

        if (!empty($files['work_photos']['name'][0])) {
            $remaining = max(0, $maxPics - count($workPhotos));
            $count = count($files['work_photos']['name']);
            $added = 0;
            for ($i = 0; $i < $count; $i++) {
                $errCode = $files['work_photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($errCode === UPLOAD_ERR_NO_FILE) continue;
                if ($added >= $remaining) break;
                $file = [
                    'name'     => $files['work_photos']['name'][$i],
                    'type'     => $files['work_photos']['type'][$i],
                    'tmp_name' => $files['work_photos']['tmp_name'][$i],
                    'size'     => $files['work_photos']['size'][$i],
                    'error'    => $errCode,
                ];
                $res = uploadFile($file, 'gallery', MIME_IMAGES, EXT_IMAGES, MAX_PHOTO_BYTES, 'wp_');
                if (!$res['ok']) {
                    $errors[] = 'Photo ' . ($i + 1) . ': ' . $res['error'];
                } else {
                    $workPhotos[] = $res['path'];
                    $added++;
                }
            }
        }

        /* ── Work Video: allow removing pending video, or replacing ── */
        $videoPath = $existing['video_path'] ?? null;
        if (!empty($post['remove_pending_video']) && $post['remove_pending_video'] === '1') {
            if (!$deferDeleteOld && !empty($videoPath)) deleteUploadFile($videoPath);
            $videoPath = null;
        }
        if (!empty($files['work_video']['name']) && ($files['work_video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFile(
                $files['work_video'], 'videos',
                MIME_VIDEOS, EXT_VIDEOS,
                MAX_VIDEO_BYTES, 'vid_'
            );
            if (!$res['ok']) $errors[] = 'Video: ' . $res['error'];
            else {
                if (!$deferDeleteOld && !empty($videoPath) && $videoPath !== $res['path']) deleteUploadFile($videoPath);
                $videoPath = $res['path'];
            }
        }

        // Always persist valid uploaded media paths so a single error doesn't orphan/lose other uploads
        $updated = array_merge($existing, [
            'image'       => $coverPath,
            'logo_path'   => $logoPath,
            'logo'        => $logoPath,
            'work_photos' => array_values($workPhotos),
            'video_path'  => $videoPath,
        ]);
        return ['pending' => $updated, 'errors' => $errors];
    }

    /**
     * Quick completeness check for a wizard draft payload (e.g. before Step 5 publish/send).
     */
    public static function validateCompletedDraft(array $pending): array {
        $errors = [];
        $slug   = $pending['cat_slug'] ?? '';
        if (!in_array($slug, USER_CAT_SLUGS, true)) $errors[] = 'Listing category is missing.';
        if (empty($pending['display_name']))       $errors[] = 'Display name is missing.';
        if (empty($pending['applicant_name']))     $errors[] = 'Applicant name is missing.';
        if ($slug !== 'makeup-artist' && empty($pending['name'])) $errors[] = 'Listing business name is missing.';
        if (empty($pending['address']) || empty($pending['city']) || empty($pending['state'])) {
            $errors[] = 'Address, state, and district are required.';
        }
        if (empty($pending['owner_phone']))        $errors[] = 'Owner mobile number is required.';
        if ($slug !== 'makeup-artist' && empty($pending['phone'])) $errors[] = 'Public phone number is required.';
        if ($slug === 'beauty-parlour' && empty($pending['services'])) $errors[] = 'At least one service is required for Beauty Parlour.';
        if (empty($pending['image']))              $errors[] = 'Cover image is required.';
        if (empty($pending['logo_path']))          $errors[] = 'Logo / artist square photo is required.';
        return $errors;
    }

    // ── Reset wizard ─────────────────────────────────────────
    public function reset(): void {
        unset($_SESSION['pending_listing'], $_SESSION['form_errors']);
        redirect(APP_URL . 'index.php?page=add_listing&step=1');
    }
}
