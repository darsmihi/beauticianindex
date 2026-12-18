<?php
// views/legal/advertising.php
$pageTitle = 'Advertising Policy – ' . APP_NAME;
include BASE_PATH . 'views/partials/header.php';
?>
<section class="bi-section py-5">
  <div class="container" style="max-width:860px">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Home</a></li>
        <li class="breadcrumb-item active">Advertising Policy</li>
      </ol>
    </nav>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <h1 class="fw-800 fs-3 mb-1">Advertising Policy</h1>
        <p class="text-muted small mb-4">Last updated: March 2025</p>

        <div class="alert alert-info border-0 mb-4" style="background:#f0f7ff">
          <i class="bi bi-building me-2"></i>
          <strong>Operated by BLUEPEMA LLP</strong><br>
          All advertising fees collected through Beautician Index are received by
          <strong>BLUEPEMA LLP</strong>, the entity that owns and operates this Platform.
        </div>

        <p>Beautician Index, owned and operated by <strong>BLUEPEMA LLP</strong>, offers advertising opportunities on our homepage carousel and premium listing placements. All advertisers must comply with this Advertising Policy.</p>

        <h5 class="fw-700 mt-4">1. Advertiser Responsibility</h5>
        <ul>
          <li>Advertisers are solely responsible for the accuracy, legality, and truthfulness of all advertising content submitted.</li>
          <li>By submitting an advertisement, the advertiser warrants that the content does not infringe any third-party intellectual property rights.</li>
          <li>Beautician Index does not verify the claims made in advertisements. Any disputes arising from advertised content are the sole responsibility of the advertiser.</li>
        </ul>

        <h5 class="fw-700 mt-4">2. Prohibited Advertising Content</h5>
        <p>We will not accept advertisements that:</p>
        <ul>
          <li>Contain false, misleading, or deceptive claims;</li>
          <li>Promote counterfeit, illegal, or dangerous products;</li>
          <li>Include adult-oriented, sexually explicit, or offensive material;</li>
          <li>Discriminate based on gender, religion, caste, nationality, or disability;</li>
          <li>Compete directly with Beautician Index services in a predatory manner;</li>
          <li>Contain malware links, redirect chains, or phishing content.</li>
        </ul>

        <h5 class="fw-700 mt-4">3. Ad Approval Process</h5>
        <p>All advertisements are subject to review and approval by our admin team before publication. We reserve the right to reject or remove any advertisement at our sole discretion without refund if it violates this Policy.</p>

        <h5 class="fw-700 mt-4">4. Ad Placement</h5>
        <ul>
          <li><strong>Homepage Carousel:</strong> Rotating banner displayed on the homepage. Recommended resolution: 1280×720px (16:9). SVG format supported.</li>
          <li><strong>Featured Listings:</strong> Priority placement in search results.</li>
        </ul>

        <h5 class="fw-700 mt-4">5. Image &amp; Content Standards</h5>
        <ul>
          <li>Banner images must be high quality, professional, and relevant to the beauty industry.</li>
          <li>Text overlaid on images must be legible on both desktop and mobile devices.</li>
          <li>Images must not contain watermarks of competing platforms.</li>
        </ul>

        <h5 class="fw-700 mt-4">6. Liability Limitation</h5>
        <p>Beautician Index (BLUEPEMA LLP) is not liable for:</p>
        <ul>
          <li>The accuracy of claims made in advertisements;</li>
          <li>Any losses incurred by users acting on advertised information;</li>
          <li>Advertiser non-delivery of promised services or products.</li>
        </ul>

        <h5 class="fw-700 mt-4">7. Ad Pricing &amp; Payment</h5>
        <p>Advertising fees are fixed and non-refundable once the ad is published. All advertising fees are collected by <strong>BLUEPEMA LLP</strong> as the merchant of record. Contact us for current pricing and availability.</p>

        <h5 class="fw-700 mt-4">8. Policy Enforcement</h5>
        <p>Violation of this policy may result in immediate removal of the advertisement and/or suspension of the advertiser's account without refund.</p>

        <h5 class="fw-700 mt-4">9. Contact</h5>
        <p>For advertising enquiries: <a href="mailto:<?= SUPPORT_EMAIL ?>"><?= SUPPORT_EMAIL ?></a> | <a href="tel:+919656508622">+91 9656508622</a></p>
      </div>
    </div>
  </div>
</section>
<?php include BASE_PATH . 'views/partials/footer.php'; ?>
