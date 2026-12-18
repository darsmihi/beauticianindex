<?php
// views/legal/privacy.php
$pageTitle = 'Privacy Policy – ' . APP_NAME;
include BASE_PATH . 'views/partials/header.php';
?>
<section class="bi-section py-5">
  <div class="container" style="max-width:860px">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Home</a></li>
        <li class="breadcrumb-item active">Privacy Policy</li>
      </ol>
    </nav>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <h1 class="fw-800 fs-3 mb-1">Privacy Policy</h1>
        <p class="text-muted small mb-4">Last updated: March 2025</p>

        <div class="alert alert-info border-0 mb-4" style="background:#f0f7ff">
          <i class="bi bi-building me-2"></i>
          <strong>Operated by BLUEPEMA LLP</strong><br>
          Beautician Index is a platform owned and operated by <strong>BLUEPEMA LLP</strong>
          (registered in India). All personal data collected through this Platform, and all
          payments made for listing subscriptions or advertising, are received and processed
          by <strong>BLUEPEMA LLP</strong> on behalf of Beautician Index. By using this
          Platform you acknowledge that BLUEPEMA LLP is the <em>data controller</em> and
          <em>merchant of record</em> for all transactions.
        </div>

        <p>Beautician Index ("we", "our", or "the Platform"), owned and operated by <strong>BLUEPEMA LLP</strong>, values your privacy. This Privacy Policy explains how we collect, use, and protect your personal information when you use <strong><?= APP_URL ?></strong>.</p>

        <h5 class="fw-700 mt-4">1. Information We Collect</h5>
        <ul>
          <li><strong>Account data:</strong> name, email address, phone number when you register or list a business.</li>
          <li><strong>Business listing data:</strong> address, service details, photos, and other information you voluntarily submit.</li>
          <li><strong>Payment data:</strong> transaction IDs and order references via Razorpay. All payment amounts are collected by <strong>BLUEPEMA LLP</strong>. We do not store card or bank details.</li>
          <li><strong>Usage data:</strong> pages viewed, search terms, browser type, and IP address via server logs.</li>
          <li><strong>Google OAuth:</strong> if you sign in with Google, we receive your public profile name and email only.</li>
        </ul>

        <h5 class="fw-700 mt-4">2. How We Use Your Information</h5>
        <ul>
          <li>To create and manage your account and business listing.</li>
          <li>To process payments and verify transactions.</li>
          <li>To display your business information to prospective customers.</li>
          <li>To send you important service-related notifications.</li>
          <li>To improve the Platform and prevent fraud.</li>
        </ul>

        <h5 class="fw-700 mt-4">3. Data Sharing</h5>
        <p>We do not sell your personal data. We share data only with:</p>
        <ul>
          <li><strong>Razorpay</strong> – payment processing services (payments are settled to BLUEPEMA LLP).</li>
          <li><strong>Google</strong> – OAuth authentication.</li>
          <li>Legal authorities when required by law.</li>
        </ul>

        <h5 class="fw-700 mt-4">4. Cookies</h5>
        <p>We use session cookies to keep you logged in and improve your browsing experience. No third-party advertising cookies are used.</p>

        <h5 class="fw-700 mt-4">5. Data Retention</h5>
        <p>Listing data is retained for the duration of your subscription and up to 90 days after expiry. Account data is retained until you request deletion.</p>

        <h5 class="fw-700 mt-4">6. Your Rights</h5>
        <p>You may request access to, correction of, or deletion of your personal data by contacting us at <strong><?= SUPPORT_EMAIL ?></strong>. We will respond within 30 days.</p>

        <h5 class="fw-700 mt-4">7. Security</h5>
        <p>We use HTTPS encryption, secure session handling, and password hashing (bcrypt) to protect your data. However, no system is 100% secure.</p>

        <h5 class="fw-700 mt-4">8. Changes to this Policy</h5>
        <p>We may update this policy periodically. Continued use of the Platform after changes constitutes acceptance.</p>

        <h5 class="fw-700 mt-4">9. Data Controller</h5>
        <p>The data controller for all personal information collected through this Platform is <strong>BLUEPEMA LLP</strong>. For data protection enquiries, please contact us at <a href="mailto:<?= SUPPORT_EMAIL ?>"><?= SUPPORT_EMAIL ?></a>.</p>

        <h5 class="fw-700 mt-4">10. Contact</h5>
        <p>For privacy concerns: <a href="mailto:<?= SUPPORT_EMAIL ?>"><?= SUPPORT_EMAIL ?></a></p>
      </div>
    </div>
  </div>
</section>
<?php include BASE_PATH . 'views/partials/footer.php'; ?>
