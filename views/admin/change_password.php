<?php
// views/admin/change_password.php
$pageTitle = 'Admin Security Settings';
include BASE_PATH . 'views/partials/header.php';
$sec = $adminSecurity ?? ['email' => '', 'google_linked' => false, 'google_ready' => false, 'has_password' => true];
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Top Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <?php if (!empty($sec['is_developer'])): ?>
      <div class="card border-0 shadow-sm mx-auto" style="max-width:680px;border-radius:var(--bi-r-lg)">
        <div class="card-body p-4 p-md-5 text-center">
          <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle border shadow-sm"
               style="width:64px;height:64px;background:#e8f8f0;color:#198754;font-size:1.8rem;">
            <i class="bi bi-shield-lock-fill"></i>
          </div>
          <h2 class="fw-800 fs-4 mb-2">Google-Only Authentication Active</h2>
          <p class="text-muted small mb-3">
            Signed in as Developer (<strong class="text-dark"><?= h($sec['email']) ?></strong>). Password login, password resets, and Google account unlinking are permanently disabled for maximum security.
          </p>
          <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 mb-4">
            <i class="bi bi-google me-1"></i>Verified Google OAuth Only
          </span>
          <div>
            <a href="<?= APP_URL ?>index.php?page=admin" class="btn btn-outline-dark fw-600 px-4">
              <i class="bi bi-arrow-left me-1"></i>Back to Admin Overview
            </a>
          </div>
        </div>
      </div>
    <?php else: ?>
    <div class="row g-4 justify-content-center">
      <!-- Card 1: Change Password -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius:var(--bi-r-lg)">
          <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
              <div class="display-6 text-warning mb-2"><i class="bi bi-shield-lock-fill"></i></div>
              <h2 class="fw-800 fs-4 mb-1">Change Account Password</h2>
              <p class="text-muted small mb-0">
                Admin ID: <strong class="text-dark"><?= h($sec['email']) ?></strong>
              </p>
            </div>

            <form action="<?= APP_URL ?>index.php?page=admin_update_password" method="POST">
              <?= csrfField() ?>

              <div class="mb-3">
                <label class="form-label fw-600">Current Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-white text-muted"><i class="bi bi-key"></i></span>
                  <input type="password" name="current_password" class="form-control bi-form-input"
                         placeholder="Enter current password" required>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">New Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-white text-muted"><i class="bi bi-lock"></i></span>
                  <input type="password" name="new_password" class="form-control bi-form-input"
                         placeholder="At least 8 characters" minlength="8" required>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-600">Confirm New Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-white text-muted"><i class="bi bi-lock-check"></i></span>
                  <input type="password" name="confirm_password" class="form-control bi-form-input"
                         placeholder="Repeat new password" minlength="8" required>
                </div>
              </div>

              <button type="submit" class="btn btn-warning w-100 py-3 fw-800 shadow-sm mb-3">
                <i class="bi bi-check-circle me-2"></i>Update Password
              </button>

              <div class="text-center">
                <a href="<?= APP_URL ?>index.php?page=admin" class="text-decoration-none text-muted small fw-600">
                  <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
                </a>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Card 2: Pre-Approved Google Sign-In for Admin -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius:var(--bi-r-lg)">
          <div class="card-body p-4 p-md-5 d-flex flex-column">
            <div class="text-center mb-4">
              <div class="mx-auto mb-2 d-inline-flex align-items-center justify-content-center rounded-circle border shadow-sm"
                   style="width:58px;height:58px;background:#fff;">
                <svg width="26" height="26" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.29-8.16 2.29-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
              </div>
              <h2 class="fw-800 fs-4 mb-1">Google Sign-In Approval</h2>
              <?php if ($sec['google_linked']): ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">
                  <i class="bi bi-check-circle-fill me-1"></i>Approved &amp; Connected
                </span>
              <?php else: ?>
                <span class="badge bg-light text-muted border px-3 py-1">
                  <i class="bi bi-lock-fill me-1"></i>Not Connected (Password Only)
                </span>
              <?php endif; ?>
            </div>

            <div class="alert alert-light border small text-muted mb-4">
              <i class="bi bi-shield-check me-1" style="color:var(--bi-hibiscus);"></i>
              For your protection, <strong>Google Sign-In cannot auto-link to an admin account by email.</strong>
              You must first sign in with your password, confirm your password below, and explicitly approve the exact Google account to attach.
            </div>

            <?php if (!$sec['google_ready']): ?>
              <div class="alert alert-warning small mb-0">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Google OAuth credentials (<code>BI_GOOGLE_CLIENT_ID</code> / <code>BI_GOOGLE_CLIENT_SECRET</code>) are not configured in <code>.env</code> yet.
              </div>
            <?php else: ?>
              <!-- Attach / Replace Google Account -->
              <form action="<?= APP_URL ?>index.php?page=admin_link_google" method="POST" class="mb-3" data-no-global-loader>
                <?= csrfField() ?>
                <label class="form-label fw-600 small">
                  <?= $sec['google_linked'] ? 'Replace linked Google account (confirm password)' : 'Attach Google account (confirm admin password)' ?>
                </label>
                <div class="input-group mb-3">
                  <span class="input-group-text bg-white text-muted"><i class="bi bi-key"></i></span>
                  <input type="password" name="admin_password" class="form-control bi-form-input"
                         placeholder="Enter current admin password" required>
                </div>
                <button type="submit" class="btn w-100 fw-700 py-2"
                        style="background:var(--bi-hibiscus);color:#fff;border:none;border-radius:10px;">
                  <i class="bi bi-link-45deg me-1"></i>
                  <?= $sec['google_linked'] ? 'Approve &amp; Replace Google Account' : 'Approve &amp; Attach Google Account' ?>
                </button>
              </form>

              <?php if ($sec['google_linked'] && $sec['has_password']): ?>
                <hr class="my-3">
                <form action="<?= APP_URL ?>index.php?page=admin_unlink_google" method="POST"
                      onsubmit="return confirm('Disconnect Google Sign-In from this admin account?');">
                  <?= csrfField() ?>
                  <label class="form-label fw-600 small text-danger">Disconnect Google Sign-In</label>
                  <div class="input-group mb-2">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-key"></i></span>
                    <input type="password" name="admin_password" class="form-control bi-form-input"
                           placeholder="Confirm password to disconnect" required>
                  </div>
                  <button type="submit" class="btn btn-outline-danger w-100 fw-600">
                    <i class="bi bi-x-circle me-1"></i>Disconnect Google Account
                  </button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
