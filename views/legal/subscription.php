<?php
// views/legal/subscription.php  (standalone info page)
$pageTitle = 'Subscription Information – ' . APP_NAME;
$planPriceDisplay = LISTING_FEE_DISPLAY;
$planDurationDays = 365;
try {
    require_once BASE_PATH . 'models/PricingModel.php';
    $activePlanInfo = (new PricingModel())->getActivePlan();
    if ($activePlanInfo) {
        $planPriceDisplay = '₹' . number_format(((int)$activePlanInfo['base_price']) / 100);
        $planDurationDays = max(1, (int)($activePlanInfo['duration_days'] ?? 365));
    }
} catch (Throwable $e) {}
include BASE_PATH . 'views/partials/header.php';
?>
<section class="bi-section py-5">
  <div class="container" style="max-width:860px">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Home</a></li>
        <li class="breadcrumb-item active">Subscription Info</li>
      </ol>
    </nav>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <h1 class="fw-800 fs-3 mb-2">Listing Subscription</h1>
        <p class="text-muted small mb-4">Understanding how your listing works</p>

        <div class="alert alert-info d-flex gap-3 align-items-start">
          <i class="bi bi-info-circle-fill fs-4 text-info"></i>
          <div>
            <strong>All listings on Beautician Index are subscription-based.</strong><br>
            Your listing stays live for <strong>1 year</strong> from the date of payment, after which it is automatically deactivated unless renewed.
          </div>
        </div>

        <h5 class="fw-700 mt-4">How It Works</h5>
        <div class="row g-3 mt-1">
          <div class="col-md-4">
            <div class="card border-0 bg-light h-100 p-3 text-center rounded-3">
              <i class="bi bi-credit-card fs-2 text-warning mb-2"></i>
              <h6 class="fw-700">1. Pay &amp; List</h6>
              <p class="small text-muted mb-0">Pay <?= h($planPriceDisplay) ?> to publish your business listing on the platform.</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card border-0 bg-light h-100 p-3 text-center rounded-3">
              <i class="bi bi-calendar-check fs-2 text-success mb-2"></i>
              <h6 class="fw-700">2. Stay Live for 1 Year</h6>
              <p class="small text-muted mb-0">Your listing remains visible to customers for 12 months from payment date.</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card border-0 bg-light h-100 p-3 text-center rounded-3">
              <i class="bi bi-arrow-repeat fs-2 text-primary mb-2"></i>
              <h6 class="fw-700">3. Renew Annually</h6>
              <p class="small text-muted mb-0">Renew before the expiry date to keep your listing active and visible.</p>
            </div>
          </div>
        </div>

        <h5 class="fw-700 mt-5">Key Terms</h5>
        <table class="table table-bordered mt-2">
          <tbody>
            <tr><th style="width:40%">Subscription Duration</th><td><?= (int)$planDurationDays ?> days from payment date</td></tr>
            <tr><th>Fee</th><td><?= h($planPriceDisplay) ?> (one-time annual payment)</td></tr>
            <tr><th>Auto-Renewal</th><td>No – you must manually renew before expiry</td></tr>
            <tr><th>On Expiry</th><td>Listing is deactivated and removed from search results</td></tr>
            <tr><th>Grace Period</th><td>None – renew before the end date to avoid removal</td></tr>
            <tr><th>Refundable?</th><td>No – see our <a href="<?= APP_URL ?>index.php?page=refund">Refund Policy</a></td></tr>
          </tbody>
        </table>

        <h5 class="fw-700 mt-4">What's Included in Your Listing</h5>
        <ul class="list-group list-group-flush">
          <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i>Business name, description, and contact details</li>
          <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i>Up to <?= defined('MAX_WORK_PHOTOS') ? (int)MAX_WORK_PHOTOS : 8 ?> work-related photos</li>
          <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i>Service menu with prices</li>
          <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i>Social media links</li>
          <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i>Google Maps location</li>
          <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i>Video upload</li>
          <li class="list-group-item"><i class="bi bi-check-circle text-success me-2"></i>Direct customer enquiries via phone/WhatsApp</li>
        </ul>

        <div class="mt-5 text-center">
          <a href="<?= APP_URL ?>index.php?page=add_listing" class="btn btn-warning fw-700 px-5">
            <i class="bi bi-plus-circle me-2"></i>List Your Business – <?= h($planPriceDisplay) ?>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include BASE_PATH . 'views/partials/footer.php'; ?>
