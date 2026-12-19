<?php
// views/dashboard/renew.php
$pageTitle = 'Renew Listing Subscription';
include BASE_PATH . 'views/partials/header.php';

$origPrice   = ($priceData['original_amount'] ?? 0) / 100;
$finalPrice  = ($priceData['final_amount'] ?? 0) / 100;
$discAmt     = ($priceData['discount'] ?? 0) / 100;
$isFreeTotal = ((int)($priceData['final_amount'] ?? 0) === 0);
$isDevBypass = isEligibleForLocalPaymentBypass();
$durDays     = max(1, (int)($priceData['duration_days'] ?? 365));
$today       = date('Y-m-d');
$curEnd      = !empty($listing['end_date']) ? (string)$listing['end_date'] : '';
$baseDate    = ($curEnd !== '' && $curEnd >= $today) ? $curEnd : $today;
$newEndFmt   = date('d M Y', strtotime($baseDate . ' +' . $durDays . ' days'));
?>

<section class="bi-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-6">
        <div class="card border-0 shadow-lg rounded-4">
          <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
              <div class="mx-auto mb-3 rounded-circle d-inline-flex align-items-center justify-content-center"
                   style="width:60px;height:60px;background:var(--bi-vanilla);color:var(--bi-hibiscus);font-size:1.6rem;">
                <i class="bi bi-arrow-repeat"></i>
              </div>
              <h1 class="h4 fw-800 mb-1">Renew Your Listing</h1>
              <p class="text-muted small mb-0"><?= h($listing['name'] ?? 'Your Listing') ?></p>
            </div>

            <div class="p-3 rounded-3 mb-4" style="background:#fff8f9;border:1.5px dashed rgba(219,108,124,.45);">
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Current expiry</span>
                <strong><?= $curEnd !== '' ? h(date('d M Y', strtotime($curEnd))) : 'Not set' ?></strong>
              </div>
              <div class="d-flex justify-content-between small mb-2">
                <span class="text-muted">New expiry after renewal</span>
                <strong class="text-success"><?= h($newEndFmt) ?></strong>
              </div>
              <hr class="my-2">
              <div class="d-flex justify-content-between align-items-center">
                <span class="fw-600">Plan Fee (<?= $durDays ?> days)</span>
                <span class="fw-700">₹<?= number_format($origPrice) ?></span>
              </div>
              <div class="d-flex justify-content-between align-items-center text-success small mt-1" id="renewDiscountRow" style="<?= $discAmt > 0 ? '' : 'display:none' ?>">
                <span id="renewDiscountLabel">
                  <?= ($priceData['applied'] ?? '') === 'coupon' && !empty($priceData['coupon_code']) ? 'Coupon (' . h($priceData['coupon_code']) . ')' : 'Discount' ?>
                </span>
                <span>−₹<span id="renewDiscountAmount"><?= number_format($discAmt) ?></span></span>
              </div>
              <hr class="my-2">
              <div class="d-flex justify-content-between align-items-center">
                <span class="fw-800">Total Payable</span>
                <span class="fs-4 fw-800" style="color:var(--bi-hibiscus);" id="renewFinalPrice">₹<?= number_format($finalPrice) ?></span>
              </div>
            </div>

            <!-- Coupon Box -->
            <div class="mb-4">
              <label class="form-label fw-600 small">Have a coupon code?</label>
              <div class="input-group">
                <input type="text" id="renewCouponInput" class="form-control bi-form-input text-uppercase"
                       placeholder="Enter coupon code" value="<?= h($couponCode ?? '') ?>">
                <button type="button" class="btn btn-outline-secondary" id="renewApplyCouponBtn">Apply</button>
              </div>
              <div id="renewCouponMsg" class="form-text mt-1"></div>
            </div>

            <form action="<?= APP_URL ?>index.php?page=renew_checkout" method="POST" id="renewForm">
              <?= csrfField() ?>
              <input type="hidden" name="listing_id" value="<?= (int)$listing['listing_id'] ?>">
              <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="agree_subscription" value="1" id="renewAgree" required>
                <label class="form-check-label small" for="renewAgree">
                  I agree to the <a href="<?= APP_URL ?>index.php?page=subscription_info" target="_blank">Subscription Terms</a>
                  for <strong><?= $durDays ?> days</strong> renewal validity.
                </label>
              </div>

              <?php if ($isDevBypass): ?>
                <div class="alert alert-info py-2 px-3 small mb-3">
                  <i class="bi bi-tools me-1"></i><strong>Localhost Dev Mode:</strong> Payment is bypassed locally.
                </div>
              <?php endif; ?>

              <div class="d-flex justify-content-between align-items-center gap-2">
                <a href="<?= APP_URL ?>index.php?page=dashboard" class="btn btn-outline-secondary">
                  <i class="bi bi-arrow-left me-1"></i>Back
                </a>
                <button type="submit" id="renewPayBtn" class="btn fw-700 px-4 py-2" disabled
                        style="background:var(--bi-hibiscus);color:#fff;border:none;border-radius:10px;">
                  <i class="bi <?= ($isFreeTotal || $isDevBypass) ? 'bi-check2-circle' : 'bi-lock' ?> me-1" id="renewPayIcon"></i>
                  <span id="renewPayLabel"><?= $isFreeTotal ? 'Renew Listing Free' : 'Proceed to Pay' ?></span>
                  <span id="renewPayAmount" <?= $isFreeTotal ? 'style="display:none"' : '' ?>>₹<?= number_format($finalPrice) ?></span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var cb = document.getElementById('renewAgree');
  var btn = document.getElementById('renewPayBtn');
  if (cb && btn) {
    cb.addEventListener('change', function () { btn.disabled = !this.checked; });
  }
  var applyBtn = document.getElementById('renewApplyCouponBtn');
  var input = document.getElementById('renewCouponInput');
  var msg = document.getElementById('renewCouponMsg');
  if (input && applyBtn) {
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); applyBtn.click(); }
    });
    applyBtn.addEventListener('click', function () {
      applyBtn.disabled = true;
      msg.className = 'form-text mt-1 text-muted';
      msg.textContent = 'Applying...';
      fetch('<?= APP_URL ?>index.php?page=apply_coupon', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'coupon_code=' + encodeURIComponent(input.value.trim()) + '&csrf_token=' + encodeURIComponent('<?= csrfToken() ?>')
      })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        applyBtn.disabled = false;
        msg.className = 'form-text mt-1 fw-600 ' + (res.success ? 'text-success' : 'text-danger');
        msg.textContent = res.message || '';
        if (!res.priceData) return;
        var finalAmt = res.priceData.final_amount / 100;
        var disc = res.priceData.discount / 100;
        document.getElementById('renewFinalPrice').textContent = '₹' + finalAmt.toLocaleString('en-IN');
        var lbl = document.getElementById('renewPayLabel');
        var amt = document.getElementById('renewPayAmount');
        var ico = document.getElementById('renewPayIcon');
        if (finalAmt <= 0) {
          lbl.textContent = 'Renew Listing Free';
          amt.style.display = 'none';
          ico.className = 'bi bi-check2-circle me-1';
        } else {
          lbl.textContent = 'Proceed to Pay';
          amt.style.display = '';
          amt.textContent = '₹' + finalAmt.toLocaleString('en-IN');
          ico.className = 'bi <?= $isDevBypass ? 'bi-check2-circle' : 'bi-lock' ?> me-1';
        }
        var dRow = document.getElementById('renewDiscountRow');
        if (disc > 0) {
          dRow.style.display = '';
          document.getElementById('renewDiscountAmount').textContent = disc.toLocaleString('en-IN');
          document.getElementById('renewDiscountLabel').textContent =
            (res.priceData.applied === 'coupon' && res.priceData.coupon_code) ? 'Coupon (' + res.priceData.coupon_code + ')' : 'Discount';
        } else {
          dRow.style.display = 'none';
        }
      })
      .catch(function () {
        applyBtn.disabled = false;
        msg.className = 'form-text mt-1 text-danger';
        msg.textContent = 'Network error. Please try again.';
      });
    });
  }
})();
</script>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
