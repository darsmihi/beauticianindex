<?php
// =============================================================================
// views/admin/client_listings.php
// Admin-Assisted Client Onboarding: full 4-step listing builder + Coupon +
// Safe Client Payment & Google Consent Link + Scenario 2 Staff Checkout.
// =============================================================================

$pageTitle = 'Admin – Client Onboarding & Payment Links';
include BASE_PATH . 'views/partials/header.php';

$catSlug = $pending['cat_slug'] ?? '';
$catName = $pending['cat_name'] ?? '';
$indianStates = INDIAN_STATES;
$stepLabels = ['Basic Details', 'Contact & Social', 'Services & Media', 'Login & Payment'];
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <div>
        <h2 class="fw-800 fs-4 mb-1">
          <i class="bi bi-person-plus me-2" style="color:var(--bi-hibiscus)"></i>Client Onboarding &amp; Payment Links
        </h2>
        <p class="text-muted small mb-0">
          Prepare a full business listing on a client's behalf, apply coupons, let them approve their own Google Sign-In, and send a safe Razorpay link (or activate live directly).
        </p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <?php if (!empty($pending)): ?>
          <a href="<?= APP_URL ?>index.php?page=admin_client_listings&new=1" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Start Fresh Draft
          </a>
        <?php endif; ?>
        <?php if (function_exists('isDeveloper') && isDeveloper()): ?>
          <a href="<?= APP_URL ?>index.php?page=admin_add_listing" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-lightning me-1"></i>Quick Free / Shop Entry
          </a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$tableReady): ?>
      <div class="alert alert-warning border-warning mb-4">
        <strong><i class="bi bi-database-exclamation me-1"></i>Database Migration Needed:</strong>
        Please run <code>php database/migrate.php</code> on your database so <code>0004_admin_client_drafts.sql</code> creates the client onboarding table. You can still preview steps 1–4 meanwhile.
      </div>
    <?php endif; ?>

    <!-- Freshly Generated Share Link Banner (Scenario 1) -->
    <?php if (!empty($lastLinkBanner) && !empty($lastLinkBanner['url'])):
      $waPhone = preg_replace('/\D+/', '', (string)($lastLinkBanner['client_phone'] ?? ''));
      if (strlen($waPhone) === 10) $waPhone = '91' . $waPhone;
      $isClaim = !empty($lastLinkBanner['is_claim']);
      $waText  = $isClaim
        ? "Hello " . ($lastLinkBanner['client_name'] ?: 'Partner') . ", your business listing for " . ($lastLinkBanner['business_name'] ?: 'your studio') . " is now LIVE on Beautician Index! Tap this private link to approve & connect your Google Sign-In so you can manage your listing anytime: " . $lastLinkBanner['url']
        : "Hello " . ($lastLinkBanner['client_name'] ?: 'Partner') . ", your " . ($lastLinkBanner['business_name'] ?: 'business') . " profile on Beautician Index is ready! Total payable: " . ($lastLinkBanner['amount_display'] ?: '') . ". Open this private link to review your listing, approve Google Sign-In, and complete payment safely: " . $lastLinkBanner['url'];
      $waHref  = ($waPhone !== '' ? "https://wa.me/{$waPhone}?text=" : "https://wa.me/?text=") . rawurlencode($waText);
    ?>
      <div class="card border-success shadow-sm mb-4" style="border-left:5px solid #198754">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div>
              <h5 class="fw-800 text-success mb-1">
                <i class="bi bi-check-circle-fill me-1"></i>
                <?= $isClaim ? 'Google Sign-In Claim Link Ready' : 'Client Onboarding Link Ready' ?> — <?= h($lastLinkBanner['business_name'] ?? '') ?>
              </h5>
              <div class="small text-muted">
                Valid for 7 days · One-time secure token
                <?php if (!empty($lastLinkBanner['email_tried'])): ?>
                  · <?= !empty($lastLinkBanner['email_sent']) ? '<span class="text-success fw-600">Email sent ✓</span>' : '<span class="text-danger fw-600">Email send failed (share manually)</span>' ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="d-flex flex-column flex-md-row gap-2 mb-2">
            <div class="input-group flex-grow-1">
              <input type="text" class="form-control bg-light fw-600" id="biGeneratedShareUrl"
                     value="<?= h($lastLinkBanner['url']) ?>" readonly onclick="this.select()">
              <button type="button" class="btn btn-dark fw-600" id="biCopyShareUrlBtn">
                <i class="bi bi-clipboard me-1"></i>Copy Link
              </button>
            </div>
            <a href="<?= h($waHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success fw-600 flex-shrink-0">
              <i class="bi bi-whatsapp me-1"></i>Send on WhatsApp
            </a>
          </div>
          <div id="biCopyShareStatus" class="small text-success fw-600" style="display:none">Copied to clipboard!</div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Scenario 2 Just-Activated Banner (Google Claim Link) -->
    <?php if (!empty($generatedClaimBanner) && !empty($generatedClaimBanner['url'])):
      $claimWaText = "Hello! Your business listing on Beautician Index is now LIVE. Tap this private link to approve & connect your Google Sign-In so you can edit photos and details anytime: " . $generatedClaimBanner['url'];
    ?>
      <div class="card border-primary shadow-sm mb-4" style="border-left:5px solid var(--bi-hibiscus)">
        <div class="card-body">
          <h5 class="fw-800 mb-1" style="color:var(--bi-hibiscus)">
            <i class="bi bi-google me-1"></i>Listing Activated! Share Google Login Approval Link with Client
          </h5>
          <p class="small text-muted mb-2">
            The listing is now live under the client's account. Send them this 7-day private link so they can approve and attach their Google account with one click:
          </p>
          <div class="d-flex flex-column flex-md-row gap-2">
            <div class="input-group flex-grow-1">
              <input type="text" class="form-control bg-light fw-600" id="biClaimShareUrl"
                     value="<?= h($generatedClaimBanner['url']) ?>" readonly onclick="this.select()">
              <button type="button" class="btn btn-dark fw-600" onclick="biCopyInput('biClaimShareUrl', 'biClaimCopyMsg')">
                <i class="bi bi-clipboard me-1"></i>Copy Link
              </button>
            </div>
            <a href="<?= 'https://wa.me/?text=' . rawurlencode($claimWaText) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success fw-600 flex-shrink-0">
              <i class="bi bi-whatsapp me-1"></i>WhatsApp Client
            </a>
          </div>
          <div id="biClaimCopyMsg" class="small text-success fw-600 mt-1" style="display:none">Claim link copied!</div>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger mb-4">
        <ul class="mb-0 ps-3">
          <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════════════════════════
         PART A: ADMIN CLIENT LISTING BUILDER (STEPS 1 – 5)
         ══════════════════════════════════════════════════════════════ -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="fw-700">
          <?php if (!empty($pending['_draft_id'])): ?>
            <span class="badge bg-warning text-dark me-2">Editing Draft #<?= (int)$pending['_draft_id'] ?></span>
          <?php else: ?>
            <span class="badge text-bg-light border me-2">New Client Listing</span>
          <?php endif; ?>
          <?= !empty($pending['display_name']) ? h($pending['display_name']) : (!empty($catName) ? h($catName) . ' Draft' : 'Choose Category to Start') ?>
        </div>
        <?php if ($step > 1): ?>
          <div class="d-flex gap-1 flex-wrap">
            <a href="<?= APP_URL ?>index.php?page=admin_client_listings&step=1" class="btn btn-xs btn-outline-secondary py-0 px-2 small">1. Type</a>
            <a href="<?= APP_URL ?>index.php?page=admin_client_listings&step=2" class="btn btn-xs btn-outline-secondary py-0 px-2 small">2. Details</a>
            <a href="<?= APP_URL ?>index.php?page=admin_client_listings&step=3" class="btn btn-xs btn-outline-secondary py-0 px-2 small">3. Contact</a>
            <a href="<?= APP_URL ?>index.php?page=admin_client_listings&step=4" class="btn btn-xs btn-outline-secondary py-0 px-2 small">4. Media</a>
            <?php if (!empty($pending['image']) && !empty($pending['logo_path'])): ?>
              <a href="<?= APP_URL ?>index.php?page=admin_client_listings&step=5" class="btn btn-xs btn-outline-dark py-0 px-2 small">5. Handoff &amp; Pay</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="card-body p-4">
        <?php if ($step > 1): ?>
          <div class="bi-steps-indicator mb-4">
            <?php foreach ($stepLabels as $i => $label):
              $n   = $i + 1;
              $int = $i + 2;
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

        <?php if ($step >= 1 && $step <= 4):
          $wizardPostBase = APP_URL . 'index.php?page=admin_client_step&step=';
          $wizardGetBase  = APP_URL . 'index.php?page=admin_client_listings&step=';
          $step4NextLabel = 'Review, Coupon &amp; Handoff';
          include BASE_PATH . 'views/partials/wizard_step_fields.php';
        elseif ($step === 5):
          $pricingModel = new PricingModel();
          $savedCoupon  = $_SESSION['applied_coupon_code'] ?? ($pending['_applied_coupon_code'] ?? null);
          $priceData    = $pricingModel->calculateFinalPrice($savedCoupon ?: null);
          if (!empty($savedCoupon) && !empty($priceData['error'])) {
              $savedCoupon = null;
              $priceData   = $pricingModel->calculateFinalPrice(null);
          }
          $origPrice  = $priceData['original_amount'] / 100;
          $finalPrice = $priceData['final_amount'] / 100;
          $discount   = $priceData['discount'] / 100;
          $promoName  = $priceData['active_promo_name'];
          $couponCode = $priceData['coupon_code'];
          $selLoginMode = $pending['_login_mode'] ?? 'google_approval';
        ?>
          <h4 class="fw-700 mb-1">
            <i class="bi bi-send-check me-2" style="color:var(--bi-sunglo)"></i>Step 4 of 4 — Review, Coupon, Client Login &amp; Payment
          </h4>
          <p class="text-muted small mb-4">Verify the prepared listing details, apply any coupon, choose how the client logs in, and send their private payment link (or complete payment now).</p>

          <?php include BASE_PATH . 'views/partials/wizard_review_summary.php'; ?>

          <form action="<?= APP_URL ?>index.php?page=admin_client_finalize" method="POST" id="adminOnboardingForm">
            <?= csrfField() ?>
            <input type="hidden" name="coupon_code_override" id="couponCodeHidden" value="<?= h($couponCode ?? '') ?>">

            <div class="row g-4">
              <!-- Left: Pricing & Coupon (same PricingModel engine) -->
              <div class="col-lg-5">
                <div class="card bg-light border-0 h-100">
                  <div class="card-body">
                    <h5 class="fw-700 mb-3"><i class="bi bi-tags me-2 text-primary"></i>Pricing &amp; Coupon</h5>

                    <div class="d-flex justify-content-between mb-2">
                      <span class="text-muted"><?= h($priceData['plan_name'] ?? 'Annual Listing') ?></span>
                      <span class="fw-600">₹<span id="summaryOrigPrice"><?= number_format($origPrice) ?></span></span>
                    </div>

                    <div class="d-flex justify-content-between mb-3 text-success<?= $discount > 0 ? '' : ' d-none' ?>" id="summaryDiscountRow">
                      <span id="summaryDiscountLabel">
                        <?php if ($couponCode) echo 'Coupon (' . h($couponCode) . ')'; elseif ($promoName) echo 'Offer (' . h($promoName) . ')'; else echo 'Discount'; ?>
                      </span>
                      <span class="fw-600">- ₹<span id="summaryDiscountAmount"><?= number_format($discount) ?></span></span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                      <h5 class="fw-700 mb-0">Total Payable</h5>
                      <h4 class="fw-800 mb-0" id="summaryFinalPrice" style="color:var(--bi-hibiscus)">₹<?= number_format($finalPrice) ?></h4>
                    </div>

                    <label class="form-label fw-600 small">Apply Coupon Code (Optional)</label>
                    <div class="input-group">
                      <input type="text" id="couponCodeInput" class="form-control" placeholder="e.g. WELCOME50" value="<?= h($couponCode ?? '') ?>">
                      <button type="button" class="btn btn-outline-dark fw-600" id="applyCouponBtn">Apply</button>
                    </div>
                    <div id="couponMessage" class="form-text mt-1">Same promotional &amp; coupon rules as public checkout.</div>
                  </div>
                </div>
              </div>

              <!-- Right: Client Identity & Google Consent Mode -->
              <div class="col-lg-7">
                <div class="card border h-100">
                  <div class="card-body">
                    <h5 class="fw-700 mb-3"><i class="bi bi-person-badge me-2" style="color:var(--bi-hibiscus)"></i>Client Account &amp; Login Permission</h5>

                    <div class="row g-3 mb-3">
                      <div class="col-md-6">
                        <label class="form-label fw-600 small">Client Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="client_name" class="form-control" required
                               value="<?= h($pending['_client_name'] ?? $pending['applicant_name'] ?? '') ?>"
                               placeholder="Owner's full name">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label fw-600 small">Client WhatsApp / Mobile <span class="text-muted fw-400">(Email or Mobile)</span></label>
                        <input type="tel" name="client_phone" class="form-control"
                               value="<?= h($pending['_client_phone'] ?? $pending['owner_phone'] ?? '') ?>"
                               placeholder="+91 98765 43210">
                      </div>
                      <div class="col-12">
                        <label class="form-label fw-600 small">Client Email Address</label>
                        <input type="email" name="client_email" class="form-control"
                               value="<?= h($pending['_client_email'] ?? $pending['email'] ?? '') ?>"
                               placeholder="client@gmail.com (required for Email Invite or Admin Pay)">
                      </div>
                    </div>

                    <label class="form-label fw-600 small mb-2">How Will Client Sign In Later?</label>
                    <div class="d-flex flex-column gap-2">
                      <label class="border rounded-3 p-2 px-3 d-flex align-items-start gap-2" style="cursor:pointer;background:#fdf5f7">
                        <input type="radio" name="login_mode" value="google_approval" class="form-check-input mt-1"
                               <?= $selLoginMode === 'google_approval' ? 'checked' : '' ?>>
                        <div>
                          <div class="fw-700 small"><i class="bi bi-google me-1 text-danger"></i>Client Approves Their Google Sign-In (Recommended)</div>
                          <div class="text-muted" style="font-size:.78rem">Client clicks 1 button on the private link to sign into Google with explicit consent. Safe, OAuth-verified, no passwords shared.</div>
                        </div>
                      </label>

                      <label class="border rounded-3 p-2 px-3 d-flex align-items-start gap-2" style="cursor:pointer">
                        <input type="radio" name="login_mode" value="email_password" class="form-check-input mt-1"
                               <?= $selLoginMode === 'email_password' ? 'checked' : '' ?>>
                        <div>
                          <div class="fw-700 small"><i class="bi bi-key me-1"></i>Client Sets Their Own Password on the Link</div>
                          <div class="text-muted" style="font-size:.78rem">Client sets an account password when they open the link (they can still link Google or use password).</div>
                        </div>
                      </label>

                      <label class="border rounded-3 p-2 px-3 d-flex align-items-start gap-2" style="cursor:pointer">
                        <input type="radio" name="login_mode" value="existing_account" class="form-check-input mt-1"
                               <?= $selLoginMode === 'existing_account' ? 'checked' : '' ?>>
                        <div>
                          <div class="fw-700 small"><i class="bi bi-person-check me-1"></i>Existing Beautician Index Account</div>
                          <div class="text-muted" style="font-size:.78rem">Client signs in with their existing non-admin email &amp; password on the link.</div>
                        </div>
                      </label>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Action Buttons (Scenario 1 vs Scenario 2) -->
            <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
              <a href="<?= APP_URL ?>index.php?page=admin_client_listings&step=4" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Media
              </a>

              <div class="d-flex flex-wrap gap-2">
                <button type="submit" name="action_type" value="generate_link" class="btn fw-700 px-4"
                        style="background:var(--bi-hibiscus);color:#fff">
                  <i class="bi bi-link-45deg me-1"></i>Save &amp; Generate Safe Payment Link
                </button>
                <button type="submit" name="action_type" value="save_email" class="btn btn-outline-primary fw-600">
                  <i class="bi bi-envelope-paper me-1"></i>Generate &amp; Email Client
                </button>
                <button type="submit" name="action_type" value="admin_pay" class="btn btn-warning fw-700"
                        onclick="return confirm('Proceed to pay or activate this listing directly under the client account?');">
                  <i class="bi bi-credit-card me-1"></i>
                  <span id="adminPayBtnText"><?= $finalPrice <= 0 ? 'Admin Activate Free (₹0)' : 'Admin Pays Now (₹' . number_format($finalPrice) . ')' ?></span>
                </button>
              </div>
            </div>
          </form>
        <?php endif; ?>

        <?php if (!empty($pending)): ?>
          <div class="text-end mt-3">
            <form action="<?= APP_URL ?>index.php?page=admin_client_step" method="POST" class="d-inline"
                  onsubmit="return confirm('Discard the current unsent wizard session?');">
              <?= csrfField() ?>
              <button type="submit" name="reset_draft" value="1" class="btn btn-link btn-sm text-muted text-decoration-none p-0">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Clear Current Form Draft
              </button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════════
         PART B: TRACKING DASHBOARD FOR ALL CLIENT ONBOARDING DRAFTS
         ══════════════════════════════════════════════════════════════ -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-800 mb-0 fs-6"><i class="bi bi-list-check me-2" style="color:var(--bi-hibiscus)"></i>Client Links &amp; Onboarding Status</h5>
        <span class="badge text-bg-light border"><?= count($drafts) ?> record(s)</span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($drafts)): ?>
          <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            No client onboarding drafts created yet.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
              <thead class="table-light">
                <tr>
                  <th class="ps-3">#</th>
                  <th>Business / Category</th>
                  <th>Client</th>
                  <th>Google Login</th>
                  <th>Coupon / Status</th>
                  <th>Link Status</th>
                  <th class="text-end pe-3">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($drafts as $d):
                  $st = (string)($d['status'] ?? 'draft');
                  $payStatus = (string)($d['payment_status'] ?? '');
                  $isPaid = ($payStatus === 'paid' || $st === 'completed');
                  $expired = !empty($d['is_token_expired']) && !$isPaid;
                  $badgeCls = 'bg-secondary';
                  $badgeLbl = ucfirst($st);
                  if ($isPaid) { $badgeCls = 'bg-success'; $badgeLbl = 'Paid & Live'; }
                  elseif ($st === 'revoked') { $badgeCls = 'bg-dark'; $badgeLbl = 'Revoked'; }
                  elseif ($expired) { $badgeCls = 'bg-danger'; $badgeLbl = 'Expired'; }
                  elseif ($st === 'awaiting_payment') { $badgeCls = 'bg-info text-dark'; $badgeLbl = 'Ready to Pay'; }
                  elseif ($st === 'awaiting_client') { $badgeCls = 'bg-warning text-dark'; $badgeLbl = 'Link Sent'; }

                  $googleConnected = !empty($d['google_approved_at']) || !empty($d['user_google_id']);
                  $needsGoogleClaim = ($isPaid && ($d['login_mode'] ?? '') === 'google_approval' && !$googleConnected);
                ?>
                  <tr>
                    <td class="ps-3 text-muted fw-600">#<?= (int)$d['draft_id'] ?></td>
                    <td>
                      <div class="fw-700"><?= h($d['business_name'] ?: 'Untitled') ?></div>
                      <div class="text-muted"><?= h($d['category_slug']) ?></div>
                    </td>
                    <td>
                      <div class="fw-600"><?= h($d['client_name']) ?></div>
                      <div class="text-muted"><?= h($d['client_email'] ?: $d['client_phone']) ?></div>
                    </td>
                    <td>
                      <?php if ($googleConnected): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                          <i class="bi bi-google me-1"></i>Connected
                        </span>
                        <div class="text-muted mt-1"><?= h($d['approved_email'] ?: $d['user_email']) ?></div>
                      <?php elseif (($d['login_mode'] ?? '') === 'google_approval'): ?>
                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                          <i class="bi bi-hourglass-split me-1"></i>Awaiting Consent
                        </span>
                      <?php else: ?>
                        <span class="text-muted"><?= h(str_replace('_', ' ', (string)($d['login_mode'] ?? ''))) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php
                        $payAmtRs = isset($d['payment_amount']) && $d['payment_amount'] !== null
                            ? number_format(((int)$d['payment_amount']) / 100)
                            : null;
                      ?>
                      <span class="badge <?= $badgeCls ?>"><?= h($badgeLbl) ?></span>
                      <?php if (!empty($d['applied_coupon_code'])): ?>
                        <div class="text-primary fw-600 mt-1"><i class="bi bi-ticket-perforated me-1"></i><?= h($d['applied_coupon_code']) ?></div>
                      <?php endif; ?>
                      <?php if ($payStatus === 'paid' || $st === 'completed'): ?>
                        <div class="mt-1">
                          <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="bi bi-check-circle-fill me-1"></i><?= ($payAmtRs !== null && $payAmtRs !== '0') ? 'Paid ₹' . $payAmtRs : 'Paid (₹0 Free)' ?>
                          </span>
                        </div>
                        <?php if (!empty($d['payment_txn_id'])): ?>
                          <div class="text-muted font-monospace mt-1" style="font-size:.7rem" title="Razorpay Payment ID"><?= h($d['payment_txn_id']) ?></div>
                        <?php endif; ?>
                      <?php elseif ($payStatus === 'failed'): ?>
                        <div class="mt-1">
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                            <i class="bi bi-x-octagon me-1"></i>Payment Failed<?= $payAmtRs !== null ? ' (₹' . $payAmtRs . ')' : '' ?>
                          </span>
                        </div>
                        <div class="text-muted" style="font-size:.72rem">Link stays active for retry</div>
                      <?php elseif ($payStatus === 'created' && !empty($d['razorpay_order_id'])): ?>
                        <div class="mt-1">
                          <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                            <i class="bi bi-wifi-off me-1"></i>Checkout Pending<?= $payAmtRs !== null ? ' (₹' . $payAmtRs . ')' : '' ?>
                          </span>
                        </div>
                        <div class="text-muted" style="font-size:.72rem">Interrupted or net dropped — click Verify Pay or retry</div>
                      <?php else: ?>
                        <div class="text-muted mt-1" style="font-size:.73rem"><i class="bi bi-clock me-1"></i>Unpaid · Not checked out</div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($isPaid && !$needsGoogleClaim): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                          <i class="bi bi-lock-fill me-1"></i>Completed · Link Closed
                        </span>
                      <?php elseif ($needsGoogleClaim): ?>
                        <?php if (!empty($d['token_expires_at']) && empty($d['is_token_expired'])): ?>
                          <span class="badge bg-info-subtle text-dark border border-info-subtle">
                            Claim link ends <?= date('d M Y', strtotime($d['token_expires_at'])) ?>
                          </span>
                        <?php else: ?>
                          <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                            Claim Link Expired
                          </span>
                        <?php endif; ?>
                      <?php elseif ($st === 'revoked'): ?>
                        <span class="text-muted">Revoked</span>
                      <?php elseif (!empty($d['token_expires_at'])): ?>
                        <span class="<?= $expired ? 'text-danger fw-600' : 'text-muted' ?>">
                          <?= $expired ? 'Expired ' : 'Link expires ' ?><?= date('d M Y', strtotime($d['token_expires_at'])) ?>
                        </span>
                      <?php else: ?>
                        <span class="text-muted">—</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end pe-3">
                      <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                        <?php if (!$isPaid): ?>
                          <?php if (!empty($d['razorpay_order_id'])): ?>
                            <form action="<?= APP_URL ?>index.php?page=admin_client_sync_payment" method="POST" class="d-inline">
                              <?= csrfField() ?>
                              <input type="hidden" name="draft_id" value="<?= (int)$d['draft_id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-dark" title="Verify Payment Status with Razorpay">
                                <i class="bi bi-arrow-repeat me-1"></i>Verify Pay
                              </button>
                            </form>
                          <?php endif; ?>
                          <a href="<?= APP_URL ?>index.php?page=admin_client_listings&draft_id=<?= (int)$d['draft_id'] ?>&step=5"
                             class="btn btn-sm btn-outline-secondary" title="Edit Draft & Coupon">
                            <i class="bi bi-pencil"></i>
                          </a>
                          <form action="<?= APP_URL ?>index.php?page=admin_client_regen" method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="draft_id" value="<?= (int)$d['draft_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Generate Fresh 7-Day Link & WhatsApp">
                              <i class="bi bi-link-45deg"></i> New Link
                            </button>
                          </form>
                          <?php if (!empty($d['client_email'])): ?>
                            <form action="<?= APP_URL ?>index.php?page=admin_client_email" method="POST" class="d-inline">
                              <?= csrfField() ?>
                              <input type="hidden" name="draft_id" value="<?= (int)$d['draft_id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-success" title="Email Invite">
                                <i class="bi bi-envelope"></i>
                              </button>
                            </form>
                          <?php endif; ?>
                          <?php if ($st !== 'revoked'): ?>
                            <form action="<?= APP_URL ?>index.php?page=admin_client_revoke" method="POST" class="d-inline"
                                  onsubmit="return confirm('Revoke this client payment link immediately?');">
                              <?= csrfField() ?>
                              <input type="hidden" name="draft_id" value="<?= (int)$d['draft_id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-warning" title="Disable Link (Keep Record)">
                                <i class="bi bi-slash-circle"></i>
                              </button>
                            </form>
                          <?php endif; ?>
                        <?php else: ?>
                          <?php if (!empty($d['listing_slug'])): ?>
                            <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= urlencode($d['listing_slug']) ?>"
                               target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">
                              <i class="bi bi-box-arrow-up-right me-1"></i>Live
                            </a>
                          <?php endif; ?>
                          <?php if ($needsGoogleClaim): ?>
                            <form action="<?= APP_URL ?>index.php?page=admin_client_regen" method="POST" class="d-inline">
                              <?= csrfField() ?>
                              <input type="hidden" name="draft_id" value="<?= (int)$d['draft_id'] ?>">
                              <button type="submit" class="btn btn-sm btn-outline-primary" title="Generate Fresh Google Claim Link">
                                <i class="bi bi-google me-1"></i>Claim Link
                              </button>
                            </form>
                            <?php if (!empty($d['client_email'])): ?>
                              <form action="<?= APP_URL ?>index.php?page=admin_client_email" method="POST" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="draft_id" value="<?= (int)$d['draft_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-dark" title="Email Google Claim Link">
                                  <i class="bi bi-envelope"></i>
                                </button>
                              </form>
                            <?php endif; ?>
                          <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!$isPaid): ?>
                        <button type="button"
                                class="btn btn-sm btn-outline-danger bi-delete-draft-btn"
                                title="Delete Client Onboarding Record"
                                data-draft-id="<?= (int)$d['draft_id'] ?>"
                                data-business-name="<?= h($d['business_name'] ?: 'Untitled') ?>"
                                data-client-label="<?= h($d['client_name'] ?: ($d['client_email'] ?: 'Client')) ?>"
                                data-is-live="<?= !empty($d['listing_id']) ? '1' : '0' ?>">
                          <i class="bi bi-trash"></i>
                        </button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- One-Step Verification Modal: Delete Client Onboarding Record / Listing -->
<div class="modal fade" id="biDeleteDraftModal" tabindex="-1" aria-labelledby="biDeleteDraftModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-800 text-danger" id="biDeleteDraftModalLabel">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>Verify Deletion
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="<?= APP_URL ?>index.php?page=admin_client_delete" method="POST" id="biDeleteDraftForm">
        <?= csrfField() ?>
        <input type="hidden" name="draft_id" id="biDeleteDraftId" value="">
        <div class="modal-body">
          <p class="mb-2">
            You are about to delete client onboarding entry <strong id="biDeleteDraftRef">#</strong>
            (<strong id="biDeleteDraftBiz"></strong> · <span id="biDeleteDraftClient" class="text-muted"></span>).
          </p>
          <div class="alert small mb-3" id="biDeleteLiveWarn"></div>
          <div class="form-check p-3 rounded-3 bg-light border">
            <input class="form-check-input ms-0 me-2" type="checkbox" name="confirm_delete" value="1" id="biDeleteConfirmCheck" required>
            <label class="form-check-label small fw-700" for="biDeleteConfirmCheck" id="biDeleteConfirmLabel">
              Yes, I confirm deleting this client onboarding record permanently.
            </label>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-outline-secondary fw-600" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger fw-700" id="biDeleteConfirmSubmitBtn" disabled>
            <i class="bi bi-trash me-1"></i>Delete Permanently
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
.bi-cat-pick-card{
  display:block;
  border:2px solid var(--bi-beauty-bush);
  border-radius:14px;padding:1.75rem 1.25rem;
  text-align:center;transition:border-color .2s,box-shadow .2s,transform .15s,opacity .15s;
  background:#fff;color:inherit;font:inherit;cursor:pointer;appearance:none;-webkit-appearance:none;
}
.bi-cat-pick-card:hover{border-color:var(--bi-sunglo);box-shadow:0 6px 24px rgba(219,108,124,.18);transform:translateY(-3px);}
.bi-cat-pick-card.selected{border-color:var(--bi-hibiscus);background:#fdf5f7;box-shadow:0 6px 24px rgba(166,42,96,.18);}
.bi-cat-pick-icon{width:64px;height:64px;border-radius:50%;background:var(--bi-vanilla);display:flex;align-items:center;justify-content:center;font-size:1.75rem;color:var(--bi-sunglo);margin:0 auto;}
.bi-cat-pick-card.selected .bi-cat-pick-icon{background:var(--bi-hibiscus);color:#fff;}
</style>

<script>
function biCopyInput(inputId, msgId) {
  var inp = document.getElementById(inputId);
  var msg = document.getElementById(msgId);
  if (!inp) return;
  inp.select();
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(inp.value).then(function(){
      if (msg) { msg.style.display = 'block'; setTimeout(function(){ msg.style.display = 'none'; }, 2500); }
    });
  } else {
    document.execCommand('copy');
    if (msg) { msg.style.display = 'block'; setTimeout(function(){ msg.style.display = 'none'; }, 2500); }
  }
}

(function(){
  var copyBtn = document.getElementById('biCopyShareUrlBtn');
  if (copyBtn) {
    copyBtn.addEventListener('click', function(){ biCopyInput('biGeneratedShareUrl', 'biCopyShareStatus'); });
  }

  // One-step verification modal for deleting a client onboarding record / live listing
  var delModalEl = document.getElementById('biDeleteDraftModal');
  var delIdInp   = document.getElementById('biDeleteDraftId');
  var delRefEl   = document.getElementById('biDeleteDraftRef');
  var delBizEl   = document.getElementById('biDeleteDraftBiz');
  var delCliEl   = document.getElementById('biDeleteDraftClient');
  var delWarnEl  = document.getElementById('biDeleteLiveWarn');
  var delChk     = document.getElementById('biDeleteConfirmCheck');
  var delLbl     = document.getElementById('biDeleteConfirmLabel');
  var delSubBtn  = document.getElementById('biDeleteConfirmSubmitBtn');

  if (delModalEl && delChk && delSubBtn) {
    delChk.addEventListener('change', function(){
      delSubBtn.disabled = !this.checked;
    });
    document.querySelectorAll('.bi-delete-draft-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        var id     = btn.getAttribute('data-draft-id') || '';
        var biz    = btn.getAttribute('data-business-name') || 'Untitled';
        var client = btn.getAttribute('data-client-label') || 'Client';
        var isLive = btn.getAttribute('data-is-live') === '1';

        if (delIdInp)  delIdInp.value = id;
        if (delRefEl)  delRefEl.textContent = '#' + id;
        if (delBizEl)  delBizEl.textContent = biz;
        if (delCliEl)  delCliEl.textContent = client;
        delChk.checked = false;
        delSubBtn.disabled = true;

        if (delWarnEl) {
          if (isLive) {
            delWarnEl.className = 'alert alert-danger small mb-3';
            delWarnEl.innerHTML = '<strong><i class="bi bi-broadcast me-1"></i>LIVE Listing Warning:</strong> This will permanently remove BOTH the onboarding record AND the live public business listing. Completed payment history in Reports remains preserved.';
          } else {
            delWarnEl.className = 'alert alert-warning small mb-3';
            delWarnEl.textContent = 'This removes the onboarding draft and immediately disables its payment/approval link.';
          }
        }
        if (delLbl) {
          delLbl.textContent = isLive
            ? 'Yes, permanently delete this live listing and onboarding record.'
            : 'Yes, permanently delete this client onboarding draft.';
        }

        if (window.bootstrap && bootstrap.Modal) {
          bootstrap.Modal.getOrCreateInstance(delModalEl).show();
        }
      });
    });
  }

  var applyBtn    = document.getElementById('applyCouponBtn');
  var couponInput = document.getElementById('couponCodeInput');
  var msgBox      = document.getElementById('couponMessage');
  var hiddenCode  = document.getElementById('couponCodeHidden');
  var payBtnText  = document.getElementById('adminPayBtnText');

  if (couponInput && applyBtn) {
    couponInput.addEventListener('keydown', function(e){
      if (e.key === 'Enter') { e.preventDefault(); applyBtn.click(); }
    });
    applyBtn.addEventListener('click', function(){
      var code = couponInput.value.trim();
      applyBtn.disabled = true;
      msgBox.className = 'form-text mt-1 text-muted';
      msgBox.innerText = 'Checking coupon...';

      fetch('<?= APP_URL ?>index.php?page=apply_coupon', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'coupon_code=' + encodeURIComponent(code) + '&csrf_token=' + encodeURIComponent('<?= csrfToken() ?>')
      })
      .then(function(r){ return r.json(); })
      .then(function(res){
        applyBtn.disabled = false;
        msgBox.className = res.success ? 'form-text mt-1 text-success fw-600' : 'form-text mt-1 text-danger fw-600';
        msgBox.innerText = res.message;

        var pd = res.priceData;
        var finalAmt = pd.final_amount / 100;
        var disc = pd.discount / 100;

        document.getElementById('summaryFinalPrice').innerText = '₹' + finalAmt.toLocaleString('en-IN');
        if (hiddenCode) {
          hiddenCode.value = (res.success && pd.coupon_code) ? pd.coupon_code : '';
        }
        if (payBtnText) {
          payBtnText.innerText = finalAmt <= 0
            ? 'Admin Activate Free (₹0)'
            : 'Admin Pays Now (₹' + finalAmt.toLocaleString('en-IN') + ')';
        }

        var dRow = document.getElementById('summaryDiscountRow');
        if (disc > 0) {
          dRow.classList.remove('d-none');
          document.getElementById('summaryDiscountAmount').innerText = disc.toLocaleString('en-IN');
          var lbl = 'Discount';
          if (pd.applied === 'coupon' && pd.coupon_code) lbl = 'Coupon (' + pd.coupon_code + ')';
          else if (pd.applied === 'promotion' && pd.active_promo_name) lbl = 'Offer (' + pd.active_promo_name + ')';
          document.getElementById('summaryDiscountLabel').innerText = lbl;
        } else {
          dRow.classList.add('d-none');
        }
      })
      .catch(function(){
        applyBtn.disabled = false;
        msgBox.className = 'form-text mt-1 text-danger';
        msgBox.innerText = 'Network error. Please try again.';
      });
    });
  }
})();
</script>

<?php
$extraFooter = '';
if ($step >= 1 && $step <= 4) {
    $extraFooter =
        '<script src="' . APP_URL . 'assets/js/city_state.js?v=' . (@filemtime(BASE_PATH . 'assets/js/city_state.js') ?: APP_VERSION) . '"></script>' .
        '<script src="' . APP_URL . 'assets/js/listing_form.js?v=' . (@filemtime(BASE_PATH . 'assets/js/listing_form.js') ?: APP_VERSION) . '"></script>' .
        '<script src="' . APP_URL . 'assets/js/upload-validate.js?v=' . (@filemtime(BASE_PATH . 'assets/js/upload-validate.js') ?: APP_VERSION) . '"></script>';
}
include BASE_PATH . 'views/partials/footer.php'; ?>
