<?php
// views/events.php – Public Events Page
$pageTitle = 'Beauty Events';
include BASE_PATH . 'views/partials/header.php';
?>

<!-- Hero -->
<section class="bi-search-hero text-center">
  <div class="container-xl position-relative" style="z-index:2">
    <h1 class="bi-search-hero-title">✨ Upcoming Beauty Events</h1>
    <p class="bi-search-hero-sub">Workshops, masterclasses, and beauty fairs near you</p>
  </div>
</section>

<!-- Events Grid -->
<section class="bi-section py-5">
  <div class="container-xl">

    <?php if (empty($events)): ?>
      <div class="text-center py-5">
        <i class="bi bi-calendar-x display-3 text-muted"></i>
        <h4 class="mt-3 text-muted">No upcoming events right now</h4>
        <p class="text-muted">Check back soon — we'll have exciting events listed here!</p>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($events as $ev): ?>
        <div class="col-md-6 col-lg-4">
          <div class="bi-event-card h-100">

            <!-- Banner -->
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

              <!-- Meta row -->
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

              <!-- Name -->
              <h5 class="bi-event-title"><?= h($ev['name']) ?></h5>

              <!-- Description -->
              <?php if ($ev['description']): ?>
                <p class="bi-event-desc"><?= nl2br(h($ev['description'])) ?></p>
              <?php endif; ?>

              <!-- Social Links -->
              <?php
              $otherSocials = [];
              if (!empty($ev['other_socials'])) {
                $decoded = json_decode($ev['other_socials'], true);
                if (is_array($decoded)) $otherSocials = $decoded;
              }
              $hasSocials = !empty($ev['whatsapp']) || !empty($ev['instagram']) || !empty($ev['facebook']) || !empty($ev['youtube']) || !empty($otherSocials);
              ?>
              <?php if ($hasSocials): ?>
                <div class="d-flex flex-wrap gap-2 mt-auto mb-3">
                  <?php if (!empty($ev['whatsapp'])): ?>
                    <a href="<?= (str_starts_with($ev['whatsapp'], 'http') ? safeUrl($ev['whatsapp']) : formatWhatsAppUrl($ev['whatsapp'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success flex-fill text-white">
                      <i class="bi bi-whatsapp"></i> WhatsApp
                    </a>
                  <?php endif; ?>
                  <?php if (!empty($ev['instagram'])): ?>
                    <a href="<?= safeUrl($ev['instagram']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm flex-fill text-white" style="background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); border:none;">
                      <i class="bi bi-instagram"></i> Instagram
                    </a>
                  <?php endif; ?>
                  <?php if (!empty($ev['facebook'])): ?>
                    <a href="<?= safeUrl($ev['facebook']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm flex-fill text-white" style="background: #1877F2; border:none;">
                      <i class="bi bi-facebook"></i> Facebook
                    </a>
                  <?php endif; ?>
                  <?php if (!empty($ev['youtube'])): ?>
                    <a href="<?= safeUrl($ev['youtube']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm flex-fill text-white" style="background: #FF0000; border:none;">
                      <i class="bi bi-youtube"></i> YouTube
                    </a>
                  <?php endif; ?>
                  <?php foreach ($otherSocials as $os): ?>
                    <?php if (!empty($os['url']) && !empty($os['platform'])): ?>
                    <a href="<?= safeUrl($os['url']) ?>" target="_blank" rel="noopener noreferrer"
                        class="btn btn-sm flex-fill text-white"
                        style="background: #6c757d; border:none;">
                      <i class="bi bi-globe2"></i> <?= h($os['platform']) ?>
                    </a>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <!-- Price + CTA -->
              <div class="bi-event-footer">
                <div class="bi-event-price">
                  <span class="bi-event-price-label">Entry</span>
                  <span class="bi-event-price-value"><?= h($ev['price']) ?></span>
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
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
