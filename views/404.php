<?php
// views/404.php
$pageTitle = '404 – Page Not Found';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section d-flex align-items-center justify-content-center" style="min-height:60vh">
  <div class="container text-center py-5">
    <div class="display-1 fw-800 text-warning mb-2">404</div>
    <h1 class="fw-700 mb-3">Page Not Found</h1>
    <p class="text-muted mb-4">The page you are looking for doesn't exist or has been moved.</p>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
      <a href="<?= APP_URL ?>" class="btn btn-warning fw-700 px-5">
        <i class="bi bi-house me-2"></i>Go Home
      </a>
      <a href="<?= APP_URL ?>index.php?page=search" class="btn btn-outline-secondary px-5">
        <i class="bi bi-search me-2"></i>Search Listings
      </a>
    </div>
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
