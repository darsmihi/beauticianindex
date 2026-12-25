<?php
// views/admin/index.php – Admin Dashboard
$pageTitle = 'Admin Dashboard';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Top Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <!-- Stats cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-4 col-lg-2-4">
        <a href="<?= APP_URL ?>index.php?page=admin_listings" class="bi-stat-card text-decoration-none">
          <i class="bi bi-shop"></i>
          <span><?= $stats['total_listings'] ?></span>
          <small>Total Listings</small>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2-4">
        <a href="<?= APP_URL ?>index.php?page=admin_listings&status=active" class="bi-stat-card bi-stat-card--green text-decoration-none">
          <i class="bi bi-check-circle"></i>
          <span><?= $stats['active_listings'] ?></span>
          <small>Active</small>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2-4">
        <a href="<?= APP_URL ?>index.php?page=admin_listings&status=pending" class="bi-stat-card bi-stat-card--orange text-decoration-none">
          <i class="bi bi-clock-history"></i>
          <span><?= $stats['pending_listings'] ?></span>
          <small>Pending</small>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2-4">
        <a href="<?= APP_URL ?>index.php?page=admin_users" class="bi-stat-card bi-stat-card--blue text-decoration-none">
          <i class="bi bi-people"></i>
          <span><?= $stats['total_users'] ?></span>
          <small>Users</small>
        </a>
      </div>
      <div class="col-6 col-md-4 col-lg-2-4">
        <a href="<?= APP_URL ?>index.php?page=admin_popups" class="bi-stat-card bi-stat-card--purple text-decoration-none">
          <i class="bi bi-window-stack"></i>
          <span><?= $stats['total_popups'] ?? 0 ?></span>
          <small>Pop Ups</small>
        </a>
      </div>
    </div>

    <!-- Quick actions grid -->
    <div class="row g-3">
      <?php 
      // We use the same items as in the sidebar nav but excluding "Overview"
      $quickItems = [
        ['page'=>'admin_users',         'icon'=>'bi-people',         'label'=>'Registered Users'],
        ['page'=>'admin_listings',      'icon'=>'bi-shop',           'label'=>'Listings'],
        ['page'=>'admin_events',        'icon'=>'bi-calendar-event', 'label'=>'Events'],
        ['page'=>'admin_popups',        'icon'=>'bi-window-stack',   'label'=>'Pop Ups'],
        ['page'=>'admin_reviews',       'icon'=>'bi-chat-square',    'label'=>'Reviews'],
        ['page'=>'admin_ads',           'icon'=>'bi-image',          'label'=>'Home Cover Image'],
        ['page'=>'admin_advanced_ads',  'icon'=>'bi-images',         'label'=>'Ad Carousel'],
        ['page'=>'admin_payment_report','icon'=>'bi-credit-card',    'label'=>'Payments'],
        ['page'=>'admin_pricing',       'icon'=>'bi-tags',           'label'=>'Pricing & Offers'],
        ['page'=>'admin_coupon_sales',  'icon'=>'bi-receipt-cutoff', 'label'=>'Coupon Sales Tracker'],
        ['page'=>'admin_products',      'icon'=>'bi-cart',           'label'=>'Shop Items'],
        ['page'=>'admin_client_listings','icon'=>'bi-person-plus',   'label'=>'Client Onboarding'],
        ['page'=>'admin_change_password','icon'=>'bi-shield-lock',   'label'=>'Security'],
      ];
      if (function_exists('isDeveloper') && isDeveloper()) {
        array_splice($quickItems, count($quickItems) - 1, 0, [
          ['page'=>'admin_add_listing', 'icon'=>'bi-plus-circle', 'label'=>'Add Listing (Dev)'],
          ['page'=>'dashboard',         'icon'=>'bi-person-workspace', 'label'=>'User Dashboard Preview'],
        ]);
      }
      foreach ($quickItems as $nav): ?>
        <div class="col-6 col-md-4">
          <a href="<?= APP_URL ?>index.php?page=<?= $nav['page'] ?>"
             class="bi-admin-quick-card text-decoration-none">
            <i class="<?= $nav['icon'] ?> display-6 mb-2 text-warning"></i>
            <h6 class="fw-700 mb-0"><?= $nav['label'] ?></h6>
          </a>
        </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
