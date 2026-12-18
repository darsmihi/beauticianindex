<?php
// views/admin/edit_product.php
$isEdit = !empty($product);
$pageTitle = $isEdit ? 'Edit Product' : 'Add New Product';
include BASE_PATH . 'views/partials/header.php';

$adminNavActive = 'admin_products';
?>

<section class="bi-section py-4">
  <div class="container-xl" style="max-width: 800px;">
    
    <!-- Admin Top Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <h3 class="fw-700 mb-0"><?= $pageTitle ?></h3>
      <a href="<?= APP_URL ?>index.php?page=admin_products" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Products
      </a>
    </div>

    <?php if (!empty($formErrors)): ?>
      <div class="alert alert-danger">
        <ul class="mb-0">
          <?php foreach ($formErrors as $err): ?>
            <li><?= h($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="bi-form-card">
      <form action="<?= APP_URL ?>index.php?page=<?= $isEdit ? 'admin_update_product&id='.$product['product_id'] : 'admin_store_product' ?>" 
            method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        
        <div class="row g-3">
          
          <div class="col-md-8">
            <label class="form-label fw-600">Product Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required
                   value="<?= h($product['name'] ?? '') ?>"
                   placeholder="e.g. Premium Hair Serum">
          </div>
          
          <div class="col-md-4">
            <label class="form-label fw-600">Price (₹) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" name="price" class="form-control" required
                   value="<?= h($product['price'] ?? '') ?>"
                   placeholder="e.g. 499.00">
          </div>
          
          <div class="col-12">
            <label class="form-label fw-600">Buy Now Link <span class="text-danger">*</span></label>
            <input type="url" name="buy_link" class="form-control" required
                   value="<?= h($product['buy_link'] ?? '') ?>"
                   placeholder="https://yourstore.com/checkout/product-id">
            <div class="form-text">The external URL where customers can purchase this product.</div>
          </div>
          
          <div class="col-md-6">
            <label class="form-label fw-600">Phone Number</label>
            <input type="text" name="phone" class="form-control"
                   value="<?= h($product['phone'] ?? '') ?>" placeholder="+91 9876543210">
          </div>
          
          <div class="col-md-6">
            <label class="form-label fw-600">WhatsApp Number</label>
            <input type="text" name="whatsapp" class="form-control"
                   value="<?= h($product['whatsapp'] ?? '') ?>" placeholder="+91 9876543210">
          </div>
          
          <div class="col-12 mt-4">
            <label class="form-label fw-600">Product Image <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
            
            <?php if ($isEdit && !empty($product['image'])): ?>
              <div class="mb-2">
                <img src="<?= UPLOAD_URL . h($product['image']) ?>" 
                     alt="Current Image" class="rounded border" style="max-height: 150px; object-fit: contain; background: #fff;">
              </div>
              <div class="form-text mb-2 text-muted">Upload a new image to replace the current one.</div>
            <?php endif; ?>
            
            <input type="file" name="product_image" class="form-control" accept="image/*" <?= $isEdit ? '' : 'required' ?>>
            <div class="form-text">Recommended: Clean background, 800x800px.</div>
          </div>
          
          <div class="col-12 mt-4">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="statusSwitch" name="is_active" value="1" 
                     <?= ($product['is_active'] ?? 1) ? 'checked' : '' ?>>
              <label class="form-check-label fw-600" for="statusSwitch">Product is visible in the Shop</label>
            </div>
          </div>
          
        </div>
        
        <hr class="my-4">
        
        <div class="d-flex justify-content-end gap-2">
          <a href="<?= APP_URL ?>index.php?page=admin_products" class="btn btn-light">Cancel</a>
          <button type="submit" class="btn btn-warning fw-700 px-4">
            <?= $isEdit ? 'Update Product' : 'Save Product' ?>
          </button>
        </div>
        
      </form>
    </div>
    
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
