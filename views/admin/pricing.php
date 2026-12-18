<?php
// views/admin/pricing.php
$pageTitle = 'Admin – Pricing Config';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <!-- Pricing Sub-Navigation -->
    <ul class="nav nav-pills mb-4 pb-2 border-bottom">
      <li class="nav-item">
        <a class="nav-link active fw-600" href="<?= APP_URL ?>index.php?page=admin_pricing">
          <i class="bi bi-box me-1"></i>Base Plan
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-dark fw-600" href="<?= APP_URL ?>index.php?page=admin_promotions">
          <i class="bi bi-megaphone me-1"></i>Promotions
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-dark fw-600" href="<?= APP_URL ?>index.php?page=admin_coupons">
          <i class="bi bi-ticket-detailed me-1"></i>Coupons
        </a>
      </li>
    </ul>

    <h2 class="fw-800 fs-4 mb-4">Base Listing Plan Configuration</h2>

    <div class="row">
      <div class="col-md-6">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <form action="<?= APP_URL ?>index.php?page=admin_save_pricing" method="POST">
              <?= csrfField() ?>
              
              <div class="mb-3">
                <label class="form-label fw-600">Plan Name <span class="text-danger">*</span></label>
                <input type="text" name="plan_name" class="form-control bi-form-input" 
                       value="<?= h($priceData['name'] ?? 'Beauty Portal Listing') ?>" required>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Description</label>
                <textarea name="description" class="form-control bi-form-input" rows="3"><?= h($priceData['description'] ?? 'Standard 1-year listing membership') ?></textarea>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Base Price (in paise) <span class="text-danger">*</span></label>
                <input type="number" name="base_price" class="form-control bi-form-input" 
                       value="<?= (int)($priceData['base_price'] ?? 299900) ?>" required>
                <div class="form-text">Example: For ₹2999, enter <strong>299900</strong></div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Membership Duration (Days) <span class="text-danger">*</span></label>
                <input type="number" name="duration_days" class="form-control bi-form-input" 
                       value="<?= (int)($priceData['duration_days'] ?? 365) ?>" required>
              </div>

              <div class="form-check form-switch mb-4">
                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?php echo (isset($priceData['is_active']) && $priceData['is_active']) ? 'checked' : ''; ?>>
                <label class="form-check-label fw-600" for="isActive">Plan Active (Publicly Available)</label>
              </div>

              <button class="btn btn-warning w-100 fw-700" type="submit">
                <i class="bi bi-save me-2"></i>Save Configuration
              </button>
            </form>
          </div>
        </div>
      </div>
      
      <div class="col-md-6">
        <div class="alert alert-info border-info bg-white shadow-sm h-100">
            <h5 class="fw-700 text-info"><i class="bi bi-info-circle-fill me-2"></i>How it works</h5>
            <p class="text-muted">The Base Listing Plan acts as the default subscription cost across the entire portal.</p>
            <ul class="text-muted mb-0 pl-3">
                <li class="mb-2"><strong>Price formatting:</strong> Because Razorpay operates in the smallest currency unit, all prices must be saved in paise (1 INR = 100 paise).</li>
                <li class="mb-2"><strong>Promotions:</strong> If an active promotional campaign is running, it will automatically override or discount the base price shown here.</li>
                <li><strong>Coupons:</strong> Users can manually apply active coupons during checkout for even further discounts.</li>
            </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
