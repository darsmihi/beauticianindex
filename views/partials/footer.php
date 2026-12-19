</main>
<!-- ═══ FOOTER ════════════════════════════════════════════════ -->
<footer class="bi-footer mt-5">
  <div class="container-xl py-5">
    <div class="row g-4">

      <!-- Brand -->
      <div class="col-12 col-lg-3 text-center text-lg-start mb-5 mb-lg-0">
        <a href="<?= APP_URL ?>" class="d-inline-flex justify-content-center justify-content-lg-start mb-3">
          <?php
          $logoIcon = BASE_PATH . 'assets/images/logo-icon.png';
          $logoFull = BASE_PATH . 'assets/images/logo-full.png';
          if (file_exists($logoIcon)): ?>
            <img src="<?= APP_URL ?>assets/images/logo-icon.png"
                 class="bi-footer-logo" alt="<?= APP_NAME ?>">
          <?php elseif (file_exists($logoFull)): ?>
            <img src="<?= APP_URL ?>assets/images/logo-full.png"
                 class="bi-footer-logo" alt="<?= APP_NAME ?>">
          <?php else: ?>
            <span class="fw-700 fs-5 bi-footer-brand-text"><?= APP_NAME ?></span>
          <?php endif; ?>
        </a>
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
          <i class="bi bi-envelope me-2" style="color:var(--bi-sunglo)"></i><?= SUPPORT_EMAIL ?>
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
          <a href="<?= APP_URL ?>index.php?page=register"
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
        &copy; <span id="footerYear"></span> <strong style="color:var(--bi-hibiscus)"><?= APP_NAME ?></strong>. All rights reserved. <span style="color:var(--bi-hibiscus);font-weight:600;">BLUEPEMA LLP</span>
        <script>document.getElementById('footerYear').textContent = new Date().getFullYear();</script>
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

<!-- Bootstrap JS bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" defer></script>
<!-- Search Autocomplete -->
<script src="<?= APP_URL ?>assets/js/autocomplete.js" defer></script>
<!-- Custom JS -->
<script src="<?= APP_URL ?>assets/js/main.js?v=<?= @filemtime(BASE_PATH.'assets/js/main.js') ?: APP_VERSION ?>" defer></script>

<!-- Unified Floating Action Dock (Back to Top + Add Listing + WhatsApp) -->
<?php
$fabCurrentPage = $GLOBALS['currentPage'] ?? ($_GET['page'] ?? 'home');
$fabShowListing = ($fabCurrentPage !== 'add_listing');
$fabHref  = APP_URL . 'index.php?page=add_listing';
$fabLabel = 'Add Listing';
$fabIcon  = 'bi-shop-window';
$fabTitle = 'Add your business listing';

if ($fabShowListing && isLoggedIn()) {
    try {
        require_once BASE_PATH . 'models/ListingModel.php';
        $__fabUser = currentUser();
        if (($__fabUser['role'] ?? '') !== ROLE_ADMIN && (new ListingModel())->hasListingForUser((int)$__fabUser['user_id'])) {
            $fabLabel = 'My Listing';
            $fabIcon  = 'bi-grid-fill';
            $fabTitle = 'Manage your business listing';
        }
    } catch (\Throwable $e) {
        // Keep safe default Add Listing CTA if DB is temporarily unavailable
    }
}
?>
<div class="bi-fab-dock" id="biFabDock" aria-label="Quick actions">
  <!-- Minimal Floating Back to Top Button (reveals on scroll > 250px) -->
  <button type="button"
          id="biBackToTop"
          class="bi-back-to-top shadow"
          aria-label="Scroll back to top"
          title="Scroll back to top">
    <i class="bi bi-chevron-up"></i>
  </button>

  <!-- Floating Add Listing Circle (checks login/listing state automatically via add_listing) -->
  <?php if ($fabShowListing): ?>
  <a href="<?= $fabHref ?>"
     id="biFloatingListing"
     class="bi-floating-listing shadow-lg"
     aria-label="<?= h($fabLabel) ?>"
     title="<?= h($fabTitle) ?>">
    <span class="bi-fab-shine" aria-hidden="true"></span>
    <span class="bi-fab-label"><?= h($fabLabel) ?></span>
    <span class="bi-fab-icon-wrap" aria-hidden="true"><i class="bi <?= $fabIcon ?>"></i></span>
  </a>
  <?php endif; ?>

  <!-- Floating WhatsApp Button -->
  <a href="https://wa.me/919656508622"
     class="bi-floating-whatsapp shadow-lg"
     target="_blank"
     rel="noopener noreferrer"
     aria-label="Chat with us on WhatsApp"
     title="Chat with us on WhatsApp">
    <i class="bi bi-whatsapp"></i>
  </a>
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
        <button type="button" class="btn-close btn-close-white position-absolute" 
                data-bs-dismiss="modal" aria-label="Close" 
                style="top: -30px; right: 0; filter: invert(1) grayscale(100%) brightness(200%); opacity: 1; z-index: 1055;"></button>
                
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
document.addEventListener('DOMContentLoaded', function() {
  const popupId = 'seen_popup_<?= $activePopup['id'] ?>';
  if (!sessionStorage.getItem(popupId)) {
    setTimeout(() => {
      const myModal = new bootstrap.Modal(document.getElementById('globalPromoPopup'));
      myModal.show();
      sessionStorage.setItem(popupId, 'true');
    }, 800);
  }
});
</script>
<?php endif; ?>

</body>
</html>
