<?php
// views/admin/change_password.php
$pageTitle = 'Change Admin Password';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Top Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm" style="border-radius:var(--bi-r-lg)">
          <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
              <div class="display-6 text-warning mb-2"><i class="bi bi-shield-lock-fill"></i></div>
              <h2 class="fw-800 fs-4 mb-2">Change Account Password</h2>
              <p class="text-muted small">Update your administrator credentials below.</p>
            </div>

            <form action="<?= APP_URL ?>index.php?page=admin_update_password" method="POST">
              <?= csrfField() ?>

              <div class="mb-3">
                <label class="form-label fw-600">Current Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-key"></i></span>
                  <input type="password" name="current_password" class="form-control bi-form-input border-start-0 ps-0" 
                         placeholder="Enter current password" required>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">New Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                  <input type="password" name="new_password" class="form-control bi-form-input border-start-0 ps-0" 
                         placeholder="At least 6 characters" required>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-600">Confirm New Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-lock-check"></i></span>
                  <input type="password" name="confirm_password" class="form-control bi-form-input border-start-0 ps-0" 
                         placeholder="Repeat new password" required>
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
    </div>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
