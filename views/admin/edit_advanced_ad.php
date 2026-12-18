<?php
// views/admin/edit_advanced_ad.php
$pageTitle = 'Edit Carousel Ad';
include BASE_PATH . 'views/partials/header.php';
$adminNavActive = 'admin_advanced_ads';
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="d-flex align-items-center mb-4 gap-3">
      <a href="<?= APP_URL ?>index.php?page=admin_advanced_ads" class="btn btn-outline-secondary btn-sm rounded-pill">
        <i class="bi bi-arrow-left me-1"></i>Back
      </a>
      <h2 class="fw-800 fs-4 mb-0">Edit Carousel Ad</h2>
    </div>

    <div class="row">
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">

            <form action="<?= APP_URL ?>index.php?page=admin_save_advanced_ad" method="POST" enctype="multipart/form-data">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$ad['ad_id'] ?>">

              <!-- Current images -->
              <div class="row g-3 mb-4">
                <div class="col-sm-6">
                  <label class="form-label fw-600 text-muted small mb-1">Current Desktop Image</label>
                  <?php if (!empty($ad['image'])): ?>
                    <img src="<?= UPLOAD_URL . h($ad['image']) ?>" class="img-fluid rounded border mb-2" style="max-height:140px;object-fit:cover;">
                  <?php else: ?>
                    <div class="text-muted small">None</div>
                  <?php endif; ?>
                </div>
                <div class="col-sm-6">
                  <label class="form-label fw-600 text-muted small mb-1">Current Mobile Image</label>
                  <?php if (!empty($ad['mobile_image'])): ?>
                    <img src="<?= UPLOAD_URL . h($ad['mobile_image']) ?>" class="img-fluid rounded border mb-2" style="max-height:140px;object-fit:cover;">
                    <div class="form-check mt-1">
                      <input class="form-check-input" type="checkbox" name="remove_mobile_image" value="1" id="rmMobile">
                      <label class="form-check-label text-danger small" for="rmMobile">Remove mobile image</label>
                    </div>
                  <?php else: ?>
                    <div class="text-muted small">None</div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Replace Desktop Image</label>
                <input type="file" name="ad_image" class="form-control" accept="image/*,image/svg+xml">
                <div class="form-text">Leave blank to keep existing.</div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-600">Replace/Upload Mobile Image</label>
                <input type="file" name="ad_mobile_image" class="form-control" accept="image/*,image/svg+xml">
                <div class="form-text">Leave blank to keep existing.</div>
              </div>

              <hr class="text-muted opacity-25 mb-4">

              <div class="mb-3">
                <label class="form-label fw-600">Redirect URL</label>
                <input type="url" name="ad_link" class="form-control bi-form-input" 
                       value="<?= h($ad['link'] ?? '') ?>" placeholder="https://…">
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Sort Order</label>
                <input type="number" name="sort_order" class="form-control bi-form-input" 
                       value="<?= (int)$ad['sort_order'] ?>" min="0">
              </div>

              <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="is_active" id="adActiveEdit" 
                       <?= $ad['is_active'] ? 'checked' : '' ?>>
                <label class="form-check-label fw-600" for="adActiveEdit">Active on homepage</label>
              </div>

              <button class="btn btn-warning w-100 fw-700" type="submit">
                <i class="bi bi-save me-2"></i>Save Changes
              </button>
            </form>

          </div>
        </div>
      </div>
    </div>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
