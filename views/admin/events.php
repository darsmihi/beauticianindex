<?php
// views/admin/events.php – Admin Event Listings
$pageTitle = 'Manage Events';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
 <div class="container-xl">

  <!-- Admin Top Nav -->
  <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

  <div class="row g-4">

    <!-- ── Add Event Form ── -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm" style="border-radius:var(--bi-r-lg)">
        <div class="card-body p-4">
          <h5 class="fw-700 mb-3"><i class="bi bi-calendar-plus me-2 text-warning"></i>Add New Event</h5>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2">
              <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="<?= APP_URL ?>index.php?page=admin_add_event"
                enctype="multipart/form-data">
            <?= csrfField() ?>

            <div class="mb-3">
              <label class="form-label fw-600">Event Name <span class="text-danger">*</span></label>
              <input type="text" name="event_name" class="form-control bi-form-input"
                     placeholder="e.g. Bridal Makeup Workshop" required>
            </div>

            <div class="mb-3">
              <label class="form-label fw-600">Description</label>
              <textarea name="event_description" class="form-control bi-form-input" rows="3"
                        placeholder="Brief details about the event…"></textarea>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label fw-600">Price <span class="text-danger">*</span></label>
                <input type="text" name="event_price" class="form-control bi-form-input"
                       placeholder="₹500 / Free" required>
              </div>
              <div class="col-6">
                <label class="form-label fw-600">Event Date</label>
                <input type="text" name="event_date" class="form-control bi-form-input"
                       placeholder="e.g. 5 Mar 2025">
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-600">Venue</label>
              <input type="text" name="event_venue" class="form-control bi-form-input"
                     placeholder="City / Hall name">
            </div>

            <div class="row g-2 mb-2">
              <div class="col-12 col-sm-6">
                <label class="form-label fw-600">
                  <i class="bi bi-whatsapp me-1" style="color:#25D366"></i>WhatsApp
                </label>
                <input type="url" name="whatsapp" class="form-control bi-form-input"
                       placeholder="https://wa.me/...">
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label fw-600">
                  <i class="bi bi-instagram me-1" style="color:#E1306C"></i>Instagram
                </label>
                <input type="url" name="instagram" class="form-control bi-form-input"
                       placeholder="https://instagram.com/...">
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label fw-600">
                  <i class="bi bi-facebook me-1" style="color:#1877F2"></i>Facebook
                </label>
                <input type="url" name="facebook" class="form-control bi-form-input"
                       placeholder="https://facebook.com/...">
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label fw-600">
                  <i class="bi bi-youtube me-1" style="color:#FF0000"></i>YouTube
                </label>
                <input type="url" name="youtube" class="form-control bi-form-input"
                       placeholder="https://youtube.com/@channel">
              </div>
            </div>

            <!-- Other Social Media (Dynamic) -->
            <div class="card border-0 bg-light rounded-3 p-3 mb-3">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <label class="form-label fw-700 mb-0" style="font-size:.85rem">
                  <i class="bi bi-plus-square me-1 text-warning"></i>Other Social Media
                </label>
                <button type="button" id="addEvSocialBtn" class="btn btn-outline-warning btn-sm py-0 px-2">
                  <i class="bi bi-plus-circle me-1"></i>Add More
                </button>
              </div>
              <div id="evOtherSocialsContainer">
                <div class="row g-1 mb-1 ev-social-row align-items-center">
                  <div class="col-5">
                    <input type="text" name="social_platform[]" class="form-control form-control-sm"
                           placeholder="Platform">
                  </div>
                  <div class="col-6">
                    <input type="url" name="social_url[]" class="form-control form-control-sm"
                           placeholder="https://...">
                  </div>
                  <div class="col-1 text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 remove-ev-social" title="Remove">
                      <i class="bi bi-x-lg"></i>
                    </button>
                  </div>
                </div>
              </div>
              <p class="text-muted mb-0 mt-1" style="font-size:.75rem">
                Leave both fields empty to skip a row.
              </p>
            </div>

            <div class="mb-3">
              <label class="form-label fw-600">Registration / Info Link <span class="text-danger">*</span></label>
              <input type="url" name="event_link" class="form-control bi-form-input"
                     placeholder="https://…" required>
            </div>

            <div class="mb-3">
              <label class="form-label fw-600">Event Banner Image</label>
              <input type="file" name="event_image" class="form-control bi-form-input"
                     accept="image/*">
            </div>

            <div class="mb-3">
              <label class="form-label fw-600">Sort Order</label>
              <input type="number" name="sort_order" class="form-control bi-form-input"
                     value="0" min="0">
            </div>

            <button class="btn btn-warning w-100 fw-700" type="submit">
              <i class="bi bi-plus-lg me-1"></i> Add Event
            </button>
          </form>
        </div>
      </div>
    </div>

    <script>
    (function () {
      function newEvSocialRow() {
        var row = document.createElement('div');
        row.className = 'row g-1 mb-1 ev-social-row align-items-center';
        row.innerHTML = '<div class="col-5"><input type="text" name="social_platform[]" class="form-control form-control-sm" placeholder="Platform"></div>'
          + '<div class="col-6"><input type="url" name="social_url[]" class="form-control form-control-sm" placeholder="https://..."></div>'
          + '<div class="col-1 text-center"><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 remove-ev-social" title="Remove"><i class="bi bi-x-lg"></i></button></div>';
        return row;
      }
      var addBtn = document.getElementById('addEvSocialBtn');
      if (addBtn) {
        addBtn.addEventListener('click', function () {
          document.getElementById('evOtherSocialsContainer').appendChild(newEvSocialRow());
        });
      }
      var container = document.getElementById('evOtherSocialsContainer');
      if (container) {
        container.addEventListener('click', function (e) {
          var btn = e.target.closest('.remove-ev-social');
          if (!btn) return;
          var rows = this.querySelectorAll('.ev-social-row');
          if (rows.length > 1) {
            btn.closest('.ev-social-row').remove();
          } else {
            btn.closest('.ev-social-row').querySelectorAll('input').forEach(function(i){ i.value = ''; });
          }
        });
      }
    })();
    </script>

    <!-- ── Events List ── -->
    <div class="col-lg-8">
      <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-3">
        <h5 class="fw-700 mb-0"><i class="bi bi-calendar2-week me-2 text-warning"></i>All Events (<?= count($events) ?>)</h5>
        
        <div class="bg-white px-3 py-2 rounded-pill shadow-sm border d-flex align-items-center gap-3">
          <?php 
            require_once BASE_PATH . 'models/SettingsModel.php';
            $homeEventsEnabled = (int)(new SettingsModel())->get('home_events_enabled', '1');
          ?>
          <span class="fw-600 small text-muted"><i class="bi bi-house-door me-1"></i>Home Page Display:</span>
          <form method="POST" action="<?= APP_URL ?>index.php?page=admin_toggle_home_events" class="form-check form-switch m-0 p-0 d-flex align-items-center">
            <?= csrfField() ?>
            <input class="form-check-input m-0 fs-5 mt-0 shadow-none border-secondary" style="cursor:pointer" type="checkbox" id="homeEventToggle" role="switch" <?= $homeEventsEnabled ? 'checked' : '' ?> onchange="this.form.submit();">
          </form>
        </div>
      </div>

      <?php if (empty($events)): ?>
        <div class="alert alert-info">No events yet. Add one using the form.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>Event</th>
                <th>Price</th>
                <th>Date</th>
                <th>Link</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <?php if ($ev['image']): ?>
                      <img src="<?= UPLOAD_URL . h($ev['image']) ?>" alt=""
                           style="width:44px;height:44px;object-fit:cover;border-radius:var(--bi-r-sm)">
                    <?php else: ?>
                      <div style="width:44px;height:44px;background:var(--bi-vanilla);border-radius:var(--bi-r-sm);display:flex;align-items:center;justify-content:center">
                        <i class="bi bi-calendar-event text-muted"></i>
                      </div>
                    <?php endif; ?>
                    <div>
                      <div class="fw-600"><?= h($ev['name']) ?></div>
                      <?php if ($ev['venue']): ?>
                        <small class="text-muted"><?= h($ev['venue']) ?></small>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td><span class="badge rounded-pill" style="background:var(--bi-hibiscus)"><?= h($ev['price']) ?></span></td>
                <td><small><?= h($ev['event_date'] ?? '—') ?></small></td>
                <td>
                  <?php if ($ev['event_link']): ?>
                    <a href="<?= safeUrl($ev['event_link']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" rel="noopener noreferrer">
                      <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                  <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                  <form method="POST" action="<?= APP_URL ?>index.php?page=admin_toggle_event" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$ev['event_id'] ?>">
                    <button type="submit"
                            class="badge rounded-pill border-0"
                            style="cursor:pointer;background:<?= $ev['status'] ? 'var(--bi-hibiscus)' : '#adb5bd' ?>">
                      <?= $ev['status'] ? 'Active' : 'Hidden' ?>
                    </button>
                  </form>
                </td>
                <td class="text-end">
                  <div class="btn-group btn-group-sm">
                    <a href="<?= APP_URL ?>index.php?page=admin_edit_event&id=<?= $ev['event_id'] ?>" 
                       class="btn btn-outline-primary" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <form method="POST" action="<?= APP_URL ?>index.php?page=admin_delete_event"
                          onsubmit="return confirm('Delete this event?')" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= $ev['event_id'] ?>">
                      <button class="btn btn-outline-danger" type="submit" title="Delete">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div><!-- /row -->
 </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
