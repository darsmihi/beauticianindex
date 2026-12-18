<?php
// views/admin/payment_report.php
$pageTitle = 'Admin – Payment Report';
include BASE_PATH . 'views/partials/header.php';

// Helper: build a sort URL preserving current filters but toggling dir
function sortUrl(string $col, array $filters): string {
    $current = $filters['sort'] ?? 'date';
    $dir     = ($current === $col && strtoupper($filters['dir'] ?? 'DESC') === 'DESC') ? 'ASC' : 'DESC';
    $f       = array_merge($filters, ['sort' => $col, 'dir' => $dir, 'p' => 1]);
    return APP_URL . 'index.php?page=admin_payment_report&' . http_build_query($f);
}
function sortIcon(string $col, array $filters): string {
    $current = $filters['sort'] ?? 'date';
    if ($current !== $col) return '<i class="bi bi-arrow-down-up text-muted ms-1 small"></i>';
    return strtoupper($filters['dir'] ?? '') === 'ASC'
        ? '<i class="bi bi-sort-up text-warning ms-1"></i>'
        : '<i class="bi bi-sort-down text-warning ms-1"></i>';
}

$f = $filters ?? [];
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Admin Nav -->
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

    <!-- Page Header -->
    <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
      <div>
        <h2 class="fw-800 fs-4 mb-0"><i class="bi bi-credit-card me-2 text-warning"></i>Payment Report</h2>
        <p class="text-muted small mb-0">Razorpay transactions linked to listings</p>
      </div>
    </div>

    <!-- ── Stats Cards ────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-circle bg-success bg-opacity-10 p-2">
                <i class="bi bi-currency-rupee text-success fs-5"></i>
              </div>
              <div>
                <div class="fw-800 fs-5 text-success">₹<?= number_format($stats['paid_revenue'], 2) ?></div>
                <div class="text-muted small">Paid Revenue</div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-circle bg-primary bg-opacity-10 p-2">
                <i class="bi bi-receipt text-primary fs-5"></i>
              </div>
              <div>
                <div class="fw-800 fs-5"><?= $stats['total_payments'] ?></div>
                <div class="text-muted small">Total Payments</div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-circle bg-warning bg-opacity-10 p-2">
                <i class="bi bi-check-circle text-warning fs-5"></i>
              </div>
              <div>
                <div class="fw-800 fs-5 text-success"><?= $stats['paid_count'] ?></div>
                <div class="text-muted small">Successful</div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body py-3 px-3">
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-circle bg-danger bg-opacity-10 p-2">
                <i class="bi bi-x-circle text-danger fs-5"></i>
              </div>
              <div>
                <div class="fw-800 fs-5 d-flex gap-2">
                  <span class="text-danger"><?= $stats['failed_count'] ?></span>
                  <span class="text-muted small fw-400 align-self-end">failed</span>
                  <span class="text-warning"><?= $stats['pending_count'] ?></span>
                  <span class="text-muted small fw-400 align-self-end">pending</span>
                </div>
                <div class="text-muted small">Failed / Pending</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Filter Panel ─────────────────────────────────────────── -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <form method="GET" action="<?= APP_URL ?>index.php" class="row g-3 align-items-end">
          <input type="hidden" name="page" value="admin_payment_report">

          <!-- Search -->
          <div class="col-12 col-md-4">
            <label class="form-label fw-600 small">Search (name / email / phone)</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="search" class="form-control"
                     value="<?= h($f['search'] ?? '') ?>"
                     placeholder="Listing name, email, phone…">
            </div>
          </div>

          <!-- Date from -->
          <div class="col-6 col-md-2">
            <label class="form-label fw-600 small">From</label>
            <input type="date" name="date_from" class="form-control"
                   value="<?= h($f['date_from'] ?? '') ?>">
          </div>

          <!-- Date to -->
          <div class="col-6 col-md-2">
            <label class="form-label fw-600 small">To</label>
            <input type="date" name="date_to" class="form-control"
                   value="<?= h($f['date_to'] ?? '') ?>">
          </div>

          <!-- Category -->
          <div class="col-6 col-md-2">
            <label class="form-label fw-600 small">Category</label>
            <select name="category_id" class="form-select">
              <option value="">All</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['category_id'] ?>"
                  <?= (int)($f['category_id'] ?? 0) === (int)$cat['category_id'] ? 'selected' : '' ?>>
                  <?= h($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Payment Status -->
          <div class="col-6 col-md-2">
            <label class="form-label fw-600 small">Payment Status</label>
            <select name="payment_status" class="form-select">
              <option value="">All</option>
              <option value="paid"    <?= ($f['payment_status'] ?? '') === 'paid'    ? 'selected' : '' ?>>Paid</option>
              <option value="failed"  <?= ($f['payment_status'] ?? '') === 'failed'  ? 'selected' : '' ?>>Failed</option>
              <option value="created" <?= ($f['payment_status'] ?? '') === 'created' ? 'selected' : '' ?>>Pending</option>
            </select>
          </div>

          <!-- Listing Status -->
          <div class="col-6 col-md-2">
            <label class="form-label fw-600 small">Listing Status</label>
            <select name="listing_status" class="form-select">
              <option value="">All</option>
              <option value="active"   <?= ($f['listing_status'] ?? '') === 'active'   ? 'selected' : '' ?>>Active</option>
              <option value="pending"  <?= ($f['listing_status'] ?? '') === 'pending'  ? 'selected' : '' ?>>Pending</option>
              <option value="disabled" <?= ($f['listing_status'] ?? '') === 'disabled' ? 'selected' : '' ?>>Disabled</option>
            </select>
          </div>

          <!-- Sort -->
          <div class="col-6 col-md-2">
            <label class="form-label fw-600 small">Sort by</label>
            <select name="sort" class="form-select">
              <option value="date"    <?= ($f['sort'] ?? 'date') === 'date'    ? 'selected' : '' ?>>Date</option>
              <option value="amount"  <?= ($f['sort'] ?? '') === 'amount'  ? 'selected' : '' ?>>Amount</option>
              <option value="status"  <?= ($f['sort'] ?? '') === 'status'  ? 'selected' : '' ?>>Status</option>
              <option value="listing" <?= ($f['sort'] ?? '') === 'listing' ? 'selected' : '' ?>>Listing</option>
            </select>
          </div>

          <!-- Dir + actions -->
          <div class="col-6 col-md-2">
            <label class="form-label fw-600 small">Order</label>
            <select name="dir" class="form-select">
              <option value="DESC" <?= strtoupper($f['dir'] ?? 'DESC') === 'DESC' ? 'selected' : '' ?>>Newest first</option>
              <option value="ASC"  <?= strtoupper($f['dir'] ?? '') === 'ASC'  ? 'selected' : '' ?>>Oldest first</option>
            </select>
          </div>

          <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-warning fw-700 flex-fill">
              <i class="bi bi-funnel me-1"></i>Filter
            </button>
            <a href="<?= APP_URL ?>index.php?page=admin_payment_report"
               class="btn btn-outline-secondary" title="Clear">
              <i class="bi bi-x-lg"></i>
            </a>
          </div>
        </form>
      </div>
    </div>

    <!-- ── Payments Table ──────────────────────────────────────── -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-700">
          <?= number_format($total) ?> payment<?= $total !== 1 ? 's' : '' ?>
          <?php if (!empty($f)): ?><small class="text-muted fw-400">(filtered)</small><?php endif; ?>
        </span>
        <span class="text-muted small">Page <?= $page ?> of <?= max(1, $totalPages) ?></span>
      </div>

      <?php if (empty($payments)): ?>
        <div class="card-body text-center py-5 text-muted">
          <i class="bi bi-inbox fs-1 d-block mb-3 opacity-25"></i>
          No payments match your filters.
        </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th class="ps-4">#</th>
              <th>
                <a href="<?= sortUrl('listing', $f) ?>" class="text-decoration-none text-dark">
                  Listing <?= sortIcon('listing', $f) ?>
                </a>
              </th>
              <th>Category</th>
              <th>Owner</th>
              <th>Email</th>
              <th>Phone</th>
              <th>
                <a href="<?= sortUrl('amount', $f) ?>" class="text-decoration-none text-dark">
                  Amount <?= sortIcon('amount', $f) ?>
                </a>
              </th>
              <th>
                <a href="<?= sortUrl('status', $f) ?>" class="text-decoration-none text-dark">
                  Payment <?= sortIcon('status', $f) ?>
                </a>
              </th>
              <th>Listing</th>
              <th>Razorpay IDs</th>
              <th>
                <a href="<?= sortUrl('date', $f) ?>" class="text-decoration-none text-dark">
                  Date <?= sortIcon('date', $f) ?>
                </a>
              </th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($payments as $idx => $p): ?>
            <?php
              $pStatus = $p['payment_status'] ?? 'created';
              $pBadge  = match($pStatus) {
                'paid'    => 'success',
                'failed'  => 'danger',
                default   => 'warning',
              };
              $lStatus = $p['listing_status'] ?? '—';
              $lBadge  = match($lStatus) {
                'active'   => 'success',
                'disabled' => 'secondary',
                default    => 'warning',
              };
              $amountInr = number_format(($p['amount'] ?? 0) / 100, 2);
            ?>
            <tr>
              <td class="ps-4 text-muted"><?= ($page - 1) * 25 + $idx + 1 ?></td>
              <td class="fw-600">
                <?php if (!empty($p['listing_id'])): ?>
                  <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($p['slug'] ?? '') ?>"
                     class="text-decoration-none" target="_blank">
                    <?= h($p['listing_name'] ?? '—') ?>
                    <i class="bi bi-box-arrow-up-right ms-1 small text-muted"></i>
                  </a>
                <?php else: ?>
                  <?= h($p['listing_name'] ?? '<em class="text-muted">No listing</em>') ?>
                <?php endif; ?>
              </td>
              <td><?= h($p['category_name'] ?? '—') ?></td>
              <td><?= h($p['owner_name'] ?? '—') ?></td>
              <td>
                <?php if (!empty($p['owner_email'])): ?>
                  <a href="mailto:<?= h($p['owner_email']) ?>" class="text-muted text-decoration-none">
                    <?= h($p['owner_email']) ?>
                  </a>
                <?php else: ?> — <?php endif; ?>
              </td>
              <td><?= h($p['owner_phone'] ?? $p['listing_phone'] ?? '—') ?></td>
              <td class="fw-700 text-success">₹<?= $amountInr ?></td>
              <td>
                <span class="badge bg-<?= $pBadge ?> text-capitalize"><?= h($pStatus) ?></span>
              </td>
              <td>
                <span class="badge bg-<?= $lBadge ?> text-capitalize"><?= h($lStatus) ?></span>
              </td>
              <td class="font-monospace text-muted" style="font-size:.75rem;max-width:200px">
                <?php if (!empty($p['razorpay_payment_id'])): ?>
                  <div title="Payment ID"><?= h($p['razorpay_payment_id']) ?></div>
                <?php endif; ?>
                <div class="text-muted" style="opacity:.65" title="Order ID"><?= h($p['razorpay_order_id'] ?? '—') ?></div>
              </td>
              <td class="text-muted">
                <?= !empty($p['created_at']) ? date('d M Y', strtotime($p['created_at'])) : '—' ?>
                <div class="small"><?= !empty($p['created_at']) ? date('h:i A', strtotime($p['created_at'])) : '' ?></div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
      <div class="card-footer bg-white py-3 px-4">
        <?php
        $qBase = array_merge($f, ['page' => 'admin_payment_report']);
        unset($qBase['p']);
        $baseUrl = APP_URL . 'index.php?' . http_build_query($qBase) . '&p=';
        ?>
        <nav aria-label="Payments pagination">
          <ul class="pagination pagination-sm mb-0 justify-content-center flex-wrap gap-1">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= $baseUrl . ($page - 1) ?>">
                <i class="bi bi-chevron-left"></i>
              </a>
            </li>
            <?php for ($pg = max(1, $page - 3); $pg <= min($totalPages, $page + 3); $pg++): ?>
              <li class="page-item <?= $pg === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= $baseUrl . $pg ?>"><?= $pg ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= $baseUrl . ($page + 1) ?>">
                <i class="bi bi-chevron-right"></i>
              </a>
            </li>
          </ul>
        </nav>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>

  </div><!-- /container-xl -->
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
