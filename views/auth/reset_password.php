<?php
// views/auth/reset_password.php
$pageTitle = 'Set New Password';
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
                <i class="bi bi-shield-lock-fill fs-2"></i>
              </div>
              <h2 class="fw-800 mb-1" style="color:var(--bi-dark);">Set New Password</h2>
              <p class="text-muted small mb-0">Choose a strong password with at least 8 characters.</p>
            </div>

            <?php if (!empty($resetErrors)): ?>
              <div class="alert alert-danger" style="border-radius: 12px;" role="alert" aria-live="assertive">
                <ul class="mb-0 ps-3">
                  <?php foreach ($resetErrors as $e): ?>
                    <li><?= h($e) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <form id="resetPwdForm" action="<?= APP_URL ?>index.php?page=reset_password" method="POST" novalidate>
              <?= csrfField() ?>
              <input type="hidden" name="token" value="<?= h($token) ?>">

              <div class="mb-3">
                <label class="form-label fw-600 small" for="newPwd">New Password</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-lock"></i></span>
                  <input type="password" name="password" id="newPwd" class="form-control bi-form-input"
                         placeholder="At least 8 characters" autocomplete="new-password" required minlength="8" autofocus>
                  <button class="btn bi-pwd-toggle" type="button" data-toggle-password="newPwd" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-600 small" for="confirmPwd">Confirm New Password</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-lock-fill"></i></span>
                  <input type="password" name="password_confirm" id="confirmPwd" class="form-control bi-form-input"
                         placeholder="Re-enter new password" autocomplete="new-password" required minlength="8">
                  <button class="btn bi-pwd-toggle" type="button" data-toggle-password="confirmPwd" aria-label="Show confirm password">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>

              <button class="btn w-100 fw-700 bi-btn-lg mb-3 shadow-sm" type="submit" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                <span class="btn-text-content">
                  <i class="bi bi-check-circle me-2"></i>Update Password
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
