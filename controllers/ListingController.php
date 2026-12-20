<?php
// ============================================================
// controllers/ListingController.php
// ============================================================

require_once BASE_PATH . 'models/ListingModel.php';
require_once BASE_PATH . 'models/ReviewModel.php';
require_once BASE_PATH . 'models/ServiceModel.php';
require_once BASE_PATH . 'models/CategoryModel.php';

class ListingController {

    // ── Listing detail ───────────────────────────────────────
    public function show(string $slug): void {
        $lm      = new ListingModel();
        // Fetch listing regardless of status to check ownership/admin preview
        $listing = $lm->getBySlug($slug, false);

        if (!$listing) {
            http_response_code(404);
            include BASE_PATH . 'views/404.php';
            return;
        }

        // If listing is not active OR subscription has expired, restrict view to admins and listing owner only
        $isExpired = !empty($listing['end_date']) && $listing['end_date'] < date('Y-m-d');
        if ($listing['status'] !== STATUS_ACTIVE || $isExpired) {
            $currentUserId = currentUser()['user_id'] ?? null;
            $canPreview = isAdmin() || ($currentUserId !== null && (int)$listing['user_id'] === (int)$currentUserId);
            if (!$canPreview) {
                http_response_code(404);
                include BASE_PATH . 'views/404.php';
                return;
            }
        }

        $rm        = new ReviewModel();
        $reviews   = $rm->getByListing((int)$listing['listing_id']);
        $revCount  = count($reviews);
        $avgRating = 0.0;
        if ($revCount > 0) {
            $ratingSum = 0;
            foreach ($reviews as $rev) {
                $ratingSum += max(1, min(5, (int)($rev['rating'] ?? 0)));
            }
            $avgRating = round($ratingSum / $revCount, 1);
        }
        $services  = (new ServiceModel())->getByListing((int)$listing['listing_id']);

        include BASE_PATH . 'views/listing_detail.php';
    }

    // ── Submit review ────────────────────────────────────────
    public function submitReview(int $listingId): void {
        verifyCsrf();

        $listing = (new ListingModel())->getById($listingId);
        $isExpired = $listing && !empty($listing['end_date']) && $listing['end_date'] < date('Y-m-d');
        if (!$listing || ($listing['status'] ?? '') !== STATUS_ACTIVE || $isExpired) {
            flash('Listing not found or unavailable for reviews.', FLASH_ERROR);
            redirect(APP_URL);
            return;
        }

        $backSlugUrl = APP_URL . 'index.php?page=listing&slug=' . urlencode($listing['slug'] ?? '');

        if (!RateLimiter::check('review', 3, 600)) { // Max 3 reviews per 10 minutes per IP
            flash('You are submitting reviews too quickly. Please wait a few minutes.', FLASH_ERROR);
            redirect($backSlugUrl);
            return;
        }

        // Silent honeypot check against automated review spam bots
        if (trim((string)($_POST['review_website_url'] ?? '')) !== '') {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Blocked honeypot review spam attempt', ['listing_id' => $listingId]);
            }
            flash('Review submission could not be accepted.', FLASH_ERROR);
            redirect($backSlugUrl);
            return;
        }

        // Signed page-load timestamp verification (blocks direct POST bots & instant form stuffing)
        $revTs  = (int)($_POST['review_ts'] ?? 0);
        $revSig = trim((string)($_POST['review_sig'] ?? ''));
        if (!verifyReviewFormTiming($listingId, $revTs, $revSig, 2, 7200)) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Blocked review with invalid or instant form timing', ['listing_id' => $listingId]);
            }
            flash('Please wait a moment and submit your review again from the listing page.', FLASH_ERROR);
            redirect($backSlugUrl);
            return;
        }

        // Google reCAPTCHA v3 verification (rejects automated bots when configured)
        $recaptchaToken = trim((string)($_POST['g-recaptcha-response'] ?? ''));
        if (!verifyRecaptcha($recaptchaToken, 'submit_review')) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Blocked review failing reCAPTCHA check', ['listing_id' => $listingId]);
            }
            flash('Security check failed. Please ensure cookies/JavaScript are enabled and try again.', FLASH_ERROR);
            redirect($backSlugUrl);
            return;
        }

        $userName = mb_substr(trim((string)($_POST['reviewer_name']  ?? '')), 0, 80);
        $email    = mb_substr(trim((string)($_POST['reviewer_email'] ?? '')), 0, 150);
        $rating   = (int)($_POST['rating']        ?? 0);
        $comment  = mb_substr(trim((string)($_POST['comment']        ?? '')), 0, 1500);

        $errors   = [];
        if (mb_strlen($userName) < 2) $errors[] = 'Please enter your name.';
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || stripos($email, 'Email (optional)') !== false)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($rating < 1 || $rating > 5) $errors[] = 'Please give a rating between 1 and 5.';
        if (mb_strlen($comment) < 5)  $errors[] = 'Comment is too short.';

        if (ReviewModel::isBotReview([
            'user_name'   => $userName,
            'user_email'  => $email,
            'comment'     => $comment,
            'is_approved' => 1,
        ], false)) {
            if (class_exists('Logger')) {
                Logger::security('WARNING', 'Blocked bot-pattern review content', ['listing_id' => $listingId, 'name' => $userName]);
            }
            $errors[] = 'Reviews cannot include website links, HTML markup, or spam patterns.';
        }

        $reviewModel = new ReviewModel();
        if (empty($errors) && $reviewModel->hasRecentDuplicate($listingId, $comment)) {
            $errors[] = 'This review has already been submitted.';
        }

        if (empty($errors)) {
            $reviewModel->create([
                'listing_id' => $listingId,
                'user_name'  => $userName,
                'user_email' => $email,
                'rating'     => $rating,
                'comment'    => $comment,
            ]);
            flash('Thank you for your review! It is now live.', FLASH_SUCCESS);
        } else {
            flash(implode(' ', $errors), FLASH_ERROR);
        }

        redirect($backSlugUrl);
    }

    // ── Search results ───────────────────────────────────────
    public function search(): void {
        $query        = trim($_GET['q']    ?? '');
        $city         = trim($_GET['city'] ?? '');
        $categoryId   = (int)($_GET['cat'] ?? 0);
        $catSlug      = trim($_GET['cat_slug'] ?? '');
        $featuredOnly = !empty($_GET['featured']) && (string)$_GET['featured'] === '1';
        $rawSort      = (string)($_GET['sort'] ?? 'featured');
        $sort         = in_array($rawSort, ['featured', 'rating', 'newest'], true) ? $rawSort : 'featured';
        $page         = max(1, (int)($_GET['p'] ?? 1));

        $categories = (new CategoryModel())->getAll();

        // Convert slug to category ID if ID isn't provided
        if ($categoryId === 0 && $catSlug !== '') {
            foreach ($categories as $c) {
                if ($c['slug'] === $catSlug) {
                    $categoryId = (int)$c['category_id'];
                    break;
                }
            }
        }

        // Check if searching "Shops" (either by ID 4 or slug 'shops')
        $isShop = false;
        if ($catSlug === 'shops' || $categoryId === 4) {
            $isShop = true;
            $categoryId = 4; // Normalize to DB ID
        } elseif ($categoryId !== 0) {
            // Check if selected ID is strictly the Shops category
            foreach ($categories as $c) {
                if ((int)$c['category_id'] === $categoryId && $c['slug'] === 'shops') {
                    $isShop = true;
                    break;
                }
            }
        }

        if ($isShop) {
            // Render exclusive E-Commerce Shop view
            require_once BASE_PATH . 'models/ProductModel.php';
            $products = (new ProductModel())->getAll(true); // Only active
            include BASE_PATH . 'views/shop.php';
            return;
        }

        // Standard Business Listings view
        $lm         = new ListingModel();
        $listings   = $lm->search($query, $city, $categoryId, $page, $featuredOnly, $sort);
        $total      = $lm->countSearch($query, $city, $categoryId, $featuredOnly);
        $totalPages = (int)ceil($total / PER_PAGE);

        include BASE_PATH . 'views/search_results.php';
    }

    // ── Search autocomplete (JSON) ───────────────────────────
    public function autocomplete(): void {
        header('Content-Type: application/json; charset=utf-8');

        // Rate limit autocomplete (max 60 queries/min per IP)
        if (!RateLimiter::check('autocomplete', 60, 60)) {
            http_response_code(429);
            echo json_encode([
                'error'      => 'Too many requests',
                'categories' => [],
                'listings'   => []
            ]);
            return;
        }

        $query      = trim($_GET['q'] ?? '');
        $city       = trim($_GET['city'] ?? '');
        $focusField = (($_GET['focus'] ?? '') === 'city') ? 'city' : 'q';

        if (mb_strlen($query) < 2 && mb_strlen($city) < 2) {
            echo json_encode([
                'query'      => $query,
                'city'       => $city,
                'categories' => [],
                'listings'   => []
            ]);
            return;
        }

        $lm = new ListingModel();
        $data = $lm->autocomplete($query, $city, 6, $focusField);

        echo json_encode([
            'query'      => $query,
            'city'       => $city,
            'focus'      => $focusField,
            'categories' => $data['categories'] ?? [],
            'listings'   => $data['listings'] ?? [],
        ]);
    }
}
