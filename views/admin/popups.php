<?php
// views/admin/popups.php
$pageTitle = 'Manage Pop Ups';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>
    
    <div class="row mb-4 align-items-center">
      <div class="col-md-6">
        <h2 class="bi-section-title mb-0">Website Pop Ups</h2>
      </div>
      <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <button class="btn btn-warning shadow-sm fw-700" data-bs-toggle="modal" data-bs-target="#addPopupModal">
          <i class="bi bi-plus-circle me-1"></i> Add New Pop Up
        </button>
      </div>
    </div>

    <div class="bi-dashboard-card p-0">
      <div class="table-responsive">
        <table class="table bi-table mb-0 align-middle">
          <thead class="table-light">
            <tr>
              <th style="min-width: 150px;">Image</th>
              <th>Title</th>
              <th>Status</th>
              <th>Link</th>
              <th>WhatsApp Number</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($popups)): ?>
            <tr>
              <td colspan="6" class="text-center py-4 text-muted">No pop ups found. Add one above.</td>
            </tr>
            <?php else: foreach ($popups as $pup): ?>
            <tr>
              <td>
                <img src="<?= UPLOAD_URL . h($pup['image']) ?>" alt="<?= h($pup['title']) ?>"
                     style="height: 60px; width: 100px; object-fit: cover; border-radius: 6px;">
              </td>
              <td class="fw-bold"><?= h($pup['title']) ?></td>
              <td>
                <form action="<?= APP_URL ?>index.php?page=admin_popups_action" method="POST" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="toggle_active">
                  <input type="hidden" name="id" value="<?= $pup['id'] ?>">
                  <?php if ($pup['is_active']): ?>
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Active</button>
                  <?php else: ?>
                    <button type="submit" class="btn btn-sm btn-secondary rounded-pill px-3">Inactive</button>
                  <?php endif; ?>
                </form>
              </td>
              <td class="text-truncate" style="max-width: 150px;">
                <?php if (!empty($pup['link'])): ?>
                  <a href="<?= safeUrl($pup['link']) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                    <?= h($pup['link']) ?>
                  </a>
                <?php else: ?>
                  <span class="text-muted small">None</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($pup['whatsapp_number'])): ?>
                  <?= h($pup['whatsapp_number']) ?>
                <?php else: ?>
                  <span class="text-muted small">None</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <form action="<?= APP_URL ?>index.php?page=admin_popups_action" method="POST" class="d-inline"
                      onsubmit="return confirm('Are you sure you want to delete this pop up?');">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $pup['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</section>

<!-- Add Pop Up Modal -->
<div class="modal fade" id="addPopupModal" tabindex="-1" aria-labelledby="addPopupModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <form action="<?= APP_URL ?>index.php?page=admin_popups_action" method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        
        <div class="modal-header bg-light border-0">
          <h5 class="modal-title fw-bold" id="addPopupModalLabel">Create New Website Pop Up</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label fw-bold">Internal Reference Title</label>
            <input type="text" name="title" class="form-control focus-ring" required placeholder="e.g., Summer Sale Offer">
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">Pop Up Graphic (Image) <span class="text-danger">*</span></label>
            <input type="file" name="popup_image" class="form-control" accept="image/jpeg, image/png, image/webp" required>
            <div class="form-text">Recommended shape: Square or Portrait (e.g., 600x800px).</div>
          </div>
          
          <div class="mb-3">
            <label class="form-label fw-bold">Click Destination URL (Optional)</label>
            <input type="url" name="link" class="form-control focus-ring" placeholder="https://example.com/sale">
            <div class="form-text">If provided, the entire image will be clickable.</div>
          </div>
          
          <div class="mb-4">
            <label class="form-label fw-bold">WhatsApp Number Button (Optional)</label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="bi bi-whatsapp text-success"></i></span>
              <input type="text" name="whatsapp_number" class="form-control focus-ring" placeholder="e.g., +919000000000">
            </div>
            <div class="form-text">Shows a floating WhatsApp CTA icon directly inside the popup.</div>
          </div>

          <div class="form-check form-switch fs-5 mb-2">
            <input class="form-check-input" type="checkbox" role="switch" id="statusSwitch" name="is_active" checked>
            <label class="form-check-label fs-6 ms-2" for="statusSwitch">Set as Active immediately</label>
          </div>
        </div>
        
        <div class="modal-footer border-0 bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning fw-700 px-4">Upload Pop Up</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
