<?php
// views/admin/edit_event.php
$isEdit = !empty($event);
$pageTitle = $isEdit ? 'Edit Event' : 'Add New Event';
include BASE_PATH . 'views/partials/header.php';

$adminNavActive = 'admin_events';

// Decode existing other_socials for pre-fill
$existingOtherSocials = [];
if ($isEdit && !empty($event['other_socials'])) {
    $decoded = json_decode($event['other_socials'], true);
    if (is_array($decoded)) $existingOtherSocials = $decoded;
}
?>

<section class="bi-section py-4">
  <div class="container-xl" style="max-width: 800px;">
    
    <!-- Admin Top Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="fw-700 mb-0"><?= $pageTitle ?></h3>
      <a href="<?= APP_URL ?>index.php?page=admin_events" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Events
      </a>
    </div>

    <?php if (!empty($formErrors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($formErrors as $err): ?>
            <li><?= h($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="bi-form-card p-4 bg-white rounded shadow-sm">
      <form action="<?= APP_URL ?>index.php?page=<?= $isEdit ? 'admin_update_event&id='.$event['event_id'] : 'admin_add_event' ?>" 
            method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        
        <div class="row g-3">
          
          <div class="col-12">
            <label class="form-label fw-600">Event Name <span class="text-danger">*</span></label>
            <input type="text" name="event_name" class="form-control" required
                   value="<?= h($event['name'] ?? '') ?>"
                   placeholder="e.g. Bridal Makeup Workshop">
          </div>

          <div class="col-12">
            <label class="form-label fw-600">Description</label>
            <textarea name="event_description" class="form-control" rows="3"
                      placeholder="Brief details about the event…"><?= h($event['description'] ?? '') ?></textarea>
          </div>
          
          <div class="col-md-6">
            <label class="form-label fw-600">Price <span class="text-danger">*</span></label>
            <input type="text" name="event_price" class="form-control" required
                   value="<?= h($event['price'] ?? '') ?>"
                   placeholder="e.g. ₹500 / Free">
          </div>

          <div class="col-md-6">
            <label class="form-label fw-600">Event Date</label>
            <input type="text" name="event_date" class="form-control"
                   value="<?= h($event['event_date'] ?? '') ?>"
                   placeholder="e.g. 5 Mar 2025">
          </div>
          
          <div class="col-12">
            <label class="form-label fw-600">Venue</label>
            <input type="text" name="event_venue" class="form-control"
                   value="<?= h($event['venue'] ?? '') ?>"
                   placeholder="City / Hall name">
          </div>

          <div class="col-12">
            <label class="form-label fw-600">Registration / Info Link <span class="text-danger">*</span></label>
            <input type="url" name="event_link" class="form-control" required
                   value="<?= h($event['event_link'] ?? '') ?>"
                   placeholder="https://…">
          </div>
          
          <div class="col-md-6">
            <label class="form-label fw-600">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" 
                   value="<?= h($event['sort_order'] ?? 0) ?>" min="0">
          </div>

        </div>

        <!-- ── Social Links ─────────────────────────────────────── -->
        <hr class="my-4">
        <h5 class="fw-700 mb-3"><i class="bi bi-share me-2 text-warning"></i>Social Links</h5>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-600">
              <i class="bi bi-whatsapp me-1" style="color:#25D366"></i>WhatsApp Link
            </label>
            <input type="url" name="whatsapp" class="form-control"
                   value="<?= h($event['whatsapp'] ?? '') ?>"
                   placeholder="https://wa.me/...">
          </div>
          
          <div class="col-md-6">
            <label class="form-label fw-600">
              <i class="bi bi-instagram me-1" style="color:#E1306C"></i>Instagram Link
            </label>
            <input type="url" name="instagram" class="form-control"
                   value="<?= h($event['instagram'] ?? '') ?>"
                   placeholder="https://instagram.com/...">
          </div>
          
          <div class="col-md-6">
            <label class="form-label fw-600">
              <i class="bi bi-facebook me-1" style="color:#1877F2"></i>Facebook Link
            </label>
            <input type="url" name="facebook" class="form-control"
                   value="<?= h($event['facebook'] ?? '') ?>"
                   placeholder="https://facebook.com/...">
          </div>

          <div class="col-md-6">
            <label class="form-label fw-600">
              <i class="bi bi-youtube me-1" style="color:#FF0000"></i>YouTube Link
            </label>
            <input type="url" name="youtube" class="form-control"
                   value="<?= h($event['youtube'] ?? '') ?>"
                   placeholder="https://youtube.com/@channel">
          </div>
        </div>

        <!-- ── Other Social Media (Dynamic) ─────────────────────── -->
        <div class="card border-0 bg-light rounded-3 p-3 mb-3">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-700 mb-0">
              <i class="bi bi-plus-square me-2 text-warning"></i>Other Social Media Handles
            </h6>
            <button type="button" id="addSocialBtn" class="btn btn-outline-warning btn-sm">
              <i class="bi bi-plus-circle me-1"></i>Add More
            </button>
          </div>

          <div id="otherSocialsContainer">
            <?php if (!empty($existingOtherSocials)): ?>
              <?php foreach ($existingOtherSocials as $os): ?>
              <div class="row g-2 mb-2 other-social-row align-items-center">
                <div class="col-sm-4">
                  <input type="text" name="social_platform[]" class="form-control form-control-sm"
                         placeholder="Platform (e.g. Twitter)"
                         value="<?= h($os['platform']) ?>">
                </div>
                <div class="col-sm-7">
                  <input type="url" name="social_url[]" class="form-control form-control-sm"
                         placeholder="https://..."
                         value="<?= h($os['url']) ?>">
                </div>
                <div class="col-sm-1 text-center">
                  <button type="button" class="btn btn-outline-danger btn-sm remove-social-row"
                          title="Remove">
                    <i class="bi bi-x-lg"></i>
                  </button>
                </div>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <!-- Empty placeholder row shown when no data -->
              <div class="row g-2 mb-2 other-social-row align-items-center">
                <div class="col-sm-4">
                  <input type="text" name="social_platform[]" class="form-control form-control-sm"
                         placeholder="Platform (e.g. Twitter)">
                </div>
                <div class="col-sm-7">
                  <input type="url" name="social_url[]" class="form-control form-control-sm"
                         placeholder="https://...">
                </div>
                <div class="col-sm-1 text-center">
                  <button type="button" class="btn btn-outline-danger btn-sm remove-social-row"
                          title="Remove">
                    <i class="bi bi-x-lg"></i>
                  </button>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <p class="text-muted small mb-0 mt-1">
            <i class="bi bi-info-circle me-1"></i>
            Leave both fields empty to ignore a row. Only filled rows are saved.
          </p>
        </div>

        <!-- ── Event Image ────────────────────────────────────────── -->
        <hr class="my-4">
        <div class="col-12">
          <label class="form-label fw-600">Event Image</label>
          
          <?php if ($isEdit && !empty($event['image'])): ?>
            <div class="mb-2">
              <img src="<?= UPLOAD_URL . h($event['image']) ?>" 
                   alt="Current Image" class="rounded border" style="max-height: 150px; object-fit: contain; background: #fff;">
            </div>
            <div class="form-text mb-2 text-muted">Upload a new image to replace the current one.</div>
          <?php endif; ?>
          
          <input type="file" name="event_image" class="form-control" accept="image/*">
          <div class="form-text">Recommended: 1200x600px aspect ratio.</div>
        </div>
        
        <hr class="my-4">
        
        <div class="d-flex justify-content-end gap-2">
          <a href="<?= APP_URL ?>index.php?page=admin_events" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-warning fw-700 px-4">
            <?= $isEdit ? 'Update Event' : 'Add Event' ?>
          </button>
        </div>
        
      </form>
    </div>
    
  </div>
</section>

<script>
(function () {
  // Template for a new other-social row
  function newSocialRow() {
    const row = document.createElement('div');
    row.className = 'row g-2 mb-2 other-social-row align-items-center';
    row.innerHTML = `
      <div class="col-sm-4">
        <input type="text" name="social_platform[]" class="form-control form-control-sm"
               placeholder="Platform (e.g. Twitter)">
      </div>
      <div class="col-sm-7">
        <input type="url" name="social_url[]" class="form-control form-control-sm"
               placeholder="https://...">
      </div>
      <div class="col-sm-1 text-center">
        <button type="button" class="btn btn-outline-danger btn-sm remove-social-row" title="Remove">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>`;
    return row;
  }

  // Add More button
  document.getElementById('addSocialBtn').addEventListener('click', function () {
    document.getElementById('otherSocialsContainer').appendChild(newSocialRow());
  });

  // Remove row (delegated)
  document.getElementById('otherSocialsContainer').addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-social-row');
    if (!btn) return;
    const rows = this.querySelectorAll('.other-social-row');
    if (rows.length > 1) {
      btn.closest('.other-social-row').remove();
    } else {
      // Clear last row instead of removing it
      btn.closest('.other-social-row').querySelectorAll('input').forEach(i => i.value = '');
    }
  });
})();
</script>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
