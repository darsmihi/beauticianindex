<?php
// views/auth/forgot_password.php
$pageTitle = 'Forgot Password';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">

        <div class="bi-auth-card card shadow">
          <div class="card-body p-4 p-md-5">

            <div class="text-center mb-4">
              <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
                   style="width:68px;height:68px;border-radius:18px;background:rgba(166,42,96,0.1);color:var(--bi-hibiscus);border:1px solid var(--bi-hairline);">
                <i class="bi bi-key-fill fs-2"></i>
              </div>
              <h2 class="fw-800 mb-1" style="color:var(--bi-dark);">Forgot Password?</h2>
              <p class="text-muted small mb-0">No worries! Enter your registered email address and we'll send you a recovery link.</p>
            </div>

            <?php if (!empty($_SESSION['dev_reset_link'])): ?>
              <div class="alert alert-warning py-2 px-3 small mb-3 border-0 rounded-3" role="alert" style="background:#fff3cd;">
                <i class="bi bi-tools me-1 text-warning"></i><strong>Local Dev Shortcut:</strong><br>
                <a href="<?= h($_SESSION['dev_reset_link']) ?>" class="fw-700 text-break" style="color:var(--bi-hibiscus);">
                  Click here to open your reset link &rarr;
                </a>
              </div>
              <?php unset($_SESSION['dev_reset_link']); ?>
            <?php endif; ?>

            <form id="forgotPwdForm" action="<?= APP_URL ?>index.php?page=forgot_password" method="POST" novalidate>
              <?= csrfField() ?>

              <div class="mb-4">
                <label class="form-label fw-600 small" for="forgotEmail">Email Address</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-envelope"></i></span>
                  <input type="email" name="email" id="forgotEmail" class="form-control bi-form-input"
                         value="<?= h($_POST['email'] ?? '') ?>"
                         placeholder="you@example.com" autocomplete="email" required autofocus>
                </div>
              </div>

              <button class="btn w-100 fw-700 bi-btn-lg mb-3 shadow-sm" type="submit" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                <span class="btn-text-content">
                  <i class="bi bi-send me-2"></i>Send Reset Link
                </span>
              </button>

              <div class="text-center mt-3">
                <a href="<?= APP_URL ?>index.php?page=login" class="text-muted small text-decoration-none">
                  <i class="bi bi-arrow-left me-1"></i>Back to Sign In
                </a>
              </div>
            </form>

          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
