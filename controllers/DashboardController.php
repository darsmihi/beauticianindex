<?php
// ============================================================
// controllers/DashboardController.php
// ============================================================

require_once BASE_PATH . 'models/ListingModel.php';
require_once BASE_PATH . 'models/ServiceModel.php';
require_once BASE_PATH . 'models/CategoryModel.php';
require_once BASE_PATH . 'helpers/UploadHelper.php';

class DashboardController {

    // ── Dashboard index ──────────────────────────────────────
    public function index(): void {
        requireBusiness();
        $userId      = effectiveUserId();
        $listings    = (new ListingModel())->getByUser($userId);
        require_once BASE_PATH . 'models/LeadModel.php';
        $leadSummary = (new LeadModel())->getSummaryForUser($userId);
        require_once BASE_PATH . 'models/ReviewModel.php';
        $ownerReviews = (new ReviewModel())->getByOwner($userId, 40);

        $devPreviewUser = null;
        $devSwitchUsers = [];
        if (isDeveloper()) {
            require_once BASE_PATH . 'models/UserModel.php';
            $um = new UserModel();
            if ($userId !== (int)(currentUser()['user_id'] ?? 0)) {
                $devPreviewUser = $um->findById($userId);
            }
            $devSwitchUsers = $um->getAllWithStatus(false);
        }

        include BASE_PATH . 'views/dashboard/index.php';
    }

    // ── Show edit form ───────────────────────────────────────
    public function showEdit(int $listingId): void {
        requireBusiness();
        $listing    = $this->ownedListing($listingId);
        $services   = (new ServiceModel())->getByListing($listingId);
        $categories = (new CategoryModel())->getAll();
        $formErrors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_errors']);
        include BASE_PATH . 'views/dashboard/edit_listing.php';
    }

    // ── Process update ───────────────────────────────────────
    public function update(int $listingId): void {
        requireBusiness();
        verifyCsrf();
        $listing = $this->ownedListing($listingId);

        $errors     = [];
        $name       = trim($_POST['name']        ?? '');
        $phone      = trim($_POST['phone']       ?? '');
        $ownerPhone = trim($_POST['owner_phone'] ?? '');
        $whatsapp   = trim($_POST['whatsapp']    ?? '');
        $email      = trim($_POST['email']       ?? '');
        $website    = trim($_POST['website']     ?? '');
        $youtube    = trim($_POST['youtube']     ?? '');
        $mapUrl     = trim($_POST['map_url']     ?? '');
        $address    = trim($_POST['address']     ?? '');
        $city       = trim($_POST['city']        ?? '');

        if (strlen($name) < 2)  $errors[] = 'Business name must be at least 2 characters.';
        if (empty($phone))      $errors[] = 'Phone number is required.';
        elseif (!preg_match('/^[\d\+\-\s]+$/', $phone)) $errors[] = 'Invalid phone number format.';
        if ($ownerPhone !== '' && !preg_match('/^[\d\+\-\s]+$/', $ownerPhone)) $errors[] = 'Invalid owner mobile number format.';
        if ($whatsapp !== '' && !preg_match('/^[\d\+\-\s]+$/', $whatsapp)) $errors[] = 'Invalid WhatsApp number format.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if ($website !== '' && !preg_match('#^https?://#i', $website)) $errors[] = 'Website URL must start with http:// or https://.';
        if ($youtube !== '' && !preg_match('#^https?://#i', $youtube)) $errors[] = 'YouTube URL must start with http:// or https://.';
        if ($mapUrl !== '' && !preg_match('#^https?://#i', $mapUrl))   $errors[] = 'Map URL must start with http:// or https://.';
        if (empty($address))    $errors[] = 'Address is required.';
        if (empty($city))       $errors[] = 'City is required.';

        $coords = parseListingCoordinates($_POST['lat'] ?? '', $_POST['lng'] ?? '', $errors);

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=edit_listing&id=' . $listingId);
            return;
        }

        $newlyUploaded      = [];
        $filesToDeleteAfter = [];

        // ── Cover image ──────────────────────────────────────
        $imagePath = $listing['image'];
        if (!empty($_FILES['listing_image']['name']) && $_FILES['listing_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['listing_image'], 'listings', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'img_');
            if (!$r['ok']) {
                $errors[] = 'Cover image: ' . $r['error'];
            } else {
                if (!empty($imagePath) && $imagePath !== $r['path']) {
                    $filesToDeleteAfter[] = $imagePath;
                }
                $imagePath       = $r['path'];
                $newlyUploaded[] = $r['path'];
            }
        }

        // ── Logo ─────────────────────────────────────────────
        $logoPath = $listing['logo'] ?? null;
        if (!empty($_FILES['logo_image']['name']) && $_FILES['logo_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['logo_image'], 'logos', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'logo_');
            if (!$r['ok']) {
                $errors[] = 'Logo: ' . $r['error'];
            } else {
                if (!empty($logoPath) && $logoPath !== $r['path']) {
                    $filesToDeleteAfter[] = $logoPath;
                }
                $logoPath        = $r['path'];
                $newlyUploaded[] = $r['path'];
            }
        }

        // ── Video (remove or replace) ────────────────────────
        $videoPath = $listing['video_path'] ?? null;
        if (!empty($_POST['remove_video']) && $_POST['remove_video'] === '1') {
            if (!empty($videoPath)) {
                $filesToDeleteAfter[] = $videoPath;
            }
            $videoPath = null;
        }
        if (!empty($_FILES['listing_video']['name']) && $_FILES['listing_video']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['listing_video'], 'videos', MIME_VIDEOS, EXT_VIDEOS, MAX_VIDEO_BYTES, 'vid_');
            if (!$r['ok']) {
                $errors[] = 'Video: ' . $r['error'];
            } else {
                if (!empty($videoPath) && $videoPath !== $r['path']) {
                    $filesToDeleteAfter[] = $videoPath;
                }
                $videoPath       = $r['path'];
                $newlyUploaded[] = $r['path'];
            }
        }

        // ── Work photos (same MAX_WORK_PHOTOS cap as Add Listing) ──
        $existingGallery = json_decode($listing['gallery'] ?? '[]', true);
        if (!is_array($existingGallery)) $existingGallery = [];

        $validDeletions = [];
        $maxPhotos      = defined('MAX_WORK_PHOTOS') ? MAX_WORK_PHOTOS : 8;
        $gallery        = processListingGallery(
            $existingGallery,
            $_POST['remove_photos'] ?? [],
            $_FILES['work_photos'] ?? null,
            $maxPhotos,
            $errors,
            $newlyUploaded,
            $validDeletions
        );
        $filesToDeleteAfter = array_merge($filesToDeleteAfter, $validDeletions);
        $galleryJson        = json_encode(array_values($gallery));

        if (!empty($errors)) {
            foreach ($newlyUploaded as $tmpFile) {
                deleteUploadFile($tmpFile);
            }
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=edit_listing&id=' . $listingId);
            return;
        }

        (new ListingModel())->update($listingId, [
            'name'           => $name,
            'display_name'   => trim($_POST['display_name']   ?? ''),
            'applicant_name' => trim($_POST['applicant_name'] ?? ''),
            'specialization' => trim($_POST['specialization'] ?? ''),
            'description'    => trim($_POST['description']    ?? ''),
            'phone'          => $phone,
            'owner_phone'    => $ownerPhone !== '' ? $ownerPhone : ($listing['owner_phone'] ?? ''),
            'whatsapp'       => $whatsapp,
            'address'        => $address,
            'city'           => $city,
            'state'          => trim($_POST['state']          ?? ''),
            'email'          => $email,
            'website'        => $website,
            'instagram'      => ltrim(trim($_POST['instagram'] ?? ''), '@'),
            'facebook'       => ltrim(trim($_POST['facebook']  ?? ''), '@'),
            'telegram'       => ltrim(trim($_POST['telegram']  ?? ''), '@'),
            'youtube'        => $youtube,
            'working_hours'  => trim($_POST['working_hours']  ?? ''),
            'lat'            => $coords['lat'],
            'lng'            => $coords['lng'],
            'map_url'        => $mapUrl,
            'image'          => $imagePath,
            'logo'           => $logoPath,
            'video_path'     => $videoPath,
            'gallery'        => $galleryJson,
        ]);

        // Now that DB update succeeded, safely delete removed/replaced files from disk
        foreach (array_unique($filesToDeleteAfter) as $rPath) {
            if (is_string($rPath) && $rPath !== '') {
                deleteUploadFile($rPath);
            }
        }

        // Save services (name + price)
        $names    = $_POST['service_name']  ?? [];
        $prices   = $_POST['service_price'] ?? [];
        $services = [];
        foreach ($names as $i => $sName) {
            $sName = trim($sName);
            if ($sName !== '') {
                $rawPrice = trim((string)($prices[$i] ?? ''));
                $services[] = [
                    'name'  => $sName,
                    'price' => ($rawPrice !== '' && is_numeric($rawPrice) && (float)$rawPrice >= 0) ? (float)$rawPrice : null,
                ];
            }
        }
        (new ServiceModel())->saveForListing($listingId, $services);

        cacheInvalidateAll();
        flash('Listing updated successfully!', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=dashboard');
    }

    // ── Delete listing ───────────────────────────────────────
    public function delete(int $listingId): void {
        requireBusiness();
        verifyCsrf();
        $listing = $this->ownedListing($listingId); // ownership check
        if ((new ListingModel())->delete($listingId)) {
            if (!empty($listing['image']))      deleteUploadFile($listing['image']);
            if (!empty($listing['logo']))       deleteUploadFile($listing['logo']);
            if (!empty($listing['video_path'])) deleteUploadFile($listing['video_path']);
            $gal = json_decode($listing['gallery'] ?? '[]', true);
            if (is_array($gal)) {
                foreach ($gal as $gPath) {
                    if (is_string($gPath) && $gPath !== '') deleteUploadFile($gPath);
                }
            }
        }
        cacheInvalidateAll();
        flash('Listing deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=dashboard');
    }

    // ── Ownership guard ──────────────────────────────────────
    private function ownedListing(int $listingId): array {
        $lm      = new ListingModel();
        $listing = $lm->getById($listingId);
        $actUid  = effectiveUserId();
        if (!$listing || ((int)$listing['user_id'] !== $actUid && !isDeveloper())) {
            flash('Listing not found or access denied.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=dashboard');
            exit;
        }
        return $listing;
    }
}
