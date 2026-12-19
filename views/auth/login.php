<?php
// views/auth/login.php
$pageTitle = 'Login';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">

        <div class="bi-auth-card card shadow">
          <div class="card-body p-4 p-md-5">

            <div class="text-center mb-4">
              <div class="mx-auto mb-3" style="width:68px;height:68px;border-radius:18px;overflow:hidden;box-shadow:0 6px 20px rgba(166,42,96,.18);border:1px solid var(--bi-hairline);">
                <img src="<?= APP_URL ?>assets/images/logo-icon.png" alt="<?= APP_NAME ?>" style="width:100%;height:100%;object-fit:cover;">
              </div>
              <h2 class="fw-800 mb-1">Welcome Back</h2>
              <p class="text-muted small mb-0">Sign in to manage your listings</p>
            </div>

            <form id="loginForm" action="<?= APP_URL ?>index.php?page=login" method="POST" novalidate>
              <?= csrfField() ?>
              <?php $orderIdParam = $_GET['order_id'] ?? $_POST['order_id'] ?? ''; ?>
              <?php if (!empty($orderIdParam)): ?>
                <input type="hidden" name="order_id" value="<?= h($orderIdParam) ?>">
                <div class="alert alert-info py-2 px-3 small mb-3">
                  <i class="bi bi-info-circle me-1"></i>Sign in to link and activate your listing.
                </div>
              <?php endif; ?>

              <div class="mb-3">
                <label class="form-label fw-600 small" for="loginEmail">Email Address</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-envelope"></i></span>
                  <input type="email" name="email" id="loginEmail" class="form-control bi-form-input"
                         value="<?= h($_POST['email'] ?? '') ?>"
                         placeholder="you@example.com" autocomplete="email" required>
                </div>
              </div>

              <div class="mb-4">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                  <label class="form-label fw-600 small mb-0" for="loginPassword">Password</label>
                  <a href="<?= APP_URL ?>index.php?page=forgot_password" class="small text-decoration-none fw-600" style="color:var(--bi-hibiscus);">Forgot password?</a>
                </div>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-lock"></i></span>
                  <input type="password" name="password" id="loginPassword" class="form-control bi-form-input"
                         placeholder="••••••••" autocomplete="current-password" required>
                  <button class="btn bi-pwd-toggle" type="button" id="togglePwd" aria-label="Show password">
                    <i class="bi bi-eye" id="eyeIcon"></i>
                  </button>
                </div>
              </div>

              <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">

              <button class="btn w-100 fw-700 bi-btn-lg mb-3 shadow-sm" type="submit" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                <span class="btn-text-content">
                  <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </span>
              </button>

              <p class="text-center text-muted mb-0" style="font-size: 0.72rem; line-height: 1.45;">
                This site is protected by reCAPTCHA and the Google
                <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="text-muted">Privacy Policy</a> and
                <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="text-muted">Terms of Service</a> apply.
              </p>
            </form>

            <div class="bi-auth-divider my-3"><span>or continue with</span></div>

            <a href="<?= APP_URL ?>index.php?page=google_auth<?= !empty($orderIdParam) ? '&order_id=' . urlencode($orderIdParam) : '' ?>"
               class="btn bi-google-btn w-100 fw-600 d-flex align-items-center justify-content-center gap-2 mb-2">
              <svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.29-8.16 2.29-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
              Sign in with Google
            </a>
            <p class="text-center text-muted mb-4" style="font-size:0.72rem;">
              Admin Google login works only after attaching your Google account in <strong>Security</strong> settings.
            </p>

            <p class="text-center text-muted small mb-0">
              Don't have an account?
              <a href="<?= APP_URL ?>index.php?page=register" class="fw-600 text-decoration-none" style="color:var(--bi-hibiscus);">
                List your business
              </a>
            </p>
          </div>
        </div>

        <?php if (defined('LOCAL_DEV_LOGIN') && LOCAL_DEV_LOGIN): ?>
        <!-- ── Dev Login Panel (localhost only) ─────────────── -->
        <div class="mt-4 p-3 rounded-3" style="background: var(--bi-vanilla, #fdf0f3); border: 1px dashed var(--bi-hibiscus, #a62a60); box-shadow: 0 4px 16px rgba(166,42,96,.08);">
          <div class="d-flex align-items-center gap-2 mb-3">
            <span style="font-size:1.3rem;">🛠️</span>
            <span class="fw-700" style="font-size:.95rem;color:var(--bi-dark,#2d0a18);">Dev Login <span class="badge bg-white text-dark border ms-1" style="font-size:.65rem;vertical-align:middle;">LOCALHOST</span></span>
          </div>
          <p class="text-muted small mb-3" style="font-size:.78rem; line-height:1.5;">
            Quick-access login bypass for local development. No credentials needed.
            This panel is <strong style="color:var(--bi-hibiscus,#a62a60);">never</strong> shown in production.
          </p>
          <div class="d-flex gap-2">
            <a href="<?= APP_URL ?>index.php?page=dev_login&role=admin"
               class="btn btn-sm flex-fill fw-600 d-flex align-items-center justify-content-center gap-2"
               style="background: var(--bi-hibiscus, #a62a60); color:#fff; border:none; padding:.55rem .75rem; border-radius:8px;">
              <i class="bi bi-shield-lock"></i> Admin Dashboard
            </a>
            <a href="<?= APP_URL ?>index.php?page=dev_login&role=business"
               class="btn btn-sm flex-fill fw-600 d-flex align-items-center justify-content-center gap-2"
               style="background: var(--bi-sunglo, #db6c7c); color:#fff; border:none; padding:.55rem .75rem; border-radius:8px;">
              <i class="bi bi-shop"></i> Business Dashboard
            </a>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</section>

<?php
$extraFooter = '<script src="https://www.google.com/recaptcha/api.js?render=' . RECAPTCHA_SITE_KEY . '"></script>
<script>
document.getElementById("togglePwd").addEventListener("click",function(){
    var p=document.querySelector("input[name=password]"),e=document.getElementById("eyeIcon");
    if(p.type==="password"){p.type="text";e.className="bi bi-eye-slash";}
    else{p.type="password";e.className="bi bi-eye";}
});

var _rcSiteKey = "' . RECAPTCHA_SITE_KEY . '";
var _rcTokenField = document.getElementById("g-recaptcha-response");

if (typeof grecaptcha !== "undefined") {
    grecaptcha.ready(function() {
        grecaptcha.execute(_rcSiteKey, {action: "login"}).then(function(token) {
            _rcTokenField.value = token;
        }).catch(function() {});
    });
}
setInterval(function() {
    if (typeof grecaptcha !== "undefined") {
        grecaptcha.ready(function() {
            grecaptcha.execute(_rcSiteKey, {action: "login"}).then(function(t) {
                _rcTokenField.value = t;
            }).catch(function() {});
        });
    }
}, 90000);

document.getElementById("loginForm").addEventListener("submit", function(e) {
    if (_rcTokenField.value) return;
    if (typeof grecaptcha === "undefined") {
        _rcTokenField.value = "unavailable";
        return;
    }
    e.preventDefault();
    var form = this;
    var btn  = form.querySelector("button[type=submit]");
    var orig = btn ? btn.innerHTML : null;
    var done = false;
    var submitOnce = function(tok) {
        if (done) return;
        done = true;
        _rcTokenField.value = tok;
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        form.submit();
    };
    if (btn) btn.disabled = true;
    var timer = setTimeout(function() { submitOnce("timeout"); }, 3500);
    try {
        grecaptcha.ready(function() {
            grecaptcha.execute(_rcSiteKey, {action: "login"}).then(function(token) {
                clearTimeout(timer);
                submitOnce(token);
            }).catch(function() {
                clearTimeout(timer);
                submitOnce("error");
            });
        });
    } catch (_) {
        clearTimeout(timer);
        submitOnce("error");
    }
});
</script>';
include BASE_PATH . 'views/partials/footer.php'; ?>
