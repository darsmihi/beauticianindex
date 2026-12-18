<?php
// views/admin/add_listing.php  (Admin adds Shops / Events entries)
$pageTitle = 'Admin – Add Listing';
include BASE_PATH . 'views/partials/header.php';
$formErrors = $_SESSION['form_errors'] ?? []; unset($_SESSION['form_errors']);
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <h2 class="fw-800 fs-4 mb-4">Add Listing (Admin)</h2>

    <?php if (!empty($formErrors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
          <?php foreach ($formErrors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <form action="<?= APP_URL ?>index.php?page=admin_add_listing" method="POST"
              enctype="multipart/form-data" novalidate>
          <?= csrfField() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-600">Category <span class="text-danger">*</span></label>
              <select name="category_id" class="form-select bi-form-input" required>
                <option value="">Select…</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int)$cat['category_id'] ?>"><?= h($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-600">Business Name <span class="text-danger">*</span></label>
              <input type="text" name="listing_name" class="form-control bi-form-input" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-600">Description</label>
              <textarea name="description" class="form-control bi-form-input" rows="3"></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-600">Phone</label>
              <input type="tel" name="phone" class="form-control bi-form-input">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-600">WhatsApp</label>
              <input type="tel" name="whatsapp" class="form-control bi-form-input">
            </div>
            <div class="col-12">
              <label class="form-label fw-600">Address</label>
              <input type="text" name="address" class="form-control bi-form-input">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-600">City</label>
              <input type="text" name="city" class="form-control bi-form-input">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-600">Working Hours</label>
              <input type="text" name="working_hours" class="form-control bi-form-input"
                     placeholder="e.g. Mon–Sat 9am–8pm">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-600">Business Email</label>
              <input type="email" name="business_email" class="form-control bi-form-input">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-600">Website</label>
              <input type="url" name="website" class="form-control bi-form-input">
            </div>

            <!-- Social Links -->
            <div class="col-12">
              <hr class="my-1">
              <label class="form-label fw-700"><i class="bi bi-share me-2 text-warning"></i>Social Links</label>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-600"><i class="bi bi-instagram me-1" style="color:#E1306C"></i>Instagram</label>
              <div class="input-group"><span class="input-group-text">@</span>
                <input type="text" name="instagram" class="form-control bi-form-input" placeholder="handle">
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-600"><i class="bi bi-facebook me-1" style="color:#1877F2"></i>Facebook</label>
              <div class="input-group"><span class="input-group-text">@</span>
                <input type="text" name="facebook" class="form-control bi-form-input" placeholder="handle">
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-600"><i class="bi bi-telegram me-1" style="color:#229ED9"></i>Telegram</label>
              <div class="input-group"><span class="input-group-text">@</span>
                <input type="text" name="telegram" class="form-control bi-form-input" placeholder="handle">
              </div>
            </div>
            <div class="col-12">
              <label class="form-label fw-600"><i class="bi bi-youtube me-1" style="color:#FF0000"></i>YouTube Channel</label>
              <input type="url" name="youtube" class="form-control bi-form-input"
                     placeholder="https://youtube.com/@channel">
            </div>

            <div class="col-12">
              <hr class="my-1">
              <label class="form-label fw-600">Cover Image</label>
              <input type="file" name="listing_image" class="form-control" accept="image/*">
            </div>

            <!-- Services -->
            <div class="col-12">
              <label class="form-label fw-600">Services</label>
              <div id="servicesContainer">
                <div class="row g-2 mb-2 service-row">
                  <div class="col-8"><input type="text" name="service_name[]" class="form-control bi-form-input" placeholder="Service name"></div>
                  <div class="col-3"><div class="input-group"><span class="input-group-text">₹</span><input type="number" name="service_price[]" class="form-control bi-form-input" placeholder="Price"></div></div>
                  <div class="col-1"><button type="button" class="btn btn-outline-danger btn-sm remove-service"><i class="bi bi-trash"></i></button></div>
                </div>
              </div>
              <button type="button" id="addServiceBtn" class="btn btn-outline-success btn-sm mt-2">
                <i class="bi bi-plus-circle me-1"></i>Add Service
              </button>
            </div>
          </div>

          <div class="mt-4">
            <button class="btn btn-warning fw-700 px-5" type="submit">
              <i class="bi bi-save me-2"></i>Save Listing
            </button>
            <a href="<?= APP_URL ?>index.php?page=admin_listings" class="btn btn-outline-secondary ms-2">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<?php
$extraFooter = '<script src="' . APP_URL . 'assets/js/listing_form.js"></script>';
include BASE_PATH . 'views/partials/footer.php'; ?>
