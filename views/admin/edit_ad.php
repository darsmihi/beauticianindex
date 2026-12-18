<?php
// views/admin/edit_ad.php
$pageTitle = 'Admin – Edit Ad';
include BASE_PATH . 'views/partials/header.php';
$adminNavActive = 'admin_ads';
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="d-flex align-items-center gap-3 mb-4">
      <a href="<?= APP_URL ?>index.php?page=admin_ads" class="btn btn-sm btn-outline-secondary rounded-pill">
        <i class="bi bi-arrow-left me-1"></i>Back to Ads
      </a>
      <h2 class="fw-800 fs-4 mb-0">Edit Ad</h2>
    </div>

    <div class="row g-4 justify-content-center">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">

            <!-- Current image preview -->
            <?php if (!empty($ad['image'])): ?>
              <div class="mb-4">
                <p class="fw-600 mb-2">Current Image</p>
                <div style="border-radius:12px;overflow:hidden;aspect-ratio:16/9;background:#f0ecf5;">
                  <img src="<?= UPLOAD_URL . h($ad['image']) ?>"
                       style="width:100%;height:100%;object-fit:cover;" alt="Current ad image">
                </div>
              </div>
            <?php endif; ?>

            <form action="<?= APP_URL ?>index.php?page=admin_save_ad&id=<?= (int)$ad['ad_id'] ?>"
                  method="POST" enctype="multipart/form-data">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int)$ad['ad_id'] ?>">

              <div class="mb-3">
                <label class="form-label fw-600">Replace Desktop Image <span class="text-muted small">(leave empty to keep current)</span></label>
                <input type="file" name="ad_image" class="form-control" accept="image/*">
                <div class="form-text">Wide banner recommended – 16:9 ratio (e.g. 1280×720px)</div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Mobile Image (16:9) <span class="text-muted small">(optional)</span></label>
                <?php if (!empty($ad['mobile_image'])): ?>
                  <div class="mb-2 d-flex align-items-center gap-3">
                    <img src="<?= UPLOAD_URL . h($ad['mobile_image']) ?>"
                         style="height:56px;width:100px;object-fit:cover;border-radius:8px;" alt="Current mobile ad">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" name="remove_mobile_image" id="removeMobileImg" value="1">
                      <label class="form-check-label small text-danger" for="removeMobileImg">Remove mobile image</label>
                    </div>
                  </div>
                <?php endif; ?>
                <input type="file" name="ad_mobile_image" class="form-control" accept="image/*">
                <div class="form-text">Shown on screens ≤767px. Leave empty to keep current.</div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Title</label>
                <input type="text" name="ad_title" class="form-control bi-form-input"
                       value="<?= h($ad['title'] ?? '') ?>" placeholder="Ad headline">
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Description</label>
                <textarea name="ad_description" class="form-control bi-form-input" rows="2"
                          placeholder="Short text shown below title"><?= h($ad['description'] ?? '') ?></textarea>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Link URL <span class="text-muted small">(makes card clickable)</span></label>
                <input type="url" name="ad_link" class="form-control bi-form-input"
                       value="<?= h($ad['link'] ?? '') ?>" placeholder="https://…">
              </div>

              <div class="row g-2 mb-3">
                <div class="col">
                  <label class="form-label fw-600">CTA Button Text</label>
                  <input type="text" name="cta_text" class="form-control bi-form-input"
                         value="<?= h($ad['cta_text'] ?? '') ?>" placeholder="Book Now">
                </div>
                <div class="col">
                  <label class="form-label fw-600">CTA URL</label>
                  <input type="url" name="cta_url" class="form-control bi-form-input"
                         value="<?= h($ad['cta_url'] ?? '') ?>" placeholder="https://…">
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Sort Order</label>
                <input type="number" name="sort_order" class="form-control bi-form-input"
                       value="<?= (int)($ad['sort_order'] ?? 0) ?>" min="0">
                <div class="form-text">Lower number = appears first (leftmost) in carousel</div>
              </div>

              <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="is_active" id="adActive"
                       <?= $ad['is_active'] ? 'checked' : '' ?>>
                <label class="form-check-label fw-600" for="adActive">Active (visible on homepage)</label>
              </div>

              <div class="d-flex gap-2">
                <button class="btn btn-warning fw-700 flex-fill" type="submit">
                  <i class="bi bi-check-circle me-2"></i>Save Changes
                </button>
                <a href="<?= APP_URL ?>index.php?page=admin_ads" class="btn btn-outline-secondary fw-600">
                  Cancel
                </a>
              </div>

            </form>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
