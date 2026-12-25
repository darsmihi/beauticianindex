<?php
// ============================================================
// controllers/AdminController.php
// ============================================================

require_once BASE_PATH . 'models/ListingModel.php';
require_once BASE_PATH . 'models/CategoryModel.php';
require_once BASE_PATH . 'models/ReviewModel.php';
require_once BASE_PATH . 'models/PaymentModel.php';
require_once BASE_PATH . 'models/AdModel.php';
require_once BASE_PATH . 'models/UserModel.php';
require_once BASE_PATH . 'models/ServiceModel.php';
require_once BASE_PATH . 'models/EventModel.php';
require_once BASE_PATH . 'models/PopupModel.php';
require_once BASE_PATH . 'helpers/UploadHelper.php';


class AdminController {

    private function auditLog(string $action, array $ctx = []): void {
        if (class_exists('Logger')) {
            Logger::admin('INFO', $action, $ctx);
        }
    }

    // ── Dashboard overview ────────────────────────────────────
    public function index(): void {
        requireAdmin();
        $lm   = new ListingModel();
        $stats = [
            'total_listings'   => $lm->totalCount(),
            'active_listings'  => $lm->totalCount(STATUS_ACTIVE),
            'pending_listings' => $lm->totalCount(STATUS_PENDING),
            'total_users'      => count((new UserModel())->getAll()),
            'total_popups'     => count((new PopupModel())->getAll()),
        ];
        include BASE_PATH . 'views/admin/index.php';
    }

    // ── Users Management ──────────────────────────────────────
    public function users(): void {
        requireAdmin();
        $users = (new UserModel())->getAllWithStatus(isDeveloper());
        include BASE_PATH . 'views/admin/users.php';
    }

    // ── Developer-Only: Switch User Dashboard Preview ─────────
    public function devSwitchUser(): void {
        requireAdmin();
        requireDeveloper();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            redirect(APP_URL . 'index.php?page=admin');
            return;
        }
        verifyCsrf();

        $targetUid = (int)($_POST['target_user_id'] ?? 0);
        $returnTo  = (string)($_POST['return_to'] ?? 'dashboard');

        if ($targetUid <= 0) {
            unset($_SESSION['dev_view_as_uid']);
            flash('Returned to your own account view.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=' . ($returnTo === 'admin' ? 'admin' : 'dashboard'));
            return;
        }

        $target = (new UserModel())->findById($targetUid);
        if (!$target || ($target['role'] ?? '') === ROLE_ADMIN) {
            flash('Selected user cannot be previewed.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_users');
            return;
        }

        $_SESSION['dev_view_as_uid'] = $targetUid;
        $this->auditLog('Developer previewed user dashboard', ['target_uid' => $targetUid]);
        flash('Developer Preview: Viewing dashboard as ' . h($target['name'] ?? 'User') . ' (' . h($target['email'] ?? '') . ').', FLASH_INFO);
        redirect(APP_URL . 'index.php?page=dashboard');
    }

    // ── Listings management ───────────────────────────────────
    public function listings(): void {
        requireAdmin();
        $page          = max(1, (int)($_GET['p'] ?? 1));
        $allowedStatus = [STATUS_ACTIVE, STATUS_PENDING, STATUS_DISABLED];
        $statusFilter  = in_array($_GET['status'] ?? '', $allowedStatus, true) ? (string)$_GET['status'] : '';
        $filters       = $statusFilter !== '' ? ['status' => $statusFilter] : [];

        $lm         = new ListingModel();
        $listings   = $lm->getAll($filters, $page);
        $total      = $lm->totalCount($statusFilter);
        $totalPages = max(1, (int)ceil($total / PER_PAGE));
        include BASE_PATH . 'views/admin/listings.php';
    }

    public function toggleFeatured(int $id): void {
        requireAdmin();
        verifyCsrf();
        (new ListingModel())->toggleFeatured($id);
        $this->auditLog('Listing featured toggled', ['listing_id' => $id]);
        cacheInvalidateAll();
        flash('Featured status updated.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_listings');
    }

    public function toggleStatus(int $id): void {
        requireAdmin();
        verifyCsrf();
        (new ListingModel())->toggleStatus($id);
        $this->auditLog('Listing status toggled', ['listing_id' => $id]);
        cacheInvalidateAll();
        flash('Listing status updated.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_listings');
    }

    public function deleteListing(int $id): void {
        requireAdmin();
        verifyCsrf();
        $lm = new ListingModel();
        $listing = $lm->getById($id);
        if ($listing && $lm->delete($id)) {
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
        $this->auditLog('Listing deleted', ['listing_id' => $id, 'name' => $listing['name'] ?? null]);
        cacheInvalidateAll();
        flash('Listing deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_listings');
    }

    // ── Admin: Edit Listing ───────────────────────────────────
    public function showEditListing(int $id): void {
        requireAdmin();
        $listing    = (new ListingModel())->getById($id);
        if (!$listing) { flash('Listing not found.', FLASH_ERROR); redirect(APP_URL . 'index.php?page=admin_listings'); return; }
        $categories = (new CategoryModel())->getAll();
        $services   = (new ServiceModel())->getByListing($id);
        $formErrors = $_SESSION['form_errors'] ?? []; unset($_SESSION['form_errors']);
        include BASE_PATH . 'views/admin/edit_listing.php';
    }

    public function updateListing(int $id): void {
        requireAdmin();
        verifyCsrf();

        $name       = trim($_POST['name']        ?? '');
        $catId      = (int)($_POST['category_id'] ?? 0);
        $email      = trim($_POST['email']       ?? '');
        $phone      = trim($_POST['phone']       ?? '');
        $ownerPhone = trim($_POST['owner_phone'] ?? '');
        $whatsapp   = trim($_POST['whatsapp']    ?? '');
        $website    = trim($_POST['website']     ?? '');
        $youtube    = trim($_POST['youtube']     ?? '');
        $mapUrl     = trim($_POST['map_url']     ?? '');
        $errors     = [];
        if (strlen($name) < 2) $errors[] = 'Name is required.';
        if ($catId === 0)      $errors[] = 'Please select a category.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if ($phone !== '' && !preg_match('/^[\d\+\-\s]+$/', $phone)) $errors[] = 'Invalid phone number format.';
        if ($ownerPhone !== '' && !preg_match('/^[\d\+\-\s]+$/', $ownerPhone)) $errors[] = 'Invalid owner mobile format.';
        if ($whatsapp !== '' && !preg_match('/^[\d\+\-\s]+$/', $whatsapp)) $errors[] = 'Invalid WhatsApp number format.';
        if ($website !== '' && !preg_match('#^https?://#i', $website)) $errors[] = 'Website URL must start with http:// or https://.';
        if ($youtube !== '' && !preg_match('#^https?://#i', $youtube)) $errors[] = 'YouTube URL must start with http:// or https://.';
        if ($mapUrl !== '' && !preg_match('#^https?://#i', $mapUrl))   $errors[] = 'Map URL must start with http:// or https://.';

        $coords = parseListingCoordinates($_POST['lat'] ?? '', $_POST['lng'] ?? '', $errors);

        $existing = (new ListingModel())->getById($id);
        if (!$existing) {
            flash('Listing not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_listings');
            return;
        }

        $newlyUploaded      = [];
        $filesToDeleteAfter = [];

        // ── Cover image ─────────────────────────────────────
        $imagePath = $existing['image'] ?? null;
        if (!empty($_FILES['listing_image']['name']) && $_FILES['listing_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['listing_image'], 'listings', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'img_');
            if (!$r['ok']) {
                $errors[] = 'Cover image: ' . $r['error'];
            } else {
                if (!empty($imagePath) && $imagePath !== $r['path']) $filesToDeleteAfter[] = $imagePath;
                $imagePath       = $r['path'];
                $newlyUploaded[] = $r['path'];
            }
        }

        // ── Logo ────────────────────────────────────────────
        $logoPath = $existing['logo'] ?? null;
        if (!empty($_FILES['logo_image']['name']) && $_FILES['logo_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['logo_image'], 'logos', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'logo_');
            if (!$r['ok']) {
                $errors[] = 'Logo: ' . $r['error'];
            } else {
                if (!empty($logoPath) && $logoPath !== $r['path']) $filesToDeleteAfter[] = $logoPath;
                $logoPath        = $r['path'];
                $newlyUploaded[] = $r['path'];
            }
        }

        // ── Video (remove or replace) ───────────────────────
        $videoPath = $existing['video_path'] ?? null;
        if (!empty($_POST['remove_video']) && $_POST['remove_video'] === '1') {
            if (!empty($videoPath)) $filesToDeleteAfter[] = $videoPath;
            $videoPath = null;
        }
        if (!empty($_FILES['listing_video']['name']) && $_FILES['listing_video']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['listing_video'], 'videos', MIME_VIDEOS, EXT_VIDEOS, MAX_VIDEO_BYTES, 'vid_');
            if (!$r['ok']) {
                $errors[] = 'Video: ' . $r['error'];
            } else {
                if (!empty($videoPath) && $videoPath !== $r['path']) $filesToDeleteAfter[] = $videoPath;
                $videoPath       = $r['path'];
                $newlyUploaded[] = $r['path'];
            }
        }

        // ── Work photos (incremental add/remove up to MAX_WORK_PHOTOS) ─
        $existingGallery = json_decode($existing['gallery'] ?? '[]', true);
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
            redirect(APP_URL . 'index.php?page=admin_edit_listing&id=' . $id);
            return;
        }

        $updateData = [
            'category_id'    => $catId,
            'name'           => $name,
            'display_name'   => array_key_exists('display_name', $_POST) ? trim((string)$_POST['display_name']) : ($existing['display_name'] ?? ''),
            'applicant_name' => array_key_exists('applicant_name', $_POST) ? trim((string)$_POST['applicant_name']) : ($existing['applicant_name'] ?? ''),
            'specialization' => array_key_exists('specialization', $_POST) ? trim((string)$_POST['specialization']) : ($existing['specialization'] ?? ''),
            'description'    => trim($_POST['description']    ?? ''),
            'address'        => trim($_POST['address']        ?? ''),
            'city'           => trim($_POST['city']           ?? ''),
            'state'          => trim($_POST['state']          ?? ''),
            'phone'          => $phone,
            'owner_phone'    => array_key_exists('owner_phone', $_POST) ? $ownerPhone : ($existing['owner_phone'] ?? ''),
            'whatsapp'       => $whatsapp,
            'email'          => $email,
            'website'        => $website,
            'instagram'      => ltrim(trim($_POST['instagram'] ?? ''), '@'),
            'facebook'       => ltrim(trim($_POST['facebook']  ?? ''), '@'),
            'telegram'       => ltrim(trim($_POST['telegram']  ?? ''), '@'),
            'youtube'        => $youtube,
            'working_hours'  => trim($_POST['working_hours']  ?? ''),
            'map_url'        => $mapUrl,
            'lat'            => $coords['lat'],
            'lng'            => $coords['lng'],
            'status'         => in_array($_POST['status'] ?? '', ['active','pending','disabled']) ? $_POST['status'] : 'active',
            'is_featured'    => isset($_POST['is_featured']) ? 1 : 0,
            'image'          => $imagePath,
            'logo'           => $logoPath,
            'video_path'     => $videoPath,
            'gallery'        => $galleryJson,
        ];
        // Preserve existing subscription dates unless explicitly supplied in POST
        if (array_key_exists('start_date', $_POST)) {
            $updateData['start_date'] = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        }
        if (array_key_exists('end_date', $_POST)) {
            $updateData['end_date'] = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        }
        (new ListingModel())->update($id, $updateData);

        foreach (array_unique($filesToDeleteAfter) as $oldFile) {
            if (is_string($oldFile) && $oldFile !== '') {
                deleteUploadFile($oldFile);
            }
        }

        // Re-sync services
        $names  = $_POST['service_name']  ?? [];
        $prices = $_POST['service_price'] ?? [];
        $svcs   = [];
        foreach ($names as $i => $sn) {
            if (trim($sn) !== '') {
                $rawPrice = trim((string)($prices[$i] ?? ''));
                $svcs[] = [
                    'name'  => trim($sn),
                    'price' => ($rawPrice !== '' && is_numeric($rawPrice) && (float)$rawPrice >= 0) ? (float)$rawPrice : null,
                ];
            }
        }
        (new ServiceModel())->saveForListing($id, $svcs);

        $this->auditLog('Listing updated', ['listing_id' => $id, 'name' => $name, 'status' => $updateData['status']]);
        cacheInvalidateAll();
        flash('Listing updated successfully.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_listings');
    }

    // ── Developer Only: Add Listing (Shops / Events / Direct) ───
    public function showAddListing(): void {
        requireAdmin();
        requireDeveloper();
        $categories = (new CategoryModel())->getAll();
        include BASE_PATH . 'views/admin/add_listing.php';
    }

    public function addListing(): void {
        requireAdmin();
        requireDeveloper();
        verifyCsrf();

        $name       = trim($_POST['listing_name']   ?? '');
        $display    = trim($_POST['display_name']   ?? '');
        $appName    = trim($_POST['applicant_name'] ?? '');
        $spec       = trim($_POST['specialization'] ?? '');
        $catId      = (int)($_POST['category_id']   ?? 0);
        $desc       = trim($_POST['description']    ?? '');
        $phone      = trim($_POST['phone']          ?? '');
        $ownerPhone = trim($_POST['owner_phone']    ?? '');
        $whatsapp   = trim($_POST['whatsapp']       ?? $phone);
        $address    = trim($_POST['address']        ?? '');
        $city       = trim($_POST['city']           ?? '');
        $email      = trim($_POST['business_email'] ?? '');
        $website    = trim($_POST['website']        ?? '');
        $youtube    = trim($_POST['youtube']        ?? '');
        $mapUrl     = trim($_POST['map_url']        ?? '');
        $errors     = [];

        if (strlen($name) < 3) $errors[] = 'Name too short.';
        if ($catId === 0)      $errors[] = 'Select a category.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if ($phone !== '' && !preg_match('/^[\d\+\-\s]+$/', $phone)) $errors[] = 'Invalid phone number format.';
        if ($ownerPhone !== '' && !preg_match('/^[\d\+\-\s]+$/', $ownerPhone)) $errors[] = 'Invalid owner mobile format.';
        if ($whatsapp !== '' && !preg_match('/^[\d\+\-\s]+$/', $whatsapp)) $errors[] = 'Invalid WhatsApp format.';
        if ($website !== '' && !preg_match('#^https?://#i', $website)) $errors[] = 'Website URL must start with http:// or https://.';
        if ($youtube !== '' && !preg_match('#^https?://#i', $youtube)) $errors[] = 'YouTube URL must start with http:// or https://.';
        if ($mapUrl !== '' && !preg_match('#^https?://#i', $mapUrl))   $errors[] = 'Map URL must start with http:// or https://.';

        $coords = parseListingCoordinates($_POST['lat'] ?? '', $_POST['lng'] ?? '', $errors);

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=admin_add_listing');
            return;
        }

        $newlyUploaded = [];

        // Cover image upload
        $imagePath = null;
        if (!empty($_FILES['listing_image']['name']) && $_FILES['listing_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['listing_image'], 'listings', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'img_');
            if ($r['ok']) {
                $imagePath       = $r['path'];
                $newlyUploaded[] = $r['path'];
            } else {
                $errors[] = 'Cover image: ' . $r['error'];
            }
        }

        // Logo upload
        $logoPath = null;
        if (!empty($_FILES['logo_image']['name']) && $_FILES['logo_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['logo_image'], 'logos', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'logo_');
            if ($r['ok']) {
                $logoPath        = $r['path'];
                $newlyUploaded[] = $r['path'];
            } else {
                $errors[] = 'Logo: ' . $r['error'];
            }
        }

        // Video upload
        $videoPath = null;
        if (!empty($_FILES['listing_video']['name']) && $_FILES['listing_video']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['listing_video'], 'videos', MIME_VIDEOS, EXT_VIDEOS, MAX_VIDEO_BYTES, 'vid_');
            if ($r['ok']) {
                $videoPath       = $r['path'];
                $newlyUploaded[] = $r['path'];
            } else {
                $errors[] = 'Video: ' . $r['error'];
            }
        }

        // Work photos up to MAX_WORK_PHOTOS
        $validRemovals = [];
        $maxPhotos     = defined('MAX_WORK_PHOTOS') ? MAX_WORK_PHOTOS : 8;
        $gallery       = processListingGallery(
            [],
            [],
            $_FILES['work_photos'] ?? null,
            $maxPhotos,
            $errors,
            $newlyUploaded,
            $validRemovals
        );

        if (!empty($errors)) {
            foreach ($newlyUploaded as $tmpFile) {
                deleteUploadFile($tmpFile);
            }
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=admin_add_listing');
            return;
        }

        $lm        = new ListingModel();
        $listingId = $lm->create([
            'user_id'       => null,
            'category_id'   => $catId,
            'name'          => $name,
            'display_name'  => $display !== '' ? $display : $name,
            'applicant_name'=> $appName,
            'specialization'=> $spec,
            'description'   => $desc,
            'phone'         => $phone,
            'owner_phone'   => $ownerPhone !== '' ? $ownerPhone : $phone,
            'whatsapp'      => $whatsapp,
            'address'       => $address,
            'city'          => $city,
            'state'         => trim($_POST['state']          ?? ''),
            'map_url'       => $mapUrl,
            'lat'           => $coords['lat'],
            'lng'           => $coords['lng'],
            'email'         => $email,
            'website'       => $website,
            'working_hours' => trim($_POST['working_hours']  ?? ''),
            'instagram'     => ltrim(trim($_POST['instagram'] ?? ''), '@'),
            'facebook'      => ltrim(trim($_POST['facebook']  ?? ''), '@'),
            'telegram'      => ltrim(trim($_POST['telegram']  ?? ''), '@'),
            'youtube'       => $youtube,
            'image'         => $imagePath,
            'logo'          => $logoPath,
            'video_path'    => $videoPath,
            'gallery'       => $gallery,
        ]);

        // Services
        $names  = $_POST['service_name']  ?? [];
        $prices = $_POST['service_price'] ?? [];
        $svcs   = [];
        foreach ($names as $i => $sn) {
            if (trim($sn) !== '') {
                $rawPrice = trim((string)($prices[$i] ?? ''));
                $svcs[] = [
                    'name'  => trim($sn),
                    'price' => ($rawPrice !== '' && is_numeric($rawPrice) && (float)$rawPrice >= 0) ? (float)$rawPrice : null,
                ];
            }
        }
        if (!empty($svcs)) (new ServiceModel())->saveForListing($listingId, $svcs);

        $this->auditLog('Listing added by admin', ['listing_id' => $listingId, 'name' => $name]);
        cacheInvalidateAll();
        flash('Listing added successfully!', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_listings');
    }

    // ── Payment Report ────────────────────────────────────────
    public function paymentReport(): void {
        requireAdmin();
        $filters = [
            'date_from'      => trim($_GET['date_from']      ?? ''),
            'date_to'        => trim($_GET['date_to']        ?? ''),
            'payment_status' => trim($_GET['payment_status'] ?? ''),
            'listing_status' => trim($_GET['listing_status'] ?? ''),
            'category_id'    => (int)($_GET['category_id']   ?? 0) ?: '',
            'search'         => trim($_GET['search']         ?? ''),
            'sort'           => trim($_GET['sort']           ?? 'date'),
            'dir'            => trim($_GET['dir']            ?? 'DESC'),
        ];
        // Remove empty filters so buildReportWhere ignores them
        $filters = array_filter($filters, fn($v) => $v !== '' && $v !== 0);

        $perPage    = 25;
        $page       = max(1, (int)($_GET['p'] ?? 1));
        $pm         = new PaymentModel();
        $payments   = $pm->reportData($filters, $page, $perPage);
        $total      = $pm->countReport($filters);
        $stats      = $pm->reportStats($filters);
        $totalPages = (int)ceil($total / $perPage);
        $categories = (new CategoryModel())->getAll();
        include BASE_PATH . 'views/admin/payment_report.php';
    }

    // ── Categories ────────────────────────────────────────────
    public function categories(): void {
        requireAdmin();
        $categories = (new CategoryModel())->getAll();
        include BASE_PATH . 'views/admin/categories.php';
    }

    public function addCategory(): void {
        requireAdmin();
        verifyCsrf();
        $name = trim($_POST['cat_name'] ?? '');
        if (strlen($name) < 2) { flash('Category name too short.', FLASH_ERROR); redirect(APP_URL . 'index.php?page=admin_categories'); return; }
        (new CategoryModel())->create([
            'name'        => $name,
            'icon'        => trim($_POST['cat_icon'] ?? 'bi-stars'),
            'description' => trim($_POST['cat_desc'] ?? ''),
            'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        ]);
        $this->auditLog('Category added', ['name' => $name]);
        cacheInvalidateAll();
        flash('Category added.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_categories');
    }

    public function deleteCategory(int $id): void {
        requireAdmin();
        verifyCsrf();
        if ((new CategoryModel())->countListings($id) > 0) {
            flash('Cannot delete: category has active listings.', FLASH_ERROR);
        } else {
            (new CategoryModel())->delete($id);
            $this->auditLog('Category deleted', ['category_id' => $id]);
            cacheInvalidateAll();
            flash('Category deleted.', FLASH_SUCCESS);
        }
        redirect(APP_URL . 'index.php?page=admin_categories');
    }

    // ── Pop Ups ───────────────────────────────────────────────
    public function popups(): void {
        requireAdmin();
        $popups = (new PopupModel())->getAll();
        include BASE_PATH . 'views/admin/popups.php';
    }

    public function handlePopupAction(): void {
        requireAdmin();
        verifyCsrf();
        $action = $_POST['action'] ?? '';
        $pm = new PopupModel();

        if ($action === 'create') {
            $data = [
                'title' => trim($_POST['title'] ?? 'Popup'),
                'link' => trim($_POST['link'] ?? ''),
                'whatsapp_number' => trim($_POST['whatsapp_number'] ?? ''),
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ];

            if (empty($_FILES['popup_image']['name']) || $_FILES['popup_image']['error'] !== UPLOAD_ERR_OK) {
                flash('Please select an image for the popup.', FLASH_ERROR);
            } else {
                $r = uploadFile($_FILES['popup_image'], 'popups', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'popup_');
                if (!$r['ok']) {
                    flash('Image upload failed: ' . $r['error'], FLASH_ERROR);
                } else {
                    $data['image'] = $r['path'];
                    $pm->create($data);
                    cacheInvalidateAll();
                    flash('Pop Up created successfully.', FLASH_SUCCESS);
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $popup = $pm->getById($id);
            if ($popup) {
                // Remove image safely inside UPLOAD_PATH
                if (!empty($popup['image'])) {
                    deleteUploadFile($popup['image']);
                }
                $pm->delete($id);
                cacheInvalidateAll();
                flash('Pop Up deleted.', FLASH_SUCCESS);
            }
        } elseif ($action === 'toggle_active') {
            $id = (int)($_POST['id'] ?? 0);
            $popup = $pm->getById($id);
            if ($popup) {
                $newStatus = $popup['is_active'] ? 0 : 1;
                $pm->toggleActive($id, $newStatus);
                cacheInvalidateAll();
                flash('Pop Up status updated.', FLASH_SUCCESS);
            }
        }

        redirect(APP_URL . 'index.php?page=admin_popups');
    }

    // ── Reviews ───────────────────────────────────────────────
    public function reviews(): void {
        requireAdmin();
        $page      = max(1, (int)($_GET['p'] ?? 1));
        $rm        = new ReviewModel();
        $reviews   = $rm->getAll($page);
        $spamCount = $rm->countBotReviews();
        include BASE_PATH . 'views/admin/reviews.php';
    }

    public function purgeSpamReviews(): void {
        requireAdmin();
        verifyCsrf();
        $deleted = (new ReviewModel())->purgeBotReviews();
        $this->auditLog('Purged bot/spam reviews', ['deleted_count' => $deleted]);
        cacheInvalidateAll();
        flash($deleted > 0
            ? "Removed {$deleted} unwanted bot/spam review(s) permanently."
            : 'No bot/spam reviews found in database.',
            $deleted > 0 ? FLASH_SUCCESS : FLASH_INFO
        );
        redirect(APP_URL . 'index.php?page=admin_reviews');
    }

    public function approveReview(int $id): void {
        requireAdmin();
        verifyCsrf();
        (new ReviewModel())->approve($id);
        cacheInvalidateAll();
        flash('Review approved and published.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_reviews');
    }

    public function deleteReview(int $id): void {
        requireAdmin();
        verifyCsrf();
        (new ReviewModel())->delete($id);
        $this->auditLog('Review deleted', ['review_id' => $id]);
        cacheInvalidateAll();
        flash('Review deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_reviews');
    }

    // ── Ads (Carousel) ────────────────────────────────────────
    public function ads(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/SettingsModel.php';
        $ads             = (new AdModel())->getAll();
        $carouselEnabled = (int)(new SettingsModel())->get('carousel_enabled', '1');
        include BASE_PATH . 'views/admin/ads.php';
    }

    public function addAd(): void {
        requireAdmin();
        verifyCsrf();
        if (empty($_FILES['ad_image']['name']) || $_FILES['ad_image']['error'] === UPLOAD_ERR_NO_FILE) {
            flash('Please upload an image.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_ads');
            return;
        }

        // Desktop image (JPG, PNG, WEBP, GIF)
        $r = uploadFile($_FILES['ad_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'ad_');
        if (!$r['ok']) {
            flash('Image upload failed: ' . $r['error'], FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_ads');
            return;
        }
        $imagePath = $r['path'];

        // Optional mobile image
        $mobilePath = null;
        if (!empty($_FILES['ad_mobile_image']['name']) && $_FILES['ad_mobile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $mr = uploadFile($_FILES['ad_mobile_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'adm_');
            if ($mr['ok']) {
                $mobilePath = $mr['path'];
            }
        }

        (new AdModel())->create([
            'title'        => trim($_POST['ad_title']       ?? ''),
            'description'  => trim($_POST['ad_description'] ?? ''),
            'image'        => $imagePath,
            'mobile_image' => $mobilePath,
            'link'         => trim($_POST['ad_link']        ?? ''),
            'cta_text'     => trim($_POST['cta_text']       ?? ''),
            'cta_url'      => trim($_POST['cta_url']        ?? ''),
            'is_active'    => isset($_POST['is_active']) ? 1 : 0,
            'sort_order'   => (int)($_POST['sort_order']    ?? 0),
        ]);
        cacheInvalidateAll();
        flash('Ad added successfully.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_ads');
    }

    public function deleteAd(int $id): void {
        requireAdmin();
        verifyCsrf();
        $am = new AdModel();
        $ad = $am->getById($id);
        $am->delete($id);
        if ($ad && !empty($ad['image'])) {
            deleteUploadFile($ad['image']);
        }
        if ($ad && !empty($ad['mobile_image'])) {
            deleteUploadFile($ad['mobile_image']);
        }
        $this->auditLog('Ad deleted', ['ad_id' => $id]);
        cacheInvalidateAll();
        flash('Ad deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_ads');
    }

    public function toggleAd(int $id): void {
        requireAdmin();
        verifyCsrf();
        (new AdModel())->toggleActive($id);
        $this->auditLog('Ad toggled', ['ad_id' => $id]);
        cacheInvalidateAll();
        redirect(APP_URL . 'index.php?page=admin_ads');
    }

    public function toggleCarousel(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/SettingsModel.php';
        $sm      = new SettingsModel();
        $current = (int)$sm->get('carousel_enabled', '1');
        $sm->set('carousel_enabled', $current ? '0' : '1');
        cacheInvalidateAll();
        redirect(APP_URL . 'index.php?page=admin_ads');
    }

    public function editAd(int $id): void {
        requireAdmin();
        $ad = (new AdModel())->getById($id);
        if (!$ad) {
            flash('Ad not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_ads');
            return;
        }
        include BASE_PATH . 'views/admin/edit_ad.php';
    }

    public function saveAd(int $id): void {
        requireAdmin();
        verifyCsrf();
        $am       = new AdModel();
        $existing = $am->getById($id);
        if (!$existing) {
            flash('Ad not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_ads');
            return;
        }

        // Desktop image replacement
        $imagePath = $existing['image'];
        if (!empty($_FILES['ad_image']['name']) && $_FILES['ad_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['ad_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'ad_');
            if ($r['ok']) {
                $imagePath = $r['path'];
                deleteUploadFile($existing['image'] ?? null);
            } else {
                flash('Desktop image error: ' . $r['error'], FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_edit_ad&id=' . $id);
                return;
            }
        }

        // Mobile image replacement
        $mobilePath = $existing['mobile_image'] ?? null;
        if (!empty($_FILES['ad_mobile_image']['name']) && $_FILES['ad_mobile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $mr = uploadFile($_FILES['ad_mobile_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'adm_');
            if ($mr['ok']) {
                if (!empty($existing['mobile_image'])) deleteUploadFile($existing['mobile_image']);
                $mobilePath = $mr['path'];
            } else {
                flash('Mobile image error: ' . $mr['error'], FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_edit_ad&id=' . $id);
                return;
            }
        }
        // Allow removing mobile image
        if (isset($_POST['remove_mobile_image']) && $_POST['remove_mobile_image'] === '1') {
            if (!empty($existing['mobile_image'])) deleteUploadFile($existing['mobile_image']);
            $mobilePath = null;
        }

        $am->update($id, [
            'title'        => trim($_POST['ad_title']       ?? ''),
            'description'  => trim($_POST['ad_description'] ?? ''),
            'image'        => $imagePath,
            'mobile_image' => $mobilePath,
            'link'         => trim($_POST['ad_link']        ?? ''),
            'cta_text'     => trim($_POST['cta_text']       ?? ''),
            'cta_url'      => trim($_POST['cta_url']        ?? ''),
            'is_active'    => isset($_POST['is_active']) ? 1 : 0,
            'sort_order'   => (int)($_POST['sort_order']    ?? 0),
        ]);
        cacheInvalidateAll();
        flash('Ad updated successfully.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_ads');
    }

    public function updateAdOrder(): void {
        requireAdmin();
        header('Content-Type: application/json');
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        if (!verifyCsrfJson((string)($data['csrf_token'] ?? ''))) {
            echo json_encode(['ok' => false, 'error' => 'Invalid security token or method']);
            exit;
        }
        if (isset($data['id'], $data['order'])) {
            (new AdModel())->updateOrder((int)$data['id'], max(0, (int)$data['order']));
            cacheInvalidateAll();
            echo json_encode(['ok' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing id or order']);
        }
        exit;
    }

    // ── Advanced Ads (Home Center Carousel) ─────────────────────
    public function advancedAds(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        $ads = (new AdvancedAdModel())->getAll();
        include BASE_PATH . 'views/admin/advanced_ads.php';
    }

    public function addAdvancedAd(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        
        if (empty($_FILES['ad_image']['name']) || $_FILES['ad_image']['error'] === UPLOAD_ERR_NO_FILE) {
            flash('Please upload an image.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_advanced_ads');
            return;
        }

        $r = uploadFile($_FILES['ad_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'adv_');
        if (!$r['ok']) {
            flash('Image upload failed: ' . $r['error'], FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_advanced_ads');
            return;
        }
        $imagePath = $r['path'];

        $mobilePath = null;
        if (!empty($_FILES['ad_mobile_image']['name']) && $_FILES['ad_mobile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $mr = uploadFile($_FILES['ad_mobile_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'advm_');
            if ($mr['ok']) {
                $mobilePath = $mr['path'];
            }
        }

        (new AdvancedAdModel())->create([
            'image'        => $imagePath,
            'mobile_image' => $mobilePath,
            'link'         => trim($_POST['ad_link']        ?? ''),
            'is_active'    => isset($_POST['is_active']) ? 1 : 0,
            'sort_order'   => (int)($_POST['sort_order']    ?? 0),
        ]);
        cacheInvalidateAll();
        flash('Ad added successfully.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_advanced_ads');
    }

    public function deleteAdvancedAd(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        $am = new AdvancedAdModel();
        $ad = $am->getById($id);
        $am->delete($id);
        if ($ad && !empty($ad['image'])) {
            deleteUploadFile($ad['image']);
        }
        if ($ad && !empty($ad['mobile_image'])) {
            deleteUploadFile($ad['mobile_image']);
        }
        $this->auditLog('Advanced ad deleted', ['ad_id' => $id]);
        cacheInvalidateAll();
        flash('Ad deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_advanced_ads');
    }

    public function toggleAdvancedAd(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        (new AdvancedAdModel())->toggleActive($id);
        $this->auditLog('Advanced ad toggled', ['ad_id' => $id]);
        cacheInvalidateAll();
        redirect(APP_URL . 'index.php?page=admin_advanced_ads');
    }

    public function editAdvancedAd(int $id): void {
        requireAdmin();
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        $ad = (new AdvancedAdModel())->getById($id);
        if (!$ad) {
            flash('Ad not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_advanced_ads');
            return;
        }
        include BASE_PATH . 'views/admin/edit_advanced_ad.php';
    }

    public function saveAdvancedAd(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        $am       = new AdvancedAdModel();
        $existing = $am->getById($id);
        if (!$existing) {
            flash('Ad not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_advanced_ads');
            return;
        }

        $imagePath = $existing['image'];
        if (!empty($_FILES['ad_image']['name']) && $_FILES['ad_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['ad_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'adv_');
            if ($r['ok']) {
                $imagePath = $r['path'];
                deleteUploadFile($existing['image'] ?? null);
            } else {
                flash('Desktop image error: ' . $r['error'], FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_edit_advanced_ad&id=' . $id);
                return;
            }
        }

        $mobilePath = $existing['mobile_image'] ?? null;
        if (!empty($_FILES['ad_mobile_image']['name']) && $_FILES['ad_mobile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $mr = uploadFile($_FILES['ad_mobile_image'], 'ads', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'advm_');
            if ($mr['ok']) {
                if (!empty($existing['mobile_image'])) deleteUploadFile($existing['mobile_image']);
                $mobilePath = $mr['path'];
            } else {
                flash('Mobile image error: ' . $mr['error'], FLASH_ERROR);
                redirect(APP_URL . 'index.php?page=admin_edit_advanced_ad&id=' . $id);
                return;
            }
        }
        if (isset($_POST['remove_mobile_image']) && $_POST['remove_mobile_image'] === '1') {
            if (!empty($existing['mobile_image'])) deleteUploadFile($existing['mobile_image']);
            $mobilePath = null;
        }

        $am->update($id, [
            'image'        => $imagePath,
            'mobile_image' => $mobilePath,
            'link'         => trim($_POST['ad_link']        ?? ''),
            'is_active'    => isset($_POST['is_active']) ? 1 : 0,
            'sort_order'   => (int)($_POST['sort_order']    ?? 0),
        ]);
        cacheInvalidateAll();
        flash('Ad updated successfully.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_advanced_ads');
    }

    // ── Events ────────────────────────────────────────────────
    public function events(): void {
        requireAdmin();
        $events = (new EventModel())->getAll();
        $errors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_errors']);
        include BASE_PATH . 'views/admin/events.php';
    }

    public function addEvent(): void {
        requireAdmin();
        verifyCsrf();

        $name  = trim($_POST['event_name']        ?? '');
        $price = trim($_POST['event_price']       ?? 'Free');
        $link  = trim($_POST['event_link']        ?? '');
        $errors = [];

        if (strlen($name) < 2)   $errors[] = 'Event name is required.';
        if (empty($price))       $errors[] = 'Price is required (use "Free" if no charge).';
        if (empty($link))        $errors[] = 'Registration/info link is required.';

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=admin_events');
            return;
        }

        // Image upload via secure UploadHelper
        $imagePath = null;
        if (!empty($_FILES['event_image']['name']) && $_FILES['event_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['event_image'], 'events', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'ev_');
            if ($r['ok']) {
                $imagePath = $r['path'];
            }
        }

        // Build other_socials JSON
        $platforms = $_POST['social_platform'] ?? [];
        $socialUrls = $_POST['social_url']     ?? [];
        $otherSocials = [];
        foreach ($platforms as $i => $pname) {
            $pname = trim($pname);
            $purl  = trim($socialUrls[$i] ?? '');
            if ($pname !== '' && $purl !== '') {
                $otherSocials[] = ['platform' => $pname, 'url' => $purl];
            }
        }

        (new EventModel())->create([
            'name'         => $name,
            'description'  => trim($_POST['event_description'] ?? ''),
            'price'        => $price,
            'event_link'   => $link,
            'image'        => $imagePath,
            'event_date'   => trim($_POST['event_date']  ?? ''),
            'venue'        => trim($_POST['event_venue'] ?? ''),
            'whatsapp'     => trim($_POST['whatsapp']    ?? ''),
            'instagram'    => trim($_POST['instagram']   ?? ''),
            'facebook'     => trim($_POST['facebook']    ?? ''),
            'youtube'      => trim($_POST['youtube']     ?? ''),
            'other_socials'=> !empty($otherSocials) ? json_encode($otherSocials) : null,
            'sort_order'   => (int)($_POST['sort_order'] ?? 0),
        ]);

        cacheInvalidateAll();
        flash('Event added successfully!', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_events');
    }

    public function toggleEvent(int $id): void {
        requireAdmin();
        verifyCsrf();
        (new EventModel())->toggleStatus($id);
        $this->auditLog('Event toggled', ['event_id' => $id]);
        cacheInvalidateAll();
        flash('Event status updated.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_events');
    }

    public function deleteEvent(int $id): void {
        requireAdmin();
        verifyCsrf();
        (new EventModel())->delete($id);
        $this->auditLog('Event deleted', ['event_id' => $id]);
        cacheInvalidateAll();
        flash('Event deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_events');
    }

    public function showEditEvent(int $id): void {
        requireAdmin();
        $event = (new EventModel())->getById($id);
        if (!$event) {
            flash('Event not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_events');
            return;
        }
        $formErrors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_errors']);
        include BASE_PATH . 'views/admin/edit_event.php';
    }

    public function updateEvent(int $id): void {
        requireAdmin();
        verifyCsrf();
        $em = new EventModel();
        $existing = $em->getById($id);
        if (!$existing) {
            flash('Event not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_events');
            return;
        }

        $name   = trim($_POST['event_name']  ?? '');
        $price  = trim($_POST['event_price'] ?? 'Free');
        $link   = trim($_POST['event_link']  ?? '');
        $errors = [];

        if (strlen($name) < 2) $errors[] = 'Event name is required.';
        if (empty($price))     $errors[] = 'Price is required.';
        if (empty($link))      $errors[] = 'Link is required.';

        $imagePath = $existing['image'];
        if (!empty($_FILES['event_image']['name']) && $_FILES['event_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['event_image'], 'events', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'ev_');
            if ($r['ok']) {
                $imagePath = $r['path'];
                // Delete old safely inside UPLOAD_PATH
                if (!empty($existing['image'])) {
                    deleteUploadFile($existing['image']);
                }
            }
        }

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=admin_edit_event&id=' . $id);
            return;
        }

        // Build other_socials JSON
        $platforms = $_POST['social_platform'] ?? [];
        $socialUrls = $_POST['social_url']     ?? [];
        $otherSocials = [];
        foreach ($platforms as $i => $pname) {
            $pname = trim($pname);
            $purl  = trim($socialUrls[$i] ?? '');
            if ($pname !== '' && $purl !== '') {
                $otherSocials[] = ['platform' => $pname, 'url' => $purl];
            }
        }

        $em->update($id, [
            'name'         => $name,
            'description'  => trim($_POST['event_description'] ?? ''),
            'price'        => $price,
            'event_link'   => $link,
            'image'        => $imagePath,
            'event_date'   => trim($_POST['event_date']  ?? ''),
            'venue'        => trim($_POST['event_venue'] ?? ''),
            'whatsapp'     => trim($_POST['whatsapp']    ?? ''),
            'instagram'    => trim($_POST['instagram']   ?? ''),
            'facebook'     => trim($_POST['facebook']    ?? ''),
            'youtube'      => trim($_POST['youtube']     ?? ''),
            'other_socials'=> !empty($otherSocials) ? json_encode($otherSocials) : null,
            'sort_order'   => (int)($_POST['sort_order'] ?? 0),
        ]);

        cacheInvalidateAll();
        flash('Event updated successfully!', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_events');
    }

    // ── Admin: Products (Shop Items) ──────────────────────────
    public function products(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/ProductModel.php';
        $products = (new ProductModel())->getAll();
        include BASE_PATH . 'views/admin/products.php';
    }

    public function showAddProduct(): void {
        requireAdmin();
        $formErrors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_errors']);
        include BASE_PATH . 'views/admin/edit_product.php';
    }

    public function storeProduct(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/ProductModel.php';

        $name     = trim($_POST['name'] ?? '');
        $price    = (float)($_POST['price'] ?? 0);
        $buyLink  = trim($_POST['buy_link'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $whatsapp = trim($_POST['whatsapp'] ?? '');
        $isActive = (int)($_POST['is_active'] ?? 0);

        $errors = [];
        if (strlen($name) < 2) $errors[] = 'Product name is required.';
        if ($price <= 0)       $errors[] = 'Valid price is required.';
        if (empty($buyLink))   $errors[] = 'Buy Now link is required.';

        $imagePath = null;
        if (!empty($_FILES['product_image']['name']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['product_image'], 'products', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'prod_');
            if (!$r['ok']) {
                $errors[] = 'Image: ' . $r['error'];
            } else {
                $imagePath = $r['path'];
            }
        } else {
            $errors[] = 'A product image must be uploaded.';
        }

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=admin_add_product');
            return;
        }

        (new ProductModel())->create([
            'name'      => $name,
            'price'     => $price,
            'buy_link'  => $buyLink,
            'phone'     => $phone,
            'whatsapp'  => $whatsapp,
            'image'     => $imagePath,
            'is_active' => $isActive
        ]);

        cacheInvalidateAll();
        flash('Product added to the Shop!', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_products');
    }

    public function showEditProduct(int $id): void {
        requireAdmin();
        require_once BASE_PATH . 'models/ProductModel.php';
        
        $product = (new ProductModel())->getById($id);
        if (!$product) {
            flash('Product not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_products');
            return;
        }

        $formErrors = $_SESSION['form_errors'] ?? [];
        unset($_SESSION['form_errors']);
        include BASE_PATH . 'views/admin/edit_product.php';
    }

    public function updateProduct(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/ProductModel.php';

        $pm = new ProductModel();
        $existing = $pm->getById($id);
        if (!$existing) {
            flash('Product not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_products');
            return;
        }

        $name     = trim($_POST['name'] ?? '');
        $price    = (float)($_POST['price'] ?? 0);
        $buyLink  = trim($_POST['buy_link'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $whatsapp = trim($_POST['whatsapp'] ?? '');
        $isActive = (int)($_POST['is_active'] ?? 0);

        $errors = [];
        if (strlen($name) < 2) $errors[] = 'Product name is required.';
        if ($price <= 0)       $errors[] = 'Valid price is required.';
        if (empty($buyLink))   $errors[] = 'Buy Now link is required.';

        $imagePath = $existing['image'];
        if (!empty($_FILES['product_image']['name']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $r = uploadFile($_FILES['product_image'], 'products', MIME_IMAGES, EXT_IMAGES, MAX_IMAGE_BYTES, 'prod_');
            if (!$r['ok']) {
                $errors[] = 'Image: ' . $r['error'];
            } else {
                $imagePath = $r['path'];
            }
        }

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=admin_edit_product&id=' . $id);
            return;
        }

        $pm->update($id, [
            'name'      => $name,
            'price'     => $price,
            'buy_link'  => $buyLink,
            'phone'     => $phone,
            'whatsapp'  => $whatsapp,
            'image'     => $imagePath,
            'is_active' => $isActive
        ]);

        cacheInvalidateAll();
        flash('Product updated successfully!', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_products');
    }

    public function toggleProduct(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/ProductModel.php';
        (new ProductModel())->toggleActive($id);
        $this->auditLog('Product toggled', ['product_id' => $id]);
        cacheInvalidateAll();
        flash('Product visibility updated.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_products');
    }

    public function deleteProduct(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/ProductModel.php';
        (new ProductModel())->delete($id);
        $this->auditLog('Product deleted', ['product_id' => $id]);
        cacheInvalidateAll();
        flash('Product deleted permanently.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_products');
    }

    // ── Pricing, Promotions, and Coupons ────────────────────────

    public function pricing(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/PricingModel.php';
        $priceData = (new PricingModel())->getActivePlan();
        include BASE_PATH . 'views/admin/pricing.php';
    }

    public function savePricing(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/PricingModel.php';
        
        $planName = trim($_POST['plan_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $basePrice = (int)($_POST['base_price'] ?? 0);
        $durationDays = (int)($_POST['duration_days'] ?? 365);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        $errors = [];
        if (strlen($planName) < 2) $errors[] = "Plan name is required.";
        if ($basePrice < 0) $errors[] = "Base price must be a positive number.";
        if ($durationDays <= 0) $errors[] = "Duration should be at least 1 day.";
        
        if (!empty($errors)) {
            flash(implode("<br>", $errors), FLASH_ERROR);
        } else {
            // Update the single available plan. Assuming plan ID 1 is the primary listing plan.
            (new PricingModel())->updatePlan(1, [
                'name' => $planName,
                'description' => $description,
                'base_price' => $basePrice,
                'duration_days' => $durationDays,
                'is_active' => $isActive
            ]);
            $this->auditLog('Pricing updated', ['plan' => $planName, 'base_price_paise' => $basePrice, 'duration_days' => $durationDays]);
            flash('Pricing updated successfully!', FLASH_SUCCESS);
        }
        redirect(APP_URL . 'index.php?page=admin_pricing');
    }

    public function promotions(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/PricingModel.php';
        $promotions = (new PricingModel())->getAllPromotions();
        include BASE_PATH . 'views/admin/promotions.php';
    }

    public function savePromotion(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/PricingModel.php';
        
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['promo_name'] ?? '');
        $type = in_array($_POST['discount_type'], ['fixed', 'percentage', 'override']) ? $_POST['discount_type'] : 'fixed';
        $value = (int)($_POST['discount_value'] ?? 0);
        if ($type === 'fixed' || $type === 'override') {
            $value = $value * 100; // Convert Rupees to Paise
        }
        $start = trim($_POST['start_date'] ?? date('Y-m-d H:i:s'));
        $end = trim($_POST['end_date'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        if ($value <= 0) {
            flash('Discount value must be greater than 0', FLASH_ERROR);
        } else {
            $data = [
                'name' => $name,
                'discount_type' => $type,
                'discount_value' => $value,
                'start_date' => $start,
                'end_date' => $end,
                'is_active' => $isActive
            ];
            $pm = new PricingModel();
            if ($id > 0) {
                $pm->updatePromotion($id, $data);
                $this->auditLog('Promotion updated', ['promo_id' => $id, 'name' => $name, 'type' => $type, 'value' => $value]);
                flash('Promotion updated.', FLASH_SUCCESS);
            } else {
                $pm->createPromotion($data);
                $this->auditLog('Promotion created', ['name' => $name, 'type' => $type, 'value' => $value]);
                flash('Promotion created.', FLASH_SUCCESS);
            }
        }
        redirect(APP_URL . 'index.php?page=admin_promotions');
    }

    public function deletePromotion(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/PricingModel.php';
        (new PricingModel())->deletePromotion($id);
        $this->auditLog('Promotion deleted', ['promo_id' => $id]);
        flash('Promotion deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_promotions');
    }

    public function coupons(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/PricingModel.php';
        $pm = new PricingModel();
        $coupons = $pm->getAllCoupons();
        $analytics = $pm->getAnalytics();
        include BASE_PATH . 'views/admin/coupons.php';
    }

    public function saveCoupon(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/PricingModel.php';
        
        $id = (int)($_POST['id'] ?? 0);
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $type = in_array($_POST['discount_type'], ['fixed', 'percentage']) ? $_POST['discount_type'] : 'fixed';
        $value = (int)($_POST['discount_value'] ?? 0);
        if ($type === 'fixed') {
            $value = $value * 100; // Convert Rupees to Paise
        }
        $limit = (int)($_POST['usage_limit'] ?? 0);
        $end = trim($_POST['expiry_date'] ?? '');
        // lifetime checkbox: if checked, clear expiry date
        if (isset($_POST['is_lifetime']) && $_POST['is_lifetime'] == '1') {
            $end = '';
        }
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        // is_flash_offer maps to is_auto_gen column
        $isAutoGen = isset($_POST['is_flash_offer']) ? 1 : 0;
        
        if (strlen($code) < 3 || $value <= 0) {
            flash('Invalid coupon code or value.', FLASH_ERROR);
        } else {
            $data = [
                'code'           => $code,
                'discount_type'  => $type,
                'discount_value' => $value,
                'max_usage'      => $limit > 0 ? $limit : null,
                'expiry_date'    => $end !== '' ? $end : null,
                'is_active'      => $isActive,
                'is_auto_gen'    => $isAutoGen,
            ];
            $pm = new PricingModel();
            if ($id > 0) {
                $pm->updateCoupon($id, $data);
                $this->auditLog('Coupon updated', ['coupon_id' => $id, 'code' => $code, 'type' => $type, 'value' => $value]);
                flash('Coupon updated.', FLASH_SUCCESS);
            } else {
                // Must ensure code is unique if new
                $all = $pm->getAllCoupons();
                $existing = array_filter($all, fn($c) => strcasecmp($c['code'], $code) === 0);
                if (!empty($existing)) {
                    flash('A coupon with this code already exists.', FLASH_ERROR);
                    redirect(APP_URL . 'index.php?page=admin_coupons');
                    return;
                }
                $pm->createCoupon($data);
                $this->auditLog('Coupon created', ['code' => $code, 'type' => $type, 'value' => $value]);
                flash('Coupon created.', FLASH_SUCCESS);
            }
        }
        redirect(APP_URL . 'index.php?page=admin_coupons');
    }

    public function deleteCoupon(int $id): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/PricingModel.php';
        (new PricingModel())->deleteCoupon($id);
        $this->auditLog('Coupon deleted', ['coupon_id' => $id]);
        flash('Coupon deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_coupons');
    }

    // ── Coupon Sales Tracker ─────────────────────────────────
    public function couponSales(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/CouponSalesModel.php';
        $model        = new CouponSalesModel();
        $entries      = $model->getAll();
        $stats        = $model->getStats();
        $customFields = $model->getCustomFields();
        include BASE_PATH . 'views/admin/coupon_sales.php';
    }

    public function saveCouponSale(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/CouponSalesModel.php';

        $id = (int)($_POST['id'] ?? 0);

        // Extract and encode custom fields if present
        $customData = null;
        if (isset($_POST['custom_fields']) && is_array($_POST['custom_fields'])) {
            $customData = json_encode($_POST['custom_fields'], JSON_UNESCAPED_UNICODE);
        }

        $data = [
            'coupon_code'      => strtoupper(trim($_POST['coupon_code'] ?? '')),
            'salesperson_name' => trim($_POST['salesperson_name'] ?? ''),
            'employee_code'    => trim($_POST['employee_code'] ?? ''),
            'entry_date'       => trim($_POST['entry_date'] ?? date('Y-m-d')),
            'due_date'         => trim($_POST['due_date'] ?? '') ?: null,
            'parlour_name'     => trim($_POST['parlour_name'] ?? ''),
            'discount_amount'  => (float)($_POST['discount_amount'] ?? 0),
            'notes'            => trim($_POST['notes'] ?? '') ?: null,
            'custom_data'      => $customData,
        ];

        // Validation
        if (empty($data['coupon_code']) || empty($data['salesperson_name']) || empty($data['employee_code']) || empty($data['parlour_name'])) {
            flash('All required fields must be filled.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_coupon_sales');
            return;
        }
        if ($data['discount_amount'] <= 0) {
            flash('Discount amount must be greater than zero.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_coupon_sales');
            return;
        }

        $model = new CouponSalesModel();
        if ($id > 0) {
            $model->update($id, $data);
            flash('Coupon sale entry updated.', FLASH_SUCCESS);
        } else {
            $model->create($data);
            flash('Coupon sale entry added.', FLASH_SUCCESS);
        }
        redirect(APP_URL . 'index.php?page=admin_coupon_sales');
    }

    public function exportCouponSalesCsv(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/CouponSalesModel.php';
        
        $model = new CouponSalesModel();
        $rows = $model->getAllForExport();
        $customFields = $model->getCustomFields();
        $this->auditLog('Coupon sales CSV exported', ['row_count' => count($rows)]);

        $filename = 'coupon_sales_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        // BOM for Excel UTF-8 compatibility
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Neutralize spreadsheet formula injection (CWE-1236)
        $csvSafe = static function ($value): string {
            $str = (string)($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }
            return $str;
        };

        // Build Headers
        $headers = ['Coupon Code', 'Sales Person', 'Employee Code', 'Date', 'Due Date', 'Parlour Name', 'Discount Amount (₹)', 'Notes'];
        foreach ($customFields as $cf) {
            $headers[] = $csvSafe($cf['field_name']);
        }
        $headers[] = 'Created At';
        
        fputcsv($output, $headers);

        foreach ($rows as $row) {
            $customData = json_decode($row['custom_data'] ?? '{}', true) ?: [];
            
            $csvRow = [
                $csvSafe($row['coupon_code']),
                $csvSafe($row['salesperson_name']),
                $csvSafe($row['employee_code']),
                $csvSafe($row['entry_date']),
                $csvSafe($row['due_date']),
                $csvSafe($row['parlour_name']),
                $csvSafe($row['discount_amount']),
                $csvSafe($row['notes']),
            ];
            
            foreach ($customFields as $cf) {
                $csvRow[] = $csvSafe($customData[$cf['field_key']] ?? '');
            }
            
            $csvRow[] = $csvSafe($row['created_at']);
            fputcsv($output, $csvRow);
        }
        
        fclose($output);
        exit;
    }

    // ── Field Manager ────────────────────────────────────────

    public function addCouponField(): void {
        requireAdmin();
        verifyCsrf();
        
        $password = $_POST['admin_password'] ?? '';
        if (!$this->verifyAdminPassword($password)) {
            flash('Invalid admin password.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_coupon_sales');
            return;
        }

        require_once BASE_PATH . 'models/CouponSalesModel.php';
        $name = trim($_POST['field_name'] ?? '');
        $rawType = $_POST['field_type'] ?? 'text';
        $type = in_array($rawType, ['text', 'number', 'date', 'textarea'], true) ? $rawType : 'text';
        $req  = isset($_POST['is_required']) ? 1 : 0;
        
        if (empty($name)) {
            flash('Field name is required.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_coupon_sales');
            return;
        }

        // Generate snake_case key
        $key = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '_', $name)));
        
        $model = new CouponSalesModel();
        try {
            $model->addField([
                'field_name'  => $name,
                'field_key'   => $key,
                'field_type'  => $type,
                'is_required' => $req
            ]);
            flash('Custom field added successfully.', FLASH_SUCCESS);
        } catch (\PDOException $e) {
            flash('Error adding field. Make sure the name is unique.', FLASH_ERROR);
        }
        
        redirect(APP_URL . 'index.php?page=admin_coupon_sales');
    }

    public function deleteCouponField(): void {
        requireAdmin();
        verifyCsrf();
        
        $password = $_POST['admin_password'] ?? '';
        if (!$this->verifyAdminPassword($password)) {
            flash('Invalid admin password.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_coupon_sales');
            return;
        }

        $id = (int)($_POST['field_id'] ?? 0);
        require_once BASE_PATH . 'models/CouponSalesModel.php';
        (new CouponSalesModel())->deleteField($id);
        
        flash('Custom field deleted.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_coupon_sales');
    }

    private function verifyAdminPassword(string $password): bool {
        if (empty($password)) return false;
        require_once BASE_PATH . 'models/UserModel.php';
        $um = new UserModel();
        $admin = $um->findById(currentUser()['user_id']);
        return $admin && password_verify($password, $admin['password_hash']);
    }

    // ── Toggle Home Page Events ───────────────────────────────
    public function toggleHomeEvents(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/SettingsModel.php';
        $sm = new SettingsModel();
        $current = (int)$sm->get('home_events_enabled', '1');
        $sm->set('home_events_enabled', $current ? '0' : '1');
        cacheInvalidateAll();
        flash('Home page events section visibility updated.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_events');
    }

    // ── Change Password & Admin Google Sign-In Security ──────
    public function showChangePassword(): void {
        requireAdmin();
        $um = new UserModel();
        $admin = $um->findById((int)currentUser()['user_id']);
        $adminSecurity = [
            'email'         => (string)($admin['email'] ?? ''),
            'google_linked' => !empty($admin['google_id']),
            'google_ready'  => (defined('GOOGLE_CLIENT_ID') && GOOGLE_CLIENT_ID !== '' && defined('GOOGLE_CLIENT_SECRET') && GOOGLE_CLIENT_SECRET !== ''),
            'has_password'  => !empty($admin['password_hash']),
            'is_developer'  => isDeveloper(),
        ];
        include BASE_PATH . 'views/admin/change_password.php';
    }

    public function linkGoogle(): void {
        requireAdmin();
        verifyCsrf();
        if (isDeveloper()) {
            flash('Developer account is locked to verified Google-only authentication.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        if (!RateLimiter::check('admin_google_link', 5, 900)) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Admin Google link rate-limited', ['uid' => currentUser()['user_id'] ?? null]);
            }
            flash('Too many attempts. Please wait 15 minutes and try again.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        if (!defined('GOOGLE_CLIENT_ID') || GOOGLE_CLIENT_ID === '' || !defined('GOOGLE_CLIENT_SECRET') || GOOGLE_CLIENT_SECRET === '') {
            flash('Google OAuth is not configured on this server (.env).', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        $password = (string)($_POST['admin_password'] ?? '');
        if (!$this->verifyAdminPassword($password)) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Admin Google link failed password re-auth', ['uid' => currentUser()['user_id'] ?? null]);
            }
            flash('Incorrect administrator password.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        $adminId = (int)currentUser()['user_id'];
        $state   = bin2hex(random_bytes(32));
        $_SESSION['admin_google_link'] = [
            'uid'     => $adminId,
            'state'   => $state,
            'expires' => time() + 300, // 5-minute single-use link nonce
        ];
        $this->auditLog('Admin initiated Google account linking', ['uid' => $adminId]);

        $params = http_build_query([
            'client_id'     => GOOGLE_CLIENT_ID,
            'redirect_uri'  => GOOGLE_REDIRECT_URI,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'access_type'   => 'online',
            'prompt'        => 'select_account',
            'state'         => $state,
        ]);
        redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    public function unlinkGoogle(): void {
        requireAdmin();
        verifyCsrf();
        if (isDeveloper()) {
            flash('Google Sign-In cannot be disconnected on the Developer account.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        if (!RateLimiter::check('admin_google_link', 5, 900)) {
            flash('Too many attempts. Please wait 15 minutes and try again.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        $password = (string)($_POST['admin_password'] ?? '');
        $um = new UserModel();
        $admin = $um->findById((int)currentUser()['user_id']);
        if (!$admin || empty($admin['password_hash']) || !password_verify($password, $admin['password_hash'])) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Admin Google unlink failed password re-auth', ['uid' => currentUser()['user_id'] ?? null]);
            }
            flash('Incorrect administrator password.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        $um->update((int)$admin['user_id'], ['google_id' => null]);
        if (class_exists('Logger')) {
            Logger::security('INFO', 'Admin disconnected linked Google account', ['uid' => $admin['user_id']]);
        }
        $this->auditLog('Admin disconnected Google account', ['uid' => $admin['user_id']]);
        flash('Google account disconnected. Admin login now requires email and password only.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_change_password');
    }

    public function updatePassword(): void {
        requireAdmin();
        verifyCsrf();
        if (isDeveloper()) {
            flash('Password login is permanently disabled on the Developer account (Google Sign-In only).', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
            return;
        }

        $current     = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password']     ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($newPass) || empty($confirmPass)) {
            flash('All fields are required.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
        }

        if ($newPass !== $confirmPass) {
            flash('New passwords do not match.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
        }

        if (strlen($newPass) < 8) {
            flash('New password must be at least 8 characters.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
        }

        $um = new UserModel();
        $admin = $um->findById(currentUser()['user_id']);

        if (!$admin || !password_verify($current, $admin['password_hash'])) {
            flash('Incorrect current password.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_change_password');
        }

        // Update password and rotate current session fingerprint (invalidating other sessions)
        $newHash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        $um->update($admin['user_id'], [
            'password_hash' => $newHash
        ]);
        $_SESSION['user']['pw_fp'] = passwordFingerprint($newHash);
        unset($_SESSION['admin_google_link']);
        session_regenerate_id(true);
        $this->auditLog('Admin password changed', ['uid' => $admin['user_id'] ?? null]);

        flash('Password updated successfully.', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin');
    }

    // ══════════════════════════════════════════════════════════
    // ADMIN-ASSISTED CLIENT ONBOARDING & SAFE PAYMENT LINKS
    // ══════════════════════════════════════════════════════════

    public function clientOnboarding(): void {
        requireAdmin();
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/PricingModel.php';
        require_once BASE_PATH . 'controllers/AddListingController.php';

        $draftMdl   = new ClientDraftModel();
        $tableReady = $draftMdl->tableExists();

        // Optional start-fresh reset
        if (!empty($_GET['new'])) {
            unset($_SESSION['admin_client_draft'], $_SESSION['admin_client_errors'], $_SESSION['applied_coupon_code']);
            redirect(APP_URL . 'index.php?page=admin_client_listings&step=1');
            return;
        }

        // Load an existing unpaid draft into wizard session for editing
        if (!empty($_GET['draft_id']) && $tableReady) {
            $loadId = (int)$_GET['draft_id'];
            $draft  = $draftMdl->getById($loadId);
            if ($draft && !empty($draft['razorpay_order_id']) && ($draft['status'] ?? '') !== 'completed') {
                require_once BASE_PATH . 'controllers/PaymentController.php';
                $recon = (new PaymentController())->reconcileOrderWithRazorpay((string)$draft['razorpay_order_id'], true);
                if ($recon['status'] === 'paid') {
                    $draft = $draftMdl->getById($loadId);
                }
            }
            if ($draft) {
                if (($draft['status'] ?? '') === 'completed') {
                    flash('That draft has already been paid & activated as a live listing and is now locked.', FLASH_WARNING);
                    redirect(APP_URL . 'index.php?page=admin_client_listings');
                    return;
                }
                $decoded = json_decode($draft['listing_payload'] ?? '{}', true);
                if (!is_array($decoded)) $decoded = [];
                $decoded['_draft_id']            = $loadId;
                $decoded['_client_name']         = $draft['client_name'] ?? '';
                $decoded['_client_email']        = $draft['client_email'] ?? '';
                $decoded['_client_phone']        = $draft['client_phone'] ?? '';
                $decoded['_login_mode']          = $draft['login_mode'] ?? 'google_approval';
                $decoded['_applied_coupon_code'] = $draft['applied_coupon_code'] ?? '';
                $_SESSION['admin_client_draft']  = $decoded;
                if (!empty($draft['applied_coupon_code'])) {
                    $_SESSION['applied_coupon_code'] = $draft['applied_coupon_code'];
                } else {
                    unset($_SESSION['applied_coupon_code']);
                }
                $targetStep = max(1, min(LISTING_STEPS, (int)($_GET['step'] ?? 5)));
                redirect(APP_URL . 'index.php?page=admin_client_listings&step=' . $targetStep);
                return;
            }
        }

        $pending = is_array($_SESSION['admin_client_draft'] ?? null) ? $_SESSION['admin_client_draft'] : [];
        $step    = (int)($_GET['step'] ?? (!empty($pending['cat_slug']) ? 2 : 1));
        $step    = max(1, min(LISTING_STEPS, $step));
        if ($step > 1 && empty($pending['cat_slug'])) {
            $step = 1;
        }

        $errors = $_SESSION['admin_client_errors'] ?? [];
        unset($_SESSION['admin_client_errors']);

        $lastLinkBanner = $_SESSION['admin_client_last_link'] ?? null;
        unset($_SESSION['admin_client_last_link']);

        $generatedClaimBanner = $_SESSION['admin_generated_claim'] ?? null;
        unset($_SESSION['admin_generated_claim']);

        $drafts = $tableReady ? $draftMdl->getAllRecent(100) : [];

        include BASE_PATH . 'views/admin/client_listings.php';
    }

    public function clientOnboardingStep(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'controllers/AddListingController.php';

        if (!empty($_POST['reset_draft'])) {
            unset($_SESSION['admin_client_draft'], $_SESSION['admin_client_errors'], $_SESSION['applied_coupon_code']);
            flash('Draft cleared. Start a new client listing below.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=admin_client_listings&step=1');
            return;
        }

        $step = (int)($_GET['step'] ?? 1);
        if ($step < 1 || $step > 4) {
            redirect(APP_URL . 'index.php?page=admin_client_listings&step=5');
            return;
        }

        $pending = is_array($_SESSION['admin_client_draft'] ?? null) ? $_SESSION['admin_client_draft'] : [];
        $res     = AddListingController::validateAndBuildStep($step, $pending, $_POST, $_FILES);

        $_SESSION['admin_client_draft'] = $res['pending'];
        if (!empty($res['errors'])) {
            $_SESSION['admin_client_errors'] = $res['errors'];
            redirect(APP_URL . 'index.php?page=admin_client_listings&step=' . $step);
            return;
        }

        redirect(APP_URL . 'index.php?page=admin_client_listings&step=' . ($step + 1));
    }

    public function clientOnboardingFinalize(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/PricingModel.php';
        require_once BASE_PATH . 'controllers/AddListingController.php';
        require_once BASE_PATH . 'controllers/PaymentController.php';
        require_once BASE_PATH . 'helpers/MailHelper.php';

        $draftMdl = new ClientDraftModel();
        if (!$draftMdl->tableExists()) {
            flash('Database migration 0004_admin_client_drafts.sql is required before saving client onboarding drafts.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_client_listings&step=5');
            return;
        }

        $pending = is_array($_SESSION['admin_client_draft'] ?? null) ? $_SESSION['admin_client_draft'] : [];
        $errors  = AddListingController::validateCompletedDraft($pending);

        $clientName  = trim((string)($_POST['client_name']  ?? ($pending['applicant_name'] ?? '')));
        $clientEmail = strtolower(trim((string)($_POST['client_email'] ?? ($pending['email'] ?? ''))));
        $clientPhone = trim((string)($_POST['client_phone'] ?? ($pending['owner_phone'] ?? '')));
        $loginMode   = trim((string)($_POST['login_mode']   ?? 'google_approval'));
        $actionType  = trim((string)($_POST['action_type']  ?? 'generate_link'));

        if (!in_array($loginMode, ['google_approval', 'email_password', 'existing_account'], true)) {
            $loginMode = 'google_approval';
        }
        if (!in_array($actionType, ['generate_link', 'save_email', 'admin_pay'], true)) {
            $actionType = 'generate_link';
        }
        $paymentMode = ($actionType === 'admin_pay') ? 'admin_pay' : 'client_link';

        // Save entered values back into session so form state survives validation feedback
        $pending['_client_name']         = $clientName;
        $pending['_client_email']        = $clientEmail;
        $pending['_client_phone']        = $clientPhone;
        $pending['_login_mode']          = $loginMode;
        $_SESSION['admin_client_draft']  = $pending;

        if ($clientName === '') {
            $errors[] = 'Client / Owner full name is required.';
        }
        if ($clientEmail !== '' && !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Client email address format is invalid.';
        }
        if ($clientEmail === '' && in_array($actionType, ['save_email', 'admin_pay'], true)) {
            $errors[] = 'Client email address is required to email the invite or pre-link client ownership.';
        }
        if ($clientPhone !== '' && !preg_match('/^[\d\+\-\s]{7,25}$/', $clientPhone)) {
            $errors[] = 'Client mobile number format is invalid.';
        }
        if ($clientPhone === '' && $actionType === 'generate_link' && $clientEmail === '') {
            $errors[] = 'Enter at least a Client Email or WhatsApp Mobile Number.';
        }

        // Coupon validation via server-side PricingModel (never trust client price)
        $couponCode = strtoupper(trim((string)($_POST['coupon_code_override'] ?? ($_SESSION['applied_coupon_code'] ?? ''))));
        if ($couponCode === '') $couponCode = null;
        $pending['_applied_coupon_code'] = $couponCode ?? '';
        $_SESSION['admin_client_draft']  = $pending;
        $pricingModel = new PricingModel();
        $priceData    = $pricingModel->calculateFinalPrice($couponCode);
        if ($couponCode !== null && !empty($priceData['error'])) {
            $errors[] = 'Coupon error: ' . $priceData['error'];
        }

        if (!empty($errors)) {
            $_SESSION['admin_client_errors'] = $errors;
            redirect(APP_URL . 'index.php?page=admin_client_listings&step=5');
            return;
        }

        // Build clean listing payload without internal admin session helpers
        $cleanPayload = $pending;
        foreach (array_keys($cleanPayload) as $k) {
            if (str_starts_with((string)$k, '_')) unset($cleanPayload[$k]);
        }

        $draftId = !empty($pending['_draft_id']) ? (int)$pending['_draft_id'] : 0;
        $adminId = (int)(currentUser()['user_id'] ?? 0);
        $bizName = $cleanPayload['name'] ?? $cleanPayload['display_name'] ?? 'Business Listing';

        $draftRecord = [
            'created_by_admin_id' => $adminId,
            'client_name'         => $clientName,
            'client_email'        => $clientEmail,
            'client_phone'        => $clientPhone,
            'category_id'         => $cleanPayload['category_id'] ?? null,
            'category_slug'       => $cleanPayload['cat_slug'] ?? '',
            'business_name'       => $bizName,
            'login_mode'          => $loginMode,
            'payment_mode'        => $paymentMode,
            'applied_coupon_code' => $couponCode,
            'listing_payload'     => $cleanPayload,
        ];

        if ($draftId > 0) {
            $existing = $draftMdl->getById($draftId);
            if ($existing && !empty($existing['razorpay_order_id']) && ($existing['status'] ?? '') !== 'completed') {
                $recon = (new PaymentController())->reconcileOrderWithRazorpay((string)$existing['razorpay_order_id'], false);
                if ($recon['status'] === 'paid') {
                    unset($_SESSION['admin_client_draft'], $_SESSION['applied_coupon_code']);
                    flash('Client just completed payment for this draft — the listing is now LIVE!', FLASH_SUCCESS);
                    redirect(APP_URL . 'index.php?page=admin_client_listings');
                    return;
                }
            }
            if (!$existing || ($existing['status'] ?? '') === 'completed') {
                $draftId = 0;
            }
        }

        if ($draftId > 0) {
            $draftMdl->updateDraft($draftId, $draftRecord);
        } else {
            $draftRecord['status'] = ($paymentMode === 'admin_pay') ? 'awaiting_payment' : 'awaiting_client';
            $draftId = $draftMdl->createDraft($draftRecord);
        }
        $_SESSION['admin_client_draft']['_draft_id'] = $draftId;

        // ── SCENARIO 2: Admin/Staff Pays Now or ₹0 Free Activation ──────
        if ($paymentMode === 'admin_pay') {
            $userPrep = $this->resolveOrCreateClientUserForAdminPay($clientEmail, $clientName, $clientPhone);
            if (!$userPrep['ok']) {
                $_SESSION['admin_client_errors'] = [$userPrep['error']];
                $_SESSION['admin_client_draft']['_draft_id'] = $draftId;
                redirect(APP_URL . 'index.php?page=admin_client_listings&step=5');
                return;
            }
            $clientUserId = (int)$userPrep['user_id'];
            $draftMdl->markAccountApproved($draftId, $clientUserId, $clientEmail);

            $checkoutRes = (new PaymentController())->startDraftCheckout(
                $draftId,
                $clientUserId,
                $cleanPayload,
                $couponCode,
                'admin_pay'
            );
            if (empty($checkoutRes['ok'])) {
                $_SESSION['admin_client_errors'] = [$checkoutRes['error'] ?? 'Could not initiate checkout.'];
                $_SESSION['admin_client_draft']['_draft_id'] = $draftId;
                redirect(APP_URL . 'index.php?page=admin_client_listings&step=5');
                return;
            }
            return;
        }

        // ── SCENARIO 1: Generate Safe One-Time Link for Client ───────────
        $rawToken = $draftMdl->issueToken($draftId, 7, 'awaiting_client');
        $shareUrl = ClientDraftModel::buildShareUrl($rawToken);
        $amtStr   = ((int)$priceData['final_amount'] === 0)
            ? '₹0 (Free via Coupon)'
            : '₹' . number_format($priceData['final_amount'] / 100);
        $cityState = trim(($cleanPayload['city'] ?? '') . (!empty($cleanPayload['state']) ? ', ' . $cleanPayload['state'] : ''));

        $emailSent = false;
        if ($actionType === 'save_email' && $clientEmail !== '') {
            $emailSent = MailHelper::sendClientOnboardingInvite(
                $clientEmail,
                $clientName,
                $bizName,
                (string)($cleanPayload['cat_name'] ?? 'Business'),
                $cityState,
                $amtStr,
                $shareUrl,
                7
            );
        }

        $_SESSION['admin_client_last_link'] = [
            'draft_id'       => $draftId,
            'url'            => $shareUrl,
            'business_name'  => $bizName,
            'client_name'    => $clientName,
            'client_email'   => $clientEmail,
            'client_phone'   => $clientPhone,
            'amount_display' => $amtStr,
            'email_sent'     => $emailSent,
            'email_tried'    => ($actionType === 'save_email'),
        ];

        unset($_SESSION['admin_client_draft'], $_SESSION['applied_coupon_code']);
        $this->auditLog('Issued admin client onboarding link', [
            'draft_id'   => $draftId,
            'uid'        => $adminId,
            'login_mode' => $loginMode,
            'coupon'     => $couponCode,
            'email_sent' => $emailSent,
        ]);

        if ($actionType === 'save_email') {
            flash($emailSent
                ? "Client onboarding link generated and emailed to {$clientEmail}!"
                : "Link generated! Email delivery failed on this server — please copy or WhatsApp the link below manually.",
                $emailSent ? FLASH_SUCCESS : FLASH_WARNING
            );
        } else {
            flash('Safe client payment & Google approval link generated! Copy or share it via WhatsApp below.', FLASH_SUCCESS);
        }
        redirect(APP_URL . 'index.php?page=admin_client_listings');
    }

    public function clientOnboardingRegenerate(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/PricingModel.php';

        $draftId  = (int)($_POST['draft_id'] ?? 0);
        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->getById($draftId);

        if (!$draft) {
            flash('Client draft not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }
        if (($draft['status'] ?? '') === 'completed' && !empty($draft['google_approved_at'])) {
            flash('This listing is already live and its Google Login is already connected.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }

        $statusOverride = ($draft['status'] === 'completed') ? 'completed' : 'awaiting_client';
        $rawToken       = $draftMdl->issueToken($draftId, 7, $statusOverride);
        $shareUrl       = ClientDraftModel::buildShareUrl($rawToken);
        $priceData      = (new PricingModel())->calculateFinalPrice($draft['applied_coupon_code'] ?: null);
        $amtStr         = ((int)$priceData['final_amount'] === 0) ? '₹0 (Free)' : '₹' . number_format($priceData['final_amount'] / 100);

        $_SESSION['admin_client_last_link'] = [
            'draft_id'       => $draftId,
            'url'            => $shareUrl,
            'business_name'  => $draft['business_name'] ?? 'Business Listing',
            'client_name'    => $draft['client_name'] ?? '',
            'client_email'   => $draft['client_email'] ?? '',
            'client_phone'   => $draft['client_phone'] ?? '',
            'amount_display' => $amtStr,
            'email_sent'     => false,
            'email_tried'    => false,
            'is_claim'       => ($draft['status'] === 'completed'),
        ];

        $this->auditLog('Regenerated client onboarding token', ['draft_id' => $draftId]);
        flash('A fresh 7-day link has been generated (any previous link for this draft is now disabled).', FLASH_SUCCESS);
        redirect(APP_URL . 'index.php?page=admin_client_listings');
    }

    public function clientOnboardingEmail(): void {
        requireAdmin();
        verifyCsrf();
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/PricingModel.php';
        require_once BASE_PATH . 'helpers/MailHelper.php';

        $draftId  = (int)($_POST['draft_id'] ?? 0);
        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->getById($draftId);
        if (!$draft || empty($draft['client_email']) || !filter_var($draft['client_email'], FILTER_VALIDATE_EMAIL)) {
            flash('Draft has no valid client email address saved.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }
        if (($draft['status'] ?? '') === 'completed' && !empty($draft['google_approved_at'])) {
            flash('This listing is already live and Google Login is already linked.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }

        // Rotate token cleanly so no plaintext token ever lives in DB
        $statusOverride = ($draft['status'] === 'completed') ? 'completed' : 'awaiting_client';
        $rawToken       = $draftMdl->issueToken($draftId, 7, $statusOverride);
        $shareUrl       = ClientDraftModel::buildShareUrl($rawToken);
        $payload        = json_decode($draft['listing_payload'] ?? '{}', true) ?: [];

        if ($draft['status'] === 'completed') {
            $listingUrl = !empty($draft['listing_slug'])
                ? APP_URL . 'index.php?page=listing&slug=' . urlencode($draft['listing_slug'])
                : APP_URL . 'index.php?page=search';
            $sent = MailHelper::sendClientGoogleClaimInvite(
                $draft['client_email'],
                (string)$draft['client_name'],
                (string)$draft['business_name'],
                $listingUrl,
                $shareUrl,
                7
            );
        } else {
            $priceData = (new PricingModel())->calculateFinalPrice($draft['applied_coupon_code'] ?: null);
            $amtStr    = ((int)$priceData['final_amount'] === 0) ? '₹0 (Free)' : '₹' . number_format($priceData['final_amount'] / 100);
            $cityState = trim(($payload['city'] ?? '') . (!empty($payload['state']) ? ', ' . $payload['state'] : ''));
            $sent = MailHelper::sendClientOnboardingInvite(
                $draft['client_email'],
                (string)$draft['client_name'],
                (string)$draft['business_name'],
                (string)($payload['cat_name'] ?? 'Business'),
                $cityState,
                $amtStr,
                $shareUrl,
                7
            );
        }

        $_SESSION['admin_client_last_link'] = [
            'draft_id'       => $draftId,
            'url'            => $shareUrl,
            'business_name'  => $draft['business_name'] ?? '',
            'client_name'    => $draft['client_name'] ?? '',
            'client_email'   => $draft['client_email'] ?? '',
            'client_phone'   => $draft['client_phone'] ?? '',
            'amount_display' => '',
            'email_sent'     => $sent,
            'email_tried'    => true,
            'is_claim'       => ($draft['status'] === 'completed'),
        ];

        $this->auditLog('Emailed client onboarding link', ['draft_id' => $draftId, 'sent' => $sent]);
        flash(
            $sent ? 'Invite emailed to ' . $draft['client_email'] . '!' : 'SMTP email failed — copy or WhatsApp the freshly generated link shown below.',
            $sent ? FLASH_SUCCESS : FLASH_WARNING
        );
        redirect(APP_URL . 'index.php?page=admin_client_listings');
    }

    public function clientOnboardingRevoke(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }
        verifyCsrf();
        require_once BASE_PATH . 'models/ClientDraftModel.php';

        $draftId  = (int)($_POST['draft_id'] ?? 0);
        $draftMdl = new ClientDraftModel();
        if ($draftId > 0) {
            $draftMdl->revokeToken($draftId);
            $this->auditLog('Revoked client onboarding link', ['draft_id' => $draftId]);
            flash('Client link revoked immediately.', FLASH_SUCCESS);
        }
        redirect(APP_URL . 'index.php?page=admin_client_listings');
    }

    public function clientOnboardingSyncPayment(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }
        verifyCsrf();
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'controllers/PaymentController.php';

        $draftId  = (int)($_POST['draft_id'] ?? 0);
        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->getById($draftId);

        if (!$draft) {
            flash('Client onboarding record not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }
        if (empty($draft['razorpay_order_id'])) {
            flash('No Razorpay payment checkout has been started for #' . $draftId . ' yet.', FLASH_INFO);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }

        $recon = (new PaymentController())->reconcileOrderWithRazorpay((string)$draft['razorpay_order_id'], false);
        if ($recon['status'] === 'paid') {
            $freshDraft = $draftMdl->getById($draftId);
            if ($freshDraft && ($freshDraft['login_mode'] ?? '') === 'google_approval' && empty($freshDraft['google_approved_at']) && ($freshDraft['payment_mode'] ?? '') === 'admin_pay') {
                $claimToken = $draftMdl->issueToken($draftId, 7, 'completed');
                $_SESSION['admin_generated_claim'] = [
                    'draft_id' => $draftId,
                    'url'      => ClientDraftModel::buildShareUrl($claimToken),
                ];
            }
            $this->auditLog('Synced & verified Razorpay payment for client draft', [
                'draft_id'   => $draftId,
                'order_id'   => $draft['razorpay_order_id'],
                'payment_id' => $recon['payment_id'],
                'listing_id' => $recon['listing_id'],
            ]);
            flash('Verified with Razorpay: Payment is PAID (' . ($recon['payment_id'] ?: $draft['razorpay_order_id']) . ') and the listing is now LIVE!', FLASH_SUCCESS);
        } elseif ($recon['status'] === 'failed') {
            $errMsg = !empty($recon['error']) ? ' (' . $recon['error'] . ')' : '';
            flash('Verified with Razorpay: Last payment attempt FAILED' . $errMsg . '. The payment link stays active so the client can retry.', FLASH_WARNING);
        } elseif ($recon['status'] === 'api_error') {
            flash($recon['error'] ?: 'Could not reach Razorpay right now. Please try again in a moment.', FLASH_ERROR);
        } else {
            flash('Verified with Razorpay: Order ' . $draft['razorpay_order_id'] . ' is still pending (no completed payment yet). Link remains active.', FLASH_INFO);
        }
        redirect(APP_URL . 'index.php?page=admin_client_listings');
    }

    public function clientOnboardingDelete(): void {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }
        verifyCsrf();
        require_once BASE_PATH . 'models/ClientDraftModel.php';
        require_once BASE_PATH . 'models/ListingModel.php';

        if (empty($_POST['confirm_delete'])) {
            flash('Please confirm deletion in the verification dialog before removing a client onboarding entry.', FLASH_WARNING);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }

        $draftId  = (int)($_POST['draft_id'] ?? 0);
        $draftMdl = new ClientDraftModel();
        $draft    = $draftMdl->getById($draftId);
        if (!$draft) {
            flash('Client onboarding record not found.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }

        if (($draft['status'] ?? '') === 'completed' || ($draft['payment_status'] ?? '') === 'paid') {
            flash('Paid onboarding records cannot be deleted here. Manage active listings from Admin -> Listings.', FLASH_ERROR);
            redirect(APP_URL . 'index.php?page=admin_client_listings');
            return;
        }

        $mediaPaths       = $draftMdl->extractPayloadMediaPaths($draft['listing_payload'] ?? '');
        $deletedListingId = null;

        if (!empty($draft['listing_id'])) {
            $lm        = new ListingModel();
            $listingId = (int)$draft['listing_id'];
            $listing   = $lm->getById($listingId);
            if ($listing) {
                foreach (['image', 'logo', 'video_path'] as $col) {
                    if (!empty($listing[$col])) $mediaPaths[] = $listing[$col];
                }
                $gal = json_decode($listing['gallery'] ?? '[]', true);
                if (is_array($gal)) {
                    foreach ($gal as $gPath) {
                        if (is_string($gPath) && $gPath !== '') $mediaPaths[] = $gPath;
                    }
                }
                if ($lm->delete($listingId)) {
                    $deletedListingId = $listingId;
                }
            }
        }

        $draftMdl->deleteDraft($draftId);

        foreach (array_values(array_unique(array_filter($mediaPaths))) as $mPath) {
            if (!$draftMdl->isMediaReferencedElsewhere($mPath, $draftId)) {
                deleteUploadFile($mPath);
            }
        }

        if ((int)($_SESSION['admin_client_draft']['_draft_id'] ?? 0) === $draftId) {
            unset($_SESSION['admin_client_draft'], $_SESSION['admin_client_errors'], $_SESSION['applied_coupon_code']);
        }
        if ((int)($_SESSION['admin_last_activated_draft_id'] ?? 0) === $draftId) {
            unset($_SESSION['admin_last_activated_draft_id'], $_SESSION['admin_generated_claim']);
        }

        cacheInvalidateAll();
        $this->auditLog('Deleted client onboarding record', [
            'draft_id'           => $draftId,
            'business_name'      => $draft['business_name'] ?? '',
            'deleted_listing_id' => $deletedListingId,
            'payment_status'     => $draft['payment_status'] ?? null,
        ]);

        $bizLabel = trim((string)($draft['business_name'] ?: 'Untitled'));
        if ($deletedListingId !== null) {
            flash("Deleted client onboarding record #{$draftId} and its live listing (\"{$bizLabel}\"). Financial payment records remain safely preserved in Reports.", FLASH_SUCCESS);
        } else {
            flash("Deleted client onboarding draft #{$draftId} (\"{$bizLabel}\") and disabled its link.", FLASH_SUCCESS);
        }
        redirect(APP_URL . 'index.php?page=admin_client_listings');
    }

    /**
     * Resolves or creates a non-admin client user account before Admin completes
     * Scenario 2 payment (never overwrites admin accounts, respects 1-listing-per-user).
     */
    private function resolveOrCreateClientUserForAdminPay(string $email, string $name, string $phone): array {
        $um = new UserModel();
        $lm = new ListingModel();

        $existing = $um->findByEmail($email);
        if ($existing) {
            if (($existing['role'] ?? '') === ROLE_ADMIN) {
                return ['ok' => false, 'error' => 'Cannot assign a business listing to an administrator email address.'];
            }
            if ($lm->hasListingForUser((int)$existing['user_id'])) {
                return ['ok' => false, 'error' => "The user account for {$email} already owns a live listing (1-listing-per-user limit)."];
            }
            return ['ok' => true, 'user_id' => (int)$existing['user_id']];
        }

        // Pre-create locked ROLE_END account (random unusable password until client approves Google or sets password)
        $userId = $um->create([
            'name'          => $name,
            'email'         => $email,
            'phone'         => $phone ?: null,
            'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT, ['cost' => 12]),
            'role'          => ROLE_END,
            'google_id'     => null,
            'avatar'        => null,
        ]);
        return ['ok' => true, 'user_id' => $userId];
    }
}