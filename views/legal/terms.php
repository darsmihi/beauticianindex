<?php
// views/legal/terms.php
$pageTitle = 'Terms & Conditions – ' . APP_NAME;
$planPriceDisplay = LISTING_FEE_DISPLAY;
try {
    require_once BASE_PATH . 'models/PricingModel.php';
    $activePlanInfo = (new PricingModel())->getActivePlan();
    if ($activePlanInfo) {
        $planPriceDisplay = '₹' . number_format(((int)$activePlanInfo['base_price']) / 100);
    }
} catch (Throwable $e) {}
include BASE_PATH . 'views/partials/header.php';
?>
<section class="bi-section py-5">
  <div class="container" style="max-width:860px">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Home</a></li>
        <li class="breadcrumb-item active">Terms &amp; Conditions</li>
      </ol>
    </nav>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <h1 class="fw-800 fs-3 mb-1">Terms &amp; Conditions</h1>
        <p class="text-muted small mb-4">Last updated: March 2025</p>

        <div class="alert alert-info border-0 mb-4" style="background:#f0f7ff">
          <i class="bi bi-building me-2"></i>
          <strong>Operated by BLUEPEMA LLP</strong><br>
          Beautician Index is owned and operated by <strong>BLUEPEMA LLP</strong>, a limited
          liability partnership registered in India. All amounts collected through this
          Platform — including listing subscription fees and advertising fees — are received
          by <strong>BLUEPEMA LLP</strong> as the merchant of record.
        </div>

        <p>By accessing or using <strong><?= APP_NAME ?></strong> ("Platform", "we", "us"), operated by <strong>BLUEPEMA LLP</strong>, you agree to these Terms &amp; Conditions. If you do not agree, please do not use the Platform.</p>

        <h5 class="fw-700 mt-4">1. Platform Description</h5>
        <p>Beautician Index is an online directory platform owned and operated by <strong>BLUEPEMA LLP</strong> that connects beauty professionals and businesses with prospective customers in Kerala, India. We do not provide beauty services ourselves.</p>

        <h5 class="fw-700 mt-4">2. User-Generated Listings</h5>
        <ul>
          <li>Listing owners are solely responsible for the accuracy, legality, and completeness of their submitted information.</li>
          <li>By submitting a listing, you represent that you have the right to publish all submitted content including images.</li>
          <li>We reserve the right to remove, edit, or suspend any listing that violates these Terms or applicable law.</li>
          <li>We do not endorse, verify, or guarantee the quality of any listed business.</li>
        </ul>

        <h5 class="fw-700 mt-4">3. Subscription &amp; Payment</h5>
        <ul>
          <li>Listings are published on a <strong>paid subscription basis</strong> (currently <?= h($planPriceDisplay) ?> + GST per year).</li>
          <li>All payments are processed securely via Razorpay and are received by <strong>BLUEPEMA LLP</strong>.</li>
          <li>Subscription fees are non-refundable once a listing is published, except as stated in our Refund Policy.</li>
          <li>Listings expire after one (1) year from payment date unless renewed.</li>
        </ul>

        <h5 class="fw-700 mt-4">4. Prohibited Content</h5>
        <p>You may not submit listings or content that:</p>
        <ul>
          <li>Is false, misleading, or fraudulent;</li>
          <li>Infringes intellectual property rights;</li>
          <li>Contains adult, explicit, or offensive material;</li>
          <li>Promotes illegal activities;</li>
          <li>Impersonates another person or business.</li>
        </ul>

        <h5 class="fw-700 mt-4">5. Platform Moderation Rights</h5>
        <p>We reserve the right to, at our sole discretion:</p>
        <ul>
          <li>Remove, suspend, or modify any listing or user account;</li>
          <li>Refuse service to anyone for any reason;</li>
          <li>Change, suspend, or discontinue any part of the Platform.</li>
        </ul>

        <h5 class="fw-700 mt-4">6. Limitation of Liability</h5>
        <p>The Platform is provided "as is" without warranties of any kind. We shall not be liable for:</p>
        <ul>
          <li>Any losses arising from reliance on listing information;</li>
          <li>Transactions between users and listed businesses;</li>
          <li>Technical interruptions, data loss, or security breaches beyond our reasonable control;</li>
          <li>Indirect, incidental, or consequential damages.</li>
        </ul>

        <h5 class="fw-700 mt-4">7. Intellectual Property</h5>
        <p>All Platform design, code, and branding are owned by <strong>BLUEPEMA LLP</strong> trading as Beautician Index. User-submitted content remains the property of the submitter; by submitting, you grant us a non-exclusive licence to display it on the Platform.</p>

        <h5 class="fw-700 mt-4">8. Governing Law</h5>
        <p>These Terms are governed by the laws of India, and any disputes shall be subject to the jurisdiction of courts in Kozhikode, Kerala.</p>

        <h5 class="fw-700 mt-4">9. Legal Entity</h5>
        <p>The legal entity responsible for the operation of Beautician Index, collection of all subscription and advertising revenue, and storage of user data is <strong>BLUEPEMA LLP</strong>, registered in India. For legal notices, contact us at <a href="mailto:<?= SUPPORT_EMAIL ?>"><?= SUPPORT_EMAIL ?></a>.</p>

        <h5 class="fw-700 mt-4">10. Changes</h5>
        <p>We may update these Terms. Continued use of the Platform after changes constitutes acceptance.</p>

        <h5 class="fw-700 mt-4">11. Contact</h5>
        <p><a href="mailto:<?= SUPPORT_EMAIL ?>"><?= SUPPORT_EMAIL ?></a></p>
      </div>
    </div>
  </div>
</section>
<?php include BASE_PATH . 'views/partials/footer.php'; ?>
