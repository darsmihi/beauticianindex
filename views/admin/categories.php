<?php
// views/admin/categories.php
$pageTitle = 'Admin – Categories';
include BASE_PATH . 'views/partials/header.php';
$formErrors = $_SESSION['form_errors'] ?? []; unset($_SESSION['form_errors']);
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <h2 class="fw-800 fs-4 mb-4">Categories</h2>

    <div class="row g-4">

      <!-- Add category form -->
      <div class="col-md-4">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-4">
            <h5 class="fw-700 mb-3"><i class="bi bi-plus-circle me-2 text-warning"></i>Add Category</h5>
            <?php if (!empty($formErrors)): ?>
              <div class="alert alert-danger small py-2">
                <?php foreach ($formErrors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
              </div>
            <?php endif; ?>
            <form action="<?= APP_URL ?>index.php?page=admin_add_category" method="POST">
              <?= csrfField() ?>
              <div class="mb-3">
                <label class="form-label fw-600">Name <span class="text-danger">*</span></label>
                <input type="text" name="cat_name" class="form-control bi-form-input" required>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Bootstrap Icon Class</label>
                <input type="text" name="cat_icon" class="form-control bi-form-input"
                       value="bi-stars" placeholder="e.g. bi-scissors">
                <div class="form-text">See <a href="https://icons.getbootstrap.com" target="_blank" rel="noopener noreferrer">Bootstrap Icons</a></div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Description</label>
                <textarea name="cat_desc" class="form-control bi-form-input" rows="3"></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label fw-600">Sort Order</label>
                <input type="number" name="sort_order" class="form-control bi-form-input" value="0" min="0">
              </div>
              <button class="btn btn-warning w-100 fw-700" type="submit">
                <i class="bi bi-plus-circle me-2"></i>Add Category
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Category list -->
      <div class="col-md-8">
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Icon</th>
                  <th>Name</th>
                  <th>Slug</th>
                  <th>Order</th>
                  <th class="text-center">Delete</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($categories as $cat): ?>
                  <tr>
                    <td><i class="<?= h($cat['icon']) ?> fs-4 text-warning"></i></td>
                    <td class="fw-600"><?= h($cat['name']) ?></td>
                    <td><small class="text-muted"><?= h($cat['slug']) ?></small></td>
                    <td><?= (int)$cat['sort_order'] ?></td>
                    <td class="text-center">
                      <form action="<?= APP_URL ?>index.php?page=admin_delete_category" method="POST"
                            onsubmit="return confirm('Delete category? Cannot delete if listings exist.')">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int)$cat['category_id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
