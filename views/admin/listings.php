<?php
// views/admin/listings.php
$pageTitle = 'Admin – Listings';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <h2 class="fw-800 fs-4 mb-0">All Listings</h2>
        <?php $activeFilter = $statusFilter ?? ''; ?>
        <div class="btn-group btn-group-sm ms-2" role="group" aria-label="Filter by status">
          <a href="<?= APP_URL ?>index.php?page=admin_listings" class="btn <?= $activeFilter === '' ? 'btn-dark' : 'btn-outline-secondary' ?>">All</a>
          <a href="<?= APP_URL ?>index.php?page=admin_listings&status=active" class="btn <?= $activeFilter === 'active' ? 'btn-success' : 'btn-outline-secondary' ?>">Active</a>
          <a href="<?= APP_URL ?>index.php?page=admin_listings&status=pending" class="btn <?= $activeFilter === 'pending' ? 'btn-warning' : 'btn-outline-secondary' ?>">Pending</a>
          <a href="<?= APP_URL ?>index.php?page=admin_listings&status=disabled" class="btn <?= $activeFilter === 'disabled' ? 'btn-secondary' : 'btn-outline-secondary' ?>">Disabled</a>
        </div>
      </div>
      <?php if (function_exists('isDeveloper') && isDeveloper()): ?>
        <a href="<?= APP_URL ?>index.php?page=admin_add_listing" class="btn btn-warning fw-600">
          <i class="bi bi-plus-circle me-1"></i>Add Listing
        </a>
      <?php endif; ?>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Listing</th>
              <th>Category</th>
              <th>Owner</th>
              <th>Status</th>
              <th>Featured</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($listings as $l): ?>
              <?php
              $img         = !empty($l['image']) ? UPLOAD_URL . h($l['image']) : APP_URL . 'assets/images/placeholder.jpg';
              $statusBadge = match($l['status']) { 'active'=>'bg-success','pending'=>'bg-warning text-dark',default=>'bg-secondary'};
              ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <img src="<?= $img ?>" class="bi-table-thumb rounded" alt="">
                    <div>
                      <div class="fw-700"><?= h($l['name']) ?></div>
                      <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= h($l['city'] ?? '—') ?></small>
                    </div>
                  </div>
                </td>
                <td><span class="badge bg-light text-dark border"><?= h($l['category_name']) ?></span></td>
                <td><small class="text-muted"><?= h($l['owner_name'] ?? 'Admin') ?></small></td>
                <td>
                  <form action="<?= APP_URL ?>index.php?page=admin_toggle_status" method="POST" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$l['listing_id'] ?>">
                    <button type="submit" class="badge <?= $statusBadge ?> border-0" title="Click to toggle" style="cursor:pointer;">
                      <?= ucfirst(h($l['status'])) ?>
                    </button>
                  </form>
                </td>
                <td>
                  <form action="<?= APP_URL ?>index.php?page=admin_toggle_featured" method="POST" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$l['listing_id'] ?>">
                    <button type="submit" class="btn btn-sm <?= $l['is_featured'] ? 'btn-warning' : 'btn-outline-secondary' ?>"
                            title="Toggle featured">
                      <i class="bi bi-star-fill"></i>
                    </button>
                  </form>
                </td>
                <td class="text-center">
                  <?php if (function_exists('isDeveloper') && isDeveloper() && !empty($l['user_id'])): ?>
                    <form action="<?= APP_URL ?>index.php?page=dev_switch_user" method="POST" class="d-inline me-1">
                      <?= csrfField() ?>
                      <input type="hidden" name="target_user_id" value="<?= (int)$l['user_id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-dark" title="Preview Owner Dashboard">
                        <i class="bi bi-person-workspace"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                  <a href="<?= APP_URL ?>index.php?page=admin_edit_listing&id=<?= (int)$l['listing_id'] ?>"
                     class="btn btn-sm btn-outline-warning me-1" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($l['slug']) ?>"
                     class="btn btn-sm btn-outline-primary me-1" title="View" target="_blank">
                    <i class="bi bi-eye"></i>
                  </a>
                  <form action="<?= APP_URL ?>index.php?page=admin_delete_listing" method="POST" class="d-inline"
                        onsubmit="return confirm('Delete this listing permanently?')">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$l['listing_id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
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

    <?php if (($totalPages ?? 1) > 1): ?>
      <?php
        $curPage = $page ?? 1;
        $statusQs = ($statusFilter ?? '') !== '' ? '&status=' . urlencode($statusFilter) : '';
      ?>
      <nav aria-label="Listings pagination" class="mt-3">
        <ul class="pagination justify-content-center mb-0">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= $i === $curPage ? 'active' : '' ?>">
              <a class="page-link" href="<?= APP_URL ?>index.php?page=admin_listings<?= $statusQs ?>&p=<?= $i ?>"><?= $i ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    <?php endif; ?>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
