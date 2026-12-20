<?php
// views/home.php
$pageTitle = 'Find Beauty Professionals Near You';
$pageDesc  = APP_TAGLINE;

require_once BASE_PATH . 'models/SettingsModel.php';
$carouselEnabled = (int)(new SettingsModel())->get('carousel_enabled', '1');

// Preload LCP Hero slide #1 so mobile/desktop start fetching before body parse finishes
if ($carouselEnabled && !empty($ads[0]['image'])) {
    $preloadDesktop = UPLOAD_URL . h($ads[0]['image']);
    if (!empty($ads[0]['mobile_image'])) {
        $preloadMobile = UPLOAD_URL . h($ads[0]['mobile_image']);
        $extraHead = ($extraHead ?? '')
            . '<link rel="preload" as="image" href="' . $preloadMobile . '" media="(max-width: 767px)" fetchpriority="high">' . "\n"
            . '<link rel="preload" as="image" href="' . $preloadDesktop . '" media="(min-width: 768px)" fetchpriority="high">' . "\n";
    } else {
        $extraHead = ($extraHead ?? '')
            . '<link rel="preload" as="image" href="' . $preloadDesktop . '" fetchpriority="high">' . "\n";
    }
}

include BASE_PATH . 'views/partials/header.php';

// Category icon colours
$catColors = ['#E74C3C','#8E44AD','#2980B9','#27AE60','#E67E22'];

require_once BASE_PATH . 'models/PricingModel.php';
$pricingModel = new PricingModel();
$priceData = $pricingModel->calculateFinalPrice();
$origPrice = $priceData['original_amount'] / 100;
$finalPrice = $priceData['final_amount'] / 100;
$hasPromo = $priceData['discount'] > 0;
?>

<!-- ═══ AD CAROUSEL — Premium Card Carousel ═══════════════════ -->
<?php if ($carouselEnabled && !empty($ads)): ?>
<section class="bi-carousel-section">

  <div class="bi-carousel-wrap">

    <!-- Bootstrap Carousel -->
    <div id="biCar" class="carousel slide bi-car"
         data-bs-ride="carousel"
         data-bs-interval="4000"
         data-bs-pause="hover"
         data-bs-touch="true">

      <!-- ── Slides ─────────────────────────────────────────── -->
      <div class="carousel-inner bi-car-inner">
        <?php foreach ($ads as $i => $ad): ?>
          <?php $hasCaption = !empty($ad['title']) || !empty($ad['description']) || !empty($ad['cta_text']); ?>
          <div class="carousel-item bi-car-item <?= $i === 0 ? 'active' : '' ?>">

            <!-- Card wrapper -->
            <div class="bi-car-card">

              <!-- Image layer -->
              <?php if (!empty($ad['link'])): ?>
                <a href="<?= safeUrl($ad['link']) ?>" class="bi-car-img-link" tabindex="-1" rel="noopener noreferrer">
              <?php endif; ?>
                <?php
                  $isSvg    = strtolower(pathinfo($ad['image'], PATHINFO_EXTENSION)) === 'svg';
                  $imgFit   = $isSvg ? 'contain' : 'cover';
                  $hasMobile = !empty($ad['mobile_image']);
                ?>
                <picture>
                  <?php if ($hasMobile): ?>
                    <!-- Mobile 16:9 image shown on ≤767px -->
                    <source media="(max-width: 767px)"
                            srcset="<?= UPLOAD_URL . h($ad['mobile_image']) ?>">
                  <?php endif; ?>
                  <!-- Desktop image (default) -->
                  <img class="bi-car-img"
                       src="<?= UPLOAD_URL . h($ad['image']) ?>"
                       alt="<?= h($ad['title'] ?? 'Advertisement') ?>"
                       width="1200" height="400"
                       loading="<?= $i === 0 ? 'eager' : 'lazy' ?>"
                       <?= $i === 0 ? 'fetchpriority="high"' : '' ?>
                       decoding="async"
                       style="object-fit:<?= $imgFit ?>">
                </picture>
              <?php if (!empty($ad['link'])): ?>
                </a>
              <?php endif; ?>


              <!-- Caption overlay (only when text/CTA exist) -->
              <?php if ($hasCaption): ?>
              <div class="bi-car-caption">
                <?php if (!empty($ad['title'])): ?>
                  <h2 class="bi-car-title"><?= h($ad['title']) ?></h2>
                <?php endif; ?>
                <?php if (!empty($ad['description'])): ?>
                  <p class="bi-car-desc"><?= h($ad['description']) ?></p>
                <?php endif; ?>
                <?php if (!empty($ad['cta_text'])): ?>
                  <a href="<?= safeUrl($ad['cta_url'] ?: ($ad['link'] ?: '#')) ?>"
                     class="bi-car-cta" rel="noopener noreferrer"><?= h($ad['cta_text']) ?></a>
                <?php endif; ?>
              </div>
              <?php endif; ?>

            </div><!-- /bi-car-card -->
          </div>
        <?php endforeach; ?>
      </div>

      <!-- ── Prev / Next arrows ─────────────────────────────── -->
      <?php if (count($ads) > 1): ?>
      <button class="bi-car-arrow bi-car-prev carousel-control-prev" type="button"
              data-bs-target="#biCar" data-bs-slide="prev">
        <i class="bi bi-chevron-left"></i>
        <span class="visually-hidden">Previous</span>
      </button>
      <button class="bi-car-arrow bi-car-next carousel-control-next" type="button"
              data-bs-target="#biCar" data-bs-slide="next">
        <i class="bi bi-chevron-right"></i>
        <span class="visually-hidden">Next</span>
      </button>
      <?php endif; ?>

    </div><!-- /carousel -->

    <!-- ── Dot indicators (outside carousel, inside wrap) ──── -->
    <?php if (count($ads) > 1): ?>
    <div class="bi-car-dots" role="tablist" aria-label="Carousel indicators">
      <?php foreach ($ads as $i => $ad): ?>
        <button type="button" class="bi-car-dot <?= $i === 0 ? 'active' : '' ?>"
                data-bs-target="#biCar"
                data-bs-slide-to="<?= $i ?>"
                role="tab"
                <?= $i === 0 ? 'aria-current="true"' : '' ?>
                aria-label="Go to slide <?= $i + 1 ?>"></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div><!-- /bi-carousel-wrap -->
</section>
<?php endif; ?>



<!-- ═══ SEARCH BAR HERO ════════════════════════════════════════ -->
<section class="bi-search-hero" style="--wave-bg:#f9f9fb">
  <div class="container-xl">
    <div class="bi-search-hero-inner text-center">
      <h1 class="bi-search-hero-title">Find the Best Beauty Professionals</h1>
      <p class="bi-search-hero-sub">Search from hundreds of parlours, artists, academies & more</p>

      <form action="<?= APP_URL ?>index.php" method="GET" class="bi-mega-search-form mt-3 position-relative">
        <input type="hidden" name="page" value="search">
        <div class="row g-2 g-md-0 bg-white shadow-sm rounded-4 overflow-hidden p-1 p-md-0">
          <div class="col-12 col-md-4 position-relative">
            <input type="text" name="q" class="form-control bi-mega-input ps-4"
                   placeholder="Search service, salon, artist…">
          </div>
          <div class="col-12 col-md-3 position-relative">
            <input type="text" name="city" id="homeCityInput" class="form-control bi-mega-input ps-4"
                   style="padding-right: 52px !important;"
                   placeholder="City or area">
            <button type="button" id="homeDetectCityBtn" title="Detect my location" aria-label="Detect my location" class="bi-home-detect-btn">
              <i class="bi bi-crosshair" id="homeDetectCityIcon"></i>
            </button>
          </div>
          <div class="col-12 col-md-3">
            <select name="cat" class="form-select bi-mega-input ps-3">
              <option value="">All Categories</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['category_id'] ?>">
                  <?= h($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-2 p-md-1">
            <button type="submit" class="btn bi-search-btn w-100 rounded-3" style="height: 100%;">
              <i class="bi bi-search me-2"></i>Search
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</section>

<!-- ═══ ADVANCED AD CAROUSEL (BRANDS WE COLLABORATE WITH) ═════════════════ -->
<?php if (!empty($advancedAds)): ?>
<section class="bi-section bi-adv-section py-5" style="background:var(--bi-bg)">
  <div class="container-xl">
    <div class="d-flex flex-column flex-md-row align-items-center justify-content-between mb-4 text-center text-md-start">
      <h2 class="bi-section-title mb-3 mb-md-0">Brands We Collaborate With</h2>
    </div>
    <div class="bi-adv-carousel-container position-relative">
      <div class="bi-adv-carousel" id="advCarousel">
        <div class="bi-adv-track">
          <?php 
          // Clone the set 3 times for a seamless infinite sliding loop
          $advSets = 3;
          for ($s = 0; $s < $advSets; $s++):
            foreach ($advancedAds as $i => $ad): 
          ?>
            <div class="bi-adv-item text-center" <?= $s > 0 ? 'aria-hidden="true"' : '' ?>>
              <?php if (!empty($ad['link'])): ?>
                <a href="<?= safeUrl($ad['link']) ?>" class="d-block w-100 h-100 text-decoration-none" rel="noopener noreferrer">
              <?php endif; ?>
                
                <picture class="d-block w-100 h-100 shadow-sm rounded-4 overflow-hidden" style="background:#fff;border:1px solid var(--bi-hairline);">
                  <?php if (!empty($ad['mobile_image'])): ?>
                    <source media="(max-width: 767px)" srcset="<?= UPLOAD_URL . h($ad['mobile_image']) ?>">
                  <?php endif; ?>
                  <img src="<?= UPLOAD_URL . h($ad['image']) ?>" 
                       alt="Advertisement" 
                       width="480" height="270"
                       loading="lazy"
                       decoding="async"
                       class="w-100 h-100 object-fit-cover"
                       style="min-height:220px;">
                </picture>

              <?php if (!empty($ad['link'])): ?>
                </a>
              <?php endif; ?>
            </div>
          <?php 
            endforeach;
          endfor; 
          ?>
        </div>
      </div>
      
      <!-- Frosted Circular Nav Arrows (Desktop, Tablet & Mobile) -->
      <?php if (count($advancedAds) > 1): ?>
        <button type="button" class="bi-adv-nav bi-adv-prev" id="advPrev" aria-label="Previous brand"><i class="bi bi-chevron-left"></i></button>
        <button type="button" class="bi-adv-nav bi-adv-next" id="advNext" aria-label="Next brand"><i class="bi bi-chevron-right"></i></button>
      <?php endif; ?>
    </div>
    <?php if (count($advancedAds) > 1): ?>
      <div class="bi-car-dots" data-dots-for="advCarousel" role="tablist" aria-label="Brand carousel indicators">
        <?php foreach ($advancedAds as $i => $ad): ?>
          <button type="button" class="bi-car-dot <?= $i === 0 ? 'active' : '' ?>"
                  data-carousel-target="advCarousel"
                  data-slide-to="<?= $i ?>"
                  role="tab"
                  <?= $i === 0 ? 'aria-current="true"' : '' ?>
                  aria-label="Go to brand <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ═══ ALL CATEGORIES ════════════════════════════════════════ -->
<section class="bi-section py-5">
  <div class="container-xl">
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-4">
      <h2 class="bi-section-title mb-0">All Categories</h2>
      <a href="<?= APP_URL ?>index.php?page=search" class="btn btn-outline-warning btn-sm px-4 bi-section-more-btn">
        Browse All <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-lg-5">
      <?php foreach ($categories as $i => $cat): ?>
        <?php 
          $catName = strtolower(trim($cat['name']));
          $catHref = ($catName === 'events') 
                     ? APP_URL . 'index.php?page=events' 
                     : APP_URL . 'index.php?page=search&cat=' . (int)($cat['category_id'] ?? $cat['id'] ?? 0);
        ?>
        <div class="col">
          <a href="<?= $catHref ?>"
             class="bi-cat-card text-decoration-none">
            <div class="bi-cat-card-inner text-center" style="--cat-color:<?= $catColors[$i % count($catColors)] ?>">
              <div class="bi-cat-icon">
                <i class="<?= h($cat['icon'] ?? 'bi-stars') ?>"></i>
              </div>
              <h6 class="bi-cat-name text-center text-dark"><?= h($cat['name'] ?? '') ?></h6>
              <?php if (!empty($cat['description'])): ?>
                <p class="bi-cat-desc small text-center"><?= h($cat['description']) ?></p>
              <?php endif; ?>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ FEATURED LISTINGS ═════════════════════════════════════ -->
<?php if (!empty($featured)): ?>
<section class="bi-section bi-featured-section py-5">
  <div class="container-xl">
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-4">
      <h2 class="bi-section-title mb-0">
        <span class="bi-featured-label"><i class="bi bi-star-fill me-1"></i>Featured</span>Listings
      </h2>
      <a href="<?= APP_URL ?>index.php?page=search&featured=1" class="btn btn-outline-warning btn-sm px-4 bi-section-more-btn">
        View All <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <!-- Infinite Featured Listings Carousel (1 card on mobile, 2 tablet, 3 desktop) -->
    <div class="bi-adv-carousel-container bi-adv-carousel-container--cards bi-featured-carousel-wrap position-relative">
      <div class="bi-marquee-outer" id="featuredMarqueeOuter">
        <div class="bi-marquee-track" id="featuredMarqueeTrack">

          <?php
          // Render 3 identical sets so users can swipe infinitely left or right.
          // JS starts at Set 1 (middle) and wraps seamlessly without jumping.
          $sets = count($featured) > 1 ? 3 : 1;
          for ($s = 0; $s < $sets; $s++):
            foreach ($featured as $listing):
          ?>
            <div class="bi-marquee-item" <?= $s !== 0 ? 'aria-hidden="true"' : '' ?>>
              <?php include BASE_PATH . 'views/partials/listing_card.php'; ?>
            </div>
          <?php
            endforeach;
          endfor;
          ?>

        </div><!-- /track -->
      </div><!-- /outer -->

      <?php if (count($featured) > 1): ?>
        <button type="button" class="bi-adv-nav bi-adv-prev" id="featuredPrev" aria-label="Previous featured listing"><i class="bi bi-chevron-left"></i></button>
        <button type="button" class="bi-adv-nav bi-adv-next" id="featuredNext" aria-label="Next featured listing"><i class="bi bi-chevron-right"></i></button>
      <?php endif; ?>
    </div>
    <?php if (count($featured) > 1): ?>
      <div class="bi-car-dots" data-dots-for="featuredMarqueeOuter" role="tablist" aria-label="Featured listing indicators">
        <?php foreach ($featured as $i => $fl): ?>
          <button type="button" class="bi-car-dot <?= $i === 0 ? 'active' : '' ?>"
                  data-carousel-target="featuredMarqueeOuter"
                  data-slide-to="<?= $i ?>"
                  role="tab"
                  <?= $i === 0 ? 'aria-current="true"' : '' ?>
                  aria-label="Go to featured listing <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</section>
<?php endif; ?>


<!-- ═══ WHY LIST SECTION ═══════════════════════════════════════ -->
<section class="bi-section py-5 bg-light">
  <div class="container-xl">
    <div class="row align-items-center">
      <div class="col-lg-6 mb-4 mb-lg-0">
        <h2 class="fw-800 mb-3" style="color:var(--bi-hibiscus, #a62a60)">Why List Your Business On Our Beauty Portal?</h2>
        <p class="text-muted mb-4">Join hundreds of successful beauty professionals and grow your business today.</p>
        <ul class="list-unstyled mb-4">
          <li class="mb-3 d-flex align-items-start">
            <i class="bi bi-check-circle-fill text-success fs-5 me-3 mt-1"></i>
            <span class="fw-600 text-dark">Reach thousands of local customers searching for beauty services.</span>
          </li>
          <li class="mb-3 d-flex align-items-start">
            <i class="bi bi-check-circle-fill text-success fs-5 me-3 mt-1"></i>
            <span class="fw-600 text-dark">Increase bookings and salon walk-ins directly from your profile.</span>
          </li>
          <li class="mb-3 d-flex align-items-start">
            <i class="bi bi-check-circle-fill text-success fs-5 me-3 mt-1"></i>
            <span class="fw-600 text-dark">Showcase services, photos, and offers with a dedicated page.</span>
          </li>
          <li class="mb-3 d-flex align-items-start">
            <i class="bi bi-check-circle-fill text-success fs-5 me-3 mt-1"></i>
            <span class="fw-600 text-dark">Improve online visibility and search engine rankings.</span>
          </li>
          <li class="mb-3 d-flex align-items-start">
            <i class="bi bi-check-circle-fill text-success fs-5 me-3 mt-1"></i>
            <span class="fw-600 text-dark">Build trust with verified listings and customer reviews.</span>
          </li>
        </ul>
        <div class="d-flex flex-wrap gap-2 mb-3">
          <span class="badge rounded-pill bg-white text-dark px-3 py-2 fw-600" style="border:1px solid var(--bi-hairline-strong);">
            <i class="bi bi-calendar-check me-1" style="color:var(--bi-hibiscus)"></i><?= (int)$priceData['duration_days'] ?>-Day Visibility
          </span>
          <span class="badge rounded-pill bg-white text-dark px-3 py-2 fw-600" style="border:1px solid var(--bi-hairline-strong);">
            <i class="bi bi-whatsapp text-success me-1"></i>Direct WhatsApp Leads
          </span>
          <span class="badge rounded-pill bg-white text-dark px-3 py-2 fw-600" style="border:1px solid var(--bi-hairline-strong);">
            <i class="bi bi-star-fill me-1" style="color:#f59e0b"></i>Reviews &amp; Maps
          </span>
        </div>
        <div class="bg-white rounded-3 px-3 py-2 shadow-sm small text-muted" style="border:1px solid var(--bi-hairline);border-left:3px solid var(--bi-hibiscus) !important;">
          <i class="bi bi-info-circle-fill me-2" style="color:var(--bi-hibiscus)"></i>
          Listing is valid for <strong class="text-dark"><?= (int)$priceData['duration_days'] ?> days</strong> and requires renewal after expiry.
        </div>
      </div>
      <div class="col-lg-5 offset-lg-1">
        <div class="text-center mb-4">
          <picture class="d-inline-block">
            <?php if (file_exists(BASE_PATH . 'assets/images/bluepemallp-Hori.webp')): ?>
              <source type="image/webp" srcset="<?= APP_URL ?>assets/images/bluepemallp-Hori.webp">
            <?php endif; ?>
            <img src="<?= APP_URL ?>assets/images/bluepemallp-Hori.jpg" alt="Blue Pema LLP Logo" width="280" height="93" loading="lazy" decoding="async" style="max-width: 280px; height: auto;" class="img-fluid mb-2">
          </picture>
        </div>
        <div class="accordion shadow-sm" id="accordionBluePema" style="border-radius: var(--bi-r-lg); border:1px solid var(--bi-hairline); overflow: hidden; --bs-accordion-active-bg: #fff; --bs-accordion-active-color: var(--bi-hibiscus); --bs-accordion-btn-focus-box-shadow: none;">
          <div class="accordion-item border-0 border-bottom">
            <h2 class="accordion-header" id="headingAbout">
              <button class="accordion-button fw-700 bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAbout" aria-expanded="true" aria-controls="collapseAbout">
                About Blue Pema LLP
              </button>
            </h2>
            <div id="collapseAbout" class="accordion-collapse collapse show" aria-labelledby="headingAbout" data-bs-parent="#accordionBluePema">
              <div class="accordion-body text-muted bg-white pb-3 pt-2" style="font-size: 0.95rem; line-height: 1.6;">
                <p class="mb-2">Blue Pema LLP is a forward-thinking enterprise dedicated to elevating the beauty and wellness sector. As the proud parent company of Beautician Index, we build smart, reliable digital platforms that bridge the gap between exceptional artistry and the modern consumer. Our goal is to provide the digital infrastructure that helps beauty businesses grow and clients find exactly what they are looking for.</p>
                <p class="mb-0">Based in Kozhikode, Kerala, Blue Pema LLP is officially registered and certified under the <strong class="text-dark">Kerala Startup Mission (KSUM)</strong>.</p>
              </div>
            </div>
          </div>
          <div class="accordion-item border-0 border-bottom">
            <h2 class="accordion-header" id="headingVision">
              <button class="accordion-button collapsed fw-700 bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseVision" aria-expanded="false" aria-controls="collapseVision">
                Our Vision
              </button>
            </h2>
            <div id="collapseVision" class="accordion-collapse collapse" aria-labelledby="headingVision" data-bs-parent="#accordionBluePema">
              <div class="accordion-body text-muted bg-white pb-3 pt-2" style="font-size: 0.95rem; line-height: 1.6;">
                To be the ultimate digital foundation for the beauty industry, creating a connected world where discovering and booking premium beauty professionals is seamless, trusted, and accessible.
              </div>
            </div>
          </div>
          <div class="accordion-item border-0">
            <h2 class="accordion-header" id="headingMission">
              <button class="accordion-button collapsed fw-700 bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#collapseMission" aria-expanded="false" aria-controls="collapseMission">
                Our Mission
              </button>
            </h2>
            <div id="collapseMission" class="accordion-collapse collapse" aria-labelledby="headingMission" data-bs-parent="#accordionBluePema">
              <div class="accordion-body text-muted bg-white pb-3 pt-2" style="font-size: 0.95rem; line-height: 1.6;">
                <div class="mb-2"><strong class="text-dark">Elevate Professionals:</strong> Empower beauticians, stylists, and wellness experts with a dedicated platform to showcase their talent and expand their reach.</div>
                <div class="mb-2"><strong class="text-dark">Simplify Discovery:</strong> Provide clients with an accurate, easy-to-navigate directory to confidently find top-tier salon and beauty services.</div>
                <div><strong class="text-dark">Drive Excellence:</strong> Foster a professional community built on authenticity, high-quality service, and innovation within the beauty space.</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Kerala Startup Mission Verification Card -->
        <div class="bi-ksum-card mt-3">
          <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3">
            <div class="bi-ksum-logo-wrap flex-shrink-0">
              <img src="<?= APP_URL ?>assets/images/ksum-logo.png"
                   alt="Kerala Startup Mission (KSUM)"
                   width="165" height="92" loading="lazy"
                   class="bi-ksum-logo">
            </div>
            <div class="min-w-0 flex-grow-1">
              <span class="bi-ksum-pill">
                <i class="bi bi-patch-check-fill"></i> KSUM Registered &amp; Certified
              </span>
              <div class="fw-700 text-dark mt-1" style="font-size:0.93rem;line-height:1.35;">
                Kerala Startup Mission Entity
              </div>
              <p class="text-muted mb-0 mt-1" style="font-size:0.82rem;line-height:1.45;">
                Recognized startup under Govt. of Kerala&rsquo;s nodal startup agency (Blue Pema LLP).
              </p>
            </div>
          </div>
          <a href="https://startups.startupmission.in/startups/0WbNa"
             target="_blank" rel="noopener noreferrer"
             class="btn bi-ksum-btn w-100 mt-3 fw-700">
            <span>View Official KSUM Profile</span>
            <i class="bi bi-box-arrow-up-right ms-2"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ CTA BANNER ═══════════════════════════════════════════ -->
<section class="bi-cta-section py-5">
  <div class="container-xl">
    <div class="bi-cta-card">
      <div class="row align-items-center">
        <div class="col-md-7">
          <h3 class="fw-800 text-white mb-2">List Your Beauty Business Today</h3>
          <?php if ($hasPromo): ?>
             <p class="text-white-75 mb-0 fs-5">
               <span class="text-decoration-line-through me-2 opacity-75">Original Price: ₹<?= number_format($origPrice) ?></span>
               <strong class="text-warning">Current Offer: ₹<?= number_format($finalPrice) ?></strong>
               <span class="badge bg-danger ms-2" style="vertical-align: middle;">Offer Active</span>
             </p>
          <?php else: ?>
             <p class="text-white-75 mb-0 fs-5">Original Price: ₹<?= number_format($origPrice) ?></p>
          <?php endif; ?>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0">
          <a href="<?= APP_URL ?>index.php?page=add_listing"
             class="btn btn-light btn-lg px-4 fw-700 shadow-sm"
             style="border-radius: 999px !important; color: var(--bi-hibiscus);">
            <i class="bi bi-plus-circle-fill me-2"></i>List Your Business Now
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ EVENTS CAROUSEL (UPCOMING EVENTS) ═════════════════ -->
<?php 
$homeEventsEnabled = (int)(new SettingsModel())->get('home_events_enabled', '1');
if ($homeEventsEnabled && !empty($events)): 
?>
<section class="bi-section py-5" style="background:var(--bi-bg)">
  <div class="container-xl">
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-4">
      <h2 class="bi-section-title mb-0">Upcoming Events</h2>
      <a href="<?= APP_URL ?>index.php?page=events" class="btn btn-outline-warning btn-sm px-4 bi-section-more-btn">
        View All <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>
    <div class="bi-adv-carousel-container bi-adv-carousel-container--cards position-relative">
      <div class="bi-adv-carousel dynamic-carousel" id="eventCarousel">
        <div class="bi-adv-track">
          <?php
          $evSets = 3;
          for ($s = 0; $s < $evSets; $s++):
            foreach ($events as $index => $ev):
              $isCenter = ($s === 1 && $index === 0) ? 'bi-adv-center' : '';
          ?>
            <div class="bi-adv-item <?= $isCenter ?>" <?= $s > 0 ? 'aria-hidden="true"' : '' ?>>
              <div class="bi-event-card h-100">
                <?php if ($ev['image']): ?>
                  <?php $evDim = is_file(UPLOAD_PATH . $ev['image']) ? @getimagesize(UPLOAD_PATH . $ev['image']) : false; ?>
                  <div class="bi-event-img-wrap">
                    <img src="<?= UPLOAD_URL . h($ev['image']) ?>" <?= $evDim ? 'width="' . (int)$evDim[0] . '" height="' . (int)$evDim[1] . '"' : '' ?> alt="<?= h($ev['name']) ?>" loading="lazy" decoding="async">
                  </div>
                <?php else: ?>
                  <div class="bi-event-img-placeholder">
                    <i class="bi bi-calendar-heart"></i>
                  </div>
                <?php endif; ?>

                <div class="bi-event-body">
                  <div class="bi-event-meta">
                    <?php if ($ev['event_date']): ?>
                      <span class="bi-event-meta-item">
                        <i class="bi bi-calendar3"></i> <?= h($ev['event_date']) ?>
                      </span>
                    <?php endif; ?>
                    <?php if ($ev['venue']): ?>
                      <span class="bi-event-meta-item">
                        <i class="bi bi-geo-alt"></i> <?= h($ev['venue']) ?>
                      </span>
                    <?php endif; ?>
                  </div>

                  <h5 class="bi-event-title"><?= h($ev['name']) ?></h5>

                  <?php if ($ev['description']): ?>
                    <p class="bi-event-desc"><?= nl2br(h($ev['description'])) ?></p>
                  <?php endif; ?>

                  <div class="bi-event-footer">
                    <div class="bi-event-price">
                      <span class="bi-event-price-label">Entry</span>
                      <?php
                        $rawPrice = trim((string)($ev['price'] ?? ''));
                        $evPriceDisplay = is_numeric($rawPrice) ? '₹' . $rawPrice : $rawPrice;
                      ?>
                      <span class="bi-event-price-value"><?= h($evPriceDisplay) ?></span>
                    </div>

                    <?php if ($ev['event_link']): ?>
                      <a href="<?= safeUrl($ev['event_link']) ?>" target="_blank" rel="noopener noreferrer"
                         class="btn fw-700 bi-event-btn" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                        Register / Learn More
                        <i class="bi bi-arrow-right ms-1"></i>
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          <?php 
            endforeach;
          endfor; 
          ?>
        </div>
      </div>
      <?php if (count($events) > 1): ?>
        <button type="button" class="bi-adv-nav bi-adv-prev" aria-label="Previous event"><i class="bi bi-chevron-left"></i></button>
        <button type="button" class="bi-adv-nav bi-adv-next" aria-label="Next event"><i class="bi bi-chevron-right"></i></button>
      <?php endif; ?>
    </div>
    <?php if (count($events) > 1): ?>
      <div class="bi-car-dots" data-dots-for="eventCarousel" role="tablist" aria-label="Event carousel indicators">
        <?php foreach ($events as $i => $evItem): ?>
          <button type="button" class="bi-car-dot <?= $i === 0 ? 'active' : '' ?>"
                  data-carousel-target="eventCarousel"
                  data-slide-to="<?= $i ?>"
                  role="tab"
                  <?= $i === 0 ? 'aria-current="true"' : '' ?>
                  aria-label="Go to event <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ═══ SHOP CAROUSEL (BEAUTY SHOP) ═════════════════ -->
<?php if (!empty($products)): ?>
<section class="bi-section py-5 bg-light">
  <div class="container-xl">
    <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-4">
      <h2 class="bi-section-title mb-0">Beauty Shop</h2>
      <a href="<?= APP_URL ?>index.php?page=shop" class="btn btn-outline-warning btn-sm px-4 bi-section-more-btn">
        Shop All <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>
    <div class="bi-adv-carousel-container bi-adv-carousel-container--cards position-relative">
      <div class="bi-adv-carousel dynamic-carousel" id="shopCarousel">
        <div class="bi-adv-track">
          <?php
          $shSets = 3;
          for ($s = 0; $s < $shSets; $s++):
            foreach ($products as $index => $p):
              $isCenter = ($s === 1 && $index === 0) ? 'bi-adv-center' : '';
          ?>
            <div class="bi-adv-item <?= $isCenter ?>" <?= $s > 0 ? 'aria-hidden="true"' : '' ?>>
              <div class="card bi-product-card h-100 shadow-sm rounded-4 overflow-hidden position-relative mx-auto bg-white">
                <div class="ratio ratio-1x1 bg-white">
                  <img src="<?= UPLOAD_URL . h($p['image']) ?>" alt="<?= h($p['name']) ?>" width="300" height="300" class="w-100 h-100 object-fit-contain p-3" loading="lazy" decoding="async">
                </div>
                <div class="card-body d-flex flex-column text-center pt-2">
                  <h5 class="card-title fw-700 fs-6 text-dark mb-1 lh-sm" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"><?= h($p['name']) ?></h5>
                  <h6 class="fw-800 fs-5 mt-auto mb-3" style="color: var(--bi-sunglo);">₹<?= number_format($p['price'], 2) ?></h6>
                  <div class="d-grid gap-2 mt-auto">
                    <a href="<?= safeUrl($p['buy_link']) ?>" target="_blank" rel="noopener noreferrer" class="btn fw-700" style="background:var(--bi-hibiscus);color:#fff;border:none;"><i class="bi bi-bag-check me-1"></i> Buy Now</a>
                    
                    <div class="d-flex gap-2">
                      <?php if (!empty($p['whatsapp'])): ?>
                        <a href="<?= formatWhatsAppUrl($p['whatsapp']) ?>" 
                           target="_blank" rel="noopener noreferrer" class="btn btn-sm flex-fill" style="background:#25D366;color:#fff;font-weight:600">
                          <i class="bi bi-whatsapp"></i> Chat
                        </a>
                      <?php endif; ?>
                      
                      <?php if (!empty($p['phone'])): ?>
                        <a href="tel:<?= preg_replace('/[^0-9+]/', '', $p['phone']) ?>" 
                           class="btn btn-sm flex-fill btn-outline-dark fw-600">
                          <i class="bi bi-telephone"></i> Call
                        </a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php 
            endforeach;
          endfor; 
          ?>
        </div>
      </div>
      <?php if (count($products) > 1): ?>
        <button type="button" class="bi-adv-nav bi-adv-prev" aria-label="Previous product"><i class="bi bi-chevron-left"></i></button>
        <button type="button" class="bi-adv-nav bi-adv-next" aria-label="Next product"><i class="bi bi-chevron-right"></i></button>
      <?php endif; ?>
    </div>
    <?php if (count($products) > 1): ?>
      <div class="bi-car-dots" data-dots-for="shopCarousel" role="tablist" aria-label="Beauty shop indicators">
        <?php foreach ($products as $i => $prodItem): ?>
          <button type="button" class="bi-car-dot <?= $i === 0 ? 'active' : '' ?>"
                  data-carousel-target="shopCarousel"
                  data-slide-to="<?= $i ?>"
                  role="tab"
                  <?= $i === 0 ? 'aria-current="true"' : '' ?>
                  aria-label="Go to product <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php
$extraFooter = '<script src="' . APP_URL . 'assets/js/carousels.js?v=' . (@filemtime(BASE_PATH . 'assets/js/carousels.js') ?: APP_VERSION) . '" defer></script>';
include BASE_PATH . 'views/partials/footer.php';
?>
