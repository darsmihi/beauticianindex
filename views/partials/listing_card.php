<?php
// ============================================================
// views/partials/listing_card.php
// Include with: $listing array in scope
// ============================================================
$coverFrame     = biCoverFrameData($listing['image'] ?? '');
$coverModeClass = ($coverFrame['mode'] ?? 'landscape') === 'stage' ? 'is-cover-stage' : 'is-cover-landscape';
$imgSrc         = h($coverFrame['src']);
$coverW         = !empty($coverFrame['width']) ? (int)$coverFrame['width'] : 400;
$coverH         = !empty($coverFrame['height']) ? (int)$coverFrame['height'] : 225;

$stars = '';
$avg   = round((float)($listing['avg_rating'] ?? 0));
for ($i = 1; $i <= 5; $i++) {
    $stars .= '<i class="bi bi-star' . ($i <= $avg ? '-fill text-warning' : ' text-muted') . '"></i>';
}
$reviewCount = (int)($listing['review_count'] ?? 0);
$phone  = h($listing['phone']    ?? '');
$wa     = h($listing['whatsapp'] ?? $listing['phone'] ?? '');
$addr   = urlencode(($listing['address'] ?? '') . ' ' . ($listing['city'] ?? ''));
?>
<div class="col">
  <div class="bi-listing-card card h-100 shadow-sm">

    <!-- Image -->
    <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($listing['slug']) ?>" class="bi-card-img-wrap bi-cover-frame <?= $coverModeClass ?>" data-cover-frame="1">
      <img src="<?= $imgSrc ?>" alt="" class="bi-cover-ambient" aria-hidden="true" loading="lazy" decoding="async">
      <img src="<?= $imgSrc ?>" class="card-img-top bi-cover-fg" alt="<?= h($listing['name']) ?>" width="<?= $coverW ?>" height="<?= $coverH ?>" loading="lazy" decoding="async">
      <?php if ($listing['is_featured']): ?>
        <span class="bi-featured-badge"><i class="bi bi-star-fill me-1"></i>Featured</span>
      <?php endif; ?>
      <?php if (!empty($listing['category_name'])): ?>
      <span class="bi-cat-badge">
        <i class="<?= h($listing['category_icon'] ?? 'bi-stars') ?> me-1"></i>
        <?= h($listing['category_name']) ?>
      </span>
      <?php endif; ?>
    </a>

    <!-- Body -->
    <div class="card-body d-flex flex-column px-3 pt-3 pb-1">
      <h5 class="card-title fw-700 mb-1" style="font-size:1.02rem;line-height:1.35;">
        <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($listing['slug']) ?>"
           class="text-decoration-none text-dark">
          <?= h($listing['name']) ?>
        </a>
      </h5>

      <!-- Rating & Engagement -->
      <?php
        $rawAvg = round((float)($listing['avg_rating'] ?? 0), 1);
        $cardViews = (int)($listing['view_count'] ?? 0);
        $cardInter = (int)($listing['interaction_count'] ?? 0);
        $cardEng   = (int)($listing['engagement_count'] ?? ($cardViews + $cardInter));
      ?>
      <div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
        <div class="d-flex align-items-center gap-1">
          <div class="bi-stars"><?= $stars ?></div>
          <?php if ($rawAvg > 0): ?>
            <span class="fw-700 small text-dark ms-1"><?= number_format($rawAvg, 1) ?></span>
          <?php endif; ?>
          <span class="text-muted small">(<?= $reviewCount ?>)</span>
        </div>
        <?php if ($cardEng > 0): ?>
          <span class="text-muted" style="font-size:.75rem;" title="Customer views & interactions">
            <i class="bi bi-eye me-1"></i><?= number_format($cardEng) ?>
          </span>
        <?php endif; ?>
      </div>

      <?php if (!empty($listing['city'])): ?>
        <p class="text-muted small mb-2">
          <i class="bi bi-geo-alt me-1" style="color:var(--bi-hibiscus);"></i><?= h($listing['city']) ?>
        </p>
      <?php endif; ?>
    </div>

    <!-- CTA Buttons -->
    <div class="card-footer bg-transparent border-0 px-3 pb-3 pt-2">
      <div class="d-flex gap-2">
        <?php $cardLid = (int)($listing['listing_id'] ?? 0); ?>
        <?php if ($phone): ?>
          <a href="tel:<?= $phone ?>" data-lead-id="<?= $cardLid ?>" data-lead-type="call" class="btn btn-danger btn-sm flex-fill fw-600">
            <i class="bi bi-telephone-fill me-1"></i>Call
          </a>
        <?php endif; ?>
        <?php if ($wa): ?>
          <a href="<?= formatWhatsAppUrl($wa) ?>" data-lead-id="<?= $cardLid ?>" data-lead-type="whatsapp" target="_blank" rel="noopener noreferrer"
             class="btn btn-success btn-sm flex-fill fw-600">
            <i class="bi bi-whatsapp me-1"></i>WhatsApp
          </a>
        <?php endif; ?>
        <?php if (!$phone && !$wa): ?>
          <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($listing['slug']) ?>"
             class="btn btn-outline-secondary btn-sm flex-fill fw-600">
            <i class="bi bi-eye me-1"></i>View Details
          </a>
        <?php endif; ?>
        <a href="<?= MAPS_BASE . $addr ?>" data-lead-id="<?= $cardLid ?>" data-lead-type="map" target="_blank" rel="noopener noreferrer"
           class="btn btn-primary btn-sm flex-fill fw-600">
          <i class="bi bi-map me-1"></i>Map
        </a>
      </div>
    </div>
  </div>
</div>
