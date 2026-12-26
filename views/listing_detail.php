<?php
// views/listing_detail.php
$pageTitle = $listing['name'];
$pageDesc  = !empty($listing['description'])
    ? substr(strip_tags($listing['description']), 0, 160)
    : ($listing['name'] . ' – professional beauty services in ' . ($listing['city'] ?? 'Kerala') . '. Contact details, reviews, and address on ' . APP_NAME);

$coverFrame     = biCoverFrameData($listing['image'] ?? '');
$coverModeClass = ($coverFrame['mode'] ?? 'landscape') === 'stage' ? 'is-cover-stage' : 'is-cover-landscape';
$imgSrc         = h($coverFrame['src']);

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
$ogImage      = $coverFrame['src'];
$ogType       = 'business.business';

// Schema.org LocalBusiness / BeautySalon JSON-LD Structured Data
$schemaType = 'BeautySalon';
if (isset($listing['category_name']) && stripos($listing['category_name'], 'Academy') !== false) {
    $schemaType = ['EducationalOrganization', 'LocalBusiness'];
}

$schemaImages = [$coverFrame['src']];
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

    <div class="row g-4">

      <!-- Main content -->
      <div class="col-lg-8">
        <!-- Cover Image (Unified 16:9 Adaptive Stage across Phone, Tablet & Desktop) -->
        <div class="bi-detail-hero bi-cover-frame <?= $coverModeClass ?> mb-3 mb-md-4" data-cover-frame="1">
          <img src="<?= $imgSrc ?>" alt="" class="bi-cover-ambient" aria-hidden="true" decoding="async" fetchpriority="low">
          <img src="<?= $imgSrc ?>"
               alt="<?= h($listing['name']) ?>"
               class="bi-cover-fg"
               <?= !empty($coverFrame['width']) && !empty($coverFrame['height']) ? 'width="' . (int)$coverFrame['width'] . '" height="' . (int)$coverFrame['height'] . '"' : '' ?>
               decoding="async"
               fetchpriority="high">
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

        <div class="bi-detail-section bi-detail-profile-card mb-3 mb-md-4 text-center">
          <h1 class="fw-800 bi-detail-title"><?= h($listing['name']) ?></h1>

          <div class="d-flex align-items-center justify-content-center flex-wrap bi-detail-meta">
            <a href="#biReviewsSection" class="bi-detail-rating-link d-inline-flex align-items-center justify-content-center gap-1 text-decoration-none text-dark" title="Jump to reviews">
              <?= $stars ?>
              <span class="fw-700 ms-1"><?= number_format($avgRating, 1) ?></span>
              <span class="text-muted small">(<?= $revCount ?> review<?= $revCount !== 1 ? 's' : '' ?>)</span>
            </a>
            <?php if ($listing['city']): ?>
              <span class="text-muted small d-inline-flex align-items-center">
                <i class="bi bi-geo-alt text-danger me-1"></i><?= h(trim((string)$listing['city'])) ?><?= !empty($listing['state']) ? ', ' . h(trim((string)$listing['state'])) : '' ?>
              </span>
            <?php endif; ?>
            <?php
              $engViews = (int)($engagement['views'] ?? 0);
              $engActs  = (int)($engagement['interactions'] ?? 0);
              $engTotal = (int)($engagement['total_engagement'] ?? ($engViews + $engActs));
            ?>
            <span class="bi-engagement-pill" title="Customers who viewed or interacted with this listing">
              <i class="bi bi-bar-chart-fill me-1" style="color:var(--bi-hibiscus)"></i>
              <strong><?= number_format($engTotal) ?></strong> customer<?= $engTotal !== 1 ? 's' : '' ?> engaged
              <?php if ($engViews > 0): ?>
                <span class="text-muted">· <?= number_format($engViews) ?> view<?= $engViews !== 1 ? 's' : '' ?></span>
              <?php endif; ?>
            </span>
          </div>

          <?php if (!empty($listing['specialization'])): ?>
            <?php
              $specItems = array_values(array_filter(array_map('trim', explode(',', (string)$listing['specialization']))));
              if (empty($specItems)) {
                  $specItems = [trim((string)$listing['specialization'])];
              }
            ?>
            <div class="bi-spec-chips" aria-label="Specializations">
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

          <!-- Social Links (logo-only, neatly aligned) -->
          <?php if (!empty($listing['instagram']) || !empty($listing['facebook']) || !empty($listing['telegram']) || !empty($listing['youtube'])): ?>
          <div class="bi-detail-socials" aria-label="Social media profiles">
            <?php if (!empty($listing['instagram'])): ?>
              <a href="https://instagram.com/<?= rawurlencode(ltrim($listing['instagram'], '@')) ?>" target="_blank" rel="noopener noreferrer"
                 class="bi-social-icon-btn bi-social-ig" aria-label="Instagram" title="Instagram">
                <i class="bi bi-instagram" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
            <?php if (!empty($listing['facebook'])): ?>
              <a href="https://facebook.com/<?= rawurlencode(ltrim($listing['facebook'], '@')) ?>" target="_blank" rel="noopener noreferrer"
                 class="bi-social-icon-btn bi-social-fb" aria-label="Facebook" title="Facebook">
                <i class="bi bi-facebook" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
            <?php if (!empty($listing['telegram'])): ?>
              <a href="https://t.me/<?= rawurlencode(ltrim($listing['telegram'], '@')) ?>" target="_blank" rel="noopener noreferrer"
                 class="bi-social-icon-btn bi-social-tg" aria-label="Telegram" title="Telegram">
                <i class="bi bi-telegram" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
            <?php if (!empty($listing['youtube'])): ?>
              <a href="<?= safeUrl($listing['youtube']) ?>" target="_blank" rel="noopener noreferrer"
                 class="bi-social-icon-btn bi-social-yt" aria-label="YouTube" title="YouTube">
                <i class="bi bi-youtube" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Scrollable Apple Toggle Showcase: Photos -> Videos -> Services -> Details -->
        <?php
          $hasPhotos   = !empty($gallery);
          $hasVideo    = !empty($listing['video_path']);
          $hasServices = !empty($services);
          $hasDetails  = !empty($listing['description']) || !empty($listing['address']) || !empty($listing['working_hours']) || !empty($listing['phone']) || !empty($listing['email']);
        ?>
        <div class="bi-detail-section bi-detail-showcase-card mb-4" id="biShowcaseTabsRoot">
          <div class="bi-detail-tabs-shell">
            <div class="bi-detail-tabs-track" role="tablist" aria-label="Listing showcase sections">
              <span class="bi-detail-tab-indicator" aria-hidden="true"></span>

              <button type="button"
                      class="bi-detail-tab is-active"
                      id="biTabBtnPhotos"
                      role="tab"
                      aria-selected="true"
                      aria-controls="biPanelPhotos"
                      data-tab-target="photos">
                <i class="bi bi-images" aria-hidden="true"></i>
                <span>Work Photos</span>
                <?php if ($hasPhotos): ?><span class="bi-tab-count"><?= count($gallery) ?></span><?php endif; ?>
              </button>

              <button type="button"
                      class="bi-detail-tab"
                      id="biTabBtnVideos"
                      role="tab"
                      aria-selected="false"
                      aria-controls="biPanelVideos"
                      data-tab-target="videos">
                <i class="bi bi-play-circle" aria-hidden="true"></i>
                <span>Videos</span>
                <?php if ($hasVideo): ?><span class="bi-tab-count">1</span><?php endif; ?>
              </button>

              <button type="button"
                      class="bi-detail-tab"
                      id="biTabBtnServices"
                      role="tab"
                      aria-selected="false"
                      aria-controls="biPanelServices"
                      data-tab-target="services">
                <i class="bi bi-list-check" aria-hidden="true"></i>
                <span>Services</span>
                <?php if ($hasServices): ?><span class="bi-tab-count"><?= count($services) ?></span><?php endif; ?>
              </button>

              <button type="button"
                      class="bi-detail-tab"
                      id="biTabBtnDetails"
                      role="tab"
                      aria-selected="false"
                      aria-controls="biPanelDetails"
                      data-tab-target="details">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <span>Details</span>
              </button>
            </div>
          </div>

          <div class="bi-tab-panels pt-3">

            <!-- Panel 1: Work Photos (Default Active) -->
            <div class="bi-tab-panel is-active" id="biPanelPhotos" role="tabpanel" aria-labelledby="biTabBtnPhotos" data-tab-panel="photos">
              <?php if ($hasPhotos): ?>
                <div class="row g-2 g-sm-3">
                  <?php foreach ($gallery as $gIdx => $gImg): ?>
                    <div class="col-6 col-sm-4 col-md-3">
                      <a href="<?= UPLOAD_URL . h($gImg) ?>" class="glightbox bi-gallery-tile" data-gallery="work-gallery" data-title="Work by <?= h($listing['name']) ?> – Photo <?= $gIdx + 1 ?>">
                        <img src="<?= UPLOAD_URL . h($gImg) ?>" alt="Work by <?= h($listing['name']) ?> - Photo <?= $gIdx + 1 ?>" width="300" height="225" loading="lazy" decoding="async"
                             class="bi-gallery-thumb">
                      </a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="bi-tab-empty">
                  <i class="bi bi-images" aria-hidden="true"></i>
                  <p class="mb-0">No work photos shared yet.</p>
                </div>
              <?php endif; ?>
            </div>

            <!-- Panel 2: Videos -->
            <div class="bi-tab-panel" id="biPanelVideos" role="tabpanel" aria-labelledby="biTabBtnVideos" data-tab-panel="videos" hidden>
              <?php if ($hasVideo): ?>
                <div class="bi-video-wrap" id="videoWrap">
                  <video controls playsinline preload="metadata" class="bi-video-player rounded" id="workVideo">
                    <source src="<?= UPLOAD_URL . h($listing['video_path']) ?>">
                    Your browser does not support the video tag.
                  </video>
                </div>
              <?php else: ?>
                <div class="bi-tab-empty">
                  <i class="bi bi-camera-video" aria-hidden="true"></i>
                  <p class="mb-0">No work video uploaded yet.</p>
                </div>
              <?php endif; ?>
            </div>

            <!-- Panel 3: Services -->
            <div class="bi-tab-panel" id="biPanelServices" role="tabpanel" aria-labelledby="biTabBtnServices" data-tab-panel="services" hidden>
              <?php if ($hasServices): ?>
                <div class="bi-services-list">
                  <?php foreach ($services as $svc): ?>
                    <div class="bi-service-row">
                      <span class="bi-service-name"><?= h($svc['service_name']) ?></span>
                      <span class="bi-service-price">
                        <?= $svc['price'] ? '₹' . number_format((float)$svc['price'], 0) : '—' ?>
                      </span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="bi-tab-empty">
                  <i class="bi bi-list-check" aria-hidden="true"></i>
                  <p class="mb-0">No services listed yet.</p>
                </div>
              <?php endif; ?>
            </div>

            <!-- Panel 4: Details -->
            <div class="bi-tab-panel" id="biPanelDetails" role="tabpanel" aria-labelledby="biTabBtnDetails" data-tab-panel="details" hidden>
              <?php if (!empty($listing['description'])): ?>
                <div class="mb-3 pb-3 border-bottom">
                  <h5 class="fw-700 fs-6 mb-2" style="color:var(--bi-dark);">About <?= h($listing['name']) ?></h5>
                  <p class="text-muted mb-0"><?= nl2br(h($listing['description'])) ?></p>
                </div>
              <?php endif; ?>

              <?php if ($hasDetails): ?>
                <div class="bi-details-info-grid">
                  <?php if (!empty($listing['display_name']) && $listing['display_name'] !== $listing['name']): ?>
                    <div class="bi-detail-info-item">
                      <span class="bi-detail-info-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                      <div class="min-w-0">
                        <small class="bi-detail-info-label">Display Name</small>
                        <div class="bi-detail-info-val"><?= h($listing['display_name']) ?></div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($listing['address'])): ?>
                    <div class="bi-detail-info-item">
                      <span class="bi-detail-info-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                      <div class="min-w-0">
                        <small class="bi-detail-info-label">Address</small>
                        <div class="bi-detail-info-val"><?= h($listing['address']) ?><?= !empty($listing['city']) ? ', ' . h($listing['city']) : '' ?><?= !empty($listing['state']) ? ', ' . h($listing['state']) : '' ?></div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($listing['working_hours'])): ?>
                    <div class="bi-detail-info-item">
                      <span class="bi-detail-info-icon"><i class="bi bi-clock" aria-hidden="true"></i></span>
                      <div class="min-w-0">
                        <small class="bi-detail-info-label">Working Hours</small>
                        <div class="bi-detail-info-val"><?= h($listing['working_hours']) ?></div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($listing['phone'])): ?>
                    <div class="bi-detail-info-item">
                      <span class="bi-detail-info-icon"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                      <div class="min-w-0">
                        <small class="bi-detail-info-label">Phone</small>
                        <div class="bi-detail-info-val"><a href="tel:<?= h($listing['phone']) ?>" class="text-decoration-none fw-600"><?= h($listing['phone']) ?></a></div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($listing['email'])): ?>
                    <div class="bi-detail-info-item">
                      <span class="bi-detail-info-icon"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                      <div class="min-w-0">
                        <small class="bi-detail-info-label">Email</small>
                        <div class="bi-detail-info-val text-break"><a href="mailto:<?= h($listing['email']) ?>" class="text-decoration-none fw-600"><?= h($listing['email']) ?></a></div>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <div class="bi-tab-empty">
                  <i class="bi bi-info-circle" aria-hidden="true"></i>
                  <p class="mb-0">Additional business details not provided.</p>
                </div>
              <?php endif; ?>
            </div>

          </div>
        </div>

        <!-- Reviews (Google-Reviews Style Rating Breakdown, Highlights, Sortable Reviews & Public Owner Replies) -->
        <?php
          if (!isset($reviewStats) || !is_array($reviewStats)) {
              $breakdownFallback = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
              foreach ($reviews as $rvTmp) {
                  $st = max(1, min(5, (int)($rvTmp['rating'] ?? 0)));
                  $breakdownFallback[$st]++;
              }
              $reviewStats = [
                  'count'         => $revCount,
                  'avg'           => $avgRating,
                  'breakdown'     => $breakdownFallback,
                  'most_helpful'  => null,
                  'highest_rated' => null,
              ];
          }
          $isListingOwner = $isListingOwner ?? (isLoggedIn() && !empty($listing['user_id']) && (int)(currentUser()['user_id'] ?? 0) === (int)$listing['user_id']);
          $reviewSort     = $reviewSort ?? 'helpful';
          $breakdown      = $reviewStats['breakdown'] ?? [5=>0,4=>0,3=>0,2=>0,1=>0];
          $mostHelpfulRev = $reviewStats['most_helpful'] ?? null;
          $highestRev     = $reviewStats['highest_rated'] ?? null;
          $helpfulVotedMap = $_SESSION['bi_helpful_reviews'] ?? [];
        ?>
        <div class="bi-detail-section mb-4" id="biReviewsSection">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="fw-700 mb-0">
              <i class="bi bi-chat-square-quote me-2" style="color:var(--bi-hibiscus)"></i>Customer Reviews
              <span class="badge bg-light text-dark border ms-2"><?= $revCount ?></span>
            </h4>
          </div>

          <!-- Google-style Rating & Engagement Overview -->
          <div class="bi-review-summary-card mb-4">
            <div class="row g-3 align-items-center">
              <div class="col-12 col-sm-5 text-center text-sm-start">
                <div class="bi-review-score-num"><?= number_format((float)$avgRating, 1) ?></div>
                <div class="d-flex justify-content-center justify-content-sm-start gap-1 my-1"><?= $stars ?></div>
                <div class="small text-muted fw-600">
                  Based on <?= $revCount ?> review<?= $revCount !== 1 ? 's' : '' ?>
                </div>
                <div class="small text-muted mt-1">
                  <i class="bi bi-people me-1" style="color:var(--bi-hibiscus)"></i><?= number_format($engTotal) ?> engaged · <?= number_format($engViews) ?> views · <?= number_format($engActs) ?> enquiries
                </div>
              </div>
              <div class="col-12 col-sm-7">
                <?php for ($barStar = 5; $barStar >= 1; $barStar--):
                  $barCnt = (int)($breakdown[$barStar] ?? 0);
                  $barPct = $revCount > 0 ? round(($barCnt / $revCount) * 100) : 0;
                ?>
                  <div class="bi-rating-bar-row">
                    <span class="bi-rating-bar-lbl"><?= $barStar ?> <i class="bi bi-star-fill text-warning" style="font-size:.7rem;"></i></span>
                    <div class="bi-rating-bar-track" aria-label="<?= $barStar ?> stars: <?= $barCnt ?> reviews">
                      <div class="bi-rating-bar-fill" style="width: <?= $barPct ?>%;"></div>
                    </div>
                    <span class="bi-rating-bar-cnt"><?= $barCnt ?></span>
                  </div>
                <?php endfor; ?>
              </div>
            </div>
          </div>

          <?php if (empty($reviews)): ?>
            <p class="text-muted">No reviews yet. Be the first to share your experience!</p>
          <?php else: ?>
            <?php if ($revCount >= 2 && ($mostHelpfulRev || $highestRev)): ?>
              <div class="mb-4">
                <div class="small fw-700 text-uppercase text-muted mb-2" style="letter-spacing:.05em;">
                  <i class="bi bi-award-fill text-warning me-1"></i>Standout Reviews
                </div>
                <div class="row g-3">
                  <?php foreach (array_filter([
                    $mostHelpfulRev ? ['label' => 'Most Helpful', 'cls' => 'bg-primary-subtle text-primary border-primary-subtle', 'rev' => $mostHelpfulRev] : null,
                    $highestRev     ? ['label' => 'Highest Rated', 'cls' => 'bg-warning-subtle text-dark border-warning-subtle', 'rev' => $highestRev] : null,
                  ]) as $hl):
                    $hRev = $hl['rev'];
                  ?>
                    <div class="col-12 col-md-6">
                      <div class="bi-highlight-rev-card h-100">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                          <span class="badge border rounded-pill <?= $hl['cls'] ?>" style="font-size:.7rem;"><?= h($hl['label']) ?></span>
                          <span class="small text-muted"><?= date('d M Y', strtotime($hRev['created_at'])) ?></span>
                        </div>
                        <div class="fw-700 small mb-1"><?= h($hRev['user_name']) ?></div>
                        <div class="d-flex gap-1 mb-2">
                          <?php for ($i=1;$i<=5;$i++): ?>
                            <i class="bi bi-star<?= $i<=(int)$hRev['rating'] ? '-fill text-warning' : ' text-muted' ?> small"></i>
                          <?php endfor; ?>
                        </div>
                        <p class="small text-muted mb-0"><?= nl2br(h(mb_substr((string)($hRev['comment'] ?? ''), 0, 180))) ?><?= mb_strlen((string)($hRev['comment'] ?? '')) > 180 ? '…' : '' ?></p>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <!-- Sort Pills -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
              <span class="small fw-600 text-muted">Sort reviews by:</span>
              <div class="bi-rev-sort-pills" role="group" aria-label="Sort customer reviews">
                <?php
                  $sortBtns = [
                    'helpful' => 'Most Helpful',
                    'newest'  => 'Newest',
                    'highest' => 'Highest Rated',
                    'lowest'  => 'Lowest Rated',
                  ];
                  foreach ($sortBtns as $sk => $sLbl):
                    $isCur = ($reviewSort === $sk);
                ?>
                  <button type="button"
                          class="bi-rev-sort-btn<?= $isCur ? ' is-active' : '' ?>"
                          data-rsort="<?= h($sk) ?>"
                          aria-pressed="<?= $isCur ? 'true' : 'false' ?>"><?= h($sLbl) ?></button>
                <?php endforeach; ?>
              </div>
            </div>

            <?php
              $initialReviewCap = 8;
              $extraReviewCount = max(0, count($reviews) - $initialReviewCap);
            ?>
            <div id="biReviewsList">
              <?php foreach ($reviews as $rIdx => $rev):
                $rid          = (int)$rev['review_id'];
                $helpfulCnt   = (int)($rev['helpful_count'] ?? 0);
                $hasOwnerRep  = !empty($rev['owner_reply']);
                $isHelpfulTop = $mostHelpfulRev && (int)$mostHelpfulRev['review_id'] === $rid;
                $isHighestTop = $highestRev && (int)$highestRev['review_id'] === $rid;
                $votedBefore  = !empty($helpfulVotedMap[$rid]);
                $revTs        = strtotime((string)$rev['created_at']) ?: 0;
              ?>
                <div class="bi-review-card mb-3<?= $rIdx >= $initialReviewCap ? ' d-none bi-review-extra' : '' ?>"
                     id="review-<?= $rid ?>"
                     data-rating="<?= (int)$rev['rating'] ?>"
                     data-ts="<?= $revTs ?>"
                     data-helpful="<?= $helpfulCnt ?>">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                      <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="fw-700"><?= h($rev['user_name']) ?></span>
                        <?php if ($isHelpfulTop): ?>
                          <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle" style="font-size:.68rem;">Most Helpful</span>
                        <?php elseif ($isHighestTop): ?>
                          <span class="badge rounded-pill bg-warning-subtle text-dark border border-warning-subtle" style="font-size:.68rem;">Top Review</span>
                        <?php endif; ?>
                      </div>
                      <div class="d-flex gap-1 mt-1">
                        <?php for ($i=1;$i<=5;$i++): ?>
                          <i class="bi bi-star<?= $i<=(int)$rev['rating'] ? '-fill text-warning' : ' text-muted' ?> small"></i>
                        <?php endfor; ?>
                      </div>
                    </div>
                    <span class="text-muted small flex-shrink-0"><?= date('d M Y', $revTs ?: time()) ?></span>
                  </div>

                  <p class="mb-2 text-muted"><?= nl2br(h($rev['comment'] ?? '')) ?></p>

                  <!-- Review Action Row: Helpful + Owner Reply Toggle -->
                  <div class="d-flex flex-wrap align-items-center gap-2 pt-1">
                    <form action="<?= APP_URL ?>index.php?page=review_helpful" method="POST" class="d-inline bi-helpful-form" data-review-id="<?= $rid ?>">
                      <?= csrfField() ?>
                      <input type="hidden" name="review_id" value="<?= $rid ?>">
                      <input type="hidden" name="slug" value="<?= h($listing['slug']) ?>">
                      <button type="submit"
                              class="btn btn-xs bi-helpful-btn<?= $votedBefore ? ' is-voted' : '' ?>"
                              <?= $votedBefore ? 'aria-pressed="true"' : 'aria-pressed="false"' ?>>
                        <i class="bi bi-hand-thumbs-up<?= $votedBefore ? '-fill' : '' ?> me-1"></i>
                        <span>Helpful</span>
                        <span class="bi-helpful-count badge rounded-pill bg-light text-dark border ms-1"><?= $helpfulCnt ?></span>
                      </button>
                    </form>

                    <?php if ($isListingOwner): ?>
                      <button type="button"
                              class="btn btn-xs btn-outline-secondary bi-owner-reply-toggle"
                              data-reply-target="replyBox_<?= $rid ?>">
                        <i class="bi bi-reply-fill me-1"></i><?= $hasOwnerRep ? 'Edit Reply' : 'Reply publicly' ?>
                      </button>
                      <?php if ($hasOwnerRep): ?>
                        <form action="<?= APP_URL ?>index.php?page=delete_review_reply" method="POST" class="d-inline"
                              onsubmit="return confirm('Remove your public reply from this review?');">
                          <?= csrfField() ?>
                          <input type="hidden" name="review_id" value="<?= $rid ?>">
                          <input type="hidden" name="return_to" value="listing">
                          <button type="submit" class="btn btn-xs btn-link text-danger text-decoration-none p-0 ms-1 small">Remove Reply</button>
                        </form>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>

                  <!-- Public Owner Response (Visible to all visitors, with listing logo like Google Reviews) -->
                  <?php if ($hasOwnerRep):
                    $replyLogoUrl = $logoSrc ?: (!empty($listing['image']) ? UPLOAD_URL . h($listing['image']) : '');
                    $replyInitial = mb_strtoupper(mb_substr(trim((string)($listing['name'] ?? 'B')), 0, 1));
                  ?>
                    <div class="bi-owner-reply-box mt-3">
                      <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                          <?php if ($replyLogoUrl !== ''): ?>
                            <img src="<?= $replyLogoUrl ?>" alt="<?= h($listing['name']) ?>" width="28" height="28" loading="lazy" decoding="async"
                                 class="bi-owner-reply-avatar" onerror="this.style.display='none'">
                          <?php else: ?>
                            <span class="bi-owner-reply-avatar bi-owner-reply-avatar--monogram" aria-hidden="true"><?= h($replyInitial) ?></span>
                          <?php endif; ?>
                          <span class="fw-700 small text-truncate" style="color:var(--bi-hibiscus-dk);">
                            <i class="bi bi-patch-check-fill me-1"></i>Response from <?= h($listing['name']) ?>
                          </span>
                        </div>
                        <?php if (!empty($rev['owner_reply_at'])): ?>
                          <span class="text-muted flex-shrink-0" style="font-size:.74rem;"><?= date('d M Y', strtotime((string)$rev['owner_reply_at'])) ?></span>
                        <?php endif; ?>
                      </div>
                      <p class="mb-0 small text-dark bi-owner-reply-text"><?= nl2br(h((string)$rev['owner_reply'])) ?></p>
                    </div>
                  <?php endif; ?>

                  <!-- Owner Inline Reply Form (Strictly owner-only) -->
                  <?php if ($isListingOwner): ?>
                    <div id="replyBox_<?= $rid ?>" class="mt-3 pt-2 border-top d-none">
                      <form action="<?= APP_URL ?>index.php?page=reply_review" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="review_id" value="<?= $rid ?>">
                        <input type="hidden" name="return_to" value="listing">
                        <label class="form-label small fw-600 mb-1" for="replyInput_<?= $rid ?>">Your Public Response</label>
                        <textarea id="replyInput_<?= $rid ?>" name="owner_reply" rows="2" maxlength="1000" required
                                  class="form-control form-control-sm bi-form-input mb-2"
                                  placeholder="Thank the customer or address their feedback publicly…"><?= h((string)($rev['owner_reply'] ?? '')) ?></textarea>
                        <div class="d-flex gap-2">
                          <button type="submit" class="btn btn-sm fw-600" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                            <i class="bi bi-send me-1"></i><?= $hasOwnerRep ? 'Update Reply' : 'Post Public Reply' ?>
                          </button>
                          <button type="button" class="btn btn-sm btn-light border bi-owner-reply-cancel" data-reply-target="replyBox_<?= $rid ?>">Cancel</button>
                        </div>
                      </form>
                    </div>
                  <?php endif; ?>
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
                <div class="bi-rating-header">
                  <label class="form-label fw-600 mb-0">Your Rating <span class="text-danger">*</span></label>
                  <span id="starRatingText" class="bi-star-status" aria-live="polite">Tap a star to rate</span>
                </div>
                <div class="bi-rating-tray">
                  <div class="bi-star-rating" id="starRating" role="radiogroup" aria-label="Rating from 1 to 5 stars">
                    <?php for ($i=5;$i>=1;$i--): ?>
                      <input type="radio" id="star<?=$i?>" name="rating" value="<?=$i?>" class="bi-star-input" required>
                      <label for="star<?=$i?>" class="bi-star-label" title="<?=$i?> star<?= $i > 1 ? 's' : '' ?>">
                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                      </label>
                    <?php endfor; ?>
                  </div>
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
              <?php if (defined('RECAPTCHA_SITE_KEY') && trim((string)RECAPTCHA_SITE_KEY) !== ''): ?>
              <p class="text-muted mt-2 mb-0" style="font-size: 0.72rem; line-height: 1.45;">
                Protected by reCAPTCHA and the Google
                <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="text-muted">Privacy Policy</a> and
                <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="text-muted">Terms of Service</a> apply.
              </p>
              <?php endif; ?>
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
<!-- Mobile Floating Bottom CTA Pill (matches home screen floating dock) -->
<nav class="bi-sticky-cta d-flex d-md-none align-items-center" aria-label="Quick contact actions">
  <?php if ($stickyPhone !== ''): ?>
    <a href="tel:<?= h($stickyPhone) ?>" data-lead-id="<?= (int)$listing['listing_id'] ?>" data-lead-type="call" class="btn bi-sticky-btn bi-sticky-btn--call fw-700 d-flex align-items-center justify-content-center">
      <i class="bi bi-telephone-fill"></i>Call
    </a>
  <?php endif; ?>
  <?php if ($stickyWa !== ''): ?>
    <a href="<?= formatWhatsAppUrl($stickyWa) ?>" data-lead-id="<?= (int)$listing['listing_id'] ?>" data-lead-type="whatsapp" target="_blank" rel="noopener noreferrer"
       class="btn bi-sticky-btn bi-sticky-btn--wa fw-700 d-flex align-items-center justify-content-center">
      <i class="bi bi-whatsapp"></i>WhatsApp
    </a>
  <?php endif; ?>
  <?php if ($stickyMap !== ''): ?>
    <a href="<?= $stickyMap ?>" data-lead-id="<?= (int)$listing['listing_id'] ?>" data-lead-type="map" target="_blank" rel="noopener noreferrer"
       class="btn bi-sticky-btn bi-sticky-btn--map fw-700 d-flex align-items-center justify-content-center">
      <i class="bi bi-geo-alt-fill" style="color:var(--bi-hibiscus)"></i>Map
    </a>
  <?php endif; ?>
</nav>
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
                  var tabsRoot = document.getElementById("biShowcaseTabsRoot");
                  if (tabsRoot) {
                    var track = tabsRoot.querySelector(".bi-detail-tabs-track");
                    var indicator = tabsRoot.querySelector(".bi-detail-tab-indicator");
                    var tabs = Array.prototype.slice.call(tabsRoot.querySelectorAll(".bi-detail-tab"));
                    var panels = Array.prototype.slice.call(tabsRoot.querySelectorAll(".bi-tab-panel"));
                    var workVideo = document.getElementById("workVideo");

                    function positionIndicator(activeBtn, animate) {
                      if (!indicator || !activeBtn) return;
                      if (animate === false) indicator.style.transition = "none";
                      var x = activeBtn.offsetLeft;
                      var w = activeBtn.offsetWidth;
                      indicator.style.width = w + "px";
                      indicator.style.transform = "translate3d(" + x + "px, 0, 0)";
                      indicator.style.opacity = w > 0 ? "1" : "0";
                      if (animate === false) {
                        void indicator.offsetWidth;
                        indicator.style.transition = "";
                      }
                    }

                    function activateTab(key, options) {
                      options = options || {};
                      var targetBtn = null;
                      tabs.forEach(function(btn) {
                        var match = btn.getAttribute("data-tab-target") === key;
                        btn.classList.toggle("is-active", match);
                        btn.setAttribute("aria-selected", match ? "true" : "false");
                        if (match) targetBtn = btn;
                      });
                      if (!targetBtn) return;

                      if (workVideo && key !== "videos" && !workVideo.paused) {
                        try { workVideo.pause(); } catch (_) {}
                      }

                      panels.forEach(function(panel) {
                        var show = panel.getAttribute("data-tab-panel") === key;
                        if (show) {
                          panel.hidden = false;
                          panel.classList.remove("is-active");
                          void panel.offsetWidth;
                          panel.classList.add("is-active");
                        } else {
                          panel.classList.remove("is-active");
                          panel.hidden = true;
                        }
                      });

                      positionIndicator(targetBtn, options.animate !== false);

                      if (options.scrollIntoView && track && track.scrollWidth > track.clientWidth) {
                        try {
                          targetBtn.scrollIntoView({ behavior: "smooth", inline: "center", block: "nearest" });
                        } catch (_) {}
                      }

                      if (key === "videos" && workVideo) {
                        var wrap = workVideo.closest(".bi-video-wrap");
                        if (wrap && workVideo.videoWidth > 0 && workVideo.videoHeight > 0) {
                          wrap.classList.toggle("is-portrait", workVideo.videoHeight > workVideo.videoWidth);
                          wrap.classList.toggle("is-landscape", workVideo.videoWidth >= workVideo.videoHeight);
                        }
                      }
                    }

                    tabs.forEach(function(btn, idx) {
                      btn.addEventListener("click", function() {
                        activateTab(btn.getAttribute("data-tab-target"), { scrollIntoView: true, animate: true });
                      });
                      btn.addEventListener("keydown", function(e) {
                        var next = -1;
                        if (e.key === "ArrowRight") next = (idx + 1) % tabs.length;
                        else if (e.key === "ArrowLeft") next = (idx - 1 + tabs.length) % tabs.length;
                        else if (e.key === "Home") next = 0;
                        else if (e.key === "End") next = tabs.length - 1;
                        if (next >= 0) {
                          e.preventDefault();
                          tabs[next].focus();
                          activateTab(tabs[next].getAttribute("data-tab-target"), { scrollIntoView: true, animate: true });
                        }
                      });
                    });

                    var initActive = tabsRoot.querySelector(".bi-detail-tab.is-active") || tabs[0];
                    if (initActive) positionIndicator(initActive, false);
                    if (document.fonts && document.fonts.ready) {
                      document.fonts.ready.then(function() {
                        var cur = tabsRoot.querySelector(".bi-detail-tab.is-active");
                        if (cur) positionIndicator(cur, false);
                      });
                    }
                    var resizeRaf = 0;
                    window.addEventListener("resize", function() {
                      if (resizeRaf) cancelAnimationFrame(resizeRaf);
                      resizeRaf = requestAnimationFrame(function() {
                        var cur = tabsRoot.querySelector(".bi-detail-tab.is-active");
                        if (cur) positionIndicator(cur, false);
                      });
                    }, { passive: true });
                  }
                  var starRating = document.getElementById("starRating");
                  var ratingText = document.getElementById("starRatingText");
                  if (starRating && ratingText) {
                    var labels = { "5": "5/5 \u00b7 Excellent", "4": "4/5 \u00b7 Very Good", "3": "3/5 \u00b7 Good", "2": "2/5 \u00b7 Fair", "1": "1/5 \u00b7 Poor" };
                    starRating.querySelectorAll(".bi-star-input").forEach(function(r) {
                      r.addEventListener("change", function() {
                        ratingText.textContent = labels[this.value] || (this.value + "/5");
                        ratingText.classList.add("is-rated");
                      });
                    });
                  }
                  var moreRevBtn = document.getElementById("toggleMoreReviewsBtn");
                  var revListEl = document.getElementById("biReviewsList");
                  if (moreRevBtn && revListEl) {
                    moreRevBtn.addEventListener("click", function() {
                      var extras = revListEl.querySelectorAll(".bi-review-extra");
                      var expanding = moreRevBtn.getAttribute("data-expanded") !== "1";
                      extras.forEach(function(el) { el.classList.toggle("d-none", !expanding); });
                      moreRevBtn.setAttribute("data-expanded", expanding ? "1" : "0");
                      var rem = moreRevBtn.getAttribute("data-remaining") || extras.length;
                      moreRevBtn.innerHTML = expanding
                        ? "<i class=\"bi bi-chevron-up me-1\"></i>Show fewer reviews"
                        : "<i class=\"bi bi-chevron-down me-1\"></i>Show remaining " + rem + (rem === "1" ? " review" : " reviews");
                    });
                  }
                  // Instant Google-Reviews style sorting (Most Helpful / Newest / Highest Rated / Lowest Rated)
                  var revSortBtns = document.querySelectorAll(".bi-rev-sort-btn");
                  if (revSortBtns.length && revListEl) {
                    var sortReviews = function(mode) {
                      var cards = Array.prototype.slice.call(revListEl.querySelectorAll(".bi-review-card"));
                      cards.sort(function(a, b) {
                        var ra = parseInt(a.getAttribute("data-rating") || "0", 10);
                        var rb = parseInt(b.getAttribute("data-rating") || "0", 10);
                        var ta = parseInt(a.getAttribute("data-ts") || "0", 10);
                        var tb = parseInt(b.getAttribute("data-ts") || "0", 10);
                        var ha = parseInt(a.getAttribute("data-helpful") || "0", 10);
                        var hb = parseInt(b.getAttribute("data-helpful") || "0", 10);
                        if (mode === "highest") return (rb - ra) || (hb - ha) || (tb - ta);
                        if (mode === "lowest")  return (ra - rb) || (tb - ta);
                        if (mode === "newest")  return (tb - ta) || (rb - ra);
                        return (hb - ha) || (rb - ra) || (tb - ta);
                      });
                      var isExpanded = moreRevBtn && moreRevBtn.getAttribute("data-expanded") === "1";
                      cards.forEach(function(card, idx) {
                        card.classList.toggle("bi-review-extra", idx >= 8);
                        card.classList.toggle("d-none", idx >= 8 && !isExpanded);
                        revListEl.appendChild(card);
                      });
                    };
                    revSortBtns.forEach(function(btn) {
                      btn.addEventListener("click", function() {
                        var mode = btn.getAttribute("data-rsort") || "helpful";
                        revSortBtns.forEach(function(b) {
                          var active = (b === btn);
                          b.classList.toggle("is-active", active);
                          b.setAttribute("aria-pressed", active ? "true" : "false");
                        });
                        sortReviews(mode);
                      });
                    });
                  }
                  // Owner reply inline expand/cancel
                  document.querySelectorAll(".bi-owner-reply-toggle, .bi-owner-reply-cancel").forEach(function(btn) {
                    btn.addEventListener("click", function() {
                      var tid = btn.getAttribute("data-reply-target");
                      var box = tid ? document.getElementById(tid) : null;
                      if (!box) return;
                      var willShow = box.classList.contains("d-none") && !btn.classList.contains("bi-owner-reply-cancel");
                      box.classList.toggle("d-none", !willShow);
                      if (willShow) {
                        var ta = box.querySelector("textarea");
                        if (ta) ta.focus();
                      }
                    });
                  });
                  // Helpful review vote AJAX enhancement (progressive fallback to standard POST)
                  document.querySelectorAll(".bi-helpful-form").forEach(function(form) {
                    form.addEventListener("submit", function(e) {
                      if (!window.fetch || !window.FormData) return;
                      e.preventDefault();
                      var btn = form.querySelector(".bi-helpful-btn");
                      var cntEl = form.querySelector(".bi-helpful-count");
                      var card = form.closest(".bi-review-card");
                      if (!btn || btn.disabled) return;
                      btn.disabled = true;
                      fetch(form.action, {
                        method: "POST",
                        headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
                        body: new FormData(form)
                      }).then(function(r) { return r.json(); }).then(function(data) {
                        if (data && data.ok) {
                          btn.classList.add("is-voted");
                          btn.setAttribute("aria-pressed", "true");
                          var icon = btn.querySelector("i");
                          if (icon) { icon.className = "bi bi-hand-thumbs-up-fill me-1"; }
                          if (typeof data.count === "number" && cntEl) {
                            cntEl.textContent = String(data.count);
                            if (card) card.setAttribute("data-helpful", String(data.count));
                          }
                        } else {
                          btn.disabled = false;
                        }
                      }).catch(function() {
                        btn.disabled = false;
                      });
                    });
                  });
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
                    setInterval(function() {
                      if (!document.hidden) refreshRevRc();
                    }, 90000);
                    document.addEventListener("visibilitychange", function() {
                      if (!document.hidden && (Date.now() - revRcFetchedAt >= 85000)) {
                        refreshRevRc();
                      }
                    });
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
