<?php
// =============================================================================
// views/partials/wizard_step_fields.php
// Shared Steps 1-4 listing wizard forms used by BOTH the public Add Listing
// wizard and the Admin Client Onboarding wizard.
//
// Expects:
//   int    $step
//   array  $pending
//   string $catSlug
//   string $catName
//   array  $indianStates (defaults to INDIAN_STATES)
//   string $wizardPostBase (default: APP_URL . 'index.php?page=add_listing&step=')
//   string $wizardGetBase  (default: APP_URL . 'index.php?page=add_listing&step=')
//   string $step4NextLabel (default: 'Review & Pay')
// =============================================================================

$indianStates   = $indianStates   ?? INDIAN_STATES;
$wizardPostBase = $wizardPostBase ?? (APP_URL . 'index.php?page=add_listing&step=');
$wizardGetBase  = $wizardGetBase  ?? (APP_URL . 'index.php?page=add_listing&step=');
$step4NextLabel = $step4NextLabel ?? 'Review & Pay';
?>

<?php if ($step === 1): ?>
<!-- ══════════════════════════════════════════════════════════════
     STEP 1  –  Category Picker
     ══════════════════════════════════════════════════════════════ -->
<h4 class="fw-700 mb-4"><i class="bi bi-grid me-2" style="color:var(--bi-sunglo)"></i>What would you like to list?</h4>
<form action="<?= h($wizardPostBase . '1') ?>" method="POST" id="catPickForm" data-no-global-loader>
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


<?php elseif ($step === 2): ?>
<!-- ══════════════════════════════════════════════════════════════
     STEP 2  –  Basic Details  (category-specific)
     ══════════════════════════════════════════════════════════════ -->
<h4 class="fw-700 mb-1">
  <i class="bi bi-info-circle me-2" style="color:var(--bi-sunglo)"></i>
  <?php
  if ($catSlug === 'beauty-parlour') echo 'Parlour Basic Details';
  elseif ($catSlug === 'makeup-artist') echo 'Makeup Artist Basic Details';
  else echo 'Academy Basic Details';
  ?>
</h4>
<p class="text-muted small mb-4">Step 1 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<form action="<?= h($wizardPostBase . '2') ?>" method="POST" novalidate>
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

    <div class="col-12">
      <label class="form-label fw-600">About Your Business <span class="text-muted fw-400 small">(Optional)</span></label>
      <textarea name="description" class="form-control bi-form-input" rows="3"
                placeholder="Tell customers about your studio, expertise, brands used, or academy courses…"><?= h($pending['description'] ?? '') ?></textarea>
    </div>

  </div>

  <div class="d-flex justify-content-between mt-4">
    <a href="<?= h($wizardGetBase . '1') ?>" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <button class="btn btn-warning fw-700 px-5" type="submit">
      Next <i class="bi bi-arrow-right ms-1"></i>
    </button>
  </div>
</form>


<?php elseif ($step === 3): ?>
<!-- ══════════════════════════════════════════════════════════════
     STEP 3  –  Contact & Social  (category-specific)
     ══════════════════════════════════════════════════════════════ -->
<h4 class="fw-700 mb-1">
  <i class="bi bi-telephone me-2" style="color:var(--bi-sunglo)"></i>Contact &amp; Social Information
</h4>
<p class="text-muted small mb-4">Step 2 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<form action="<?= h($wizardPostBase . '3') ?>" method="POST" novalidate>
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
      <label class="form-label fw-600"><i class="bi bi-globe me-1" style="color:var(--bi-hibiscus)"></i>Website URL <span class="text-muted fw-400 small">(Optional)</span></label>
      <input type="url" name="website" class="form-control bi-form-input"
             value="<?= h($pending['website'] ?? '') ?>" placeholder="https://yourwebsite.com">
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
    <a href="<?= h($wizardGetBase . '2') ?>" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <button class="btn btn-warning fw-700 px-5" type="submit">
      Next <i class="bi bi-arrow-right ms-1"></i>
    </button>
  </div>
</form>


<?php elseif ($step === 4): ?>
<!-- ══════════════════════════════════════════════════════════════
     STEP 4  –  Services & Media  (category-specific)
     ══════════════════════════════════════════════════════════════ -->
<h4 class="fw-700 mb-1">
  <i class="bi bi-images me-2" style="color:var(--bi-sunglo)"></i>Services &amp; Media
</h4>
<p class="text-muted small mb-4">Step 3 of 4 &nbsp;·&nbsp; <?= h($catName) ?> Listing</p>

<form action="<?= h($wizardPostBase . '4') ?>" method="POST"
      enctype="multipart/form-data" novalidate>
  <?= csrfField() ?>

  <?php $maxPhotos = defined('MAX_WORK_PHOTOS') ? MAX_WORK_PHOTOS : 8; ?>

  <div class="row g-4">

    <!-- Services / Packages / Courses (Parlour required; optional for Artist & Academy) -->
    <?php
      $svcRequired = ($catSlug === 'beauty-parlour');
      $svcTitle = $catSlug === 'beauty-parlour'
          ? 'Providing Services'
          : ($catSlug === 'makeup-artist' ? 'Services &amp; Packages' : 'Courses &amp; Programs');
      $svcPlaceholder = $catSlug === 'beauty-academy'
          ? 'e.g. Bridal Course, Hair Styling Diploma…'
          : 'e.g. Bridal Makeup, Hair Colour…';
    ?>
    <div class="col-12">
      <label class="form-label fw-600">
        <?= $svcTitle ?>
        <?= $svcRequired ? '<span class="text-danger">*</span>' : '<span class="text-muted fw-400 small">(Optional)</span>' ?>
      </label>
      <p class="text-muted small mt-n2 mb-2">List each service/package and optional starting price (₹).</p>
      <div id="servicesContainer" data-services-required="<?= $svcRequired ? '1' : '0' ?>">
        <?php
        $existingSvcs = !empty($pending['services']) ? $pending['services'] : [['name' => '', 'price' => '']];
        foreach ($existingSvcs as $svc):
          $sName  = $svc['name'] ?? ($svc['service_name'] ?? '');
          $sPrice = $svc['price'] ?? '';
        ?>
          <div class="row g-2 mb-2 service-row">
            <div class="col-8">
              <input type="text" name="service_name[]" class="form-control bi-form-input"
                     value="<?= h($sName) ?>" placeholder="<?= h($svcPlaceholder) ?>">
            </div>
            <div class="col-3">
              <div class="input-group">
                <span class="input-group-text">₹</span>
                <input type="number" name="service_price[]" class="form-control bi-form-input"
                       value="<?= h((string)$sPrice) ?>" placeholder="Price">
              </div>
            </div>
            <div class="col-1">
              <button type="button" class="btn btn-outline-danger btn-sm remove-service" title="Remove">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" id="addServiceBtn" class="btn btn-outline-secondary btn-sm mt-1">
        <i class="bi bi-plus-circle me-1"></i>Add Service
      </button>
    </div>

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
             class="form-control bi-form-input" accept="video/mp4,video/quicktime,video/x-msvideo,video/mpeg,video/webm,.mp4,.mov,.avi,.mpeg,.webm">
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
        <?php
          $pendingCoverFrame = biCoverFrameData($pending['image']);
          $pendingCoverMode  = ($pendingCoverFrame['mode'] ?? 'landscape') === 'stage' ? 'is-cover-stage' : 'is-cover-landscape';
        ?>
        <div class="small text-muted mb-1">Current 16:9 cover framing:</div>
        <div class="bi-cover-upload-preview mb-2">
          <div class="bi-cover-frame <?= $pendingCoverMode ?> rounded border" data-cover-frame="1">
            <img src="<?= h($pendingCoverFrame['src']) ?>" alt="" class="bi-cover-ambient" aria-hidden="true" decoding="async">
            <img src="<?= h($pendingCoverFrame['src']) ?>" alt="Cover" class="bi-cover-fg" decoding="async">
          </div>
        </div>
      <?php endif; ?>
      <input type="file" name="cover_image" class="form-control bi-form-input"
             accept="image/*" id="coverImageInput"
             <?= empty($pending['image']) ? 'required' : 'data-uploaded="1"' ?>>
      <div class="form-text">Recommended: 16:9 landscape · Square/portrait posters auto-fit safely · JPG/PNG/WebP · Max 5 MB</div>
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
    <a href="<?= h($wizardGetBase . '3') ?>" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
    <button class="btn btn-warning fw-700 px-5" type="submit">
      <?= h($step4NextLabel) ?> <i class="bi bi-arrow-right ms-1"></i>
    </button>
  </div>
</form>
<?php endif; ?>
