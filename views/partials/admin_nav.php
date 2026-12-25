<?php
// views/partials/admin_nav.php

$adminNavItems = [
  ['page'=>'admin',               'icon'=>'bi-speedometer2',   'label'=>'Overview'],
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
  ['page'=>'admin_change_password','icon'=>'bi-shield-lock',    'label'=>'Security'],
];
if (function_exists('isDeveloper') && isDeveloper()) {
  array_splice($adminNavItems, count($adminNavItems) - 1, 0, [
    ['page'=>'admin_add_listing', 'icon'=>'bi-plus-circle', 'label'=>'Add Listing'],
  ]);
}

$adminCurrentPage = $adminNavActive ?? ($_GET['page'] ?? 'admin');
?>

<div class="bi-admin-nav mb-4">
  <?php foreach ($adminNavItems as $nav): ?>
    <a href="<?= APP_URL ?>index.php?page=<?= $nav['page'] ?>"
       class="bi-admin-nav-item <?= $adminCurrentPage === $nav['page'] ? 'active' : '' ?>">
      <i class="<?= $nav['icon'] ?> me-1"></i><?= $nav['label'] ?>
    </a>
  <?php endforeach; ?>
</div>
