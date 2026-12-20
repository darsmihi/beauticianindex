<?php
// =============================================================================
// views/client/pay_link.php
// Token-gated Client Portal:
//   Step 1: Review prepared listing summary + explicit Google Sign-In consent
//           (or password fallback / existing account sign-in)
//   Step 2: Razorpay Checkout / ₹0 Free Activation (or Scenario 2 Claim Mode)
// =============================================================================

$pageTitle = 'Complete Your Listing & Payment';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4 py-md-5" style="min-height:78dvh">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-8">

        <?php if ($portalState === 'rate_limited'): ?>
          <div class="card border-0 shadow-sm text-center p-5">
            <i class="bi bi-shield-exclamation text-warning fs-1 mb-3"></i>
            <h3 class="fw-800">Too Many Attempts</h3>
            <p class="text-muted">Please wait a minute before reloading this link.</p>
          </div>

        <?php elseif ($portalState === 'invalid' || $portalState === 'revoked' || $portalState === 'expired'): ?>
          <div class="card border-0 shadow-sm text-center p-4 p-md-5">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                 style="width:68px;height:68px;background:#fdf2f4;color:var(--bi-hibiscus);font-size:1.8rem">
              <i class="bi <?= $portalState === 'expired' ? 'bi-clock-history' : 'bi-link-45deg' ?>"></i>
            </div>
            <h3 class="fw-800 mb-2">
              <?php
              if ($portalState === 'revoked') echo 'This Link Has Been Disabled';
              elseif ($portalState === 'expired') echo 'This Onboarding Link Has Expired';
              else echo 'Link Not Found or Invalid';
              ?>
            </h3>
            <p class="text-muted mb-4">
              For your security, onboarding links expire after 7 days or when replaced by a newer link.
              Please message our Beautician Index team and we will send you a fresh link immediately.
            </p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
              <a href="<?= APP_URL ?>" class="btn btn-outline-secondary">Go to Homepage</a>
              <a href="<?= APP_URL ?>index.php?page=login" class="btn fw-600" style="background:var(--bi-hibiscus);color:#fff">Sign In to Account</a>
            </div>
          </div>

        <?php elseif ($portalState === 'completed_done'): ?>
          <div class="card border-0 shadow-lg text-center p-4 p-md-5">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                 style="width:72px;height:72px;background:#e8f8f0;color:#198754;font-size:2rem">
              <i class="bi bi-patch-check-fill"></i>
            </div>
            <h2 class="fw-800 mb-2">Your Listing Is Live!</h2>
            <p class="text-muted mb-4">
              <strong><?= h($draft['business_name'] ?: ($payload['display_name'] ?? 'Your Business')) ?></strong>
              is active on <?= h(APP_NAME) ?>
              <?php if (!empty($draft['approved_email'])): ?>
                and connected to <strong><?= h($draft['approved_email']) ?></strong>
              <?php endif; ?>.
            </p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
              <a href="<?= h($listingUrl) ?>" class="btn btn-lg fw-700" style="background:var(--bi-hibiscus);color:#fff">
                <i class="bi bi-eye me-2"></i>View Live Listing
              </a>
              <a href="<?= APP_URL ?>index.php?page=<?= isAdmin() ? 'admin_client_listings' : (isLoggedIn() ? 'dashboard' : 'login') ?>" class="btn btn-lg btn-outline-dark fw-600">
                <i class="bi bi-speedometer2 me-2"></i><?= isAdmin() ? 'Client Onboarding' : (isLoggedIn() ? 'Open Dashboard' : 'Sign In to Manage') ?>
              </a>
            </div>
          </div>

        <?php elseif ($portalState === 'completed_claim_google'): ?>
          <div class="card border-0 shadow-lg overflow-hidden">
            <div class="card-header border-0 text-white py-4 px-4" style="background:linear-gradient(135deg,#a62a60 0%,#db6c7c 100%)">
              <span class="badge bg-white text-dark mb-2 fw-700"><i class="bi bi-broadcast me-1 text-success"></i>Listing Active &amp; Live</span>
              <h2 class="fw-800 mb-1"><?= h($draft['business_name'] ?: ($payload['display_name'] ?? 'Your Listing')) ?></h2>
              <p class="mb-0 small opacity-75">Connect your Google account with one click to manage photos, hours, and updates anytime.</p>
            </div>
            <div class="card-body p-4 p-md-5">
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 bg-light rounded-3 p-3 mb-4">
                <div class="small text-muted">Your business profile is already visible to customers.</div>
                <a href="<?= h($listingUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark fw-600">
                  <i class="bi bi-box-arrow-up-right me-1"></i>Preview Live Listing
                </a>
              </div>

              <h5 class="fw-800 mb-2"><i class="bi bi-google me-2 text-danger"></i>Approve &amp; Connect Your Google Sign-In</h5>
              <p class="text-muted small mb-4">
                Clicking below opens Google's official sign-in screen so <strong>you</strong> explicitly choose and approve the Gmail/Google account that controls this listing. We never see your Google password.
              </p>

              <form action="<?= APP_URL ?>index.php?page=client_pay_google" method="POST" class="mb-4">
                <?= csrfField() ?>
                <input type="hidden" name="t" value="<?= h($rawToken) ?>">
                <button type="submit" class="btn btn-lg w-100 fw-700 d-flex align-items-center justify-content-center gap-2 border shadow-sm bg-white text-dark py-3">
                  <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.29-8.16 2.29-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                  Approve &amp; Connect My Google Account
                </button>
              </form>

              <details class="border rounded-3 p-3 bg-light">
                <summary class="fw-600 small text-muted" style="cursor:pointer">Prefer email &amp; password instead of Google Sign-In?</summary>
                <form action="<?= APP_URL ?>index.php?page=client_pay_password" method="POST" class="mt-3">
                  <?= csrfField() ?>
                  <input type="hidden" name="t" value="<?= h($rawToken) ?>">
                  <input type="hidden" name="submode" value="create_password">
                  <div class="row g-2">
                    <?php $claimEmail = (string)($draft['approved_email'] ?: ($draft['client_email'] ?? '')); ?>
                    <div class="col-md-12">
                      <label class="form-label small fw-600">Email</label>
                      <input type="email" name="email" class="form-control<?= $claimEmail !== '' ? ' bg-white' : '' ?>" required
                             value="<?= h($claimEmail) ?>" <?= $claimEmail !== '' ? 'readonly' : '' ?>>
                      <?php if ($claimEmail !== ''): ?>
                        <div class="form-text">Password login uses your registered business email. Use Google Sign-In above to connect any Gmail instead.</div>
                      <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small fw-600">New Password (min 8 chars)</label>
                      <input type="password" name="password" class="form-control" required minlength="8">
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small fw-600">Confirm Password</label>
                      <input type="password" name="confirm_password" class="form-control" required minlength="8">
                    </div>
                    <div class="col-12 mt-2">
                      <button type="submit" class="btn btn-dark fw-600 btn-sm">Save Password &amp; Open Dashboard</button>
                    </div>
                  </div>
                </form>
              </details>
            </div>
          </div>

        <?php else: /* $portalState === 'ready' — Scenario 1 */
          $pending    = $payload;
          $origPrice  = $priceData['original_amount'] / 100;
          $finalPrice = $priceData['final_amount'] / 100;
          $discount   = $priceData['discount'] / 100;
          $isFree     = ((int)$priceData['final_amount'] === 0);
          $loginMode  = (string)($draft['login_mode'] ?? 'google_approval');
        ?>
          <div class="text-center mb-4">
            <span class="badge rounded-pill px-3 py-2 mb-2" style="background:#fdf2f4;color:var(--bi-hibiscus);border:1px solid rgba(166,42,96,.2)">
              <i class="bi bi-shield-check me-1"></i>Verified <?= h(APP_NAME) ?> Onboarding Link
            </span>
            <h1 class="fw-800 h2 mb-1">Review Your Business Profile &amp; Go Live</h1>
            <p class="text-muted small mb-0">Prepared for <?= h($draft['client_name'] ?: ($pending['applicant_name'] ?? '')) ?></p>
          </div>

          <?php
            $prevPaySt = (string)($draft['payment_status'] ?? '');
            if ($prevPaySt === 'failed'):
          ?>
            <div class="alert alert-warning border-warning small mb-3">
              <i class="bi bi-arrow-repeat me-1"></i>
              <strong>Previous payment was not completed.</strong>
              Your listing profile is still saved and this link remains active — you can safely retry below.
            </div>
          <?php elseif ($prevPaySt === 'created' && !empty($draft['razorpay_order_id'])): ?>
            <div class="alert alert-info small mb-3">
              <i class="bi bi-info-circle me-1"></i>
              Your earlier checkout was interrupted or cancelled before completion. If any amount was debited, wait 1 minute and refresh this page; otherwise proceed below to finish payment.
            </div>
          <?php endif; ?>

          <?php if ($couponNotice): ?>
            <div class="alert alert-warning small mb-3"><?= h($couponNotice) ?></div>
          <?php endif; ?>

          <!-- Prepared Profile Preview -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
              <h5 class="fw-800 mb-0 fs-6"><i class="bi bi-shop me-2" style="color:var(--bi-sunglo)"></i>Prepared Listing Details</h5>
            </div>
            <div class="card-body p-4">
              <?php include BASE_PATH . 'views/partials/wizard_review_summary.php'; ?>

              <?php if (!empty($pending['image']) || !empty($pending['logo_path'])): ?>
                <div class="d-flex gap-3 flex-wrap mt-2">
                  <?php if (!empty($pending['image'])): ?>
                    <div>
                      <div class="small text-muted mb-1">Cover Photo</div>
                      <img src="<?= UPLOAD_URL . h($pending['image']) ?>" alt="Cover" class="rounded border" style="height:82px;object-fit:cover">
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($pending['logo_path'])): ?>
                    <div>
                      <div class="small text-muted mb-1">Logo / Portrait</div>
                      <img src="<?= UPLOAD_URL . h($pending['logo_path']) ?>" alt="Logo" class="rounded border" style="height:82px;width:82px;object-fit:cover">
                    </div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- STEP 1: Client Account & Google Login Consent -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
              <h5 class="fw-800 mb-0 fs-6">
                <span class="badge rounded-circle me-2" style="background:<?= $browserVerified ? '#198754' : 'var(--bi-hibiscus)' ?>">1</span>
                Connect Your Business Login
              </h5>
              <?php if ($browserVerified): ?>
                <span class="badge bg-success"><i class="bi bi-check-lg me-1"></i>Verified</span>
              <?php endif; ?>
            </div>
            <div class="card-body p-4">
              <?php if ($browserVerified): ?>
                <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2 mb-0">
                  <div>
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Connected account: <strong><?= h($draft['approved_email'] ?: ($draft['user_email'] ?? '')) ?></strong>
                    <?php if (!empty($draft['google_approved_at'])): ?>
                      <span class="badge bg-white text-success border ms-1"><i class="bi bi-google me-1"></i>Google Verified</span>
                    <?php endif; ?>
                  </div>
                  <form action="<?= APP_URL ?>index.php?page=client_pay_google" method="POST" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="t" value="<?= h($rawToken) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-success fw-600">Switch Google Account</button>
                  </form>
                </div>
              <?php else: ?>
                <?php if ($approvedUid > 0 && !empty($draft['approved_email'])): ?>
                  <div class="alert alert-info small mb-3">
                    <i class="bi bi-person-lock me-1"></i>
                    This listing is linked to <strong><?= h($draft['approved_email']) ?></strong>. Confirm sign-in below to unlock payment.
                  </div>
                <?php else: ?>
                  <p class="text-muted small mb-3">
                    Before completing payment, choose how you want to sign in later to edit your listing, photos, and working hours.
                    <strong>Only you approve your Google Sign-In.</strong>
                  </p>
                <?php endif; ?>

                <form action="<?= APP_URL ?>index.php?page=client_pay_google" method="POST" class="mb-3">
                  <?= csrfField() ?>
                  <input type="hidden" name="t" value="<?= h($rawToken) ?>">
                  <button type="submit" class="btn btn-lg w-100 fw-700 d-flex align-items-center justify-content-center gap-2 border shadow-sm bg-white text-dark py-3">
                    <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.29-8.16 2.29-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                    <?= $approvedUid > 0 ? 'Verify &amp; Continue with Google' : 'Approve &amp; Continue with Google Sign-In' ?>
                  </button>
                </form>

                <details class="border rounded-3 p-3 bg-light" <?= $loginMode !== 'google_approval' ? 'open' : '' ?>>
                  <summary class="fw-600 small" style="cursor:pointer;color:var(--bi-hibiscus)">
                    Or use Email &amp; Password <?= $loginMode === 'existing_account' ? '(Sign in with Existing Account)' : '(Create / Sign In)' ?>
                  </summary>
                  <div class="row g-3 mt-1">
                    <div class="col-md-6">
                      <form action="<?= APP_URL ?>index.php?page=client_pay_password" method="POST" class="border-end-md pe-md-2">
                        <?= csrfField() ?>
                        <input type="hidden" name="t" value="<?= h($rawToken) ?>">
                        <input type="hidden" name="submode" value="create_password">
                        <div class="fw-700 small mb-2">New Account Password</div>
                        <div class="mb-2">
                          <input type="text" name="name" class="form-control form-control-sm" required
                                 placeholder="Your Name" value="<?= h($draft['client_name'] ?? '') ?>">
                        </div>
                        <div class="mb-2">
                          <input type="email" name="email" class="form-control form-control-sm" required
                                 placeholder="Email" value="<?= h($draft['client_email'] ?? '') ?>">
                        </div>
                        <div class="mb-2">
                          <input type="password" name="password" class="form-control form-control-sm" required minlength="8" placeholder="Create Password (8+ chars)">
                        </div>
                        <div class="mb-2">
                          <input type="password" name="confirm_password" class="form-control form-control-sm" required minlength="8" placeholder="Confirm Password">
                        </div>
                        <button type="submit" class="btn btn-sm btn-dark w-100 fw-600">Create &amp; Connect</button>
                      </form>
                    </div>
                    <div class="col-md-6">
                      <form action="<?= APP_URL ?>index.php?page=client_pay_password" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="t" value="<?= h($rawToken) ?>">
                        <input type="hidden" name="submode" value="existing_login">
                        <div class="fw-700 small mb-2">Already Have an Account?</div>
                        <div class="mb-2">
                          <input type="email" name="email" class="form-control form-control-sm" required placeholder="Registered Email">
                        </div>
                        <div class="mb-2">
                          <input type="password" name="password" class="form-control form-control-sm" required placeholder="Your Password">
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-dark w-100 fw-600">Sign In &amp; Connect</button>
                      </form>
                    </div>
                  </div>
                </details>
              <?php endif; ?>
            </div>
          </div>

          <!-- STEP 2: Payment Summary & Checkout -->
          <div class="card border-0 shadow-sm <?= !$browserVerified ? 'opacity-75' : '' ?>">
            <div class="card-header bg-white py-3">
              <h5 class="fw-800 mb-0 fs-6">
                <span class="badge rounded-circle me-2" style="background:var(--bi-hibiscus)">2</span>
                Payment Summary &amp; Go Live
              </h5>
            </div>
            <div class="card-body p-4">
              <div class="bi-price-box bg-light rounded-3 p-3 mb-3">
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted"><?= h($priceData['plan_name'] ?? 'Annual Listing') ?> (<?= (int)$priceData['duration_days'] ?> days)</span>
                  <span class="fw-600">₹<?= number_format($origPrice) ?></span>
                </div>
                <?php if ($discount > 0): ?>
                  <div class="d-flex justify-content-between mb-2 text-success">
                    <span>
                      <?= $priceData['applied'] === 'coupon' && !empty($priceData['coupon_code'])
                          ? 'Coupon (' . h($priceData['coupon_code']) . ')'
                          : (!empty($priceData['active_promo_name']) ? 'Offer (' . h($priceData['active_promo_name']) . ')' : 'Discount') ?>
                    </span>
                    <span class="fw-600">- ₹<?= number_format($discount) ?></span>
                  </div>
                <?php endif; ?>
                <hr class="my-2">
                <div class="d-flex justify-content-between align-items-center">
                  <strong class="fs-5">Total Payable</strong>
                  <strong class="fs-3" style="color:var(--bi-hibiscus)">₹<?= number_format($finalPrice) ?></strong>
                </div>
              </div>

              <form action="<?= APP_URL ?>index.php?page=client_pay_checkout" method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="t" value="<?= h($rawToken) ?>">

                <div class="alert alert-warning border-warning mb-3" style="border-left:4px solid var(--bi-sunglo)">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="agree_subscription" value="1" id="agreeSubscription" required <?= !$browserVerified ? 'disabled' : '' ?>>
                    <label class="form-check-label small fw-600" for="agreeSubscription">
                      I understand that my listing is subscription-based and valid for <strong><?= (int)$priceData['duration_days'] ?> days</strong>
                      from payment. Read our <a href="<?= APP_URL ?>index.php?page=subscription_info" target="_blank" rel="noopener">Subscription Terms</a>.
                    </label>
                  </div>
                </div>

                <?php if (!$browserVerified): ?>
                  <button type="button" class="btn btn-lg w-100 fw-700 btn-secondary" disabled>
                    <i class="bi bi-lock me-2"></i>Complete Step 1 Above to Unlock Payment
                  </button>
                <?php else: ?>
                  <button type="submit" id="clientProceedPayBtn" disabled class="btn btn-lg w-100 fw-700 py-3"
                          style="background:var(--bi-hibiscus);color:#fff">
                    <i class="bi <?= $isFree ? 'bi-check2-circle' : 'bi-shield-lock' ?> me-2"></i>
                    <?= $isFree ? 'Activate Listing Free (₹0)' : 'Pay ₹' . number_format($finalPrice) . ' Safely via Razorpay' ?>
                  </button>
                  <div id="clientAgreeHint" class="form-text text-center mt-1">Check the subscription agreement box above to continue.</div>
                <?php endif; ?>
              </form>
            </div>
          </div>

          <script>
          (function(){
            var cb   = document.getElementById('agreeSubscription');
            var btn  = document.getElementById('clientProceedPayBtn');
            var hint = document.getElementById('clientAgreeHint');
            if (cb && btn) {
              cb.addEventListener('change', function(){
                btn.disabled = !this.checked;
                if (hint) hint.style.display = this.checked ? 'none' : '';
              });
            }
          })();
          </script>
        <?php endif; ?>

      </div>
    </div>
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
