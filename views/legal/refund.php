<?php
// views/legal/refund.php
$pageTitle = 'Refund Policy – ' . APP_NAME;
include BASE_PATH . 'views/partials/header.php';
?>
<section class="bi-section py-5">
  <div class="container" style="max-width:860px">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Home</a></li>
        <li class="breadcrumb-item active">Refund Policy</li>
      </ol>
    </nav>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <h1 class="fw-800 fs-3 mb-1">Refund Policy</h1>
        <p class="text-muted small mb-4">Last updated: March 2025</p>

        <div class="alert alert-info border-0 mb-3" style="background:#f0f7ff">
          <i class="bi bi-building me-2"></i>
          <strong>Merchant of Record: BLUEPEMA LLP</strong><br>
          All listing subscription and advertising fees collected through this Platform
          are received by <strong>BLUEPEMA LLP</strong>, the legal entity that owns and
          operates Beautician Index. Any refund approvals are processed by BLUEPEMA LLP.
        </div>

        <div class="alert alert-warning">
          <i class="bi bi-exclamation-triangle me-2"></i>
          <strong>All listing subscription fees are non-refundable once the listing is published and made live.</strong>
        </div>

        <h5 class="fw-700 mt-4">1. General Policy</h5>
        <p>Beautician Index, operated by <strong>BLUEPEMA LLP</strong>, charges a one-time annual subscription fee for business listings. Due to the digital nature of this service, fees are <strong>non-refundable</strong> once:</p>
        <ul>
          <li>Your listing has been reviewed and published on the Platform; or</li>
          <li>48 hours have elapsed since successful payment, whichever comes first.</li>
        </ul>

        <h5 class="fw-700 mt-4">2. Exceptions – Refund May Be Considered</h5>
        <p>A full refund may be issued in the following exceptional circumstances:</p>
        <ul>
          <li><strong>Duplicate payment:</strong> You were charged twice for the same listing due to a technical error.</li>
          <li><strong>Listing not activated:</strong> Your payment was deducted but your listing was never published due to a system fault (not due to policy violations).</li>
          <li><strong>Platform discontinuation:</strong> Beautician Index (BLUEPEMA LLP) permanently shuts down operations within 30 days of your payment.</li>
        </ul>

        <h5 class="fw-700 mt-4">3. How to Request a Refund</h5>
        <p>To raise a refund request:</p>
        <ol>
          <li>Email us at <a href="mailto:<?= SUPPORT_EMAIL ?>"><?= SUPPORT_EMAIL ?></a> within <strong>7 days of payment</strong>.</li>
          <li>Include your Razorpay Order ID, registered email, and reason for the request.</li>
          <li>We will review and respond within 7 business days.</li>
        </ol>
        <p>Approved refunds are processed back to the original payment method within 5–10 business days, subject to Razorpay's processing timeline.</p>

        <h5 class="fw-700 mt-4">4. Listing Suspension / Removal</h5>
        <p>If your listing is suspended or removed due to a violation of our Terms &amp; Conditions or misrepresentation of information, <strong>no refund will be issued</strong>.</p>

        <h5 class="fw-700 mt-4">5. Subscription Renewal</h5>
        <p>Subscriptions are <strong>not auto-renewed</strong>. You are responsible for renewing your listing before it expires. Failure to renew will result in listing removal; no refund is applicable for un-renewed listings.</p>

        <h5 class="fw-700 mt-4">6. Contact</h5>
        <p>For refund queries: <a href="mailto:<?= SUPPORT_EMAIL ?>"><?= SUPPORT_EMAIL ?></a> | Phone: <a href="tel:+919656508622">+91 9656508622</a></p>
      </div>
    </div>
  </div>
</section>
<?php include BASE_PATH . 'views/partials/footer.php'; ?>
