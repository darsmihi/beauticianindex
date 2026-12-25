<?php
// views/dashboard/edit_listing.php
$pageTitle  = 'Edit Listing';
include BASE_PATH . 'views/partials/header.php';
$l = $listing;

$gallery = !empty($l['gallery']) ? json_decode($l['gallery'], true) : [];
$gallery = is_array($gallery) ? $gallery : [];

$indianStates = INDIAN_STATES;
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
      <a href="<?= APP_URL ?>index.php?page=dashboard" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Dashboard
      </a>
      <h2 class="fw-800 fs-4 mb-0">Edit Listing</h2>
      <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($l['slug']) ?>"
         class="btn btn-outline-primary btn-sm ms-auto" target="_blank">
        <i class="bi bi-eye me-1"></i>View Live
      </a>
    </div>

    <?php if (!empty($formErrors)): ?>
      <div class="alert alert-danger mb-3">
        <ul class="mb-0 ps-3"><?php foreach ($formErrors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>

    <form action="<?= APP_URL ?>index.php?page=edit_listing&id=<?= (int)$l['listing_id'] ?>"
          method="POST" enctype="multipart/form-data" novalidate>
      <?= csrfField() ?>

      <div class="row g-4">

        <!-- LEFT COLUMN -->
        <div class="col-lg-8">

          <!-- Basic Info -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-info-circle me-2 text-warning"></i>Basic Information</h5>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-600">Business Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" class="form-control bi-form-input"
                         value="<?= h($l['name']) ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Display Name on Site</label>
                  <input type="text" name="display_name" class="form-control bi-form-input"
                         value="<?= h($l['display_name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Owner / Applicant Name</label>
                  <input type="text" name="applicant_name" class="form-control bi-form-input"
                         value="<?= h($l['applicant_name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Specialization</label>
                  <input type="text" name="specialization" class="form-control bi-form-input"
                         value="<?= h($l['specialization'] ?? '') ?>"
                         placeholder="e.g. Bridal, Hair Colour">
                </div>
                <div class="col-12">
                  <label class="form-label fw-600">Description</label>
                  <textarea name="description" class="form-control bi-form-input" rows="4"><?= h($l['description'] ?? '') ?></textarea>
                </div>
              </div>
            </div>
          </div>

          <!-- Contact -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-telephone me-2 text-warning"></i>Contact Details</h5>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-600">Public Phone <span class="text-danger">*</span></label>
                  <input type="tel" name="phone" class="form-control bi-form-input"
                         value="<?= h($l['phone'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">WhatsApp</label>
                  <input type="tel" name="whatsapp" class="form-control bi-form-input"
                         value="<?= h($l['whatsapp'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Owner Mobile <span class="text-muted fw-400 small">(Account)</span></label>
                  <input type="tel" name="owner_phone" class="form-control bi-form-input"
                         value="<?= h($l['owner_phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Email</label>
                  <input type="email" name="email" class="form-control bi-form-input"
                         value="<?= h($l['email'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Website</label>
                  <input type="url" name="website" class="form-control bi-form-input"
                         value="<?= h($l['website'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Working Hours</label>
                  <input type="text" name="working_hours" class="form-control bi-form-input"
                         value="<?= h($l['working_hours'] ?? '') ?>" placeholder="e.g. Mon–Sat 9am–8pm">
                </div>
              </div>
            </div>
          </div>

          <!-- Social Links -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-share me-2 text-warning"></i>Social Links</h5>
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label fw-600"><i class="bi bi-instagram me-1" style="color:#E1306C"></i>Instagram</label>
                  <div class="input-group">
                    <span class="input-group-text">@</span>
                    <input type="text" name="instagram" class="form-control bi-form-input"
                           value="<?= h($l['instagram'] ?? '') ?>" placeholder="yourstudio">
                  </div>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-600"><i class="bi bi-facebook me-1" style="color:#1877F2"></i>Facebook</label>
                  <div class="input-group">
                    <span class="input-group-text">@</span>
                    <input type="text" name="facebook" class="form-control bi-form-input"
                           value="<?= h($l['facebook'] ?? '') ?>" placeholder="yourstudio">
                  </div>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-600"><i class="bi bi-telegram me-1" style="color:#229ED9"></i>Telegram</label>
                  <div class="input-group">
                    <span class="input-group-text">@</span>
                    <input type="text" name="telegram" class="form-control bi-form-input"
                           value="<?= h($l['telegram'] ?? '') ?>" placeholder="handle">
                  </div>
                </div>
                <div class="col-md-12">
                  <label class="form-label fw-600"><i class="bi bi-youtube me-1" style="color:#FF0000"></i>YouTube Channel</label>
                  <input type="url" name="youtube" class="form-control bi-form-input"
                         value="<?= h($l['youtube'] ?? '') ?>" placeholder="https://youtube.com/@channel">
                </div>
              </div>
            </div>
          </div>

          <!-- Location -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-geo-alt me-2 text-warning"></i>Location</h5>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label fw-600">Address <span class="text-danger">*</span></label>
                  <input type="text" name="address" class="form-control bi-form-input"
                         value="<?= h($l['address'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-600">State</label>
                  <?php
                    $savedState = trim((string)($l['state'] ?? ''));
                    $stateMatched = false;
                  ?>
                  <select name="state" class="form-select bi-form-input">
                    <option value="">Select state…</option>
                    <?php foreach ($indianStates as $st):
                      $isSel = strcasecmp($savedState, $st) === 0 || strcasecmp(str_replace('&', 'and', $savedState), $st) === 0;
                      if ($isSel) $stateMatched = true;
                    ?>
                      <option value="<?= h($st) ?>" <?= $isSel ? 'selected' : '' ?>>
                        <?= h($st) ?>
                      </option>
                    <?php endforeach; ?>
                    <?php if ($savedState !== '' && !$stateMatched): ?>
                      <option value="<?= h($savedState) ?>" selected><?= h($savedState) ?></option>
                    <?php endif; ?>
                  </select>
                </div>
                <div class="col-md-8">
                  <label class="form-label fw-600">District / City <span class="text-danger">*</span></label>
                  <div class="input-group bi-loc-group">
                    <input type="text" name="city" id="cityInput" class="form-control bi-form-input"
                           value="<?= h($l['city'] ?? '') ?>" placeholder="Type or select district…" required>
                    <button type="button" id="detectCityBtn"
                            class="btn fw-600 bi-input-group-btn"
                            style="background:var(--bi-vanilla);color:var(--bi-hibiscus)"
                            title="Detect my district">
                      <i class="bi bi-crosshair2" id="detectCityIcon"></i>
                      <span class="d-none d-sm-inline" style="font-size:.82rem">Detect</span>
                    </button>
                  </div>
                  <div class="form-text" id="detectCityStatus">Select state, choose district, or click Detect</div>
                </div>
                <div class="col-md-12">
                  <label class="form-label fw-600">Google Maps Link</label>
                  <div class="input-group bi-loc-group">
                    <input type="url" name="map_url" id="mapUrlInput" class="form-control bi-form-input"
                           value="<?= h($l['map_url'] ?? '') ?>" placeholder="Paste Google Maps link or use GPS">
                    <button type="button" id="getLocationBtn"
                            class="btn fw-600 bi-input-group-btn"
                            style="background:var(--bi-hibiscus);color:#fff;font-size:.82rem"
                            title="Use current GPS location">
                      <i class="bi bi-crosshair2" id="getLocationIcon"></i><span>My Location</span>
                    </button>
                  </div>
                  <div id="mapPreview" class="mt-1" style="<?= empty($l['map_url']) ? 'display:none' : '' ?>">
                    <a id="mapPreviewLink" href="<?= safeUrl($l['map_url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer"
                       class="small text-decoration-none fw-600" style="color:var(--bi-hibiscus)">
                      <i class="bi bi-map me-1"></i>Preview Map
                    </a>
                  </div>
                  <div class="form-text" id="locationStatus"></div>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Latitude</label>
                  <input type="number" step="any" name="lat" id="latInput" class="form-control bi-form-input"
                         value="<?= h($l['lat'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-600">Longitude</label>
                  <input type="number" step="any" name="lng" id="lngInput" class="form-control bi-form-input"
                         value="<?= h($l['lng'] ?? '') ?>">
                </div>
              </div>
            </div>
          </div>

          <!-- Services -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-list-check me-2 text-warning"></i>Services</h5>
              <div id="servicesContainer">
                <?php
                $existingServices = !empty($services) ? $services : [['service_name'=>'','price'=>'']];
                foreach ($existingServices as $svc): ?>
                <div class="row g-2 mb-2 service-row">
                  <div class="col-8">
                    <input type="text" name="service_name[]" class="form-control bi-form-input"
                           placeholder="Service name" value="<?= h($svc['service_name'] ?? '') ?>">
                  </div>
                  <div class="col-3">
                    <div class="input-group">
                      <span class="input-group-text">₹</span>
                      <input type="number" name="service_price[]" class="form-control bi-form-input"
                             placeholder="Price" value="<?= h($svc['price'] ?? '') ?>">
                    </div>
                  </div>
                  <div class="col-1">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-service">
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
              <button type="button" id="addServiceBtn" class="btn btn-outline-success btn-sm mt-2">
                <i class="bi bi-plus-circle me-1"></i>Add Service
              </button>
            </div>
          </div>

        </div><!-- /col-lg-8 -->

        <!-- RIGHT COLUMN -->
        <div class="col-lg-4">

          <!-- Cover Image -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-image me-2 text-warning"></i>Cover Image</h5>
              <?php if (!empty($l['image'])): ?>
                <?php
                  $editCoverFrame = biCoverFrameData($l['image']);
                  $editCoverMode  = ($editCoverFrame['mode'] ?? 'landscape') === 'stage' ? 'is-cover-stage' : 'is-cover-landscape';
                ?>
                <div class="bi-cover-frame <?= $editCoverMode ?> rounded border mb-2" data-cover-frame="1">
                  <img src="<?= h($editCoverFrame['src']) ?>" alt="" class="bi-cover-ambient" aria-hidden="true" decoding="async">
                  <img src="<?= h($editCoverFrame['src']) ?>" class="bi-cover-fg" alt="Cover" decoding="async">
                </div>
                <small class="text-muted d-block mb-2">Upload new to replace (shown as 16:9 cross-device frame).</small>
              <?php endif; ?>
              <input type="file" name="listing_image" id="coverImageInput" class="form-control" accept="image/*">
              <div class="form-text">Recommended: 16:9 landscape · Posters auto-fit safely · JPG/PNG/WebP · Max 5 MB</div>
              <div id="coverPreview" class="mt-2"></div>
            </div>
          </div>

          <!-- Logo -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-badge me-2 text-warning"></i>Logo / Photo</h5>
              <?php if (!empty($l['logo'])): ?>
                <img src="<?= UPLOAD_URL . h($l['logo']) ?>"
                     class="img-fluid rounded-circle mb-3 border" style="width:80px;height:80px;object-fit:cover" alt="Logo">
                <small class="text-muted d-block mb-2">Upload new to replace.</small>
              <?php endif; ?>
              <input type="file" name="logo_image" class="form-control" accept="image/*">
              <div class="form-text">Square image · JPG/PNG/WebP · Max 5 MB</div>
            </div>
          </div>

          <!-- Work Gallery (editable) -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-images me-2 text-warning"></i>Work Gallery</h5>
              <?php if (!empty($gallery)): ?>
                <p class="text-muted small mb-2">Click <strong>&times;</strong> on a photo to mark it for removal (click again to undo). Save Changes to apply.</p>
                <div class="d-flex flex-wrap gap-2 mb-3" id="existingGalleryPreviews">
                  <?php foreach ($gallery as $g): ?>
                    <div id="gp-<?= h(md5($g)) ?>" data-gallery-card="1" style="position:relative;display:inline-block;width:90px;height:90px;flex-shrink:0;transition:opacity .25s">
                      <img src="<?= UPLOAD_URL . h($g) ?>"
                           style="width:90px;height:90px;object-fit:cover;border-radius:10px;border:2px solid #e9ecef;display:block"
                           alt="gallery photo">
                      <button type="button"
                              title="Remove this photo"
                              data-remove-photo="<?= h($g) ?>"
                              data-remove-input="remove_photos[]"
                              style="position:absolute;top:-7px;right:-7px;width:22px;height:22px;border-radius:50%;background:#dc3545;border:2px solid #fff;color:#fff;font-size:13px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;z-index:2">
                        &times;
                      </button>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php $maxPhotos = defined('MAX_WORK_PHOTOS') ? MAX_WORK_PHOTOS : 8; ?>
              <label class="form-label fw-600 small mb-1">Add new photos</label>
              <!-- Hidden real file input -->
              <input type="file" name="work_photos[]" id="workPhotosInput"
                     accept="image/*" multiple data-max-files="<?= $maxPhotos ?>"
                     style="position:absolute;width:1px;height:1px;opacity:0;pointer-events:none">
              <!-- Styled trigger button -->
              <button type="button" id="workPhotosBtn"
                      onclick="document.getElementById('workPhotosInput').click()"
                      class="btn btn-outline-secondary btn-sm d-block">
                <i class="bi bi-plus-circle me-2"></i>Add Photos
              </button>
              <div class="form-text mt-1">JPG/PNG/WebP · Max 3 MB · Up to <span id="galleryLimitLabel"><?= $maxPhotos ?></span> total</div>
              <!-- New-file preview strip rendered by listing_form.js -->
              <div id="photoPreviewWrap" class="d-flex flex-wrap mt-2" style="gap:6px"></div>

            </div>
          </div>

          <!-- Work Video (editable) -->
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <h5 class="fw-700 mb-3"><i class="bi bi-camera-video me-2 text-warning"></i>Work Video</h5>
              <?php if (!empty($l['video_path'])): ?>
                <div class="bi-video-wrap bi-video-wrap--sm">
                  <video controls class="bi-video-player rounded mb-2">
                    <source src="<?= UPLOAD_URL . h($l['video_path']) ?>">
                  </video>
                </div>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                  <small class="text-muted">Upload new video below to <strong>replace</strong>.</small>
                  <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="checkbox" name="remove_video" id="removeListingVideo" value="1">
                    <label class="form-check-label small text-danger" for="removeListingVideo">Remove video</label>
                  </div>
                </div>
              <?php endif; ?>
              <input type="file" name="listing_video" class="form-control" accept="video/mp4,video/quicktime,video/x-msvideo,video/mpeg,video/webm,.mp4,.mov,.avi,.mpeg,.webm">
              <div class="form-text">MP4/MOV/AVI/WebM · Max 20 MB</div>
            </div>
          </div>

          <!-- Save -->
          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-warning fw-700">
              <i class="bi bi-save me-2"></i>Save Changes
            </button>
            <a href="<?= APP_URL ?>index.php?page=dashboard" class="btn btn-outline-secondary">Cancel</a>
          </div>

        </div><!-- /col-lg-4 -->
      </div><!-- /row -->
    </form>
  </div>
</section>

<?php
$extraFooter = '<script src="' . APP_URL . 'assets/js/city_state.js?v=' . (@filemtime(BASE_PATH . 'assets/js/city_state.js') ?: APP_VERSION) . '"></script>' .
               '<script src="' . APP_URL . 'assets/js/listing_form.js?v=' . (@filemtime(BASE_PATH . 'assets/js/listing_form.js') ?: APP_VERSION) . '"></script>' .
               '<script src="' . APP_URL . 'assets/js/upload-validate.js?v=' . (@filemtime(BASE_PATH . 'assets/js/upload-validate.js') ?: APP_VERSION) . '"></script>' .
               '<script src="' . APP_URL . 'assets/js/video-orient.js?v=' . (@filemtime(BASE_PATH . 'assets/js/video-orient.js') ?: APP_VERSION) . '"></script>';
include BASE_PATH . 'views/partials/footer.php';
?>
