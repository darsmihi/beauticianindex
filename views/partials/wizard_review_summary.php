<?php
// =============================================================================
// views/partials/wizard_review_summary.php
// Shared listing summary box used on Step 5 (public + admin) and the Client Portal.
// Expects: array $pending, string $catSlug, string $catName
// =============================================================================
?>
<div class="bi-review-summary mb-4">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Listing Type</label>
      <p class="fw-600 mb-0"><?= h($catName ?: '—') ?></p>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">
        <?= $catSlug === 'makeup-artist' ? 'Artist Name' : 'Business Name' ?>
      </label>
      <p class="fw-600 mb-0"><?= h($pending['name'] ?? $pending['display_name'] ?? '—') ?></p>
    </div>
    <div class="col-md-12">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Address</label>
      <p class="fw-600 mb-0"><?= h($pending['address'] ?? '—') ?></p>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">District</label>
      <p class="fw-600 mb-0"><?= h($pending['city'] ?? '—') ?></p>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">State</label>
      <p class="fw-600 mb-0"><?= h($pending['state'] ?? '—') ?></p>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Public Contact</label>
      <p class="fw-600 mb-0"><?= h($pending['phone'] ?? $pending['owner_phone'] ?? '—') ?></p>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Owner Mobile</label>
      <p class="fw-600 mb-0"><?= h($pending['owner_phone'] ?? '—') ?></p>
    </div>
    <?php if (!empty($pending['whatsapp'])): ?>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">WhatsApp</label>
      <p class="fw-600 mb-0"><?= h($pending['whatsapp']) ?></p>
    </div>
    <?php endif; ?>
    <?php if (!empty($pending['email'])): ?>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Email</label>
      <p class="fw-600 mb-0"><?= h($pending['email']) ?></p>
    </div>
    <?php endif; ?>
    <?php if (!empty($pending['website'])): ?>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Website</label>
      <p class="fw-600 mb-0">
        <a href="<?= safeUrl($pending['website']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--bi-hibiscus)">
          <?= h($pending['website']) ?>
        </a>
      </p>
    </div>
    <?php endif; ?>
    <?php if (!empty($pending['map_url'])): ?>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Google Maps</label>
      <p class="fw-600 mb-0">
        <a href="<?= safeUrl($pending['map_url']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--bi-hibiscus)">
          <i class="bi bi-map me-1"></i>Verify link
        </a>
      </p>
    </div>
    <?php endif; ?>
    <?php if (!empty($pending['description'])): ?>
    <div class="col-12">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">About</label>
      <p class="fw-600 mb-0 text-break"><?= h(mb_strimwidth((string)$pending['description'], 0, 180, '…')) ?></p>
    </div>
    <?php endif; ?>
    <?php if (!empty($pending['services'])): ?>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Services / Packages</label>
      <p class="fw-600 mb-0"><?= count($pending['services']) ?> item(s) listed</p>
    </div>
    <?php endif; ?>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Cover Image</label>
      <?php if (!empty($pending['image'])): ?>
        <p class="fw-600 mb-0"><i class="bi bi-check-circle text-success me-1"></i>Uploaded</p>
      <?php else: ?>
        <p class="fw-600 mb-0 text-danger">Not uploaded</p>
      <?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Logo / Artist Photo</label>
      <?php if (!empty($pending['logo_path'])): ?>
        <p class="fw-600 mb-0"><i class="bi bi-check-circle text-success me-1"></i>Uploaded</p>
      <?php else: ?>
        <p class="fw-600 mb-0 text-danger">Not uploaded</p>
      <?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Work Gallery</label>
      <p class="fw-600 mb-0"><?= count($pending['work_photos'] ?? []) ?> photo(s)</p>
    </div>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Video</label>
      <p class="fw-600 mb-0"><?= !empty($pending['video_path']) ? '<i class="bi bi-check-circle text-success me-1"></i>Uploaded' : 'None' ?></p>
    </div>
  </div>
</div>
