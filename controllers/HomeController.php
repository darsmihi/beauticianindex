<?php
// ============================================================
// controllers/HomeController.php
// Public homepage controller (extracted from index.php)
// ============================================================

class HomeController {

    public function index(): void {
        $userCity  = mb_substr(trim((string)($_GET['city'] ?? $_COOKIE['user_city'] ?? '')), 0, 80);
        // Only serve/store shared anonymous HTML cache when no city filter or personal flash banner is active
        $isCacheable = !isLoggedIn() && empty($_SESSION['flash']) && $userCity === '';
        $cacheFile   = BASE_PATH . 'cache/home_default.html';
        $cacheTime   = 300; // 5 minutes

        if ($isCacheable && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
            $cacheMtime = filemtime($cacheFile);
            $assetMtime = max(
                @filemtime(BASE_PATH . 'assets/css/style.css') ?: 0,
                @filemtime(BASE_PATH . 'assets/css/mobile.css') ?: 0,
                @filemtime(BASE_PATH . 'assets/js/main.js') ?: 0,
                @filemtime(BASE_PATH . 'assets/js/carousels.js') ?: 0
            );
            if ($cacheMtime >= $assetMtime) {
                readfile($cacheFile);
                return;
            }
        }

        if ($isCacheable) {
            ob_start();
        }

        require_once BASE_PATH . 'models/ListingModel.php';
        require_once BASE_PATH . 'models/CategoryModel.php';
        require_once BASE_PATH . 'models/AdModel.php';
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        require_once BASE_PATH . 'models/EventModel.php';
        require_once BASE_PATH . 'models/ProductModel.php';

        $listingModel = new ListingModel();
        $featured     = $listingModel->getFeatured(20, $userCity);
        if ($userCity !== '' && empty($featured)) {
            $featured = $listingModel->getFeatured(20, '');
        }
        shuffle($featured);
        $categories  = (new CategoryModel())->getAll();
        $ads         = (new AdModel())->getActive();
        $advancedAds = (new AdvancedAdModel())->getActiveRandomized();
        $events      = (new EventModel())->getActive();
        $products    = (new ProductModel())->getAll(true);

        include BASE_PATH . 'views/home.php';

        if ($isCacheable) {
            $html = ob_get_contents();
            ob_end_flush();
            if ($html !== false && http_response_code() === 200 && empty($_SESSION['flash'])) {
                @file_put_contents($cacheFile, $html, LOCK_EX);
            }
        }
    }
}
