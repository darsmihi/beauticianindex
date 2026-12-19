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

        // 1-listing-per-user guard (role upgrades from ROLE_END -> ROLE_BUSINESS only after listing activates)
        $userId = currentUser()['user_id'];
        if ((new ListingModel())->hasListingForUser($userId)) {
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
        $userId = currentUser()['user_id'];
        if ((new ListingModel())->hasListingForUser($userId)) {
            flash('You already have an active listing.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=dashboard');
            return;
        }

        verifyCsrf();
        $errors = [];

        switch ($step) {
            case 1: $errors = $this->processStep1(); break;
            case 2: $errors = $this->processStep2(); break;
            case 3: $errors = $this->processStep3(); break;
            case 4: $errors = $this->processStep4(); break;
            case 5:
                // Step 5 review page submits directly to page=checkout.
                // If submitted here by mistake, redirect to Step 5 review page.
                redirect(APP_URL . 'index.php?page=add_listing&step=5');
                return;
        }

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=add_listing&step=' . $step);
        } else {
            redirect(APP_URL . 'index.php?page=add_listing&step=' . ($step + 1));
        }
    }

    // ── Step 1: Category selection ───────────────────────────
    private function processStep1(): array {
        $slug = trim($_POST['cat_slug'] ?? '');
        if (!in_array($slug, USER_CAT_SLUGS, true)) {
            return ['Please select a valid listing type.'];
        }

        // Preserve already-entered details/media when switching categories
        $existing = is_array($_SESSION['pending_listing'] ?? null) ? $_SESSION['pending_listing'] : [];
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
        $_SESSION['pending_listing'] = $existing;
        return [];
    }

    // ── Step 2: Basic Details ────────────────────────────────
    private function processStep2(): array {
        $errors  = [];
        $slug    = $_SESSION['pending_listing']['cat_slug'] ?? '';
        $address = trim($_POST['address']        ?? '');
        $city    = trim($_POST['city']           ?? '');
        $state   = trim($_POST['state']          ?? '');
        $ownerPh = trim($_POST['owner_phone']    ?? '');
        $display = trim($_POST['display_name']   ?? '');
        $appName = trim($_POST['applicant_name'] ?? '');
        $spec    = trim($_POST['specialization'] ?? '');
        $email   = trim($_POST['business_email'] ?? '');
        $mapUrl  = trim($_POST['map_url']        ?? '');
        $rawLat  = trim((string)($_POST['lat'] ?? ''));
        $rawLng  = trim((string)($_POST['lng'] ?? ''));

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
        $listingName = trim($_POST['listing_name'] ?? '');
        if ($slug === 'makeup-artist') {
            $listingName = $display; // MUA listing name = display name
        } elseif (empty($listingName)) {
            $errors[] = ($slug === 'beauty-academy' ? 'Academy' : 'Parlour') . ' name is required.';
        }

        // Always persist entered values so users never lose typed data on validation errors
        $_SESSION['pending_listing'] = array_merge($_SESSION['pending_listing'] ?? [], [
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
        return $errors;
    }

    // ── Step 3: Contact & Social ─────────────────────────────
    private function processStep3(): array {
        $errors = [];
        $slug   = $_SESSION['pending_listing']['cat_slug'] ?? '';
        $wa     = trim($_POST['whatsapp'] ?? '');

        // Public phone required for parlour and academy
        $phone = trim($_POST['phone'] ?? '');
        if ($slug !== 'makeup-artist' && empty($phone)) {
            $errors[] = 'Public phone number is required.';
        }
        if ($slug === 'makeup-artist') {
            $phone = $_SESSION['pending_listing']['owner_phone'] ?? '';
        }

        if (!empty($phone) && !preg_match('/^[\d\+\-\s]+$/', $phone)) $errors[] = 'Invalid phone number format.';
        if (!empty($wa) && !preg_match('/^[\d\+\-\s]+$/', $wa)) $errors[] = 'Invalid WhatsApp format.';

        $instagram     = ltrim(trim($_POST['instagram'] ?? ''), '@');
        $facebook      = ltrim(trim($_POST['facebook']  ?? ''), '@');
        $telegram      = ltrim(trim($_POST['telegram']  ?? ''), '@');
        $youtube       = trim($_POST['youtube']         ?? '');
        $working_hours = trim($_POST['working_hours']   ?? '');

        if ($youtube !== '' && !preg_match('#^https?://#i', $youtube)) {
            $errors[] = 'YouTube URL must start with http:// or https://.';
        }

        // Always persist entered values so users never lose typed data on validation errors
        $_SESSION['pending_listing'] = array_merge($_SESSION['pending_listing'] ?? [], [
            'phone'         => $phone,
            'whatsapp'      => $wa,
            'instagram'     => $instagram,
            'facebook'      => $facebook,
            'telegram'      => $telegram,
            'youtube'       => $youtube,
            'working_hours' => $working_hours,
        ]);
        return $errors;
    }

    // ── Step 4: Services & Media (file uploads) ───────────────
    private function processStep4(): array {
        $errors  = [];
        $slug    = $_SESSION['pending_listing']['cat_slug'] ?? '';
        $maxPics = ($slug === 'beauty-academy') ? 3 : 5;

        /* ── Services (Parlour only) ── */
        if ($slug === 'beauty-parlour') {
            $svcNames = $_POST['service_name'] ?? [];
            $services = [];
            foreach ($svcNames as $n) {
                $n = trim((string)$n);
                if ($n !== '') $services[] = ['name' => $n, 'price' => null];
            }
            $_SESSION['pending_listing']['services'] = $services;
            if (empty($services)) $errors[] = 'Please add at least one service.';
        }

        /* ── Cover Image (required if not already uploaded) ── */
        $coverPath = $_SESSION['pending_listing']['image'] ?? null;
        if (!empty($_FILES['cover_image']['name']) && ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFile($_FILES['cover_image'], 'listings', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'img_');
            if (!$res['ok']) $errors[] = 'Cover image: ' . $res['error'];
            else {
                if (!empty($coverPath) && $coverPath !== $res['path']) deleteUploadFile($coverPath);
                $coverPath = $res['path'];
            }
        } elseif (empty($coverPath)) {
            $errors[] = 'Cover image is required.';
        }

        /* ── Logo / Artist Square Image (required if not already uploaded) ── */
        $logoPath = $_SESSION['pending_listing']['logo_path'] ?? null;
        if (!empty($_FILES['logo_image']['name']) && ($_FILES['logo_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFile($_FILES['logo_image'], 'logos', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'logo_');
            if (!$res['ok']) $errors[] = 'Logo image: ' . $res['error'];
            else {
                if (!empty($logoPath) && $logoPath !== $res['path']) deleteUploadFile($logoPath);
                $logoPath = $res['path'];
            }
        } elseif (empty($logoPath)) {
            $errors[] = ($slug === 'makeup-artist' ? 'Artist square photo' : 'Logo') . ' is required.';
        }

        /* ── Work Photos: remove marked pending photos first, then append up to $maxPics ── */
        $workPhotos = $_SESSION['pending_listing']['work_photos'] ?? [];
        if (!is_array($workPhotos)) $workPhotos = [];

        $removePending = $_POST['remove_pending_photos'] ?? [];
        if (!empty($removePending) && is_array($removePending)) {
            $validRemovals = array_values(array_intersect($removePending, $workPhotos));
            $workPhotos    = array_values(array_diff($workPhotos, $validRemovals));
            foreach ($validRemovals as $rp) {
                deleteUploadFile($rp);
            }
        }

        if (!empty($_FILES['work_photos']['name'][0])) {
            $remaining = max(0, $maxPics - count($workPhotos));
            $count = count($_FILES['work_photos']['name']);
            $added = 0;
            for ($i = 0; $i < $count; $i++) {
                $errCode = $_FILES['work_photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($errCode === UPLOAD_ERR_NO_FILE) continue;
                if ($added >= $remaining) break;
                $file = [
                    'name'     => $_FILES['work_photos']['name'][$i],
                    'type'     => $_FILES['work_photos']['type'][$i],
                    'tmp_name' => $_FILES['work_photos']['tmp_name'][$i],
                    'size'     => $_FILES['work_photos']['size'][$i],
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
        $videoPath = $_SESSION['pending_listing']['video_path'] ?? null;
        if (!empty($_POST['remove_pending_video']) && $_POST['remove_pending_video'] === '1') {
            if (!empty($videoPath)) deleteUploadFile($videoPath);
            $videoPath = null;
        }
        if (!empty($_FILES['work_video']['name']) && ($_FILES['work_video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFile(
                $_FILES['work_video'], 'videos',
                MIME_VIDEOS, EXT_VIDEOS,
                MAX_VIDEO_BYTES, 'vid_'
            );
            if (!$res['ok']) $errors[] = 'Video: ' . $res['error'];
            else {
                if (!empty($videoPath) && $videoPath !== $res['path']) deleteUploadFile($videoPath);
                $videoPath = $res['path'];
            }
        }

        // Always persist valid uploaded media paths so a single error doesn't orphan/lose other uploads
        $_SESSION['pending_listing'] = array_merge($_SESSION['pending_listing'] ?? [], [
            'image'       => $coverPath,
            'logo_path'   => $logoPath,
            'logo'        => $logoPath,
            'work_photos' => array_values($workPhotos),
            'video_path'  => $videoPath,
        ]);
        return $errors;
    }

    // ── Reset wizard ─────────────────────────────────────────
    public function reset(): void {
        unset($_SESSION['pending_listing'], $_SESSION['form_errors']);
        redirect(APP_URL . 'index.php?page=add_listing&step=1');
    }
}
