<?php
// views/admin/products.php
$pageTitle = 'Manage Shop Products';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">
    
    <!-- Admin Top Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="fw-700 mb-0">Shop Products</h3>
      <a href="<?= APP_URL ?>index.php?page=admin_add_product" class="btn btn-warning fw-600">
        <i class="bi bi-plus-circle me-1"></i>Add Product
      </a>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-4">
        <div class="bi-stat-card">
          <i class="bi bi-cart"></i>
          <span><?= count($products) ?></span>
          <small>Total Products</small>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="table-responsive bg-white rounded shadow-sm">
      <table class="table table-hover align-middle mb-0 bi-table">
        <thead class="table-light">
          <tr>
            <th style="width: 80px;">Image</th>
            <th>Product Name</th>
            <th>Price</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($products)): ?>
            <tr>
              <td colspan="5" class="text-center py-4 text-muted">No products found. Start by adding one.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <img src="<?= UPLOAD_URL . h($p['image']) ?>" 
                       alt="" class="rounded" style="width: 60px; height: 60px; object-fit: cover;">
                </td>
                <td class="fw-600"><?= h($p['name']) ?></td>
                <td>₹<?= number_format($p['price'], 2) ?></td>
                <td>
                  <?php if ($p['is_active']): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Active</span>
                  <?php else: ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Hidden</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  
                  <div class="btn-group btn-group-sm">
                    <form action="<?= APP_URL ?>index.php?page=admin_toggle_product" method="POST" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>">
                      <button type="submit" class="btn btn-outline-secondary" title="Toggle Visibility">
                        <i class="bi <?= $p['is_active'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                      </button>
                    </form>
                    
                    <a href="<?= APP_URL ?>index.php?page=admin_edit_product&id=<?= $p['product_id'] ?>" 
                       class="btn btn-outline-primary" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    
                    <form action="<?= APP_URL ?>index.php?page=admin_delete_product" method="POST" class="d-inline"
                          onsubmit="return confirm('Delete this product permanently?');">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= $p['product_id'] ?>">
                      <button type="submit" class="btn btn-outline-danger" title="Delete">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                  
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
