<?php
// views/admin/coupons.php
$pageTitle = 'Admin – Coupons';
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
        <a class="nav-link text-dark fw-600" href="<?= APP_URL ?>index.php?page=admin_promotions">
          <i class="bi bi-megaphone me-1"></i>Promotions
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link active fw-600" href="<?= APP_URL ?>index.php?page=admin_coupons">
          <i class="bi bi-ticket-detailed me-1"></i>Coupons
        </a>
      </li>
    </ul>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center p-3 h-100">
                <h6 class="text-muted fw-600">Total Valid Coupons</h6>
                <h3 class="fw-800 text-primary mb-0"><?= h($analytics['total_coupons']) ?></h3>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center p-3 h-100">
                <h6 class="text-muted fw-600">Flash Offers Active</h6>
                <h3 class="fw-800 text-warning mb-0"><?= h($analytics['flash_offers']) ?></h3>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-800 fs-4 mb-0">Coupons Management</h2>
        <button class="btn btn-warning fw-700" data-bs-toggle="modal" data-bs-target="#addCouponModal">
            <i class="bi bi-plus-circle me-2"></i>New Coupon
        </button>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Status</th>
              <th>Code</th>
              <th>Discount</th>
              <th>Usage</th>
              <th>Expiry</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($coupons)): ?>
            <tr><td colspan="6" class="text-center py-4 text-muted">No coupons found.</td></tr>
            <?php else: ?>
                <?php foreach ($coupons as $coup): ?>
                  <tr>
                    <td>
                      <?php if($coup['is_active']): ?>
                        <span class="badge bg-success">Active</span>
                      <?php else: ?>
                        <span class="badge bg-secondary">Inactive</span>
                      <?php endif; ?>
                      <?php if($coup['is_auto_gen']): ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-lightning-fill"></i> Flash</span>
                      <?php endif; ?>
                    </td>
                    <td><strong class="text-uppercase"><?= h($coup['code']) ?></strong></td>
                    <td>
                        <?php 
                        if ($coup['discount_type'] === 'fixed') { echo '₹' . number_format($coup['discount_value'] / 100) . ' Off'; }
                        elseif ($coup['discount_type'] === 'percentage') { echo $coup['discount_value'] . '% Off'; }
                        ?>
                    </td>
                    <td>
                        <div class="progress" style="height: 6px; width: 60px; display:inline-block; margin-right: 5px;">
                          <?php
                          $pct = 0;
                          $limit = $coup['max_usage'] ? $coup['max_usage'] : INF;
                          if ($limit !== INF) {
                              $pct = min(100, round(($coup['used_count'] / $limit) * 100));
                          }
                          ?>
                          <div class="progress-bar <?= $pct >= 100 ? 'bg-danger' : 'bg-success' ?>" role="progressbar" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <small class="text-muted">
                        <?= $coup['used_count'] ?> / <?= $coup['max_usage'] ? $coup['max_usage'] : '∞' ?>
                        </small>
                    </td>
                    <td>
                      <?php if ($coup['expiry_date']): ?>
                        <?= date('d M Y', strtotime($coup['expiry_date'])) ?>
                      <?php else: ?>
                        <span class="badge bg-info text-dark"><i class="bi bi-infinity me-1"></i>Lifetime</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center gap-2">
                            <!-- Edit button only — delete removed from listing per requirements -->
                            <button type="button" class="btn btn-sm btn-outline-primary btn-edit-coupon"
                                    data-coupon="<?= h(json_encode($coup, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                    title="Edit Coupon">
                                <i class="bi bi-pencil"></i> Edit
                            </button>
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
<div class="modal fade" id="addCouponModal" tabindex="-1" aria-labelledby="addCouponModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-800" id="addCouponModalLabel">Add/Edit Coupon</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <form action="<?= APP_URL ?>index.php?page=admin_save_coupon" method="POST" id="couponForm">
          <?= csrfField() ?>
          <input type="hidden" name="id" id="coupon_id" value="0">
          
          <div class="row g-3">
              <div class="col-md-12">
                  <label class="form-label fw-600">Coupon Code <span class="text-danger">*</span></label>
                  <input type="text" name="code" id="coupon_code" class="form-control bi-form-input text-uppercase" placeholder="e.g. SUMMERSALE20" required>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">Discount Type <span class="text-danger">*</span></label>
                  <select name="discount_type" id="discount_type" class="form-select bi-form-input" required>
                      <option value="fixed">Fixed Amount Off</option>
                      <option value="percentage">Percentage Off (%)</option>
                  </select>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">Discount Value <span class="text-danger">*</span></label>
                  <input type="number" name="discount_value" id="discount_value" class="form-control bi-form-input" required min="1">
                  <div class="form-text">For Fixed: enter Rupees (e.g. 500 = ₹500). For Percentage: enter number (e.g. 100 = 100% off).</div>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">Usage Limit</label>
                  <input type="number" name="usage_limit" id="usage_limit" class="form-control bi-form-input" min="0">
                  <div class="form-text">Max users who can apply this. Leave 0 for unlimited.</div>
              </div>

              <div class="col-md-6">
                  <label class="form-label fw-600">Expiry Date / Time</label>
                  <input type="datetime-local" name="expiry_date" id="expiry_date" class="form-control bi-form-input">
                  <div class="form-check mt-2">
                      <input class="form-check-input" type="checkbox" name="is_lifetime" id="is_lifetime" value="1">
                      <label class="form-check-label fw-600 small" for="is_lifetime">
                          <i class="bi bi-infinity me-1 text-info"></i>Lifetime Coupon (No Expiry)
                      </label>
                  </div>
              </div>

              <div class="col-md-6 mt-2">
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                    <label class="form-check-label fw-600" for="is_active">Coupon Active</label>
                  </div>
              </div>
              
              <div class="col-md-6 mt-2">
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_flash_offer" id="is_flash_offer">
                    <label class="form-check-label fw-600" for="is_flash_offer"><i class="bi bi-lightning-fill text-warning"></i> Flash Offer (Auto-Apply on Checkout)</label>
                  </div>
              </div>
          </div>

          <div class="mt-4 text-end">
              <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-warning fw-700 px-5 ms-2">Save Coupon</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function editCoupon(coup) {
    document.getElementById('coupon_id').value = coup.coupon_id;
    document.getElementById('coupon_code').value = coup.code;
    document.getElementById('discount_type').value = coup.discount_type;
    
    let dv = coup.discount_value;
    if (coup.discount_type === 'fixed') {
        dv = dv / 100;
    }
    document.getElementById('discount_value').value = dv;
    
    document.getElementById('usage_limit').value = coup.max_usage || '';
    
    const lifetimeCb = document.getElementById('is_lifetime');
    const expiryInput = document.getElementById('expiry_date');

    if (coup.expiry_date) {
        let ed = new Date(coup.expiry_date);
        let etZ = new Date(ed.getTime() - (ed.getTimezoneOffset() * 60000)).toISOString().slice(0, 16);
        expiryInput.value = etZ;
        lifetimeCb.checked = false;
        expiryInput.disabled = false;
    } else {
        expiryInput.value = '';
        lifetimeCb.checked = true;
        expiryInput.disabled = true;
    }
    
    document.getElementById('is_active').checked = coup.is_active == 1;
    document.getElementById('is_flash_offer').checked = coup.is_auto_gen == 1;
    
    document.getElementById('addCouponModalLabel').textContent = 'Edit Coupon: ' + coup.code;
    var myModal = new bootstrap.Modal(document.getElementById('addCouponModal'));
    myModal.show();
}

// Bind edit buttons safely via data-coupon attribute
document.querySelectorAll('.btn-edit-coupon').forEach(function (btn) {
    btn.addEventListener('click', function () {
        editCoupon(JSON.parse(this.dataset.coupon));
    });
});

// Lifetime checkbox toggle: disable/enable the date field
document.getElementById('is_lifetime').addEventListener('change', function() {
    const expiryInput = document.getElementById('expiry_date');
    if (this.checked) {
        expiryInput.value = '';
        expiryInput.disabled = true;
    } else {
        expiryInput.disabled = false;
    }
});

document.getElementById('addCouponModal').addEventListener('hidden.bs.modal', function () {
    document.getElementById('couponForm').reset();
    document.getElementById('coupon_id').value = '0';
    document.getElementById('is_active').checked = true;
    document.getElementById('is_flash_offer').checked = false;
    document.getElementById('is_lifetime').checked = false;
    document.getElementById('expiry_date').disabled = false;
    document.getElementById('addCouponModalLabel').textContent = 'Add/Edit Coupon';
});
</script>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
