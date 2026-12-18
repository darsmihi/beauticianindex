<?php
// ============================================================
// controllers/HomeController.php
// Public homepage controller (extracted from index.php)
// ============================================================

class HomeController {

    public function index(): void {
        $userCity  = trim($_GET['city'] ?? $_COOKIE['user_city'] ?? '');
        $cacheFile = BASE_PATH . 'cache/home_' . md5($userCity) . '.html';
        $cacheTime = 300; // 5 minutes

        if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime && !isLoggedIn()) {
            readfile($cacheFile);
            return;
        }

        if (!isLoggedIn()) {
            ob_start();
        }

        require_once BASE_PATH . 'models/ListingModel.php';
        require_once BASE_PATH . 'models/CategoryModel.php';
        require_once BASE_PATH . 'models/AdModel.php';
        require_once BASE_PATH . 'models/AdvancedAdModel.php';
        require_once BASE_PATH . 'models/EventModel.php';
        require_once BASE_PATH . 'models/ProductModel.php';

        $featured    = (new ListingModel())->getFeatured(20, $userCity);
        shuffle($featured);
        $categories  = (new CategoryModel())->getAll();
        $ads         = (new AdModel())->getActive();
        $advancedAds = (new AdvancedAdModel())->getActiveRandomized();
        $events      = (new EventModel())->getActive();
        $products    = (new ProductModel())->getAll(true);

        include BASE_PATH . 'views/home.php';

        if (!isLoggedIn()) {
            $html = ob_get_contents();
            ob_end_flush();
            if ($html !== false) {
                @file_put_contents($cacheFile, $html);
            }
        }
    }
}
