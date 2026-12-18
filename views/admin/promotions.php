<?php
// views/admin/promotions.php
$pageTitle = 'Admin – Promotions';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <!-- Pricing Sub-Navigation -->
    <ul class="nav nav-pills mb-4 pb-2 border-bottom">
      <li class="nav-item">
        <a class="nav-link text-dark fw-600" href="<?= APP_URL ?>index.php?page=admin_pricing">
          <i class="bi bi-box me-1"></i>Base Plan
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link active fw-600" href="<?= APP_URL ?>index.php?page=admin_promotions">
          <i class="bi bi-megaphone me-1"></i>Promotions
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-dark fw-600" href="<?= APP_URL ?>index.php?page=admin_coupons">
          <i class="bi bi-ticket-detailed me-1"></i>Coupons
        </a>
      </li>
    </ul>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-800 fs-4 mb-0">Promotional Campaigns</h2>
        <button class="btn btn-warning fw-700" data-bs-toggle="modal" data-bs-target="#addPromotionModal">
            <i class="bi bi-plus-circle me-2"></i>New Promotion
        </button>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Status</th>
              <th>Campaign Name</th>
              <th>Discount</th>
              <th>Valid From</th>
              <th>Valid Until</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($promotions)): ?>
            <tr><td colspan="6" class="text-center py-4 text-muted">No promotions found.</td></tr>
            <?php else: ?>
                <?php foreach ($promotions as $promo): ?>
                  <tr>
                    <td>
                      <?php if($promo['is_active']): ?>
                        <span class="badge bg-success">Active</span>
                      <?php else: ?>
                        <span class="badge bg-secondary">Inactive</span>
                      <?php endif; ?>
                    </td>
                    <td class="fw-600"><?= h($promo['name']) ?></td>
                    <td>
                        <?php 
                        if ($promo['discount_type'] === 'fixed') { echo '₹' . number_format($promo['discount_value'] / 100) . ' Off'; }
                        elseif ($promo['discount_type'] === 'percentage') { echo $promo['discount_value'] . '% Off'; }
                        elseif ($promo['discount_type'] === 'override') { echo 'Set to ₹' . number_format($promo['discount_value'] / 100); }
                        ?>
                    </td>
                    <td><?= date('d M Y, H:i', strtotime($promo['start_date'])) ?></td>
                    <td><?= $promo['end_date'] ? date('d M Y, H:i', strtotime($promo['end_date'])) : '<span class="text-muted">No Expiry</span>' ?></td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-promo"
                                    data-promo="<?= h(json_encode($promo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="<?= APP_URL ?>index.php?page=admin_delete_promotion" method="POST"
                                  onsubmit="return confirm('Delete this promotion?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int)$promo['offer_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Add / Edit Modal -->
<div class="modal fade" id="addPromotionModal" tabindex="-1" aria-labelledby="addPromotionModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-800" id="addPromotionModalLabel">Add/Edit Promotion</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <form action="<?= APP_URL ?>index.php?page=admin_save_promotion" method="POST" id="promoForm">
          <?= csrfField() ?>
          <input type="hidden" name="id" id="promo_id" value="0">
          
          <div class="row g-3">
              <div class="col-md-12">
                  <label class="form-label fw-600">Campaign Name <span class="text-danger">*</span></label>
                  <input type="text" name="promo_name" id="promo_name" class="form-control bi-form-input" placeholder="e.g. Early Bird Offer" required>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">Discount Type <span class="text-danger">*</span></label>
                  <select name="discount_type" id="discount_type" class="form-select bi-form-input" required>
                      <option value="fixed">Fixed Amount Off</option>
                      <option value="percentage">Percentage Off (%)</option>
                      <option value="override">Override (Fixed New Price)</option>
                  </select>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">Discount Value <span class="text-danger">*</span></label>
                  <input type="number" name="discount_value" id="discount_value" class="form-control bi-form-input" required>
                  <div class="form-text">For Fixed/Override, enter as Rupees (e.g. 500 for ₹500). For Percentage, enter number (e.g. 25).</div>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">Start Date <span class="text-danger">*</span></label>
                  <input type="datetime-local" name="start_date" id="start_date" class="form-control bi-form-input" required>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">End Date</label>
                  <input type="datetime-local" name="end_date" id="end_date" class="form-control bi-form-input">
                  <div class="form-text">Leave blank for no expiry.</div>
              </div>

              <div class="col-md-12 mt-4">
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                    <label class="form-check-label fw-600" for="is_active">Promotion Active</label>
                  </div>
              </div>
          </div>

          <div class="mt-4 text-end">
              <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-warning fw-700 px-5 ms-2">Save Promotion</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function editPromo(promo) {
    document.getElementById('promo_id').value = promo.offer_id;
    document.getElementById('promo_name').value = promo.name;
    document.getElementById('discount_type').value = promo.discount_type;
    
    let dv = promo.discount_value;
    if (promo.discount_type === 'fixed' || promo.discount_type === 'override') {
        dv = dv / 100;
    }
    document.getElementById('discount_value').value = dv;
    
    // Format dates for datetime-local
    let sd = new Date(promo.start_date);
    let stZ = new Date(sd.getTime() - (sd.getTimezoneOffset() * 60000)).toISOString().slice(0, 16);
    document.getElementById('start_date').value = stZ;

    if (promo.end_date) {
        let ed = new Date(promo.end_date);
        let etZ = new Date(ed.getTime() - (ed.getTimezoneOffset() * 60000)).toISOString().slice(0, 16);
        document.getElementById('end_date').value = etZ;
    } else {
        document.getElementById('end_date').value = '';
    }
    
    document.getElementById('is_active').checked = promo.is_active == 1;
    
    var myModal = new bootstrap.Modal(document.getElementById('addPromotionModal'));
    myModal.show();
}

// Bind edit buttons safely via data-promo attribute
document.querySelectorAll('.btn-edit-promo').forEach(function (btn) {
    btn.addEventListener('click', function () {
        editPromo(JSON.parse(this.dataset.promo));
    });
});

// Reset form on modal hide
document.getElementById('addPromotionModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('promoForm').reset();
    document.getElementById('promo_id').value = '0';
    document.getElementById('is_active').checked = true;
});
</script>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
