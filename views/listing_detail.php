<?php
// views/listing_detail.php
$pageTitle = $listing['name'];
$pageDesc  = !empty($listing['description'])
    ? substr(strip_tags($listing['description']), 0, 160)
    : ($listing['name'] . ' – professional beauty services in ' . ($listing['city'] ?? 'Kerala') . '. Contact details, reviews, and address on ' . APP_NAME);

$imgSrc = !empty($listing['image'])
    ? UPLOAD_URL . h($listing['image'])
    : APP_URL . 'assets/images/placeholder.jpg';

$logoSrc = !empty($listing['logo'])
    ? UPLOAD_URL . h($listing['logo'])
    : null;

$gallery  = !empty($listing['gallery']) ? json_decode($listing['gallery'], true) : [];
$gallery  = is_array($gallery) ? $gallery : [];

$stars = '';
for ($i = 1; $i <= 5; $i++) {
    $stars .= '<i class="bi bi-star' . ($i <= round($avgRating) ? '-fill text-warning' : ' text-muted') . ' fs-5"></i>';
}

$addr = urlencode(($listing['address'] ?? '') . ' ' . ($listing['city'] ?? ''));

// SEO, Canonical & Social Sharing (S1, S2, S3)
$canonicalUrl = APP_URL . 'index.php?page=listing&slug=' . urlencode($listing['slug']);
$ogTitle      = $listing['name'] . ' – ' . ($listing['category_name'] ?? 'Beauty Professional');
$ogDesc       = $pageDesc;
$ogImage      = $imgSrc;
$ogType       = 'business.business';

// Schema.org LocalBusiness / BeautySalon JSON-LD Structured Data
$schemaType = 'BeautySalon';
if (isset($listing['category_name']) && stripos($listing['category_name'], 'Academy') !== false) {
    $schemaType = ['EducationalOrganization', 'LocalBusiness'];
}

$schemaImages = [$imgSrc];
if (!empty($gallery)) {
    foreach (array_slice($gallery, 0, 4) as $g) {
        $schemaImages[] = UPLOAD_URL . $g;
    }
}

$jsonLd = [
    '@context'    => 'https://schema.org',
    '@type'       => $schemaType,
    'name'        => $listing['name'],
    'image'       => $schemaImages,
    'url'         => $canonicalUrl,
    'telephone'   => $listing['phone'] ?? '',
    'priceRange'  => '₹₹',
    'address'     => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => $listing['address'] ?? '',
        'addressLocality'  => $listing['city'] ?? '',
        'addressRegion'    => $listing['state'] ?? '',
        'addressCountry'  => 'IN',
    ],
];

if (!empty($listing['description'])) {
    $jsonLd['description'] = substr(strip_tags($listing['description']), 0, 250);
}

if (!empty($listing['lat']) && !empty($listing['lng'])) {
    $jsonLd['geo'] = [
        '@type'     => 'GeoCoordinates',
        'latitude'  => (float)$listing['lat'],
        'longitude' => (float)$listing['lng'],
    ];
}

if ($revCount > 0 && $avgRating > 0) {
    $jsonLd['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => number_format((float)$avgRating, 1),
        'reviewCount' => (int)$revCount,
        'bestRating'  => '5',
        'worstRating' => '1',
    ];
}

if (!empty($listing['working_hours'])) {
    $jsonLd['openingHours'] = $listing['working_hours'];
}

$extraHead = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/css/glightbox.min.css">' . "\n" .
             '  <script type="application/ld+json">' . json_encode($jsonLd, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . '</script>';

include BASE_PATH . 'views/partials/header.php';
?>

<!-- Breadcrumb -->
<div class="container-xl mt-3">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= APP_URL ?>">Home</a></li>
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>index.php?page=search&cat=<?= (int)$listing['category_id'] ?>">
          <?= h($listing['category_name']) ?>
        </a>
      </li>
      <li class="breadcrumb-item active"><?= h($listing['name']) ?></li>
    </ol>
  </nav>
</div>

<section class="bi-section pb-5" data-no-reveal="1">
  <div class="container-xl">

    <?php if (($listing['status'] ?? '') !== STATUS_ACTIVE): ?>
      <div class="alert alert-warning d-flex align-items-center mb-4 shadow-sm" role="alert" style="border-radius:10px;">
        <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
        <div>
          <strong>Listing Preview Mode:</strong> This listing is currently <strong><?= h(strtoupper($listing['status'])) ?></strong> and is not visible to the public. Visible only to authorized administrators and the listing owner.
        </div>
      </div>
    <?php endif; ?>

    <!-- Header Image -->
    <div class="bi-detail-hero mb-4" style="background-image:url('<?= $imgSrc ?>')">
      <div class="bi-detail-hero-overlay">
        <span class="bi-cat-badge fs-6">
          <i class="<?= h($listing['category_icon'] ?? 'bi-stars') ?> me-1"></i>
          <?= h($listing['category_name']) ?>
        </span>
        <?php if ($listing['is_featured']): ?>
          <span class="bi-featured-badge"><i class="bi bi-star-fill me-1"></i>Featured</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-4">

      <!-- Main content -->
      <div class="col-lg-8">
        <div class="bi-detail-section bi-detail-profile-card mb-4 text-center">
          <h1 class="fw-800 mb-2 bi-detail-title"><?= h($listing['name']) ?></h1>

          <div class="d-flex align-items-center justify-content-center gap-3 flex-wrap mb-3 bi-detail-meta">
            <div class="d-flex align-items-center justify-content-center gap-1">
              <?= $stars ?>
              <span class="fw-700 ms-1"><?= number_format($avgRating, 1) ?></span>
              <span class="text-muted small">(<?= $revCount ?> review<?= $revCount !== 1 ? 's' : '' ?>)</span>
            </div>
            <?php if ($listing['city']): ?>
              <span class="text-muted small d-inline-flex align-items-center">
                <i class="bi bi-geo-alt text-danger me-1"></i><?= h(trim((string)$listing['city'])) ?><?= !empty($listing['state']) ? ', ' . h(trim((string)$listing['state'])) : '' ?>
              </span>
            <?php endif; ?>
          </div>

          <?php if (!empty($listing['specialization'])): ?>
            <?php
              $specItems = array_values(array_filter(array_map('trim', explode(',', (string)$listing['specialization']))));
              if (empty($specItems)) {
                  $specItems = [trim((string)$listing['specialization'])];
              }
            ?>
            <div class="bi-spec-chips mb-4" aria-label="Specializations">
              <?php foreach ($specItems as $specTag): ?>
                <span class="bi-spec-chip"><?= h($specTag) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- CTA Buttons (symmetric space-filling grid) -->
          <?php
            $detailLid = (int)$listing['listing_id'];
            $directionsHref = !empty($listing['map_url'])
                ? safeUrl($listing['map_url'])
                : ((!empty($listing['lat']) && !empty($listing['lng']))
                    ? 'https://www.google.com/maps?q=' . urlencode((string)$listing['lat']) . ',' . urlencode((string)$listing['lng'])
                    : MAPS_BASE . $addr);
          ?>
          <div class="bi-detail-actions<?= empty($listing['website']) ? ' bi-detail-actions-mobile-empty' : '' ?>">
            <?php if ($listing['phone']): ?>
              <a href="tel:<?= h($listing['phone']) ?>" data-lead-id="<?= $detailLid ?>" data-lead-type="call" class="btn fw-700 bi-detail-cta-mobile-hide" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                <i class="bi bi-telephone-fill"></i><span>Call Now</span>
              </a>
            <?php endif; ?>
            <?php if ($listing['whatsapp']): ?>
              <a href="<?= formatWhatsAppUrl($listing['whatsapp']) ?>" data-lead-id="<?= $detailLid ?>" data-lead-type="whatsapp"
                 target="_blank" rel="noopener noreferrer" class="btn btn-success fw-700 bi-detail-cta-mobile-hide">
                <i class="bi bi-whatsapp"></i><span>WhatsApp</span>
              </a>
            <?php endif; ?>
            <a href="<?= $directionsHref ?>" data-lead-id="<?= $detailLid ?>" data-lead-type="map" target="_blank" rel="noopener noreferrer" class="btn btn-light border fw-600 bi-detail-cta-mobile-hide">
              <i class="bi bi-map" style="color:var(--bi-hibiscus)"></i><span>Directions</span>
            </a>
            <?php if ($listing['website']): ?>
              <a href="<?= safeUrl($listing['website']) ?>" data-lead-id="<?= $detailLid ?>" data-lead-type="website" target="_blank" rel="noopener noreferrer" class="btn btn-light border fw-600">
                <i class="bi bi-globe"></i><span>Website</span>
              </a>
            <?php endif; ?>
          </div>

          <!-- Social Links -->
          <?php if (!empty($listing['instagram']) || !empty($listing['facebook']) || !empty($listing['telegram']) || !empty($listing['youtube'])): ?>
          <div class="bi-detail-socials mt-3 pt-3">
            <?php if (!empty($listing['instagram'])): ?>
              <a href="https://instagram.com/<?= rawurlencode(ltrim($listing['instagram'], '@')) ?>" target="_blank" rel="noopener noreferrer"
                 class="btn btn-outline-secondary btn-sm fw-600">
                <i class="bi bi-instagram me-1" style="color:#E1306C"></i>@<?= h($listing['instagram']) ?>
              </a>
            <?php endif; ?>
            <?php if (!empty($listing['facebook'])): ?>
              <a href="https://facebook.com/<?= rawurlencode(ltrim($listing['facebook'], '@')) ?>" target="_blank" rel="noopener noreferrer"
                 class="btn btn-outline-secondary btn-sm fw-600">
                <i class="bi bi-facebook me-1" style="color:#1877F2"></i>@<?= h($listing['facebook']) ?>
              </a>
            <?php endif; ?>
            <?php if (!empty($listing['telegram'])): ?>
              <a href="https://t.me/<?= rawurlencode(ltrim($listing['telegram'], '@')) ?>" target="_blank" rel="noopener noreferrer"
                 class="btn btn-outline-secondary btn-sm fw-600">
                <i class="bi bi-telegram me-1" style="color:#229ED9"></i>@<?= h($listing['telegram']) ?>
              </a>
            <?php endif; ?>
            <?php if (!empty($listing['youtube'])): ?>
              <a href="<?= safeUrl($listing['youtube']) ?>" target="_blank" rel="noopener noreferrer"
                 class="btn btn-outline-secondary btn-sm fw-600">
                <i class="bi bi-youtube me-1" style="color:#FF0000"></i>YouTube
              </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Description -->
        <?php if (!empty($listing['description'])): ?>
        <div class="bi-detail-section mb-4">
          <h4 class="fw-700 mb-3"><i class="bi bi-journal-text me-2" style="color:var(--bi-hibiscus)"></i>About</h4>
          <p class="text-muted"><?= nl2br(h($listing['description'])) ?></p>
        </div>
        <?php endif; ?>

        <!-- Services -->
        <?php if (!empty($services)): ?>
        <div class="bi-detail-section mb-4">
          <h4 class="fw-700 mb-3"><i class="bi bi-list-check me-2" style="color:var(--bi-hibiscus)"></i>Services Offered</h4>
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr><th>Service</th><th class="text-end">Price</th></tr>
              </thead>
              <tbody>
                <?php foreach ($services as $svc): ?>
                  <tr>
                    <td class="fw-500"><?= h($svc['service_name']) ?></td>
                    <td class="text-end fw-600 text-success">
                      <?= $svc['price'] ? '₹' . number_format((float)$svc['price'], 0) : '—' ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php endif; ?>

        <!-- Work Gallery -->
        <?php if (!empty($gallery)): ?>
        <div class="bi-detail-section mb-4">
          <h4 class="fw-700 mb-3"><i class="bi bi-images me-2" style="color:var(--bi-hibiscus)"></i>Work Gallery</h4>
          <div class="row g-2">
            <?php foreach ($gallery as $gIdx => $gImg): ?>
              <div class="col-6 col-sm-4 col-md-3">
                <a href="<?= UPLOAD_URL . h($gImg) ?>" class="glightbox" data-gallery="work-gallery" data-title="Work by <?= h($listing['name']) ?> – Photo <?= $gIdx + 1 ?>">
                  <img src="<?= UPLOAD_URL . h($gImg) ?>" alt="Work by <?= h($listing['name']) ?> - Photo <?= $gIdx + 1 ?>" width="300" height="225" loading="lazy" decoding="async"
                       class="img-fluid rounded border" style="aspect-ratio:4/3;width:100%;object-fit:cover;cursor:zoom-in;">
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Work Video -->
        <?php if (!empty($listing['video_path'])): ?>
        <div class="bi-detail-section mb-4">
          <h4 class="fw-700 mb-3"><i class="bi bi-camera-video me-2" style="color:var(--bi-hibiscus)"></i>Work Video</h4>
          <div class="bi-video-wrap" id="videoWrap">
            <video controls class="bi-video-player rounded" id="workVideo">
              <source src="<?= UPLOAD_URL . h($listing['video_path']) ?>">
              Your browser does not support the video tag.
            </video>
          </div>
        </div>

        <?php endif; ?>

        <!-- Reviews -->
        <div class="bi-detail-section mb-4">
          <h4 class="fw-700 mb-3">
            <i class="bi bi-chat-square-quote me-2" style="color:var(--bi-hibiscus)"></i>Reviews
            <span class="badge bg-light text-dark border ms-2"><?= $revCount ?></span>
          </h4>

          <?php if (empty($reviews)): ?>
            <p class="text-muted">No reviews yet. Be the first!</p>
          <?php else: ?>
            <?php
              $initialReviewCap = 8;
              $extraReviewCount = max(0, count($reviews) - $initialReviewCap);
            ?>
            <div id="biReviewsList">
              <?php foreach ($reviews as $rIdx => $rev): ?>
                <div class="bi-review-card mb-3<?= $rIdx >= $initialReviewCap ? ' d-none bi-review-extra' : '' ?>">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                      <span class="fw-700"><?= h($rev['user_name']) ?></span>
                      <div class="d-flex gap-1 mt-1">
                        <?php for ($i=1;$i<=5;$i++): ?>
                          <i class="bi bi-star<?= $i<=(int)$rev['rating'] ? '-fill text-warning' : ' text-muted' ?> small"></i>
                        <?php endfor; ?>
                      </div>
                    </div>
                    <span class="text-muted small"><?= date('d M Y', strtotime($rev['created_at'])) ?></span>
                  </div>
                  <p class="mb-0 text-muted"><?= h($rev['comment'] ?? '') ?></p>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if ($extraReviewCount > 0): ?>
              <div class="text-center mt-2 mb-3">
                <button type="button" id="toggleMoreReviewsBtn" class="btn btn-outline-secondary btn-sm fw-600 rounded-pill px-4"
                        data-remaining="<?= $extraReviewCount ?>">
                  <i class="bi bi-chevron-down me-1"></i>Show remaining <?= $extraReviewCount ?> review<?= $extraReviewCount !== 1 ? 's' : '' ?>
                </button>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <!-- Write a review form -->
          <?php $revTiming = reviewFormToken((int)$listing['listing_id']); ?>
          <div class="bi-write-review mt-4">
            <h5 class="fw-700 mb-3">Write a Review</h5>
            <form id="reviewForm" action="<?= APP_URL ?>index.php?page=submit_review" method="POST">
              <?= csrfField() ?>
              <input type="hidden" name="listing_id" value="<?= (int)$listing['listing_id'] ?>">
              <input type="hidden" name="review_ts" value="<?= (int)$revTiming['ts'] ?>">
              <input type="hidden" name="review_sig" value="<?= h($revTiming['sig']) ?>">
              <input type="hidden" name="g-recaptcha-response" id="reviewRecaptchaToken">
              <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden;" aria-hidden="true">
                <label for="reviewWebsiteTrap">Website</label>
                <input type="text" name="review_website_url" id="reviewWebsiteTrap" tabindex="-1" autocomplete="off" value="">
              </div>
              <div class="mb-3">
                <label class="form-label fw-600 d-block mb-1">Your Rating <span class="text-danger">*</span></label>
                <div class="d-flex align-items-center gap-2">
                  <div class="bi-star-rating" id="starRating" role="radiogroup" aria-label="Rating from 1 to 5 stars">
                    <?php for ($i=5;$i>=1;$i--): ?>
                      <input type="radio" id="star<?=$i?>" name="rating" value="<?=$i?>" class="bi-star-input" required>
                      <label for="star<?=$i?>" class="bi-star-label" title="<?=$i?> star<?= $i > 1 ? 's' : '' ?>">
                        <i class="bi bi-star-fill"></i>
                      </label>
                    <?php endfor; ?>
                  </div>
                  <span id="starRatingText" class="small fw-600 text-muted">Tap a star to rate</span>
                </div>
              </div>
              <div class="row g-3">
                <div class="col-md-6">
                  <input type="text" name="reviewer_name" class="form-control bi-form-input"
                         placeholder="Your Name" required>
                </div>
                <div class="col-md-6">
                  <input type="email" name="reviewer_email" class="form-control bi-form-input"
                         placeholder="Email (optional)">
                </div>
                <div class="col-12">
                  <textarea name="comment" class="form-control bi-form-input" rows="3"
                            placeholder="Share your experience…" required></textarea>
                </div>
              </div>
              <button class="btn fw-700 mt-3 px-4" type="submit" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                <span class="btn-text-content"><i class="bi bi-send me-2"></i>Submit Review</span>
              </button>
            </form>
          </div>
        </div>

      </div><!-- /col -->

      <!-- Sidebar -->
      <div class="col-lg-4">
        <div class="bi-sidebar-card card border-0 shadow-sm position-sticky" style="top:90px">
          <div class="card-body p-3 p-md-4">

            <!-- Logo -->
            <?php if ($logoSrc): ?>
            <div class="text-center mb-3">
              <img src="<?= $logoSrc ?>" alt="<?= h($listing['name']) ?> logo" width="90" height="90" loading="lazy" decoding="async"
                   class="rounded-circle border shadow-sm" style="width:90px;height:90px;object-fit:cover">
            </div>
            <?php endif; ?>

            <h5 class="fw-700 mb-3 text-center text-lg-start"><i class="bi bi-info-circle me-2" style="color:var(--bi-hibiscus)"></i>Business Info</h5>

            <?php if ($listing['display_name'] && $listing['display_name'] !== $listing['name']): ?>
            <div class="d-flex gap-2 mb-3">
              <i class="bi bi-person-badge text-info mt-1"></i>
              <div>
                <small class="text-muted d-block fw-600">Display Name</small>
                <?= h($listing['display_name']) ?>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($listing['address']): ?>
            <div class="d-flex gap-2 mb-3">
              <i class="bi bi-geo-alt text-danger mt-1"></i>
              <div>
                <small class="text-muted d-block fw-600">Address</small>
                <?= h($listing['address']) ?><?= $listing['city'] ? ', ' . h($listing['city']) : '' ?>
                <?= !empty($listing['state']) ? ', ' . h($listing['state']) : '' ?>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($listing['phone']): ?>
            <div class="d-flex gap-2 mb-3">
              <i class="bi bi-telephone text-success mt-1"></i>
              <div>
                <small class="text-muted d-block fw-600">Phone</small>
                <a href="tel:<?= h($listing['phone']) ?>" class="fw-600 text-decoration-none">
                  <?= h($listing['phone']) ?>
                </a>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($listing['email']): ?>
            <div class="d-flex gap-2 mb-3">
              <i class="bi bi-envelope text-primary mt-1"></i>
              <div>
                <small class="text-muted d-block fw-600">Email</small>
                <a href="mailto:<?= h($listing['email']) ?>" class="fw-600 text-decoration-none text-break">
                  <?= h($listing['email']) ?>
                </a>
              </div>
            </div>
            <?php endif; ?>

            <?php if ($listing['working_hours']): ?>
            <div class="d-flex gap-2 mb-3">
              <i class="bi bi-clock text-warning mt-1"></i>
              <div>
                <small class="text-muted d-block fw-600">Working Hours</small>
                <span class="fw-600"><?= h($listing['working_hours']) ?></span>
              </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($listing['map_url'])): ?>
            <a href="<?= safeUrl($listing['map_url']) ?>" target="_blank" rel="noopener noreferrer"
               class="btn btn-light border w-100 mt-2 fw-600">
              <i class="bi bi-map me-2" style="color:var(--bi-hibiscus)"></i>Open in Google Maps
            </a>
            <?php elseif (!empty($listing['lat']) && !empty($listing['lng'])): ?>
            <a href="https://www.google.com/maps?q=<?= urlencode((string)$listing['lat']) ?>,<?= urlencode((string)$listing['lng']) ?>"
               target="_blank" rel="noopener noreferrer" class="btn btn-light border w-100 mt-2 fw-600">
              <i class="bi bi-map me-2" style="color:var(--bi-hibiscus)"></i>Open in Google Maps
            </a>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<?php
$stickyPhone = trim((string)($listing['phone'] ?? ''));
$stickyWa    = trim((string)($listing['whatsapp'] ?? $stickyPhone));
$stickyMap   = !empty($listing['map_url'])
    ? safeUrl($listing['map_url'])
    : (!empty($listing['lat']) && !empty($listing['lng'])
        ? 'https://www.google.com/maps?q=' . urlencode((string)$listing['lat']) . ',' . urlencode((string)$listing['lng'])
        : MAPS_BASE . $addr);
if ($stickyPhone !== '' || $stickyWa !== '' || $stickyMap !== ''): ?>
<!-- Mobile Sticky Bottom CTA Bar -->
<div class="bi-sticky-cta d-flex d-md-none gap-2 align-items-center" role="region" aria-label="Quick contact actions">
  <?php if ($stickyPhone !== ''): ?>
    <a href="tel:<?= h($stickyPhone) ?>" data-lead-id="<?= (int)$listing['listing_id'] ?>" data-lead-type="call" class="btn fw-700 d-flex align-items-center justify-content-center" style="background:var(--bi-hibiscus);color:#fff;border:none;">
      <i class="bi bi-telephone-fill"></i>Call
    </a>
  <?php endif; ?>
  <?php if ($stickyWa !== ''): ?>
    <a href="<?= formatWhatsAppUrl($stickyWa) ?>" data-lead-id="<?= (int)$listing['listing_id'] ?>" data-lead-type="whatsapp" target="_blank" rel="noopener noreferrer"
       class="btn btn-success fw-700 d-flex align-items-center justify-content-center">
      <i class="bi bi-whatsapp"></i>WhatsApp
    </a>
  <?php endif; ?>
  <?php if ($stickyMap !== ''): ?>
    <a href="<?= $stickyMap ?>" data-lead-id="<?= (int)$listing['listing_id'] ?>" data-lead-type="map" target="_blank" rel="noopener noreferrer"
       class="btn btn-light border fw-700 d-flex align-items-center justify-content-center">
      <i class="bi bi-geo-alt-fill" style="color:var(--bi-hibiscus)"></i>Map
    </a>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php
$revRcKey = defined('RECAPTCHA_SITE_KEY') ? trim((string)RECAPTCHA_SITE_KEY) : '';
$rcReviewScript = '';
if ($revRcKey !== '') {
    $rcReviewScript = '<script src="https://www.google.com/recaptcha/api.js?render=' . h($revRcKey) . '"></script>' . "\n";
}
$extraFooter = '<script src="' . APP_URL . 'assets/js/video-orient.js?v=' . (@filemtime(BASE_PATH . 'assets/js/video-orient.js') ?: APP_VERSION) . '"></script>' . "\n" .
               '<script src="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/js/glightbox.min.js"></script>' . "\n" .
               $rcReviewScript .
               '<script>document.addEventListener("DOMContentLoaded", function() {
                  if (typeof GLightbox !== "undefined") { GLightbox({ selector: ".glightbox", touchNavigation: true, loop: true, zoomable: true }); }
                  var starRating = document.getElementById("starRating");
                  var ratingText = document.getElementById("starRatingText");
                  if (starRating && ratingText) {
                    var labels = { "5": "⭐⭐⭐⭐⭐ 5/5 — Excellent", "4": "⭐⭐⭐⭐ 4/5 — Very Good", "3": "⭐⭐⭐ 3/5 — Good", "2": "⭐⭐ 2/5 — Below Average", "1": "⭐ 1/5 — Poor" };
                    starRating.querySelectorAll(".bi-star-input").forEach(function(r) {
                      r.addEventListener("change", function() {
                        ratingText.textContent = labels[this.value] || (this.value + " stars");
                        ratingText.classList.remove("text-muted");
                        ratingText.classList.add("text-warning", "fw-700");
                      });
                    });
                  }
                  var moreRevBtn = document.getElementById("toggleMoreReviewsBtn");
                  if (moreRevBtn) {
                    moreRevBtn.addEventListener("click", function() {
                      var extras = document.querySelectorAll("#biReviewsList .bi-review-extra");
                      var expanding = moreRevBtn.getAttribute("data-expanded") !== "1";
                      extras.forEach(function(el) { el.classList.toggle("d-none", !expanding); });
                      moreRevBtn.setAttribute("data-expanded", expanding ? "1" : "0");
                      var rem = moreRevBtn.getAttribute("data-remaining") || "";
                      moreRevBtn.innerHTML = expanding
                        ? "<i class=\"bi bi-chevron-up me-1\"></i>Show fewer reviews"
                        : "<i class=\"bi bi-chevron-down me-1\"></i>Show remaining " + rem + (rem === "1" ? " review" : " reviews");
                    });
                  }
                  var revForm = document.getElementById("reviewForm");
                  var revRcInput = document.getElementById("reviewRecaptchaToken");
                  var revRcKey = ' . json_encode($revRcKey) . ';
                  var revRcFetchedAt = 0;
                  if (revForm && revRcInput && revRcKey) {
                    var refreshRevRc = function() {
                      if (typeof grecaptcha === "undefined") return;
                      grecaptcha.ready(function() {
                        grecaptcha.execute(revRcKey, { action: "submit_review" }).then(function(t) {
                          revRcInput.value = t;
                          revRcFetchedAt = Date.now();
                        }).catch(function() {});
                      });
                    };
                    refreshRevRc();
                    setInterval(refreshRevRc, 90000);
                    revForm.addEventListener("submit", function(e) {
                      if (typeof grecaptcha === "undefined") {
                        if (!revRcInput.value) revRcInput.value = "unavailable";
                        return;
                      }
                      if (revRcInput.value && (Date.now() - revRcFetchedAt < 90000)) {
                        return;
                      }
                      e.preventDefault();
                      var btn = revForm.querySelector("button[type=submit]");
                      var done = false;
                      var sendOnce = function(tok) {
                        if (done) return;
                        done = true;
                        revRcInput.value = tok;
                        revRcFetchedAt = Date.now();
                        if (btn) btn.disabled = false;
                        revForm.submit();
                      };
                      if (btn) btn.disabled = true;
                      var timer = setTimeout(function() { sendOnce("timeout"); }, 3500);
                      try {
                        grecaptcha.ready(function() {
                          grecaptcha.execute(revRcKey, { action: "submit_review" }).then(function(t) {
                            clearTimeout(timer); sendOnce(t);
                          }).catch(function() {
                            clearTimeout(timer); sendOnce("error");
                          });
                        });
                      } catch (_) {
                        clearTimeout(timer); sendOnce("error");
                      }
                    });
                  }
                });</script>';
include BASE_PATH . 'views/partials/footer.php';
?>
