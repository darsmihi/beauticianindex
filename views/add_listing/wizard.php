<?php
// views/add_listing/wizard.php
$pageTitle = 'Add Your Business Listing';
$extraHead = '';
include BASE_PATH . 'views/partials/header.php';

// Resolve selected category slug from session
$pending     = $_SESSION['pending_listing'] ?? [];
$errors      = $_SESSION['form_errors']     ?? [];
unset($_SESSION['form_errors']);

$catSlug = $pending['cat_slug'] ?? '';   // 'beauty-parlour' | 'makeup-artist' | 'beauty-academy'
$catName = $pending['cat_name'] ?? '';

// User-facing step labels (steps 2-5 map to these)
$stepLabels = ['Basic Details', 'Contact & Social', 'Services & Media', 'Payment'];

// Indian states for state dropdown
$indianStates = INDIAN_STATES;
?>

<section class="bi-section py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-9">

        <!-- Page header -->
        <div class="text-center mb-4">
          <h1 class="fw-800">Add Your Business Listing</h1>
          <?php if ($step === 1):
            require_once BASE_PATH . 'models/PricingModel.php';
            $__wizardPlanPrice  = (new PricingModel())->calculateFinalPrice(null);
            $__wizardFeeDisplay = '₹' . number_format($__wizardPlanPrice['final_amount'] / 100);
          ?>
            <p class="text-muted">Complete all 4 steps, then pay <?= h($__wizardFeeDisplay) ?> to go live.</p>
          <?php else: ?>
            <p class="text-muted">Complete all 4 steps to publish your listing.</p>
          <?php endif; ?>
        </div>

        <?php if ($step > 1): ?>
        <!-- Step indicator (shown from step 2 onward) -->
        <div class="bi-steps-indicator mb-4">
          <?php foreach ($stepLabels as $i => $label):
            $n   = $i + 1;           // 1-based user step (maps to internal step n+1)
            $int = $i + 2;           // internal step number
            $cls = ($int < $step) ? 'done' : (($int === $step) ? 'active' : '');
          ?>
            <div class="bi-step <?= $cls ?>">
              <div class="bi-step-circle">
                <?= $int < $step ? '<i class="bi bi-check-lg"></i>' : $n ?>
              </div>
              <span class="bi-step-label"><?= $label ?></span>
            </div>
            <?php if ($n < 4): ?><div class="bi-step-line <?= $int < $step ? 'done' : '' ?>"></div><?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Errors -->
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger mb-3">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div class="card border-0 shadow-lg">
          <div class="card-body p-4 p-md-5">

<!-- ══════════════════════════════════════════════════════════════
     STEP 1  –  Category Picker
     ══════════════════════════════════════════════════════════════ -->
<?php if ($step === 1): ?>
<h4 class="fw-700 mb-4"><i class="bi bi-grid me-2" style="color:var(--bi-sunglo)"></i>What would you like to list?</h4>
<form action="<?= APP_URL ?>index.php?page=add_listing&step=1" method="POST" id="catPickForm" data-no-global-loader>
  <?= csrfField() ?>

  <div class="row g-4 mb-4">

    <!-- Beauty Parlour -->
    <div class="col-12 col-md-4">
      <button type="submit" name="cat_slug" value="beauty-parlour"
              data-initial-selected="<?= $catSlug === 'beauty-parlour' ? 'true' : 'false' ?>"
              class="bi-cat-pick-card w-100 h-100 <?= $catSlug === 'beauty-parlour' ? 'selected' : '' ?>">
        <div class="bi-cat-pick-icon mb-3"><i class="bi bi-scissors" data-orig-icon="bi bi-scissors"></i></div>
        <h5 class="fw-700">Beauty Parlour</h5>
        <p class="text-muted small mb-0">Salons &amp; parlours offering hair, skin and grooming services</p>
      </button>
    </div>

    <!-- Makeup Artist -->
    <div class="col-12 col-md-4">
      <button type="submit" name="cat_slug" value="makeup-artist"
              data-initial-selected="<?= $catSlug === 'makeup-artist' ? 'true' : 'false' ?>"
              class="bi-cat-pick-card w-100 h-100 <?= $catSlug === 'makeup-artist' ? 'selected' : '' ?>">
        <div class="bi-cat-pick-icon mb-3"><i class="bi bi-brush" data-orig-icon="bi bi-brush"></i></div>
        <h5 class="fw-700">Makeup Artist</h5>
        <p class="text-muted small mb-0">Professional makeup artists for weddings, events &amp; shoots</p>
      </button>
    </div>

    <!-- Beauty Academy -->
    <div class="col-12 col-md-4">
      <button type="submit" name="cat_slug" value="beauty-academy"
              data-initial-selected="<?= $catSlug === 'beauty-academy' ? 'true' : 'false' ?>"
              class="bi-cat-pick-card w-100 h-100 <?= $catSlug === 'beauty-academy' ? 'selected' : '' ?>">
        <div class="bi-cat-pick-icon mb-3"><i class="bi bi-mortarboard" data-orig-icon="bi bi-mortarboard"></i></div>
        <h5 class="fw-700">Beauty Academy</h5>
        <p class="text-muted small mb-0">Training institutes &amp; courses for beauty &amp; cosmetology</p>
      </button>
    </div>

  </div>

  <p class="text-center text-muted small mt-2 mb-0">
    <i class="bi bi-hand-index me-1"></i>Click any card above to continue
  </p>
</form>


<!-- ══════════════════════════════════════════════════════════════
     STEP 2  –  Basic Details  (category-specific)
     ══════════════════════════════════════════════════════════════ -->
<?php elseif ($step === 2): ?>
<h4 class="fw-700 mb-1">
  <i class="bi bi-info-circle me-2" style="color:var(--bi-sunglo)"></i>
  <?php
  if ($catSlug === 'beauty-parlour') echo 'Parlour Basic Details';
  elseif ($catSlug === 'makeup-artist') echo 'Makeup Artist Basic Details';
  else echo 'Academy Basic Details';
  ?>
</h4>
<p class="text-muted small mb-4">Step 1 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<form action="<?= APP_URL ?>index.php?page=add_listing&step=2" method="POST" novalidate>
  <?= csrfField() ?>
  <div class="row g-3">

    <?php if ($catSlug === 'beauty-parlour'): ?>
      <div class="col-md-6">
        <label class="form-label fw-600">Name of Parlour <span class="text-danger">*</span></label>
        <input type="text" name="listing_name" class="form-control bi-form-input"
               value="<?= h($pending['name'] ?? '') ?>" placeholder="e.g. Glamour Beauty Studio" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-600">Name of Applicant (Owner) <span class="text-danger">*</span></label>
        <input type="text" name="applicant_name" class="form-control bi-form-input"
               value="<?= h($pending['applicant_name'] ?? '') ?>" placeholder="Owner's full name" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-600">Name to be Displayed on Site <span class="text-danger">*</span></label>
        <input type="text" name="display_name" class="form-control bi-form-input"
               value="<?= h($pending['display_name'] ?? '') ?>" placeholder="e.g. Glamour Beauty Studio" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-600">Parlour Specialisation</label>
        <input type="text" name="specialization" class="form-control bi-form-input"
               value="<?= h($pending['specialization'] ?? '') ?>" placeholder="e.g. Bridal, Hair Colour, Skin Care">
      </div>

    <?php elseif ($catSlug === 'makeup-artist'): ?>
      <div class="col-md-6">
        <label class="form-label fw-600">Name of Applicant <span class="text-danger">*</span></label>
        <input type="text" name="applicant_name" class="form-control bi-form-input"
               value="<?= h($pending['applicant_name'] ?? '') ?>" placeholder="Your full name" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-600">Name to be Displayed on Site <span class="text-danger">*</span></label>
        <input type="text" name="display_name" class="form-control bi-form-input"
               value="<?= h($pending['display_name'] ?? '') ?>" placeholder="Professional / stage name" required>
      </div>
      <!-- listing_name is same as display_name for MUA – handled in controller -->
      <div class="col-md-6">
        <label class="form-label fw-600">Specialization <span class="text-danger">*</span></label>
        <input type="text" name="specialization" class="form-control bi-form-input"
               value="<?= h($pending['specialization'] ?? '') ?>"
               placeholder="e.g. Bridal, Fashion, Editorial" required>
      </div>

    <?php else: /* beauty-academy */ ?>
      <div class="col-md-6">
        <label class="form-label fw-600">Name of Academy <span class="text-danger">*</span></label>
        <input type="text" name="listing_name" class="form-control bi-form-input"
               value="<?= h($pending['name'] ?? '') ?>" placeholder="e.g. Elite Beauty Academy" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-600">Name of Applicant (Director) <span class="text-danger">*</span></label>
        <input type="text" name="applicant_name" class="form-control bi-form-input"
               value="<?= h($pending['applicant_name'] ?? '') ?>" placeholder="Director / head's name" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-600">Name to be Displayed on Site <span class="text-danger">*</span></label>
        <input type="text" name="display_name" class="form-control bi-form-input"
               value="<?= h($pending['display_name'] ?? '') ?>" placeholder="e.g. Elite Beauty Academy" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-600">Academy Subject Details <span class="text-danger">*</span></label>
        <input type="text" name="specialization" class="form-control bi-form-input"
               value="<?= h($pending['specialization'] ?? '') ?>"
               placeholder="e.g. Hair, Skin, Nail, Cosmetology" required>
      </div>
    <?php endif; ?>

    <!-- Common location fields -->
    <div class="col-12">
      <label class="form-label fw-600">Permanent Address <span class="text-danger">*</span></label>
      <input type="text" name="address" class="form-control bi-form-input"
             value="<?= h($pending['address'] ?? '') ?>" placeholder="Shop/flat no., street name…" required>
    </div>

    <div class="col-md-4">
      <label class="form-label fw-600">State <span class="text-danger">*</span></label>
      <select name="state" class="form-select bi-form-input" required>
        <option value="">Select state…</option>
        <?php foreach ($indianStates as $st): ?>
          <option value="<?= h($st) ?>" <?= ($pending['state'] ?? '') === $st ? 'selected' : '' ?>><?= h($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-5">
      <label class="form-label fw-600">District <span class="text-danger">*</span></label>
      <div class="input-group bi-loc-group">
        <input type="text" name="city" id="cityInput" class="form-control bi-form-input"
               value="<?= h($pending['city'] ?? '') ?>" placeholder="e.g. Mumbai" required>
        <button type="button" id="detectCityBtn"
                class="btn fw-600 bi-input-group-btn"
                style="background:var(--bi-vanilla);color:var(--bi-hibiscus)"
                title="Detect my district">
          <i class="bi bi-crosshair2" id="detectCityIcon"></i>
          <span class="d-none d-sm-inline" style="font-size:.82rem">Detect</span>
        </button>
      </div>
      <div class="form-text" id="detectCityStatus"><i class="bi bi-info-circle me-1"></i>Auto-fill from GPS</div>
    </div>

    <div class="col-md-3">
      <label class="form-label fw-600">Owner Mobile <span class="text-danger">*</span></label>
      <input type="tel" name="owner_phone" class="form-control bi-form-input"
             value="<?= h($pending['owner_phone'] ?? '') ?>" placeholder="+91…" required>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-600">
        <?= $catSlug === 'beauty-parlour' ? 'Parlour' : ($catSlug === 'makeup-artist' ? 'Applicant' : 'Academy') ?> Email
      </label>
      <input type="email" name="business_email" class="form-control bi-form-input"
             value="<?= h($pending['email'] ?? '') ?>" placeholder="business@example.com">
    </div>

    <!-- Map URL -->
    <div class="col-md-6">
      <label class="form-label fw-600">
        <?= $catSlug === 'beauty-parlour' ? 'Parlour' : ($catSlug === 'makeup-artist' ? 'Applicant' : 'Academy') ?>
        Location (Google Maps)
      </label>
      <input type="hidden" name="lat" id="latInput" value="<?= h($pending['lat'] ?? '') ?>">
      <input type="hidden" name="lng" id="lngInput" value="<?= h($pending['lng'] ?? '') ?>">
      <div class="input-group bi-loc-group">
        <input type="url" name="map_url" id="mapUrlInput" class="form-control bi-form-input"
               value="<?= h($pending['map_url'] ?? '') ?>" placeholder="Paste Google Maps link">
        <button type="button" id="getLocationBtn"
                class="btn fw-600 bi-input-group-btn"
                style="background:var(--bi-hibiscus);color:#fff;font-size:.82rem"
                title="Get GPS coordinates">
          <i class="bi bi-crosshair2" id="getLocationIcon"></i><span>My Location</span>
        </button>
      </div>
      <div id="mapPreview" class="mt-1" style="<?= empty($pending['map_url']) ? 'display:none' : '' ?>">
        <a id="mapPreviewLink" href="<?= safeUrl($pending['map_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm fw-600"
           style="background:var(--bi-vanilla);border:1px solid var(--bi-beauty-bush);color:var(--bi-hibiscus)">
          <i class="bi bi-map me-1"></i>Open in Maps
        </a>
      </div>
      <div class="form-text" id="locationStatus">Paste a Google Maps link or click "My Location"</div>
    </div>

  </div>

  <div class="d-flex justify-content-between mt-4">
    <a href="<?= APP_URL ?>index.php?page=add_listing&step=1" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <button class="btn btn-warning fw-700 px-5" type="submit">
      Next <i class="bi bi-arrow-right ms-1"></i>
    </button>
  </div>
</form>


<!-- ══════════════════════════════════════════════════════════════
     STEP 3  –  Contact & Social  (category-specific)
     ══════════════════════════════════════════════════════════════ -->
<?php elseif ($step === 3): ?>
<h4 class="fw-700 mb-1">
  <i class="bi bi-telephone me-2" style="color:var(--bi-sunglo)"></i>Contact &amp; Social Information
</h4>
<p class="text-muted small mb-4">Step 2 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<form action="<?= APP_URL ?>index.php?page=add_listing&step=3" method="POST" novalidate>
  <?= csrfField() ?>
  <div class="row g-3">

    <?php if ($catSlug !== 'makeup-artist'): /* Parlour & Academy have a separate public phone */ ?>
    <div class="col-md-6">
      <label class="form-label fw-600">
        <?= $catSlug === 'beauty-parlour' ? 'Parlour' : 'Academy' ?> Mobile (Public) <span class="text-danger">*</span>
      </label>
      <input type="tel" name="phone" id="phoneInput" class="form-control bi-form-input"
             value="<?= h($pending['phone'] ?? '') ?>" placeholder="+91 98765 43210" required>
    </div>
    <?php else: ?>
    <!-- MUA: public phone is owner_phone saved in step 2, prefill WhatsApp from it -->
    <input type="hidden" name="phone" value="<?= h($pending['owner_phone'] ?? '') ?>">
    <?php endif; ?>

    <div class="col-md-6">
      <label class="form-label fw-600 d-flex align-items-center justify-content-between">
        <span>WhatsApp Number</span>
        <?php if ($catSlug !== 'makeup-artist'): ?>
        <label class="d-flex align-items-center gap-1 mb-0" style="cursor:pointer;font-size:.8rem;color:var(--bi-muted)">
          <input type="checkbox" id="sameAsPhone" class="form-check-input mt-0"
                 <?= !empty($pending['whatsapp']) && $pending['whatsapp'] === ($pending['phone'] ?? '') ? 'checked' : '' ?>>
          Same as above
        </label>
        <?php else: ?>
        <label class="d-flex align-items-center gap-1 mb-0" style="cursor:pointer;font-size:.8rem;color:var(--bi-muted)">
          <input type="checkbox" id="sameAsPhone" class="form-check-input mt-0"
                 data-source-phone="<?= h($pending['owner_phone'] ?? '') ?>"
                 <?= !empty($pending['whatsapp']) && $pending['whatsapp'] === ($pending['owner_phone'] ?? '') ? 'checked' : '' ?>>
          Same as owner mobile
        </label>
        <?php endif; ?>
      </label>
      <input type="tel" name="whatsapp" id="whatsappInput" class="form-control bi-form-input"
             value="<?= h($pending['whatsapp'] ?? '') ?>" placeholder="+91 98765 43210">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-600"><i class="bi bi-instagram me-1" style="color:#E1306C"></i>Instagram ID</label>
      <div class="input-group">
        <span class="input-group-text">@</span>
        <input type="text" name="instagram" class="form-control bi-form-input"
               value="<?= h($pending['instagram'] ?? '') ?>" placeholder="yourstudio">
      </div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-600"><i class="bi bi-facebook me-1" style="color:#1877F2"></i>Facebook ID</label>
      <div class="input-group">
        <span class="input-group-text">@</span>
        <input type="text" name="facebook" class="form-control bi-form-input"
               value="<?= h($pending['facebook'] ?? '') ?>" placeholder="yourstudio">
      </div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-600"><i class="bi bi-telegram me-1" style="color:#229ED9"></i>Telegram <span class="text-muted fw-400 small">(Optional)</span></label>
      <div class="input-group">
        <span class="input-group-text">@</span>
        <input type="text" name="telegram" class="form-control bi-form-input"
               value="<?= h($pending['telegram'] ?? '') ?>" placeholder="yourstudio">
      </div>
    </div>

    <div class="col-md-6">
      <label class="form-label fw-600"><i class="bi bi-youtube me-1" style="color:#FF0000"></i>YouTube Channel <span class="text-muted fw-400 small">(Optional)</span></label>
      <input type="url" name="youtube" class="form-control bi-form-input"
             value="<?= h($pending['youtube'] ?? '') ?>" placeholder="https://youtube.com/@channel">
    </div>

    <div class="col-md-6">
      <label class="form-label fw-600">
        <?= $catSlug === 'beauty-parlour' ? 'Parlour Working Time' : ($catSlug === 'makeup-artist' ? 'Availability / Working Hours' : 'Academy Office Time') ?>
      </label>
      <input type="text" name="working_hours" class="form-control bi-form-input"
             value="<?= h($pending['working_hours'] ?? '') ?>"
             placeholder="e.g. Mon–Sat 9am–8pm">
    </div>

  </div>

  <div class="d-flex justify-content-between mt-4">
    <a href="<?= APP_URL ?>index.php?page=add_listing&step=2" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <button class="btn btn-warning fw-700 px-5" type="submit">
      Next <i class="bi bi-arrow-right ms-1"></i>
    </button>
  </div>
</form>


<!-- ══════════════════════════════════════════════════════════════
     STEP 4  –  Services & Media  (category-specific)
     ══════════════════════════════════════════════════════════════ -->
<?php elseif ($step === 4): ?>
<h4 class="fw-700 mb-1">
  <i class="bi bi-images me-2" style="color:var(--bi-sunglo)"></i>Services &amp; Media
</h4>
<p class="text-muted small mb-4">Step 3 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<form action="<?= APP_URL ?>index.php?page=add_listing&step=4" method="POST"
      enctype="multipart/form-data" novalidate>
  <?= csrfField() ?>

  <?php $maxPhotos = ($catSlug === 'beauty-academy') ? 3 : 5; ?>

  <div class="row g-4">

    <!-- Services – Parlour only (names only, no price) -->
    <?php if ($catSlug === 'beauty-parlour'): ?>
    <div class="col-12">
      <label class="form-label fw-600">Providing Services <span class="text-danger">*</span></label>
      <p class="text-muted small mt-n2 mb-2">List each service you offer. Pricing is shown on-site separately.</p>
      <div id="servicesContainer">
        <?php
        $existingSvcs = $pending['services'] ?? [['name'=>''],['name'=>'']];
        foreach ($existingSvcs as $svc): ?>
          <div class="d-flex gap-2 mb-2 service-row">
            <input type="text" name="service_name[]" class="form-control bi-form-input"
                   value="<?= h($svc['name']) ?>" placeholder="e.g. Bridal Makeup, Hair Colour…">
            <button type="button" class="btn btn-outline-danger btn-sm remove-service" title="Remove">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" id="addServiceBtn" class="btn btn-outline-secondary btn-sm mt-1">
        <i class="bi bi-plus-circle me-1"></i>Add Service
      </button>
    </div>
    <?php endif; ?>

    <!-- Work Photos -->
    <div class="col-12">
      <label class="form-label fw-600">
        Work-Related Photos
        <span class="text-muted fw-400">(Max <?= $maxPhotos ?>)</span>
      </label>
      <!-- Hidden real file input -->
      <input type="file" name="work_photos[]" id="workPhotosInput"
             class="bi-form-input" accept="image/*" multiple
             data-max-files="<?= $maxPhotos ?>"
             style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none">
      <!-- Styled trigger button -->
      <button type="button" id="workPhotosBtn"
              onclick="document.getElementById('workPhotosInput').click()"
              class="btn btn-outline-secondary">
        <i class="bi bi-plus-circle me-2"></i>Add Photos
      </button>
      <div class="form-text mt-1">JPG/PNG/WebP · Max 3 MB each · Up to <?= $maxPhotos ?> photos</div>
      <!-- Preview strip (rendered by listing_form.js) -->
      <div id="photoPreviewWrap" class="d-flex flex-wrap mt-2" style="gap:6px"></div>

      <!-- Show previously uploaded (with × toggle-remove) -->
      <?php if (!empty($pending['work_photos'])): ?>
        <div class="d-flex flex-wrap gap-2 mt-2" id="existingGalleryPreviews">
          <?php foreach ($pending['work_photos'] as $wp): ?>
            <div data-gallery-card="1" style="position:relative;display:inline-block;width:74px;height:74px;flex-shrink:0;transition:opacity .2s">
              <img src="<?= UPLOAD_URL . h($wp) ?>" alt="Photo"
                   class="rounded border" style="height:74px;width:74px;object-fit:cover;display:block">
              <button type="button"
                      title="Remove this photo"
                      data-remove-photo="<?= h($wp) ?>"
                      data-remove-input="remove_pending_photos[]"
                      style="position:absolute;top:-7px;right:-7px;width:22px;height:22px;border-radius:50%;background:#dc3545;border:2px solid #fff;color:#fff;font-size:13px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;z-index:2">
                &times;
              </button>
            </div>
          <?php endforeach; ?>
        </div>
        <small class="text-muted">Click <strong>&times;</strong> to mark a photo for removal, or add more up to <?= $maxPhotos ?> total.</small>
      <?php endif; ?>
    </div>

    <!-- Work Video -->
    <div class="col-12">
      <label class="form-label fw-600">Work-Related Video <span class="text-muted fw-400">(1 video only)</span></label>
      <input type="file" name="work_video" id="workVideoInput"
             class="form-control bi-form-input" accept="video/*">
      <div class="form-text">MP4/MOV/AVI/WebM · Max 20 MB</div>
      <?php if (!empty($pending['video_path'])): ?>
        <div class="d-flex align-items-center flex-wrap gap-3 mt-1">
          <small class="text-muted">
            <i class="bi bi-camera-video me-1" style="color:var(--bi-sunglo)"></i>
            Current video: <?= h(basename($pending['video_path'])) ?>
          </small>
          <div class="form-check form-check-inline mb-0">
            <input class="form-check-input" type="checkbox" name="remove_pending_video" id="removePendingVideo" value="1">
            <label class="form-check-label small text-danger" for="removePendingVideo">Remove video</label>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Cover Image -->
    <div class="col-md-6">
      <label class="form-label fw-600">Cover Image <span class="text-danger">*</span></label>
      <?php if (!empty($pending['image'])): ?>
        <div class="small text-muted mb-1">Current:</div>
        <img src="<?= UPLOAD_URL . h($pending['image']) ?>" alt="Cover"
             class="img-thumbnail mb-2 d-block" style="max-height:100px">
      <?php endif; ?>
      <input type="file" name="cover_image" class="form-control bi-form-input"
             accept="image/*" id="coverImageInput"
             <?= empty($pending['image']) ? 'required' : 'data-uploaded="1"' ?>>
      <div class="form-text">Landscape image · JPG/PNG/WebP · Max 5 MB</div>
      <div id="coverPreview" class="mt-2"></div>
    </div>

    <!-- Logo / Artist Square Image -->
    <div class="col-md-6">
      <label class="form-label fw-600">
        <?= $catSlug === 'makeup-artist' ? 'Square Photo of the Artist' : 'Logo (Square)' ?>
        <span class="text-danger">*</span>
      </label>
      <?php if (!empty($pending['logo_path'])): ?>
        <div class="small text-muted mb-1">Current:</div>
        <img src="<?= UPLOAD_URL . h($pending['logo_path']) ?>" alt="Logo"
             class="img-thumbnail mb-2 d-block" style="max-height:100px;width:100px;object-fit:cover">
      <?php endif; ?>
      <input type="file" name="logo_image" class="form-control bi-form-input"
             accept="image/*" id="logoImageInput"
             data-label="<?= $catSlug === 'makeup-artist' ? 'Artist Square Photo' : 'Logo' ?>"
             <?= empty($pending['logo_path']) ? 'required' : 'data-uploaded="1"' ?>>
      <div class="form-text">Square image (1:1 ratio) · JPG/PNG/WebP · Max 5 MB</div>
      <div id="logoPreview" class="mt-2"></div>
    </div>

  </div>

  <div class="d-flex justify-content-between mt-4">
    <a href="<?= APP_URL ?>index.php?page=add_listing&step=3" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <button class="btn btn-warning fw-700 px-5" type="submit">
      Review &amp; Pay <i class="bi bi-arrow-right ms-1"></i>
    </button>
  </div>
</form>


<!-- ══════════════════════════════════════════════════════════════
     STEP 5  –  Review & Pay
     ══════════════════════════════════════════════════════════════ -->
<?php elseif ($step === 5): ?>
<h4 class="fw-700 mb-1">
  <i class="bi bi-credit-card me-2" style="color:var(--bi-sunglo)"></i>Review &amp; Pay
</h4>
<p class="text-muted small mb-4">Step 4 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<div class="bi-review-summary mb-4">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Listing Type</label>
      <p class="fw-600 mb-0"><?= h($catName) ?></p>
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
    <?php if ($catSlug === 'beauty-parlour' && !empty($pending['services'])): ?>
    <div class="col-md-6">
      <label class="small fw-700 text-uppercase" style="color:var(--bi-muted)">Services</label>
      <p class="fw-600 mb-0"><?= count($pending['services']) ?> service(s) listed</p>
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

<?php
require_once BASE_PATH . 'models/PricingModel.php';
$pricingModel = new PricingModel();
$priceData = $pricingModel->calculateFinalPrice($_SESSION['applied_coupon_code'] ?? null);
$origPrice = $priceData['original_amount'] / 100;
$finalPrice = $priceData['final_amount'] / 100;
$discount = $priceData['discount'] / 100;
$promoName = $priceData['active_promo_name'];
$couponCode = $priceData['coupon_code'];
?>

<div class="card bg-light border-0 mb-4 bi-price-box">
  <div class="card-body">
    <h5 class="fw-700 mb-3">Payment Summary</h5>
    
    <div class="d-flex justify-content-between mb-2">
      <span class="text-muted"><?= h($priceData['plan_name'] ?? 'Annual Listing') ?></span>
      <span class="fw-600">₹<span id="summaryOrigPrice"><?= number_format($origPrice) ?></span></span>
    </div>

    <div class="d-flex justify-content-between mb-3 text-success" id="summaryDiscountRow" style="<?= $discount > 0 ? '' : 'display:none' ?>">
      <span id="summaryDiscountLabel">
        <?php if ($couponCode) echo 'Coupon (' . h($couponCode) . ')'; elseif ($promoName) echo 'Offer (' . h($promoName) . ')'; else echo 'Discount'; ?>
      </span>
      <span class="fw-600">- ₹<span id="summaryDiscountAmount"><?= number_format($discount) ?></span></span>
    </div>

    <hr>
    
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="fw-700 mb-0">Total Amount</h5>
      <h4 class="fw-800 text-success mb-0" id="summaryFinalPrice" style="color:var(--bi-hibiscus) !important">₹<?= number_format($finalPrice) ?></h4>
    </div>
  </div>
</div>

<!-- Coupon Section -->
<div class="mb-4">
  <label class="form-label fw-600">Have a Coupon Code?</label>
  <div class="input-group">
    <input type="text" id="couponCodeInput" class="form-control" placeholder="Enter code" value="<?= h($couponCode ?? '') ?>">
    <button type="button" class="btn btn-outline-secondary" id="applyCouponBtn">Apply</button>
  </div>
  <div id="couponMessage" class="form-text mt-1"></div>
</div>

<!-- Subscription Declaration -->
<div class="alert alert-warning border-warning mb-4" style="border-left:4px solid var(--bi-sunglo)">
  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="agreeSubscription" required>
    <label class="form-check-label fw-600" for="agreeSubscription">
      I understand that my listing is <strong>subscription-based</strong> and valid for <strong><?= (int)$priceData['duration_days'] ?> days</strong>
      from the date of payment. After expiry, my listing will be automatically deactivated unless renewed.
      I have read the <a href="<?= APP_URL ?>index.php?page=subscription_info" target="_blank">Subscription Terms</a>.
    </label>
  </div>
</div>

<?php if (isEligibleForLocalPaymentBypass()): ?>
<div class="alert alert-info py-2 px-3 mb-4 d-flex align-items-center" style="font-size:0.875rem; border-left: 4px solid var(--bi-sunglo);">
  <i class="bi bi-tools me-2 fs-5 text-primary"></i>
  <div>
    <strong>Localhost Dev Mode:</strong> Payment gateway is bypassed in this environment. Clicking below will instantly simulate payment success.
  </div>
</div>
<?php endif; ?>

<form action="<?= APP_URL ?>index.php?page=checkout" method="POST" id="payForm">
  <?= csrfField() ?>
  <input type="hidden" name="agree_subscription" value="1">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="<?= APP_URL ?>index.php?page=add_listing&step=4" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <div class="text-end">
      <?php
      $isDevBypass = isEligibleForLocalPaymentBypass();
      $isFreeTotal = ((int)($priceData['final_amount'] ?? 0) === 0);
      ?>
      <button class="btn fw-700 btn-lg px-4 px-md-5" type="submit" id="proceedPayBtn" disabled 
              style="background-color:var(--bi-hibiscus); color:white; border:none">
        <i class="bi <?= ($isFreeTotal || $isDevBypass) ? 'bi-check2-circle' : 'bi-lock' ?> me-2" id="proceedPayIcon"></i>
        <span id="proceedPayLabel"><?= $isFreeTotal ? 'Publish Listing Free' : 'Proceed to Pay' ?></span>
        <span id="btnPayAmount" <?= $isFreeTotal ? 'style="display:none"' : '' ?>>₹<?= number_format($finalPrice) ?></span>
        <?= $isDevBypass ? '<span class="badge bg-light text-dark ms-2 small" style="font-size:0.75rem">Dev Mode</span>' : '' ?>
      </button>
      <div id="agreeHint" class="form-text text-muted mt-1">Check the subscription agreement box above to continue.</div>
    </div>
  </div>
</form>

<script>
(function(){
  var cb = document.getElementById('agreeSubscription');
  var btn = document.getElementById('proceedPayBtn');
  var hint = document.getElementById('agreeHint');
  if(cb && btn){
    cb.addEventListener('change', function(){
      btn.disabled = !this.checked;
      if (hint) hint.style.display = this.checked ? 'none' : '';
    });
  }

  // Coupon Logic
  const applyBtn = document.getElementById('applyCouponBtn');
  const couponInput = document.getElementById('couponCodeInput');
  const msgBox = document.getElementById('couponMessage');

  if(couponInput && applyBtn){
    couponInput.addEventListener('keydown', function(e){
      if (e.key === 'Enter') {
        e.preventDefault();
        applyBtn.click();
      }
    });
  }

  if(applyBtn){
    applyBtn.addEventListener('click', function(){
      const code = couponInput.value.trim();
      applyBtn.disabled = true;
      msgBox.className = 'form-text mt-1 text-muted';
      msgBox.innerText = 'Applying...';

      fetch('<?= APP_URL ?>index.php?page=apply_coupon', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'coupon_code=' + encodeURIComponent(code) + '&csrf_token=' + encodeURIComponent('<?= csrfToken() ?>')
      })
      .then(r => r.json())
      .then(res => {
        applyBtn.disabled = false;
        
        if (res.success) {
            msgBox.className = 'form-text mt-1 text-success fw-600';
            msgBox.innerText = res.message;
        } else {
            msgBox.className = 'form-text mt-1 text-danger fw-600';
            msgBox.innerText = res.message;
        }
        
        // Update UI
        let pd = res.priceData;
        let finalAmt = pd.final_amount / 100;
        let disc = pd.discount / 100;
        
        document.getElementById('summaryFinalPrice').innerText = '₹' + finalAmt.toLocaleString('en-IN');
        var payAmtEl = document.getElementById('btnPayAmount');
        var payLabelEl = document.getElementById('proceedPayLabel');
        var payIconEl = document.getElementById('proceedPayIcon');
        if (finalAmt <= 0) {
            if (payLabelEl) payLabelEl.innerText = 'Publish Listing Free';
            if (payAmtEl) payAmtEl.style.display = 'none';
            if (payIconEl) payIconEl.className = 'bi bi-check2-circle me-2';
        } else {
            if (payLabelEl) payLabelEl.innerText = 'Proceed to Pay';
            if (payAmtEl) {
                payAmtEl.style.display = '';
                payAmtEl.innerText = '₹' + finalAmt.toLocaleString('en-IN');
            }
            if (payIconEl) payIconEl.className = 'bi <?= isEligibleForLocalPaymentBypass() ? 'bi-check2-circle' : 'bi-lock' ?> me-2';
        }

        let dRow = document.getElementById('summaryDiscountRow');
        if (disc > 0) {
            dRow.style.display = '';
            document.getElementById('summaryDiscountAmount').innerText = disc.toLocaleString('en-IN');
            
            let label = 'Discount';
            if (pd.applied === 'coupon' && pd.coupon_code) label = 'Coupon (' + pd.coupon_code + ')';
            else if (pd.applied === 'promotion' && pd.active_promo_name) label = 'Offer (' + pd.active_promo_name + ')';
            
            document.getElementById('summaryDiscountLabel').innerText = label;
        } else {
            dRow.style.display = 'none';
        }
      })
      .catch(err => {
        applyBtn.disabled = false;
        msgBox.className = 'form-text mt-1 text-danger';
        msgBox.innerText = 'Network error. Please try again.';
      });
    });
  }
})();
</script>

<?php endif; ?>

          </div><!-- /card-body -->
        </div><!-- /card -->

        <div class="text-center mt-3">
          <form action="<?= APP_URL ?>index.php?page=reset_listing_form" method="POST" class="d-inline"
                onsubmit="return confirm('Start over? This will clear your current draft progress.');">
            <?= csrfField() ?>
            <button type="submit" class="btn btn-link text-muted small text-decoration-none p-0">
              <i class="bi bi-arrow-counterclockwise me-1"></i>Start Over
            </button>
          </form>
        </div>

      </div>
    </div>
  </div>
</section>

<!-- Category picker card styles + JS for file previews -->
<style>
.bi-cat-pick-card{
  display:block;
  border:2px solid var(--bi-beauty-bush);
  border-radius:14px;padding:1.75rem 1.25rem;
  text-align:center;transition:border-color .2s,box-shadow .2s,transform .15s,opacity .15s;
  background:#fff;color:inherit;font:inherit;cursor:pointer;appearance:none;-webkit-appearance:none;
}
.bi-cat-pick-card:hover{border-color:var(--bi-sunglo);box-shadow:0 6px 24px rgba(219,108,124,.18);transform:translateY(-3px);}
.bi-cat-pick-card:focus-visible{outline:3px solid rgba(166,42,96,.35);outline-offset:2px;}
.bi-cat-pick-card.selected{border-color:var(--bi-hibiscus);background:#fdf5f7;box-shadow:0 6px 24px rgba(166,42,96,.18);}
.bi-cat-pick-icon{width:64px;height:64px;border-radius:50%;background:var(--bi-vanilla);display:flex;align-items:center;justify-content:center;font-size:1.75rem;color:var(--bi-sunglo);margin:0 auto;}
.bi-cat-pick-card.selected .bi-cat-pick-icon{background:var(--bi-hibiscus);color:#fff;}
</style>

<?php
$extraFooter = '<script src="' . APP_URL . 'assets/js/city_state.js?v=' . (@filemtime(BASE_PATH . 'assets/js/city_state.js') ?: APP_VERSION) . '"></script>' .
               '<script src="' . APP_URL . 'assets/js/listing_form.js?v=' . (@filemtime(BASE_PATH . 'assets/js/listing_form.js') ?: APP_VERSION) . '"></script>' .
               '<script src="' . APP_URL . 'assets/js/upload-validate.js?v=' . (@filemtime(BASE_PATH . 'assets/js/upload-validate.js') ?: APP_VERSION) . '"></script>';
include BASE_PATH . 'views/partials/footer.php'; ?>
