<?php
// views/shop.php
$pageTitle = 'Shop Beauty Products';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-5 bg-light">
  <div class="container-xl">

    <!-- Header Section -->
    <div class="text-center mb-5">
      <h1 class="fw-800 display-5" style="color:var(--bi-hibiscus)">Beauty Shop</h1>
      <p class="lead text-muted mx-auto" style="max-width: 600px;">
        Browse and buy premium beauty products directly from verified retailers.
      </p>
    </div>

    <!-- Go back/Filter (Optional simple nav to normal search) -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
      <h5 class="fw-700 mb-0"><?= count($products) ?> Product<?= count($products) !== 1 ? 's' : '' ?> Available</h5>
      <a href="<?= APP_URL ?>index.php?page=search" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-grid-3x3-gap me-1"></i> Browse Services Instead
      </a>
    </div>

    <?php if (empty($products)): ?>
      <div class="text-center py-5 bg-white rounded shadow-sm">
        <i class="bi bi-cart-x display-1 text-muted opacity-25 d-block mb-3"></i>
        <h4 class="text-muted">No products available at the moment.</h4>
        <p class="text-muted">Please check back later.</p>
      </div>
    <?php else: ?>
      
      <!-- E-Commerce Product Grid -->
      <div class="row bi-shop-grid row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
        <?php foreach ($products as $p): ?>
          <div class="col">
            <div class="card bi-product-card h-100 shadow-sm rounded-4 overflow-hidden position-relative bg-white">
              
              <!-- Product Image -->
              <div class="ratio ratio-1x1 bg-white">
                <img src="<?= UPLOAD_URL . h($p['image']) ?>" alt="<?= h($p['name']) ?>" 
                     width="300" height="300" class="w-100 h-100 object-fit-contain p-3" loading="lazy" decoding="async">
              </div>

              <!-- Product Details -->
              <div class="card-body d-flex flex-column text-center pt-2">
                <h5 class="card-title fw-700 fs-6 text-dark mb-1 lh-sm" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                  <?= h($p['name']) ?>
                </h5>
                <h6 class="fw-800 fs-5 mt-auto mb-3" style="color: var(--bi-sunglo);">
                  ₹<?= number_format($p['price'], 2) ?>
                </h6>
                
                <!-- Action Buttons -->
                <div class="d-grid gap-2 mt-auto">
                  <a href="<?= safeUrl($p['buy_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn fw-700" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                    <i class="bi bi-bag-check me-1"></i> Buy Now
                  </a>
                  
                  <div class="d-flex gap-2">
                    <?php if (!empty($p['whatsapp'])): ?>
                      <a href="<?= formatWhatsAppUrl($p['whatsapp']) ?>" 
                         target="_blank" rel="noopener noreferrer" class="btn btn-sm flex-fill" style="background:#25D366;color:#fff;font-weight:600">
                        <i class="bi bi-whatsapp"></i> Chat
                      </a>
                    <?php endif; ?>
                    
                    <?php if (!empty($p['phone'])): ?>
                      <a href="tel:<?= preg_replace('/[^0-9+]/', '', $p['phone']) ?>" 
                         class="btn btn-sm flex-fill btn-outline-dark fw-600">
                        <i class="bi bi-telephone"></i> Call
                      </a>
                    <?php endif; ?>
                  </div>
                </div>

              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <?php endif; ?>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
