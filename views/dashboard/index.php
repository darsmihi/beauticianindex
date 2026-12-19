<?php
// views/dashboard/index.php
$pageTitle = 'My Dashboard';
include BASE_PATH . 'views/partials/header.php';
$u = currentUser();
?>

<section class="bi-section py-5">
  <div class="container-xl">

    <!-- Dashboard header -->
    <div class="row align-items-center mb-4">
      <div class="col">
        <h1 class="fw-800 mb-1">
          <i class="bi bi-grid me-2" style="color:var(--bi-hibiscus)"></i>My Dashboard
        </h1>
        <p class="text-muted mb-0">Welcome back, <strong><?= h($u['name']) ?></strong>!</p>
      </div>
      <div class="col-auto">
        <?php if (empty($listings)): ?>
          <a href="<?= APP_URL ?>index.php?page=add_listing" class="btn fw-700 px-4" style="background:var(--bi-hibiscus);color:#fff;border:none;">
            <i class="bi bi-plus-circle me-2"></i>Add New Listing
          </a>
        <?php else: ?>
          <span class="badge bg-success-subtle text-success border border-success-subtle fs-6 py-2 px-3">
            <i class="bi bi-check-circle me-2"></i>Active Business Account
          </span>
        <?php endif; ?>
      </div>
    </div>

    <?php if (empty($listings)): ?>
      <div class="bi-empty-state text-center py-5 px-3 my-4 mx-auto bg-white rounded-4 shadow-sm" style="max-width: 620px;">
        <svg class="bi-empty-svg mb-3" width="160" height="140" viewBox="0 0 160 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <circle cx="80" cy="70" r="56" fill="#FFF0F3"/>
          <circle cx="80" cy="70" r="42" fill="#FFE2E7"/>
          <!-- Storefront / Salon Frame -->
          <rect x="52" y="44" width="56" height="52" rx="10" stroke="#A62A60" stroke-width="4" fill="#FFFFFF"/>
          <path d="M52 64H108" stroke="#DB6C7C" stroke-width="2.5"/>
          <path d="M68 64V96M92 64V96" stroke="#FFE2E7" stroke-width="2"/>
          <path d="M72 80H88V96H72V80Z" fill="#FFF0F3" stroke="#A62A60" stroke-width="2"/>
          <!-- Awnings -->
          <path d="M48 44C48 40 52 36 56 36H104C108 36 112 40 112 44L108 52H52L48 44Z" fill="#A62A60"/>
          <!-- Sparkles -->
          <path d="M118 36L120 40L124 42L120 44L118 48L116 44L112 42L116 40L118 36Z" fill="#F59E0B"/>
          <circle cx="42" cy="76" r="3" fill="#DB6C7C"/>
          <circle cx="122" cy="88" r="2.5" fill="#F59E0B"/>
        </svg>
        <h3 class="fw-800 mb-2" style="color: var(--bi-dark);">Welcome to Your Business Hub</h3>
        <p class="text-muted mb-4" style="max-width: 460px; margin: 0 auto;">
          You haven't listed any beauty businesses yet. Join top parlours, makeup artists, and academies connecting directly with clients.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
          <span class="badge rounded-pill bg-light text-dark border px-3 py-2"><i class="bi bi-whatsapp text-success me-1"></i> Direct Inquiries</span>
          <span class="badge rounded-pill bg-light text-dark border px-3 py-2"><i class="bi bi-geo-alt text-danger me-1"></i> City Discovery</span>
          <span class="badge rounded-pill bg-light text-dark border px-3 py-2"><i class="bi bi-star-fill text-warning me-1"></i> Verified Reviews</span>
        </div>
        <div>
          <a href="<?= APP_URL ?>index.php?page=add_listing" class="btn bi-btn-cta px-4 py-2 fs-6">
            <i class="bi bi-plus-circle me-2"></i>Add Your First Listing
          </a>
        </div>
      </div>
    <?php else: ?>

      <!-- Stats row -->
      <div class="row g-3 mb-4">
        <?php
        $total    = count($listings);
        $active   = count(array_filter($listings, fn($l) => $l['status'] === 'active'));
        $totalRev = array_sum(array_column($listings, 'review_count'));
        $leadsMap = $leadSummary ?? [];
        $calls30  = 0; $wa30 = 0; $maps30 = 0; $leads30 = 0;
        foreach ($leadsMap as $ls) {
            $calls30 += (int)($ls['calls_30d'] ?? 0);
            $wa30    += (int)($ls['wa_30d'] ?? 0);
            $maps30  += (int)($ls['maps_30d'] ?? 0);
            $leads30 += (int)($ls['total_30d'] ?? 0);
        }
        ?>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card"><i class="bi bi-cursor"></i><span><?= $leads30 ?></span><small>Leads (30d)</small></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card bi-stat-card--green"><i class="bi bi-whatsapp"></i><span><?= $wa30 ?></span><small>WhatsApp (30d)</small></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card bi-stat-card--orange"><i class="bi bi-telephone"></i><span><?= $calls30 ?></span><small>Calls (30d)</small></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card bi-stat-card--blue"><i class="bi bi-chat-square"></i><span><?= $totalRev ?></span><small>Reviews (<?= $maps30 ?> maps)</small></div>
        </div>
      </div>

      <!-- Mobile card list (phones & small tablets: <768px) -->
      <div class="d-md-none d-flex flex-column gap-3 mb-5">
        <?php foreach ($listings as $l): ?>
          <?php
          $statusBadge = match($l['status']) {
              'active'   => 'bg-success',
              'pending'  => 'bg-warning text-dark',
              'disabled' => 'bg-secondary',
              default    => 'bg-secondary',
          };
          $img = !empty($l['image']) ? UPLOAD_URL . h($l['image']) : APP_URL . 'assets/images/placeholder.jpg';
          $expiryBadge = '';
          $canRenew    = false;
          if (!empty($l['end_date'])) {
              $endTs = strtotime((string)$l['end_date']);
              if ($endTs !== false) {
                  $daysLeft = (int)floor(($endTs - time()) / 86400);
                  $endFmt   = date('d M Y', $endTs);
                  if ($daysLeft < 0) {
                      $canRenew = true;
                      $expiryBadge = '<span class="badge bg-danger small"><i class="bi bi-exclamation-circle me-1"></i>Expired ' . h($endFmt) . '</span>';
                  } elseif ($daysLeft <= 30) {
                      $canRenew = true;
                      $expiryBadge = '<span class="badge bg-warning text-dark small"><i class="bi bi-hourglass-split me-1"></i>' . $daysLeft . 'd left · ' . h($endFmt) . '</span>';
                  } else {
                      $expiryBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle small"><i class="bi bi-calendar-check me-1"></i>' . $daysLeft . 'd left · ' . h($endFmt) . '</span>';
                  }
              }
          }
          ?>
          <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-3">
              <div class="d-flex align-items-start gap-3 mb-3">
                <img src="<?= $img ?>" class="rounded-3" alt="" style="width:64px;height:64px;object-fit:cover;flex-shrink:0;">
                <div class="flex-grow-1 min-w-0">
                  <h6 class="fw-700 mb-1 text-truncate"><?= h($l['name']) ?></h6>
                  <div class="text-muted small mb-2">
                    <i class="bi bi-geo-alt me-1 text-danger"></i><?= h($l['city'] ?? '—') ?>
                  </div>
                  <div class="d-flex flex-wrap gap-1 align-items-center">
                    <span class="badge bg-light text-dark border small"><?= h($l['category_name']) ?></span>
                    <span class="badge <?= $statusBadge ?> small"><?= ucfirst(h($l['status'])) ?></span>
                    <?php if ($l['is_featured']): ?>
                      <span class="badge bg-warning text-dark small"><i class="bi bi-star-fill me-1"></i>Featured</span>
                    <?php endif; ?>
                    <?= $expiryBadge ?>
                  </div>
                </div>
              </div>

              <div class="d-flex align-items-center justify-content-between pt-2 border-top mb-3">
                <?php $lStat = $leadsMap[(int)$l['listing_id']] ?? ['total_30d' => 0, 'wa_30d' => 0, 'calls_30d' => 0]; ?>
                <span class="small text-muted">
                  <i class="bi bi-cursor me-1" style="color:var(--bi-hibiscus)"></i><strong><?= (int)$lStat['total_30d'] ?></strong> leads (30d)
                </span>
                <div>
                  <span class="fw-700"><?= number_format((float)$l['avg_rating'], 1) ?></span>
                  <i class="bi bi-star-fill text-warning small ms-1"></i>
                  <span class="text-muted small">(<?= (int)$l['review_count'] ?>)</span>
                </div>
              </div>

              <!-- Large Touch Target Actions (Min 44px) -->
              <?php if ($canRenew): ?>
                <a href="<?= APP_URL ?>index.php?page=renew_listing&id=<?= (int)$l['listing_id'] ?>"
                   class="btn fw-700 w-100 mb-2 d-flex align-items-center justify-content-center gap-2"
                   style="min-height:44px;background:var(--bi-hibiscus);color:#fff;border:none;">
                  <i class="bi bi-arrow-repeat"></i><span>Renew Subscription</span>
                </a>
              <?php endif; ?>
              <div class="d-flex gap-2">
                <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($l['slug']) ?>"
                   class="btn btn-light border flex-fill d-flex align-items-center justify-content-center gap-1"
                   style="min-height: 44px;" title="View">
                  <i class="bi bi-eye"></i><span>View</span>
                </a>
                <a href="<?= APP_URL ?>index.php?page=edit_listing&id=<?= (int)$l['listing_id'] ?>"
                   class="btn btn-light border flex-fill d-flex align-items-center justify-content-center gap-1"
                   style="min-height: 44px;color:var(--bi-hibiscus);" title="Edit">
                  <i class="bi bi-pencil"></i><span>Edit</span>
                </a>
                <form action="<?= APP_URL ?>index.php?page=delete_listing" method="POST" class="d-inline"
                      onsubmit="return confirm('Delete this listing permanently?')">
                  <?= csrfField() ?>
                  <input type="hidden" name="listing_id" value="<?= (int)$l['listing_id'] ?>">
                  <button class="btn btn-outline-danger px-3 d-flex align-items-center justify-content-center"
                          style="min-height: 44px; min-width: 44px;" title="Delete" type="submit">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </div>

            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Desktop Listings table (>=768px) -->
      <div class="bi-dashboard-card mb-5 d-none d-md-block">
        <div class="table-responsive">
          <table class="table table-hover table-borderless align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Listing</th>
                <th>Category</th>
                <th>Status &amp; Validity</th>
                <th>Rating</th>
                <th class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($listings as $l): ?>
                <?php
                $statusBadge = match($l['status']) {
                    'active'   => 'bg-success',
                    'pending'  => 'bg-warning text-dark',
                    'disabled' => 'bg-secondary',
                    default    => 'bg-secondary',
                };
                $img = !empty($l['image']) ? UPLOAD_URL . h($l['image']) : APP_URL . 'assets/images/placeholder.jpg';
                $expiryBadge = '';
                $canRenew    = false;
                if (!empty($l['end_date'])) {
                    $endTs = strtotime((string)$l['end_date']);
                    if ($endTs !== false) {
                        $daysLeft = (int)floor(($endTs - time()) / 86400);
                        $endFmt   = date('d M Y', $endTs);
                        if ($daysLeft < 0) {
                            $canRenew = true;
                            $expiryBadge = '<span class="badge bg-danger small"><i class="bi bi-exclamation-circle me-1"></i>Expired ' . h($endFmt) . '</span>';
                        } elseif ($daysLeft <= 30) {
                            $canRenew = true;
                            $expiryBadge = '<span class="badge bg-warning text-dark small"><i class="bi bi-hourglass-split me-1"></i>' . $daysLeft . 'd left · ' . h($endFmt) . '</span>';
                        } else {
                            $expiryBadge = '<span class="badge bg-success-subtle text-success border border-success-subtle small"><i class="bi bi-calendar-check me-1"></i>' . $daysLeft . 'd left · ' . h($endFmt) . '</span>';
                        }
                    }
                }
                ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <img src="<?= $img ?>" class="bi-table-thumb rounded" alt="">
                      <div>
                        <div class="fw-700"><?= h($l['name']) ?></div>
                        <small class="text-muted">
                          <i class="bi bi-geo-alt me-1"></i><?= h($l['city'] ?? '—') ?>
                        </small>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= h($l['category_name']) ?></span></td>
                  <td>
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                      <span class="badge <?= $statusBadge ?>"><?= ucfirst(h($l['status'])) ?></span>
                      <?php if ($l['is_featured']): ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Featured</span>
                      <?php endif; ?>
                      <?= $expiryBadge ?>
                    </div>
                  </td>
                  <td>
                    <span class="fw-600"><?= number_format((float)$l['avg_rating'], 1) ?></span>
                    <i class="bi bi-star-fill text-warning small ms-1"></i>
                    <small class="text-muted">(<?= (int)$l['review_count'] ?>)</small>
                  </td>
                  <td class="text-center">
                    <?php if ($canRenew): ?>
                      <a href="<?= APP_URL ?>index.php?page=renew_listing&id=<?= (int)$l['listing_id'] ?>"
                         class="btn btn-sm fw-700 me-1" title="Renew Subscription"
                         style="background:var(--bi-hibiscus);color:#fff;border:none;">
                        <i class="bi bi-arrow-repeat me-1"></i>Renew
                      </a>
                    <?php endif; ?>
                    <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($l['slug']) ?>"
                       class="btn btn-sm btn-light border me-1" title="View">
                      <i class="bi bi-eye"></i>
                    </a>
                    <a href="<?= APP_URL ?>index.php?page=edit_listing&id=<?= (int)$l['listing_id'] ?>"
                       class="btn btn-sm btn-light border me-1" style="color:var(--bi-hibiscus);" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <form action="<?= APP_URL ?>index.php?page=delete_listing" method="POST" class="d-inline"
                          onsubmit="return confirm('Delete this listing permanently?')">
                      <?= csrfField() ?>
                      <input type="hidden" name="listing_id" value="<?= (int)$l['listing_id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" title="Delete" type="submit">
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
    <?php endif; ?>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
