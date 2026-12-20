</main>
<!-- ═══ FOOTER ════════════════════════════════════════════════ -->
<footer class="bi-footer mt-5">
  <div class="container-xl py-5">
    <div class="row g-4">

      <!-- Brand -->
      <div class="col-12 col-lg-3 text-center text-lg-start mb-5 mb-lg-0">
        <div class="bi-footer-brand-logos d-flex align-items-center justify-content-center justify-content-lg-start mb-3">
          <a href="<?= APP_URL ?>" class="bi-footer-brand-link d-inline-flex align-items-center" aria-label="<?= h(APP_NAME) ?> Home">
            <?php
            $logoIcon = BASE_PATH . 'assets/images/logo-icon.png';
            $logoFull = BASE_PATH . 'assets/images/logo-full.png';
            if (file_exists($logoIcon)): ?>
              <picture class="d-inline-flex align-items-center">
                <?php if (file_exists(BASE_PATH . 'assets/images/logo-icon.webp')): ?>
                  <source type="image/webp" srcset="<?= APP_URL ?>assets/images/logo-icon.webp">
                <?php endif; ?>
                <img src="<?= APP_URL ?>assets/images/logo-icon.png"
                     class="bi-footer-logo" width="39" height="46" loading="lazy" decoding="async" alt="<?= APP_NAME ?>">
              </picture>
            <?php elseif (file_exists($logoFull)): ?>
              <picture class="d-inline-flex align-items-center">
                <?php if (file_exists(BASE_PATH . 'assets/images/logo-full.webp')): ?>
                  <source type="image/webp" srcset="<?= APP_URL ?>assets/images/logo-full.webp">
                <?php endif; ?>
                <img src="<?= APP_URL ?>assets/images/logo-full.png"
                     class="bi-footer-logo" width="193" height="44" loading="lazy" decoding="async" alt="<?= APP_NAME ?>">
              </picture>
            <?php else: ?>
              <span class="fw-700 fs-5 bi-footer-brand-text"><?= APP_NAME ?></span>
            <?php endif; ?>
          </a>
          <span class="bi-footer-logo-sep" aria-hidden="true"></span>
          <a href="https://startups.startupmission.in/startups/0WbNa"
             target="_blank" rel="noopener noreferrer"
             class="bi-footer-ksum-link d-inline-flex align-items-center"
             title="Registered under Kerala Startup Mission"
             aria-label="Kerala Startup Mission Official Startup Profile">
            <img src="<?= APP_URL ?>assets/images/ksum-logo.png"
                 class="bi-footer-ksum-logo"
                 alt="Kerala Startup Mission"
                 width="165" height="92" loading="lazy">
          </a>
        </div>
        <p class="bi-footer-tagline"><?= APP_TAGLINE ?></p>
        <div class="bi-social d-flex justify-content-center justify-content-lg-start gap-3 mt-3">
          <a href="https://www.facebook.com/thebeauticianindex" aria-label="Facebook" target="_blank" rel="noopener"><i class="bi bi-facebook fs-5"></i></a>
          <a href="https://www.instagram.com/thebeauticianindex" aria-label="Instagram" target="_blank" rel="noopener"><i class="bi bi-instagram fs-5"></i></a>
          <a href="https://www.threads.com/@thebeauticianindex" aria-label="Threads" target="_blank" rel="noopener"><i class="bi bi-threads fs-5"></i></a>
        </div>
      </div>

      <!-- Categories -->
      <div class="col-6 col-md-4 col-lg-2 text-center text-md-start mb-4 mb-lg-0">
        <h6 class="bi-footer-heading">Categories</h6>
        <ul class="list-unstyled mb-0 bi-footer-links text-center text-md-start">
          <li><a href="<?= APP_URL ?>index.php?page=search&cat_slug=beauty-parlour">Beauty Parlour</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=search&cat_slug=makeup-artist">Makeup Artist</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=search&cat_slug=beauty-academy">Beauty Academy</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=search&cat_slug=shops">Shops</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=events">Events</a></li>
        </ul>
      </div>

      <!-- Quick Links -->
      <div class="col-6 col-md-4 col-lg-2 text-center text-md-start mb-4 mb-lg-0">
        <h6 class="bi-footer-heading">Quick Links</h6>
        <ul class="list-unstyled mb-0 bi-footer-links text-center text-md-start">
          <li><a href="<?= APP_URL ?>">Home</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=search">Browse Listings</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=add_listing">Add Listing</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=login">Business Login</a></li>
        </ul>
      </div>

      <!-- Legal -->
      <div class="col-12 col-md-4 col-lg-2 text-center text-md-start mb-4 mb-lg-0">
        <h6 class="bi-footer-heading">Legal</h6>
        <ul class="list-unstyled mb-0 bi-footer-links text-center text-md-start">
          <li><a href="<?= APP_URL ?>index.php?page=privacy">Privacy Policy</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=terms">Terms &amp; Conditions</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=refund">Refund Policy</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=advertising_policy">Advertising Policy</a></li>
          <li><a href="<?= APP_URL ?>index.php?page=subscription_info">Subscription Info</a></li>
        </ul>
      </div>

      <!-- Contact -->
      <div class="col-12 col-lg-3 text-center text-lg-start">
        <h6 class="bi-footer-heading">Contact Us</h6>
        <p class="bi-footer-contact-text mb-2">
          <i class="bi bi-envelope me-2" style="color:var(--bi-sunglo)"></i>
          <a href="mailto:<?= SUPPORT_EMAIL ?>" style="color:inherit;text-decoration:none;"><?= SUPPORT_EMAIL ?></a>
        </p>
        <p class="bi-footer-contact-text mb-2">
          <i class="bi bi-geo-alt me-2" style="color:var(--bi-sunglo)"></i>
          <a href="https://www.google.com/maps/dir//beauticianindex,+45%2F384A,+Panayathattu,+Kolathara,+Kozhikode,+Kerala+673655/@11.3019047,75.7720215,15z/data=!4m8!4m7!1m0!1m5!1m1!1s0x3ba65bf0b9b650f3:0x2e6d9d4ae94fc739!2m2!1d75.8262206!2d11.2007332?entry=ttu&g_ep=EgoyMDI2MDIyNS4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener" style="color:inherit;text-decoration:none;">45/384A, Panayathattu, Kolathara, Kozhikode, Kerala, India 673655</a>
        </p>
        <p class="bi-footer-contact-text mb-3">
          <i class="bi bi-telephone me-2" style="color:var(--bi-sunglo)"></i>
          <a href="tel:+919656508622" style="color:inherit;text-decoration:none;">+91 9656508622</a>
        </p>
        <div class="d-flex justify-content-center justify-content-lg-start">
          <a href="<?= APP_URL ?>index.php?page=add_listing"
             class="btn btn-sm px-4 bi-btn-cta w-auto">
            <i class="bi bi-plus-circle me-1"></i>List Your Business
          </a>
        </div>
      </div>

    </div>
  </div>

  <!-- Footer bottom bar -->
  <div class="bi-footer-bottom py-3">
    <div class="container-xl d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
      <p class="bi-footer-copy mb-0">
        &copy; <?= date('Y') ?> <strong style="color:var(--bi-hibiscus)"><?= APP_NAME ?></strong>. All rights reserved. <span style="color:var(--bi-hibiscus);font-weight:600;">BLUEPEMA LLP</span>
      </p>
      <p class="bi-footer-copy mb-0">
        Design &amp; Developed by
        <a href="https://novaitpark.com/" target="_blank" rel="noopener"
           style="color:var(--bi-hibiscus);font-weight:700;text-decoration:none">
          Nova iT Park
        </a>
      </p>
    </div>
  </div>

</footer>

<!-- Bootstrap JS bundle 5.3.6 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/js/bootstrap.bundle.min.js" defer></script>
<!-- Search Autocomplete -->
<script src="<?= APP_URL ?>assets/js/autocomplete.js?v=<?= @filemtime(BASE_PATH.'assets/js/autocomplete.js') ?: APP_VERSION ?>" defer></script>
<!-- Custom JS -->
<script src="<?= APP_URL ?>assets/js/main.js?v=<?= @filemtime(BASE_PATH.'assets/js/main.js') ?: APP_VERSION ?>" defer></script>

<!-- ═══ UNIFIED BOTTOM-CENTER FLOATING NAVIGATION BAR ═══════════ -->
<?php
$fabCurrentPage = $GLOBALS['currentPage'] ?? ($_GET['page'] ?? 'home');
$fabHref  = APP_URL . 'index.php?page=add_listing';
$fabLabel = 'Add Listing';
$fabIcon  = 'bi-plus-circle-fill';
$fabTitle = 'Add your business listing';
$fabActive = ($fabCurrentPage === 'add_listing');

// Determine account link dynamically without breaking guest/business/admin routes
$dockAccountHref  = APP_URL . 'index.php?page=login';
$dockAccountLabel = 'Sign In';
$dockAccountIcon  = 'bi-person';
$dockAccountActive = in_array($fabCurrentPage, ['login', 'register', 'dashboard', 'edit_listing', 'renew_listing', 'admin'], true);

if (isLoggedIn()) {
    try {
        require_once BASE_PATH . 'models/ListingModel.php';
        $__fabUser = currentUser();
        if (($__fabUser['role'] ?? '') === ROLE_ADMIN) {
            $dockAccountHref  = APP_URL . 'index.php?page=admin';
            $dockAccountLabel = 'Admin';
            $dockAccountIcon  = 'bi-shield-lock';
        } else {
            $dockAccountHref  = APP_URL . 'index.php?page=dashboard';
            $dockAccountLabel = 'Dashboard';
            $dockAccountIcon  = 'bi-grid';
            if ((new ListingModel())->hasListingForUser((int)$__fabUser['user_id'])) {
                $fabLabel  = 'My Listing';
                $fabIcon   = 'bi-shop-window';
                $fabTitle  = 'Manage your business listing';
                $fabActive = in_array($fabCurrentPage, ['dashboard', 'edit_listing'], true);
            }
        }
    } catch (\Throwable $e) {
        // Keep safe defaults if DB is temporarily unavailable
    }
}

$dockHomeActive   = ($fabCurrentPage === 'home' || $fabCurrentPage === '');
$dockBrowseActive = in_array($fabCurrentPage, ['search', 'listing', 'shop', 'events'], true);
?>
<div class="bi-floating-nav-wrap" id="biFloatingNavWrap">
  <nav class="bi-floating-dock" id="biFloatingDock" aria-label="Primary quick navigation">
    <div class="bi-dock-side bi-dock-side--left">
      <!-- Left 1: Home -->
      <a href="<?= APP_URL ?>"
         class="bi-dock-item <?= $dockHomeActive ? 'is-active' : '' ?>"
         <?= $dockHomeActive ? 'aria-current="page"' : '' ?>
         aria-label="Home"
         title="Home">
        <i class="bi <?= $dockHomeActive ? 'bi-house-fill' : 'bi-house' ?>" aria-hidden="true"></i>
        <span class="bi-dock-text">Home</span>
      </a>

      <!-- Left 2: Browse -->
      <a href="<?= APP_URL ?>index.php?page=search"
         class="bi-dock-item <?= $dockBrowseActive ? 'is-active' : '' ?>"
         <?= $dockBrowseActive ? 'aria-current="page"' : '' ?>
         aria-label="Browse listings"
         title="Browse listings">
        <i class="bi <?= $dockBrowseActive ? 'bi-compass-fill' : 'bi-compass' ?>" aria-hidden="true"></i>
        <span class="bi-dock-text">Browse</span>
      </a>
    </div>

    <!-- Center Prominent Action: Add Listing / My Listing -->
    <a href="<?= $fabHref ?>"
       id="biFloatingListing"
       class="bi-dock-cta <?= $fabActive ? 'is-active' : '' ?>"
       <?= $fabActive ? 'aria-current="page"' : '' ?>
       aria-label="<?= h($fabLabel) ?>"
       title="<?= h($fabTitle) ?>">
      <span class="bi-dock-cta-icon" aria-hidden="true"><i class="bi <?= $fabIcon ?>"></i></span>
      <span class="bi-dock-cta-label"><?= h($fabLabel) ?></span>
    </a>

    <div class="bi-dock-side bi-dock-side--right">
      <!-- Right 1: Account / Dashboard -->
      <a href="<?= $dockAccountHref ?>"
         class="bi-dock-item <?= $dockAccountActive ? 'is-active' : '' ?>"
         <?= $dockAccountActive ? 'aria-current="page"' : '' ?>
         aria-label="<?= h($dockAccountLabel) ?>"
         title="<?= h($dockAccountLabel) ?>">
        <i class="bi <?= $dockAccountIcon ?>" aria-hidden="true"></i>
        <span class="bi-dock-text"><?= h($dockAccountLabel) ?></span>
      </a>

      <!-- Right 2: Integrated WhatsApp -->
      <a href="https://wa.me/919656508622"
         class="bi-dock-item bi-dock-whatsapp"
         target="_blank"
         rel="noopener noreferrer"
         aria-label="Chat on WhatsApp"
         title="Chat with us on WhatsApp">
        <span class="bi-dock-wa-badge" aria-hidden="true"><i class="bi bi-whatsapp"></i></span>
        <span class="bi-dock-text">WhatsApp</span>
      </a>
    </div>
  </nav>

  <!-- Scroll-to-Top Micro Control (appears cleanly beside dock when scrolled) -->
  <button type="button"
          id="biBackToTop"
          class="bi-dock-top-btn"
          aria-label="Scroll back to top"
          title="Back to top">
    <i class="bi bi-arrow-up" aria-hidden="true"></i>
  </button>
</div>

<?= $extraFooter ?? '' ?>

<!-- Dynamic Website Pop Up -->
<?php 
try {
    require_once BASE_PATH . 'models/PopupModel.php';
    $activePopup = (new PopupModel())->getActivePopup();
} catch (\Throwable $e) {
    $activePopup = null; // Fail gracefully – don't break the page layout
}
if ($activePopup): 
?>
<div class="modal fade" id="globalPromoPopup" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 bg-transparent">
      <div class="modal-body p-0 position-relative text-center">
        <!-- Close Button -->
        <button type="button" class="btn-close position-absolute bi-promo-close-btn"
                data-bs-dismiss="modal" aria-label="Close"></button>
                
        <!-- Popup Image/Link -->
        <?php if (!empty($activePopup['link'])): ?>
          <a href="<?= safeUrl($activePopup['link']) ?>" target="_blank" rel="noopener noreferrer" class="d-block position-relative">
            <img src="<?= UPLOAD_URL . h($activePopup['image']) ?>" alt="<?= h($activePopup['title']) ?>" class="img-fluid rounded shadow-lg">
          </a>
        <?php else: ?>
          <img src="<?= UPLOAD_URL . h($activePopup['image']) ?>" alt="<?= h($activePopup['title']) ?>" class="img-fluid rounded shadow-lg">
        <?php endif; ?>

        <!-- WhatsApp Floating Icon over Popup -->
        <?php if (!empty($activePopup['whatsapp_number'])): ?>
          <a href="<?= formatWhatsAppUrl($activePopup['whatsapp_number']) ?>" 
             target="_blank" rel="noopener noreferrer"
             class="position-absolute bottom-0 end-0 m-3 d-flex align-items-center justify-content-center shadow"
             style="width: 50px; height: 50px; background-color: #25D366; color: white; border-radius: 50%; font-size: 1.5rem; text-decoration: none;">
            <i class="bi bi-whatsapp"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
(function() {
  function initPromoPopup() {
    const popupId = 'seen_popup_<?= $activePopup['id'] ?>';
    const popupEl = document.getElementById('globalPromoPopup');
    if (!popupEl) return;
    let alreadySeen = false;
    try { alreadySeen = !!sessionStorage.getItem(popupId); } catch (e) {}
    if (alreadySeen) return;

    function isUserBusyInNavOrField() {
      const navEl = document.getElementById('mainNav');
      if (document.body.classList.contains('bi-nav-open')) return true;
      if (navEl && (navEl.classList.contains('show') || navEl.classList.contains('collapsing'))) return true;
      const ae = document.activeElement;
      if (ae && /^(INPUT|TEXTAREA|SELECT)$/.test(ae.tagName)) return true;
      return false;
    }

    function showPromoPopup() {
      if (isUserBusyInNavOrField()) {
        const navCollapse = document.getElementById('mainNav');
        if (navCollapse && (document.body.classList.contains('bi-nav-open') || navCollapse.classList.contains('show'))) {
          navCollapse.addEventListener('hidden.bs.collapse', function() {
            setTimeout(showPromoPopup, 400);
          }, { once: true });
        }
        return;
      }
      if (document.querySelector('.modal.show') || !window.bootstrap) return;
      const myModal = new bootstrap.Modal(popupEl);
      myModal.show();
      try { sessionStorage.setItem(popupId, 'true'); } catch (e) {}
    }

    setTimeout(showPromoPopup, 1200);
  }

  if (document.readyState === 'complete') {
    initPromoPopup();
  } else {
    window.addEventListener('load', initPromoPopup, { once: true });
  }
})();
</script>
<?php endif; ?>

<!-- Speculative document prefetch for instant public page transitions (supported browsers) -->
<script type="speculationrules">
{
  "prefetch": [
    {
      "source": "document",
      "where": {
        "and": [
          { "href_matches": "/*" },
          { "not": { "href_matches": "*logout*" } },
          { "not": { "href_matches": "*admin*" } },
          { "not": { "href_matches": "*dashboard*" } },
          { "not": { "href_matches": "*add_listing*" } },
          { "not": { "href_matches": "*edit_listing*" } },
          { "not": { "href_matches": "*renew_listing*" } },
          { "not": { "href_matches": "*checkout*" } },
          { "not": { "href_matches": "*pay*" } },
          { "not": { "href_matches": "*razorpay*" } },
          { "not": { "href_matches": "*delete*" } },
          { "not": { "href_matches": "*remove*" } },
          { "not": { "href_matches": "*callback*" } },
          { "not": { "href_matches": "*dev_logs*" } },
          { "not": { "selector_matches": "[target='_blank'], [download], [data-no-prefetch]" } }
        ]
      },
      "eagerness": "moderate"
    }
  ]
}
</script>

</body>
</html>
