<?php
// views/payment.php
$pageTitle = 'Complete Your Payment';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4 py-md-5" style="min-height: 80dvh; display: flex; align-items: center;">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="card-header bg-white border-bottom-0 pt-4 pb-0 text-center">
            <div class="bi-logo-icon mx-auto mb-3" style="width: 56px; height: 56px; font-size: 1.6rem; background: rgba(219, 108, 124, 0.12); color: var(--bi-hibiscus); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
              <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h3 class="fw-800 mb-1" style="color: var(--bi-dark);">Secure Checkout</h3>
            <p class="text-muted small mb-0">Powered by Razorpay – 100% Encrypted & Trusted</p>
          </div>

          <div class="card-body p-4 p-md-5 text-center pt-3">
            <div class="bi-price-box p-3 rounded-4 mb-4" style="background: #fff8f9; border: 1.5px dashed rgba(219, 108, 124, 0.4);">
              <p class="text-muted small mb-1">Listing fee for</p>
              <h5 class="fw-700 mb-2" style="color: var(--bi-dark);"><?= h($businessName) ?></h5>
              
              <?php if (!empty($discountAmount) && $discountAmount > 0): ?>
                  <div class="text-muted text-decoration-line-through small mb-1">₹<?= number_format($originalAmount / 100) ?></div>
                  <div class="bi-price-tag display-6 fw-800" style="color: var(--bi-hibiscus);">₹<?= number_format($amount / 100) ?></div>
                  <div class="badge bg-success mb-2">Discount Applied: ₹<?= number_format($discountAmount / 100) ?></div>
              <?php else: ?>
                  <div class="bi-price-tag display-6 fw-800" style="color: var(--bi-hibiscus);">₹<?= number_format($amount / 100) ?></div>
              <?php endif; ?>
              
              <div class="small fw-semibold mt-1" style="color: var(--bi-sunglo);">Valid for <?= (int)($durationDays ?? 365) ?> Days</div>
            </div>

            <div id="rzpDismissNotice" class="alert alert-warning py-2 px-3 small text-start mb-3 d-none" role="alert">
              <i class="bi bi-info-circle me-1"></i>Payment window closed. Your link &amp; order are still active — click <strong>Pay Securely</strong> below to retry.
            </div>
            <div id="rzpFailNotice" class="alert alert-danger py-2 px-3 small text-start mb-3 d-none" role="alert"></div>
            <div id="rzpOfflineNotice" class="alert alert-warning py-2 px-3 small text-start mb-3 d-none" role="alert">
              <i class="bi bi-wifi-off me-1"></i><span id="rzpOfflineMsg">Internet connection unavailable. Once reconnected, reload checkout or tap Pay Securely again — your link stays valid.</span>
              <div class="mt-2"><button type="button" class="btn btn-sm btn-outline-dark fw-600" onclick="window.location.reload()">Reload Checkout</button></div>
            </div>
            <div id="rzpVerifyingNotice" class="alert alert-success py-2 px-3 small text-start mb-3 d-none" role="status">
              <i class="bi bi-arrow-repeat spin-anim me-1"></i><strong>Payment received!</strong> Verifying and activating your listing — please wait…
            </div>

            <!-- Value inclusions -->
            <div class="text-start bg-light rounded-3 p-3 mb-4 small">
              <div class="fw-bold mb-2 text-dark"><i class="bi bi-stars text-warning me-1"></i> Included with your listing:</div>
              <ul class="list-unstyled mb-0 d-flex flex-column gap-1 text-muted">
                <li><i class="bi bi-check2-circle text-success me-2"></i> Verified badge & priority city discovery</li>
                <li><i class="bi bi-check2-circle text-success me-2"></i> Direct WhatsApp customer inquiries</li>
                <li><i class="bi bi-check2-circle text-success me-2"></i> Gallery photos & promotional video</li>
                <li><i class="bi bi-check2-circle text-success me-2"></i> Google Maps directions & working hours</li>
              </ul>
            </div>

            <?php if (isEligibleForLocalPaymentBypass()): ?>
              <div class="alert alert-info py-2 px-3 small text-start mb-3" style="border-left:4px solid var(--bi-sunglo)">
                <i class="bi bi-tools me-1"></i><strong>Development Mode:</strong> Localhost payment bypass is active.
              </div>
              <button type="button" class="btn btn-warning btn-lg w-100 fw-700 bi-btn-lg mb-3" onclick="simulateLocalPayment()">
                <i class="bi bi-check-circle me-2"></i>Simulate Payment Success (Dev Mode)
              </button>
              <script>
                function simulateLocalPayment() {
                  document.getElementById('s_order_id').value = '<?= h($razorpayOrderId) ?>';
                  document.getElementById('s_payment_id').value = 'pay_sim_<?= bin2hex(random_bytes(6)) ?>';
                  document.getElementById('s_signature').value = 'DEV_SIMULATED_LOCAL_BYPASS';
                  document.getElementById('successForm').submit();
                }
              </script>
            <?php endif; ?>

            <button id="rzpBtn"
                    class="btn bi-btn-cta btn-lg w-100 fw-700 py-3 rounded-pill shadow-sm"
                    style="min-height: 52px; font-size: 1.05rem;"
                    data-key="<?= h($key) ?>"
                    data-amount="<?= (int)$amount ?>"
                    data-currency="INR"
                    data-name="<?= h(APP_NAME) ?>"
                    data-description="Business Listing Fee"
                    data-order-id="<?= h($razorpayOrderId) ?>">
              <i class="bi bi-credit-card me-2"></i>Pay ₹<?= number_format($amount / 100) ?> Securely
            </button>

            <button type="button" id="cancelPayBtn" class="btn btn-link btn-sm text-muted text-decoration-none mt-2"
                    onclick="document.getElementById('f_order_id').value='<?= h($razorpayOrderId) ?>';document.getElementById('failForm').submit();">
              <i class="bi bi-arrow-left me-1"></i>Cancel &amp; Return
            </button>

            <!-- Accepted Payment Methods -->
            <div class="mt-3 pt-2">
              <div class="small text-muted d-flex align-items-center justify-content-center gap-2 flex-wrap">
                <span><i class="bi bi-phone"></i> UPI (GPay, PhonePe, Paytm)</span>
                <span>•</span>
                <span><i class="bi bi-credit-card-2-front"></i> Cards</span>
                <span>•</span>
                <span><i class="bi bi-bank"></i> Netbanking</span>
              </div>
              <p class="text-muted small mt-2 mb-0">
                <i class="bi bi-shield-check text-success me-1"></i> 256-bit SSL encrypted payment
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Clean-URL endpoints avoid Cloudflare WAF rules on payment_verify -->
<form id="successForm" action="<?= APP_URL ?>index.php?page=pay_done" method="POST" style="display:none">
  <?= csrfField() ?>
  <input type="hidden" name="pmt_oid" id="s_order_id">
  <input type="hidden" name="pmt_pid" id="s_payment_id">
  <input type="hidden" name="pmt_sig" id="s_signature">
</form>

<form id="failForm" action="<?= APP_URL ?>index.php?page=pay_fail" method="POST" style="display:none">
  <?= csrfField() ?>
  <input type="hidden" name="pmt_oid" id="f_order_id">
</form>

<?php
$extraFooter =
    '<script src="https://checkout.razorpay.com/v1/checkout.js"></script>' .
    '<script src="' . APP_URL . 'assets/js/razorpay_checkout.js?v=' . (@filemtime(BASE_PATH . 'assets/js/razorpay_checkout.js') ?: APP_VERSION) . '"></script>';
include BASE_PATH . 'views/partials/footer.php'; ?>
