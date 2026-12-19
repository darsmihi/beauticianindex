<?php
// views/add_listing/wizard.php
$pageTitle = 'Add Your Business Listing';
$extraHead = '';
include BASE_PATH . 'views/partials/header.php';

// Resolve selected category slug from session
$pending     = $_SESSION['pending_listing'] ?? [];
$errors      = $_SESSION['form_errors']     ?? [];
unset($_SESSION['form_errors']);

$catSlug = $pending['cat_slug'] ?? '';   // 'beauty-parlour' | 'makeup-artist' | 'beauty-academy'
$catName = $pending['cat_name'] ?? '';

// User-facing step labels (steps 2-5 map to these)
$stepLabels = ['Basic Details', 'Contact & Social', 'Services & Media', 'Payment'];

// Indian states for state dropdown
$indianStates = INDIAN_STATES;
?>

<section class="bi-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-9">

        <!-- Page header -->
        <div class="text-center mb-4">
          <h1 class="fw-800">Add Your Business Listing</h1>
          <?php if ($step === 1):
            require_once BASE_PATH . 'models/PricingModel.php';
            $__wizardPlanPrice  = (new PricingModel())->calculateFinalPrice(null);
            $__wizardFeeDisplay = '₹' . number_format($__wizardPlanPrice['final_amount'] / 100);
          ?>
            <p class="text-muted">Complete all 4 steps, then pay <?= h($__wizardFeeDisplay) ?> to go live.</p>
          <?php else: ?>
            <p class="text-muted">Complete all 4 steps to publish your listing.</p>
          <?php endif; ?>
        </div>

        <?php if ($step > 1): ?>
        <!-- Step indicator (shown from step 2 onward) -->
        <div class="bi-steps-indicator mb-4">
          <?php foreach ($stepLabels as $i => $label):
            $n   = $i + 1;           // 1-based user step (maps to internal step n+1)
            $int = $i + 2;           // internal step number
            $cls = ($int < $step) ? 'done' : (($int === $step) ? 'active' : '');
          ?>
            <div class="bi-step <?= $cls ?>">
              <div class="bi-step-circle">
                <?= $int < $step ? '<i class="bi bi-check-lg"></i>' : $n ?>
              </div>
              <span class="bi-step-label"><?= $label ?></span>
            </div>
            <?php if ($n < 4): ?><div class="bi-step-line <?= $int < $step ? 'done' : '' ?>"></div><?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Errors -->
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger mb-3">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div class="card border-0 shadow-lg">
          <div class="card-body p-4 p-md-5">

<?php if ($step >= 1 && $step <= 4):
  $wizardPostBase = APP_URL . 'index.php?page=add_listing&step=';
  $wizardGetBase  = APP_URL . 'index.php?page=add_listing&step=';
  $step4NextLabel = 'Review & Pay';
  include BASE_PATH . 'views/partials/wizard_step_fields.php';
?>

<!-- ══════════════════════════════════════════════════════════════
     STEP 5  –  Review & Pay
     ══════════════════════════════════════════════════════════════ -->
<?php elseif ($step === 5): ?>
<h4 class="fw-700 mb-1">
  <i class="bi bi-credit-card me-2" style="color:var(--bi-sunglo)"></i>Review &amp; Pay
</h4>
<p class="text-muted small mb-4">Step 4 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<?php include BASE_PATH . 'views/partials/wizard_review_summary.php'; ?>

<?php
require_once BASE_PATH . 'models/PricingModel.php';
$pricingModel = new PricingModel();
$priceData = $pricingModel->calculateFinalPrice($_SESSION['applied_coupon_code'] ?? null);
$origPrice = $priceData['original_amount'] / 100;
$finalPrice = $priceData['final_amount'] / 100;
$discount = $priceData['discount'] / 100;
$promoName = $priceData['active_promo_name'];
$couponCode = $priceData['coupon_code'];
?>

<div class="card bg-light border-0 mb-4 bi-price-box">
  <div class="card-body">
    <h5 class="fw-700 mb-3">Payment Summary</h5>
    
    <div class="d-flex justify-content-between mb-2">
      <span class="text-muted"><?= h($priceData['plan_name'] ?? 'Annual Listing') ?></span>
      <span class="fw-600">₹<span id="summaryOrigPrice"><?= number_format($origPrice) ?></span></span>
    </div>

    <div class="d-flex justify-content-between mb-3 text-success" id="summaryDiscountRow" style="<?= $discount > 0 ? '' : 'display:none' ?>">
      <span id="summaryDiscountLabel">
        <?php if ($couponCode) echo 'Coupon (' . h($couponCode) . ')'; elseif ($promoName) echo 'Offer (' . h($promoName) . ')'; else echo 'Discount'; ?>
      </span>
      <span class="fw-600">- ₹<span id="summaryDiscountAmount"><?= number_format($discount) ?></span></span>
    </div>

    <hr>
    
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="fw-700 mb-0">Total Amount</h5>
      <h4 class="fw-800 text-success mb-0" id="summaryFinalPrice" style="color:var(--bi-hibiscus) !important">₹<?= number_format($finalPrice) ?></h4>
    </div>
  </div>
</div>

<!-- Coupon Section -->
<div class="mb-4">
  <label class="form-label fw-600">Have a Coupon Code?</label>
  <div class="input-group">
    <input type="text" id="couponCodeInput" class="form-control" placeholder="Enter code" value="<?= h($couponCode ?? '') ?>">
    <button type="button" class="btn btn-outline-secondary" id="applyCouponBtn">Apply</button>
  </div>
  <div id="couponMessage" class="form-text mt-1"></div>
</div>

<!-- Subscription Declaration -->
<div class="alert alert-warning border-warning mb-4" style="border-left:4px solid var(--bi-sunglo)">
  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="agreeSubscription" required>
    <label class="form-check-label fw-600" for="agreeSubscription">
      I understand that my listing is <strong>subscription-based</strong> and valid for <strong><?= (int)$priceData['duration_days'] ?> days</strong>
      from the date of payment. After expiry, my listing will be automatically deactivated unless renewed.
      I have read the <a href="<?= APP_URL ?>index.php?page=subscription_info" target="_blank">Subscription Terms</a>.
    </label>
  </div>
</div>

<?php if (isEligibleForLocalPaymentBypass()): ?>
<div class="alert alert-info py-2 px-3 mb-4 d-flex align-items-center" style="font-size:0.875rem; border-left: 4px solid var(--bi-sunglo);">
  <i class="bi bi-tools me-2 fs-5 text-primary"></i>
  <div>
    <strong>Localhost Dev Mode:</strong> Payment gateway is bypassed in this environment. Clicking below will instantly simulate payment success.
  </div>
</div>
<?php endif; ?>

<form action="<?= APP_URL ?>index.php?page=checkout" method="POST" id="payForm">
  <?= csrfField() ?>
  <input type="hidden" name="agree_subscription" value="1">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="<?= APP_URL ?>index.php?page=add_listing&step=4" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <div class="text-end">
      <?php
      $isDevBypass = isEligibleForLocalPaymentBypass();
      $isFreeTotal = ((int)($priceData['final_amount'] ?? 0) === 0);
      ?>
      <button class="btn fw-700 btn-lg px-4 px-md-5" type="submit" id="proceedPayBtn" disabled 
              style="background-color:var(--bi-hibiscus); color:white; border:none">
        <i class="bi <?= ($isFreeTotal || $isDevBypass) ? 'bi-check2-circle' : 'bi-lock' ?> me-2" id="proceedPayIcon"></i>
        <span id="proceedPayLabel"><?= $isFreeTotal ? 'Publish Listing Free' : 'Proceed to Pay' ?></span>
        <span id="btnPayAmount" <?= $isFreeTotal ? 'style="display:none"' : '' ?>>₹<?= number_format($finalPrice) ?></span>
        <?= $isDevBypass ? '<span class="badge bg-light text-dark ms-2 small" style="font-size:0.75rem">Dev Mode</span>' : '' ?>
      </button>
      <div id="agreeHint" class="form-text text-muted mt-1">Check the subscription agreement box above to continue.</div>
    </div>
  </div>
</form>

<script>
(function(){
  var cb = document.getElementById('agreeSubscription');
  var btn = document.getElementById('proceedPayBtn');
  var hint = document.getElementById('agreeHint');
  if(cb && btn){
    cb.addEventListener('change', function(){
      btn.disabled = !this.checked;
      if (hint) hint.style.display = this.checked ? 'none' : '';
    });
  }

  // Coupon Logic
  const applyBtn = document.getElementById('applyCouponBtn');
  const couponInput = document.getElementById('couponCodeInput');
  const msgBox = document.getElementById('couponMessage');

  if(couponInput && applyBtn){
    couponInput.addEventListener('keydown', function(e){
      if (e.key === 'Enter') {
        e.preventDefault();
        applyBtn.click();
      }
    });
  }

  if(applyBtn){
    applyBtn.addEventListener('click', function(){
      const code = couponInput.value.trim();
      applyBtn.disabled = true;
      msgBox.className = 'form-text mt-1 text-muted';
      msgBox.innerText = 'Applying...';

      fetch('<?= APP_URL ?>index.php?page=apply_coupon', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'coupon_code=' + encodeURIComponent(code) + '&csrf_token=' + encodeURIComponent('<?= csrfToken() ?>')
      })
      .then(r => r.json())
      .then(res => {
        applyBtn.disabled = false;
        
        if (res.success) {
            msgBox.className = 'form-text mt-1 text-success fw-600';
            msgBox.innerText = res.message;
        } else {
            msgBox.className = 'form-text mt-1 text-danger fw-600';
            msgBox.innerText = res.message;
        }
        
        // Update UI
        let pd = res.priceData;
        let finalAmt = pd.final_amount / 100;
        let disc = pd.discount / 100;
        
        document.getElementById('summaryFinalPrice').innerText = '₹' + finalAmt.toLocaleString('en-IN');
        var payAmtEl = document.getElementById('btnPayAmount');
        var payLabelEl = document.getElementById('proceedPayLabel');
        var payIconEl = document.getElementById('proceedPayIcon');
        if (finalAmt <= 0) {
            if (payLabelEl) payLabelEl.innerText = 'Publish Listing Free';
            if (payAmtEl) payAmtEl.style.display = 'none';
            if (payIconEl) payIconEl.className = 'bi bi-check2-circle me-2';
        } else {
            if (payLabelEl) payLabelEl.innerText = 'Proceed to Pay';
            if (payAmtEl) {
                payAmtEl.style.display = '';
                payAmtEl.innerText = '₹' + finalAmt.toLocaleString('en-IN');
            }
            if (payIconEl) payIconEl.className = 'bi <?= isEligibleForLocalPaymentBypass() ? 'bi-check2-circle' : 'bi-lock' ?> me-2';
        }

        let dRow = document.getElementById('summaryDiscountRow');
        if (disc > 0) {
            dRow.style.display = '';
            document.getElementById('summaryDiscountAmount').innerText = disc.toLocaleString('en-IN');
            
            let label = 'Discount';
            if (pd.applied === 'coupon' && pd.coupon_code) label = 'Coupon (' + pd.coupon_code + ')';
            else if (pd.applied === 'promotion' && pd.active_promo_name) label = 'Offer (' + pd.active_promo_name + ')';
            
            document.getElementById('summaryDiscountLabel').innerText = label;
        } else {
            dRow.style.display = 'none';
        }
      })
      .catch(err => {
        applyBtn.disabled = false;
        msgBox.className = 'form-text mt-1 text-danger';
        msgBox.innerText = 'Network error. Please try again.';
      });
    });
  }
})();
</script>

<?php endif; ?>

          </div><!-- /card-body -->
        </div><!-- /card -->

        <div class="text-center mt-3">
          <form action="<?= APP_URL ?>index.php?page=reset_listing_form" method="POST" class="d-inline"
                onsubmit="return confirm('Start over? This will clear your current draft progress.');">
            <?= csrfField() ?>
            <button type="submit" class="btn btn-link text-muted small text-decoration-none p-0">
              <i class="bi bi-arrow-counterclockwise me-1"></i>Start Over
            </button>
          </form>
        </div>

      </div>
    </div>
  </div>
</section>

<!-- Category picker card styles + JS for file previews -->
<style>
.bi-cat-pick-card{
  display:block;
  border:2px solid var(--bi-beauty-bush);
  border-radius:14px;padding:1.75rem 1.25rem;
  text-align:center;transition:border-color .2s,box-shadow .2s,transform .15s,opacity .15s;
  background:#fff;color:inherit;font:inherit;cursor:pointer;appearance:none;-webkit-appearance:none;
}
.bi-cat-pick-card:hover{border-color:var(--bi-sunglo);box-shadow:0 6px 24px rgba(219,108,124,.18);transform:translateY(-3px);}
.bi-cat-pick-card:focus-visible{outline:3px solid rgba(166,42,96,.35);outline-offset:2px;}
.bi-cat-pick-card.selected{border-color:var(--bi-hibiscus);background:#fdf5f7;box-shadow:0 6px 24px rgba(166,42,96,.18);}
.bi-cat-pick-icon{width:64px;height:64px;border-radius:50%;background:var(--bi-vanilla);display:flex;align-items:center;justify-content:center;font-size:1.75rem;color:var(--bi-sunglo);margin:0 auto;}
.bi-cat-pick-card.selected .bi-cat-pick-icon{background:var(--bi-hibiscus);color:#fff;}
</style>

<?php
$extraFooter = '<script src="' . APP_URL . 'assets/js/city_state.js?v=' . (@filemtime(BASE_PATH . 'assets/js/city_state.js') ?: APP_VERSION) . '"></script>' .
               '<script src="' . APP_URL . 'assets/js/listing_form.js?v=' . (@filemtime(BASE_PATH . 'assets/js/listing_form.js') ?: APP_VERSION) . '"></script>' .
               '<script src="' . APP_URL . 'assets/js/upload-validate.js?v=' . (@filemtime(BASE_PATH . 'assets/js/upload-validate.js') ?: APP_VERSION) . '"></script>';
include BASE_PATH . 'views/partials/footer.php'; ?>
