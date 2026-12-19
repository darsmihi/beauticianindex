<?php
// views/auth/create_account.php
// Shown after successful Razorpay payment (strictly session-bound order)
$sessionOrderId = (string)($_SESSION['pending_order_id'] ?? '');
$orderId = $sessionOrderId;
$validPendingOrder = false;
if ($sessionOrderId !== '') {
    require_once BASE_PATH . 'models/PaymentModel.php';
    $pmCheck = (new PaymentModel())->getByOrderId($sessionOrderId);
    $validPendingOrder = $pmCheck && ($pmCheck['status'] ?? '') === 'paid' && empty($pmCheck['listing_id']);
}
$pageTitle = 'Create Your Account';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-6">

        <div class="bi-auth-card card shadow">
          <div class="card-body p-4 p-md-5">

            <?php if (!$validPendingOrder): ?>
              <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                <div>
                  <strong>No active payment session found.</strong><br>
                  <small>Please log in to your account or start a new listing.</small>
                </div>
              </div>
              <div class="d-flex gap-2">
                <a href="<?= APP_URL ?>index.php?page=login" class="btn btn-warning flex-fill fw-700">Log In</a>
                <a href="<?= APP_URL ?>index.php?page=add_listing" class="btn btn-outline-secondary flex-fill fw-600">Add Listing</a>
              </div>
            <?php else: ?>

            <!-- Success Banner -->
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
              <i class="bi bi-check-circle-fill fs-4"></i>
              <div>
                <strong>Payment Successful!</strong><br>
                <small>Create your account below to activate your listing.</small>
              </div>
            </div>

            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger" role="alert" aria-live="assertive">
                <ul class="mb-0 ps-3">
                  <?php foreach ($errors as $e): ?>
                    <li><?= h($e) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <h3 class="fw-800 mb-1">Create Your Account</h3>
            <p class="text-muted mb-4">Your listing will be linked to this account so you can manage it anytime.</p>

            <!-- Email/Password form -->
            <form action="<?= APP_URL ?>index.php?page=create_account" method="POST" novalidate>
              <?= csrfField() ?>
              <input type="hidden" name="auth_method" value="email">
              <input type="hidden" name="order_id" value="<?= h($orderId ?? '') ?>">

              <div class="mb-3">
                <label class="form-label fw-600 small" for="createName">Full Name</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-person"></i></span>
                  <input type="text" name="name" id="createName" class="form-control bi-form-input"
                         placeholder="Your name" autocomplete="name" required>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600 small" for="createEmail">Email Address</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-envelope"></i></span>
                  <input type="email" name="email" id="createEmail" class="form-control bi-form-input"
                         placeholder="you@example.com" autocomplete="email" required>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-600 small" for="createPassword">Password <span class="text-muted fw-400">(min 8 chars)</span></label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-lock"></i></span>
                  <input type="password" name="password" id="createPassword" class="form-control bi-form-input"
                         placeholder="Create a strong password" autocomplete="new-password" required minlength="8">
                  <button class="btn bi-pwd-toggle" type="button" data-toggle-password="createPassword" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>

              <button class="btn w-100 fw-700 bi-btn-lg mb-3 shadow-sm" type="submit" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                <i class="bi bi-check2-circle me-2"></i>Create Account &amp; Activate Listing
              </button>
            </form>

            <div class="bi-auth-divider my-3"><span>or sign up with</span></div>

            <a href="<?= APP_URL ?>index.php?page=google_auth"
               class="btn bi-google-btn w-100 fw-600 d-flex align-items-center justify-content-center gap-2 mb-3">
              <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.29-8.16 2.29-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
              Continue with Google
            </a>

            <p class="text-center text-muted small mb-0">
              Already have an account?
              <a href="<?= APP_URL ?>index.php?page=login" class="fw-600 text-decoration-none" style="color:var(--bi-hibiscus);">
                Log in to link your listing
              </a>
            </p>
            <?php endif; ?>

          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
