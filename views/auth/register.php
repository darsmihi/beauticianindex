<?php
// views/auth/register.php
$pageTitle = 'Create Your Account';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-auth-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-5">

        <div class="bi-auth-card card border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
          <div class="card-body p-4 p-md-5">

            <div class="text-center mb-4">
              <h3 class="fw-800 mb-1" style="color: var(--bi-hibiscus-dk);">Join Beautician Index</h3>
              <p class="text-muted mb-2">Create an account to save pros and manage listings.</p>
              <p class="small mb-0 px-3 py-2 rounded-3 bg-light border text-muted">
                <i class="bi bi-info-circle me-1" style="color:var(--bi-hibiscus);"></i>
                Create your free account first — then complete 4 quick steps to publish your listing.
              </p>
            </div>

            <?php if (!empty($_SESSION['register_errors'])): ?>
              <div class="alert alert-danger" style="border-radius: 12px;" role="alert" aria-live="assertive">
                <ul class="mb-0 ps-3">
                  <?php foreach ($_SESSION['register_errors'] as $e): ?>
                    <li><?= h($e) ?></li>
                  <?php endforeach; unset($_SESSION['register_errors']); ?>
                </ul>
              </div>
            <?php endif; ?>

            <!-- 1. Google Registration First -->
            <a href="<?= APP_URL ?>index.php?page=google_auth"
               class="btn w-100 fw-600 d-flex align-items-center justify-content-center gap-2 mb-3 bi-google-auth-btn"
               style="border: 2px solid #e2e8f0; border-radius: 12px; height: 50px; background: white; color: #475569; transition: all 0.2s ease;">
              <svg width="22" height="22" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.29-8.16 2.29-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
              <span>Continue with Google</span>
            </a>

            <!-- Divider -->
            <div class="d-flex align-items-center my-4">
              <hr class="flex-grow-1 text-muted" style="opacity: 0.25;">
              <span class="mx-3 text-muted small fw-600" style="letter-spacing: 0.5px;">OR REGISTER WITH EMAIL</span>
              <hr class="flex-grow-1 text-muted" style="opacity: 0.25;">
            </div>

            <!-- 2. Manual Registration Form -->
            <form id="registerForm" action="<?= APP_URL ?>index.php?page=register" method="POST" novalidate>
              <?= csrfField() ?>
              
              <div class="mb-3">
                <label class="form-label fw-600">Full Name</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-person"></i></span>
                  <input type="text" name="name" class="form-control bi-form-input"
                         placeholder="Your name" required style="border-radius: 0 12px 12px 0;">
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Email Address</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-envelope"></i></span>
                  <input type="email" name="email" class="form-control bi-form-input"
                         placeholder="you@example.com" required style="border-radius: 0 12px 12px 0;">
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Phone Number</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-telephone"></i></span>
                  <input type="tel" name="phone" class="form-control bi-form-input"
                         placeholder="+91..." required style="border-radius: 0 12px 12px 0;">
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label fw-600">Password</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-lock"></i></span>
                  <input type="password" name="password" id="regPassword" class="form-control bi-form-input"
                         placeholder="Min 8 characters" required minlength="8">
                  <button class="btn btn-outline-secondary" type="button" data-toggle-password="regPassword" style="border-radius: 0 12px 12px 0;">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                <!-- Real-time Password Strength Meter (I3) -->
                <div class="bi-password-strength mt-2" id="pwdStrengthWrap" style="display:none;">
                  <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
                    <div class="progress-bar" id="pwdProgressBar" role="progressbar" style="width: 0%; transition: width 0.3s ease, background-color 0.3s ease;"></div>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-1">
                    <small id="pwdStrengthText" class="fw-700" style="font-size: 0.75rem;"></small>
                    <small id="pwdFeedbackText" class="text-muted" style="font-size: 0.72rem;"></small>
                  </div>
                </div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-600">Confirm Password</label>
                <div class="input-group">
                  <span class="input-group-text bi-input-icon"><i class="bi bi-shield-lock"></i></span>
                  <input type="password" name="password_confirm" id="regConfirmPassword" class="form-control bi-form-input"
                         placeholder="Retype password" required minlength="8">
                  <button class="btn btn-outline-secondary" type="button" data-toggle-password="regConfirmPassword" style="border-radius: 0 12px 12px 0;">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
                <small id="pwdMatchFeedback" class="mt-1 fw-600" style="font-size: 0.75rem; display:none;"></small>
              </div>

              <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">

              <button class="btn btn-warning w-100 fw-700 bi-btn-lg mb-3" type="submit" style="border-radius: 12px;">
                <span class="btn-text-content">Create Account</span>
              </button>

              <p class="text-center text-muted" style="font-size: 0.72rem; line-height: 1.4;">
                This site is protected by reCAPTCHA and the Google
                <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="text-muted">Privacy Policy</a> and
                <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="text-muted">Terms of Service</a> apply.
              </p>
            </form>

            <p class="text-center text-muted small mb-0 mt-4">
              Already have an account?
              <a href="<?= APP_URL ?>index.php?page=login" class="text-warning fw-600 text-decoration-none">
                Log in here
              </a>
            </p>

          </div>
        </div>

      </div>
    </div>
  </div>
</section>

<style>
/* Register page specific overrides */
.bi-auth-section {
    background-color: #f8f5f9;
}
.btn-outline-secondary:hover {
    background-color: #f1f5f9 !important;
    border-color: #cbd5e1 !important;
}
a[href*="google_auth"]:hover, .bi-google-auth-btn:hover {
    background: #f8fafc !important;
    border-color: #cbd5e1 !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08) !important;
}
.bi-input-icon {
    background-color: #ffffff;
    border-right: none;
    border-radius: 12px 0 0 12px;
}
.bi-form-input {
    border-left: none;
}
.bi-form-input:focus {
    box-shadow: inset 0 -2px 0 var(--bi-hibiscus);
}
.input-group:focus-within .bi-input-icon {
    border-color: var(--bi-hibiscus);
    color: var(--bi-hibiscus);
}
</style>

<?php 
$extraFooter = '<script src="https://www.google.com/recaptcha/api.js?render=' . RECAPTCHA_SITE_KEY . '"></script>
<script>
var _rcSiteKey = "' . RECAPTCHA_SITE_KEY . '";
var _rcTokenField = document.getElementById("g-recaptcha-response");

// Eagerly fetch a token as soon as the reCAPTCHA library is ready
grecaptcha.ready(function() {
    grecaptcha.execute(_rcSiteKey, {action: "register"}).then(function(token) {
        _rcTokenField.value = token;
    });
});
// Refresh token every 90 s so it never expires before they submit
setInterval(function() {
    if (typeof grecaptcha !== "undefined") {
        grecaptcha.ready(function() {
            grecaptcha.execute(_rcSiteKey, {action: "register"}).then(function(t) {
                _rcTokenField.value = t;
            });
        });
    }
}, 90000);

// On submit: if we already have a token, let the form go. Otherwise fetch now.
document.getElementById("registerForm").addEventListener("submit", function(e) {
    if (_rcTokenField.value) return; // token ready, allow normal submit
    e.preventDefault();
    var form = this;
    var btn  = form.querySelector("button[type=submit]");
    var orig = btn ? btn.innerHTML : null;
    if (btn) btn.disabled = true;
    grecaptcha.ready(function() {
        grecaptcha.execute(_rcSiteKey, {action: "register"}).then(function(token) {
            _rcTokenField.value = token;
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            form.submit();
        }).catch(function() {
            // Fail-open: let PHP validate and reject if truly invalid
            _rcTokenField.value = "error";
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            form.submit();
        });
    });
});
// Password strength & matching evaluator (I3)
(function() {
    var pwdInput = document.getElementById("regPassword");
    var confirmInput = document.getElementById("regConfirmPassword");
    var wrap = document.getElementById("pwdStrengthWrap");
    var bar = document.getElementById("pwdProgressBar");
    var text = document.getElementById("pwdStrengthText");
    var feed = document.getElementById("pwdFeedbackText");
    var matchEl = document.getElementById("pwdMatchFeedback");

    if (pwdInput && wrap) {
        pwdInput.addEventListener("input", function() {
            var val = this.value;
            if (!val) {
                wrap.style.display = "none";
                return;
            }
            wrap.style.display = "block";

            var score = 0;
            var hints = [];
            if (val.length >= 8) score += 25; else hints.push("8+ chars");
            if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score += 25; else hints.push("mixed case");
            if (/\d/.test(val)) score += 25; else hints.push("numbers");
            if (/[^a-zA-Z0-9]/.test(val)) score += 25; else hints.push("symbols");

            bar.style.width = score + "%";
            if (score <= 25) {
                bar.className = "progress-bar bg-danger";
                text.textContent = "Weak";
                text.className = "fw-700 text-danger";
            } else if (score <= 50) {
                bar.className = "progress-bar bg-warning";
                text.textContent = "Fair";
                text.className = "fw-700 text-warning";
            } else if (score <= 75) {
                bar.className = "progress-bar bg-info";
                text.textContent = "Good";
                text.className = "fw-700 text-info";
            } else {
                bar.className = "progress-bar bg-success";
                text.textContent = "Strong";
                text.className = "fw-700 text-success";
            }
            feed.textContent = hints.length > 0 ? "Add: " + hints.join(", ") : "Great password!";
            checkMatch();
        });
    }

    function checkMatch() {
        if (!confirmInput || !matchEl) return;
        var p1 = pwdInput.value;
        var p2 = confirmInput.value;
        if (!p2) {
            matchEl.style.display = "none";
            return;
        }
        matchEl.style.display = "block";
        if (p1 === p2) {
            matchEl.textContent = "✓ Passwords match";
            matchEl.className = "mt-1 fw-600 d-block text-success";
        } else {
            matchEl.textContent = "✗ Passwords do not match";
            matchEl.className = "mt-1 fw-600 d-block text-danger";
        }
    }

    if (confirmInput) {
        confirmInput.addEventListener("input", checkMatch);
    }
})();
</script>';
include BASE_PATH . 'views/partials/footer.php'; 
?>
