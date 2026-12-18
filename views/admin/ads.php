<?php
// views/admin/ads.php
$pageTitle = 'Admin – Home Cover Image';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <!-- Page heading + Global Toggle -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
      <h2 class="fw-800 fs-4 mb-0"><i class="bi bi-image me-2 text-warning"></i>Home Cover Image</h2>
      <div class="d-flex align-items-center gap-3">
        <span class="fw-600 text-muted small">Cover carousel on homepage:</span>
        <form action="<?= APP_URL ?>index.php?page=admin_toggle_carousel" method="POST" class="d-inline">
          <?= csrfField() ?>
          <button type="submit" class="btn btn-sm <?= $carouselEnabled ? 'btn-success' : 'btn-outline-secondary' ?> rounded-pill fw-700 px-3">
            <i class="bi <?= $carouselEnabled ? 'bi-toggle-on' : 'bi-toggle-off' ?> me-1"></i>
            <?= $carouselEnabled ? 'ON' : 'OFF' ?>
          </button>
        </form>
      </div>
    </div>

    <div class="row g-4">

      <!-- Upload Form -->
      <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body p-4">
            <h5 class="fw-700 mb-3"><i class="bi bi-image me-2 text-warning"></i>Upload New Ad</h5>
            <form action="<?= APP_URL ?>index.php?page=admin_add_ad" method="POST" enctype="multipart/form-data">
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
                <label class="form-label fw-600">Title <span class="text-muted small">(optional)</span></label>
                <input type="text" name="ad_title" class="form-control bi-form-input" placeholder="Ad headline">
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Description <span class="text-muted small">(optional)</span></label>
                <textarea name="ad_description" class="form-control bi-form-input" rows="2"
                          placeholder="Short text shown below title"></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Link URL <span class="text-muted small">(optional)</span></label>
                <input type="url" name="ad_link" class="form-control bi-form-input" placeholder="https://…">
                <div class="form-text">Makes the entire card clickable</div>
              </div>
              <div class="row g-2 mb-3">
                <div class="col">
                  <label class="form-label fw-600">CTA Button Text</label>
                  <input type="text" name="cta_text" class="form-control bi-form-input" placeholder="Book Now">
                </div>
                <div class="col">
                  <label class="form-label fw-600">CTA URL</label>
                  <input type="url" name="cta_url" class="form-control bi-form-input" placeholder="https://…">
                </div>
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
          Current Ads
          <span class="badge bg-secondary ms-2"><?= count($ads) ?></span>
        </h5>

        <?php if (empty($ads)): ?>
          <div class="text-center text-muted py-5 border rounded">
            <i class="bi bi-image fs-1 d-block mb-2 opacity-25"></i>
            No ads uploaded yet. Use the form to add your first ad.
          </div>
        <?php else: ?>
          <div id="adSortList" class="d-flex flex-column gap-3">
            <?php foreach ($ads as $idx => $ad): ?>
              <div class="card border-0 shadow-sm ad-item" data-id="<?= (int)$ad['ad_id'] ?>">
                <div class="row g-0 align-items-center">

                  <!-- Drag handle + order arrows -->
                  <div class="col-auto p-3 text-center" style="min-width:52px;">
                    <div class="d-flex flex-column gap-1">
                      <button class="btn btn-sm btn-outline-secondary py-0 order-up-btn"
                              data-id="<?= (int)$ad['ad_id'] ?>"
                              data-order="<?= max(0, (int)$ad['sort_order'] - 1) ?>"
                              title="Move up">
                        <i class="bi bi-chevron-up"></i>
                      </button>
                      <span class="badge bg-light text-dark fw-700 border"><?= (int)$ad['sort_order'] ?></span>
                      <button class="btn btn-sm btn-outline-secondary py-0 order-down-btn"
                              data-id="<?= (int)$ad['ad_id'] ?>"
                              data-order="<?= (int)$ad['sort_order'] + 1 ?>"
                              title="Move down">
                        <i class="bi bi-chevron-down"></i>
                      </button>
                    </div>
                  </div>

                  <!-- Thumbnail -->
                  <div class="col-3 col-md-2">
                    <img src="<?= UPLOAD_URL . h($ad['image']) ?>"
                         class="img-fluid rounded"
                         style="height:72px;width:100%;object-fit:cover;"
                         alt="ad thumbnail">
                  </div>

                  <!-- Info -->
                  <div class="col p-3">
                    <p class="fw-700 mb-0 lh-sm"><?= h($ad['title'] ?: '(No title)') ?></p>
                    <?php if (!empty($ad['description'])): ?>
                      <p class="small text-muted mb-1 text-truncate" style="max-width:260px">
                        <?= h($ad['description']) ?>
                      </p>
                    <?php endif; ?>
                    <div class="d-flex flex-wrap gap-2 align-items-center mt-1">
                      <span class="badge <?= $ad['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                        <?= $ad['is_active'] ? 'Active' : 'Inactive' ?>
                      </span>
                      <?php if (!empty($ad['cta_text'])): ?>
                        <span class="badge bg-info text-dark">
                          <i class="bi bi-cursor me-1"></i><?= h($ad['cta_text']) ?>
                        </span>
                      <?php endif; ?>
                      <?php if (!empty($ad['link'])): ?>
                        <span class="badge bg-light text-muted border small">
                          <i class="bi bi-link-45deg me-1"></i>Linked
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="col-auto p-3 d-flex flex-column gap-2">
                    <!-- Toggle -->
                    <form action="<?= APP_URL ?>index.php?page=admin_toggle_ad" method="POST" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int)$ad['ad_id'] ?>">
                      <button type="submit"
                              class="btn btn-sm <?= $ad['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                              title="<?= $ad['is_active'] ? 'Deactivate' : 'Activate' ?>">
                        <i class="bi <?= $ad['is_active'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                      </button>
                    </form>
                    <!-- Edit -->
                    <a href="<?= APP_URL ?>index.php?page=admin_edit_ad&id=<?= (int)$ad['ad_id'] ?>"
                       class="btn btn-sm btn-outline-primary" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <!-- Delete -->
                    <form action="<?= APP_URL ?>index.php?page=admin_delete_ad" method="POST"
                          onsubmit="return confirm('Delete this ad permanently?')">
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

<!-- Order AJAX script -->
<script>
document.querySelectorAll('.order-up-btn, .order-down-btn').forEach(btn => {
  btn.addEventListener('click', function () {
    const id    = parseInt(this.dataset.id,   10);
    const order = parseInt(this.dataset.order, 10);
    fetch('<?= APP_URL ?>index.php?page=admin_update_ad_order', {
      method : 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': '<?= h(csrfToken()) ?>'
      },
      body   : JSON.stringify({ id, order, csrf_token: '<?= h(csrfToken()) ?>' })
    }).then(r => r.json()).then(d => {
      if (d.ok) window.location.reload();
    });
  });
});
</script>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
