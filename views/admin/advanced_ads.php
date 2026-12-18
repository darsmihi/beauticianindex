<?php
// views/admin/advanced_ads.php
$pageTitle = 'Admin – Ad Carousel';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <!-- Page heading + Global Toggle -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
      <h2 class="fw-800 fs-4 mb-0"><i class="bi bi-images me-2 text-warning"></i>Ad Carousel (Advanced UI)</h2>
    </div>

    <div class="row g-4">

      <!-- Upload Form -->
      <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body p-4">
            <h5 class="fw-700 mb-3"><i class="bi bi-image me-2 text-warning"></i>Upload New Carousel Ad</h5>
            <form action="<?= APP_URL ?>index.php?page=admin_add_advanced_ad" method="POST" enctype="multipart/form-data">
              <?= csrfField() ?>

              <div class="mb-3">
                <label class="form-label fw-600">Desktop Image <span class="text-danger">*</span></label>
                <input type="file" name="ad_image" class="form-control" accept="image/*,image/svg+xml" required>
                <div class="form-text">Wide banner recommended – 16:9 ratio (e.g. 1280×720px). SVG also supported.</div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Mobile Image (16:9) <span class="text-muted small">(optional)</span></label>
                <input type="file" name="ad_mobile_image" class="form-control" accept="image/*,image/svg+xml">
                <div class="form-text">Shown on screens ≤767px. If not set, desktop image is used instead. Recommended: 640×360px.</div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Redirect URL <span class="text-muted small">(optional)</span></label>
                <input type="url" name="ad_link" class="form-control bi-form-input" placeholder="https://…">
                <div class="form-text">Makes the entire card clickable</div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Sort Order</label>
                <input type="number" name="sort_order" class="form-control bi-form-input" value="0" min="0">
                <div class="form-text">Lower = shows first (leftmost)</div>
              </div>
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" id="adActive" checked>
                <label class="form-check-label fw-600" for="adActive">Active on homepage</label>
              </div>
              <button class="btn btn-warning w-100 fw-700" type="submit">
                <i class="bi bi-upload me-2"></i>Upload Ad
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Ad List -->
      <div class="col-lg-8">
        <h5 class="fw-700 mb-3">
          Current Carousel Ads
          <span class="badge bg-secondary ms-2"><?= count($ads) ?></span>
        </h5>

        <?php if (empty($ads)): ?>
          <div class="text-center text-muted py-5 border rounded">
            <i class="bi bi-images fs-1 d-block mb-2 opacity-25"></i>
            No ads uploaded yet. Use the form to add your first ad.
          </div>
        <?php else: ?>
          <div id="adSortList" class="d-flex flex-column gap-3">
            <?php foreach ($ads as $idx => $ad): ?>
              <div class="card border-0 shadow-sm ad-item" data-id="<?= (int)$ad['ad_id'] ?>">
                <div class="row g-0 align-items-center">

                  <div class="col-auto p-3 text-center" style="min-width:52px;">
                    <span class="badge bg-light text-dark fw-700 border">Ord: <?= (int)$ad['sort_order'] ?></span>
                  </div>

                  <!-- Thumbnail -->
                  <div class="col-3 col-md-3">
                    <img src="<?= UPLOAD_URL . h($ad['image']) ?>"
                         class="img-fluid rounded"
                         style="height:90px;width:100%;object-fit:cover;"
                         alt="ad thumbnail">
                  </div>

                  <!-- Info -->
                  <div class="col p-3">
                    <div class="d-flex flex-wrap gap-2 align-items-center mt-1">
                      <span class="badge <?= $ad['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                        <?= $ad['is_active'] ? 'Active' : 'Inactive' ?>
                      </span>
                      <?php if (!empty($ad['link'])): ?>
                        <span class="badge bg-light text-muted border small">
                          <i class="bi bi-link-45deg me-1"></i>Linked
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="col-auto p-3 d-flex flex-wrap justify-content-end gap-2">
                    <!-- Toggle -->
                    <form action="<?= APP_URL ?>index.php?page=admin_toggle_advanced_ad" method="POST" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int)$ad['ad_id'] ?>">
                      <button type="submit"
                              class="btn btn-sm <?= $ad['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                              title="<?= $ad['is_active'] ? 'Deactivate' : 'Activate' ?>">
                        <i class="bi <?= $ad['is_active'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                      </button>
                    </form>
                    <!-- Edit -->
                    <a href="<?= APP_URL ?>index.php?page=admin_edit_advanced_ad&id=<?= (int)$ad['ad_id'] ?>"
                       class="btn btn-sm btn-outline-primary" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <!-- Delete -->
                    <form action="<?= APP_URL ?>index.php?page=admin_delete_advanced_ad" method="POST"
                          onsubmit="return confirm('Delete this ad permanently?')" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int)$ad['ad_id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>

                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div><!-- /col -->

    </div><!-- /row -->
  </div><!-- /container -->
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
