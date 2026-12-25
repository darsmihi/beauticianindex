<?php
// views/dashboard/index.php
$pageTitle = 'My Dashboard';
include BASE_PATH . 'views/partials/header.php';
$u = currentUser();
$isDevMode = function_exists('isDeveloper') && isDeveloper();
$dashUser  = !empty($devPreviewUser) ? $devPreviewUser : $u;
?>

<section class="bi-section py-5">
  <div class="container-xl">

    <?php if ($isDevMode): ?>
      <!-- Developer-Only User Dashboard Switcher & Workbench -->
      <div class="card border-0 shadow-sm rounded-4 mb-4" id="biDevPreviewBar" style="background:linear-gradient(135deg,#fdf4f8 0%,#f7f6fb 100%);border:1px solid rgba(166,42,96,0.18) !important;">
        <div class="card-body p-3 p-md-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
              <span class="badge rounded-pill mb-1" style="background:var(--bi-hibiscus);color:#fff;">
                <i class="bi bi-terminal-fill me-1"></i>Developer Mode (Google Verified)
              </span>
              <div class="small text-dark fw-600">
                <?php if (!empty($devPreviewUser)): ?>
                  Inspecting User Dashboard: <strong><?= h($devPreviewUser['name']) ?></strong> (<?= h($devPreviewUser['email']) ?>)
                <?php else: ?>
                  Viewing your own Dashboard view. Select any listing owner below to inspect what they see.
                <?php endif; ?>
              </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
              <form action="<?= APP_URL ?>index.php?page=dev_switch_user" method="POST" class="d-flex align-items-center gap-2 m-0">
                <?= csrfField() ?>
                <select name="target_user_id" class="form-select form-select-sm" style="min-width:220px;" onchange="this.form.submit()" aria-label="Switch user dashboard view">
                  <option value="0">— My Developer View —</option>
                  <?php foreach (($devSwitchUsers ?? []) as $du):
                    if (($du['role'] ?? '') === ROLE_ADMIN) continue;
                    $sel = (!empty($devPreviewUser) && (int)$devPreviewUser['user_id'] === (int)$du['user_id']) ? 'selected' : '';
                  ?>
                    <option value="<?= (int)$du['user_id'] ?>" <?= $sel ?>>
                      <?= h($du['name']) ?> (<?= (int)$du['listing_count'] ?> listing<?= (int)$du['listing_count'] !== 1 ? 's' : '' ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </form>

              <?php if (!empty($devPreviewUser)): ?>
                <form action="<?= APP_URL ?>index.php?page=dev_switch_user" method="POST" class="m-0">
                  <?= csrfField() ?>
                  <input type="hidden" name="target_user_id" value="0">
                  <button type="submit" class="btn btn-sm btn-outline-danger fw-600">Exit User View</button>
                </form>
              <?php endif; ?>

              <a href="<?= APP_URL ?>index.php?page=admin" class="btn btn-sm btn-outline-dark fw-600">
                <i class="bi bi-shield-lock me-1"></i>Admin Panel
              </a>
              <a href="<?= APP_URL ?>index.php?page=admin_add_listing" class="btn btn-sm btn-warning fw-700">
                <i class="bi bi-plus-circle me-1"></i>Add Listing (Dev)
              </a>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Dashboard header -->
    <div class="row align-items-center g-2 mb-4">
      <div class="col-12 col-sm">
        <h1 class="fw-800 mb-1">
          <i class="bi bi-grid me-2" style="color:var(--bi-hibiscus)"></i><?= !empty($devPreviewUser) ? 'User Dashboard (Preview)' : 'My Dashboard' ?>
        </h1>
        <p class="text-muted mb-0">
          <?= !empty($devPreviewUser) ? 'Viewing as' : 'Welcome back,' ?>
          <strong><?= h($dashUser['name'] ?? '') ?></strong>!
        </p>
      </div>
      <div class="col-12 col-sm-auto">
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
        $calls30  = 0; $wa30 = 0; $maps30 = 0; $leads30 = 0; $viewsAll = 0; $engTotal = 0;
        foreach ($leadsMap as $ls) {
            $calls30  += (int)($ls['calls_30d'] ?? 0);
            $wa30     += (int)($ls['wa_30d'] ?? 0);
            $maps30   += (int)($ls['maps_30d'] ?? 0);
            $leads30  += (int)($ls['total_30d'] ?? 0);
            $viewsAll += (int)($ls['views_all'] ?? 0);
            $engTotal += (int)($ls['total_engagement'] ?? 0);
        }
        ?>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card"><i class="bi bi-eye"></i><span><?= number_format($viewsAll) ?></span><small>Listing Views (<?= number_format($engTotal) ?> engaged)</small></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card bi-stat-card--green"><i class="bi bi-whatsapp"></i><span><?= $wa30 ?></span><small>WhatsApp (30d · <?= $leads30 ?> leads)</small></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card bi-stat-card--orange"><i class="bi bi-telephone"></i><span><?= $calls30 ?></span><small>Calls (30d · <?= $maps30 ?> maps)</small></div>
        </div>
        <div class="col-6 col-md-3">
          <div class="bi-stat-card bi-stat-card--blue"><i class="bi bi-chat-square-quote"></i><span><?= $totalRev ?></span><small>Customer Reviews</small></div>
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
                <div class="flex-grow-1 min-w-0 overflow-hidden">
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
                <?php $lStat = $leadsMap[(int)$l['listing_id']] ?? ['total_30d' => 0, 'views_all' => 0, 'total_engagement' => 0]; ?>
                <span class="small text-muted">
                  <i class="bi bi-eye me-1" style="color:var(--bi-hibiscus)"></i><strong><?= number_format((int)$lStat['views_all']) ?></strong> views · <strong><?= number_format((int)$lStat['total_engagement']) ?></strong> engaged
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
              <div class="bi-dash-card-actions">
                <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($l['slug']) ?>"
                   class="btn btn-sm btn-light border d-flex align-items-center justify-content-center gap-1"
                   title="View">
                  <i class="bi bi-eye"></i><span>View</span>
                </a>
                <a href="<?= APP_URL ?>index.php?page=edit_listing&id=<?= (int)$l['listing_id'] ?>"
                   class="btn btn-sm btn-light border d-flex align-items-center justify-content-center gap-1"
                   style="color:var(--bi-hibiscus);" title="Edit">
                  <i class="bi bi-pencil"></i><span>Edit</span>
                </a>
                <form action="<?= APP_URL ?>index.php?page=delete_listing" method="POST" class="d-inline"
                      onsubmit="return confirm('Delete this listing permanently?')">
                  <?= csrfField() ?>
                  <input type="hidden" name="listing_id" value="<?= (int)$l['listing_id'] ?>">
                  <button class="btn btn-sm btn-outline-danger d-flex align-items-center justify-content-center"
                          title="Delete" aria-label="Delete listing" type="submit">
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
      <!-- Owner Reviews & Public Replies -->
      <div class="card border-0 shadow-sm rounded-4 mb-5" id="biOwnerReviews">
        <div class="card-header bg-white border-0 pt-4 px-4 pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h4 class="fw-800 mb-0"><i class="bi bi-chat-square-quote me-2" style="color:var(--bi-hibiscus)"></i>Customer Reviews &amp; Replies</h4>
            <p class="text-muted small mb-0 mt-1">Reply publicly to customer reviews just like Google Business Reviews. Replies appear live on your listing page.</p>
          </div>
          <span class="badge bg-light text-dark border fs-6 py-2 px-3"><?= count($ownerReviews ?? []) ?> review<?= count($ownerReviews ?? []) !== 1 ? 's' : '' ?></span>
        </div>
        <div class="card-body p-4">
          <?php if (empty($ownerReviews)): ?>
            <p class="text-muted mb-0">No customer reviews yet. When customers rate and review your listing, you can read and respond publicly right here.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($ownerReviews as $orv):
                $orid = (int)$orv['review_id'];
                $hasReply = !empty($orv['owner_reply']);
              ?>
                <div class="border rounded-4 p-3 bg-light-subtle">
                  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                      <span class="fw-700"><?= h($orv['user_name']) ?></span>
                      <span class="text-muted small ms-2">on <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($orv['listing_slug']) ?>#review-<?= $orid ?>" class="text-decoration-none fw-600"><?= h($orv['listing_name']) ?></a></span>
                      <div class="d-flex gap-1 mt-1">
                        <?php for ($i=1;$i<=5;$i++): ?>
                          <i class="bi bi-star<?= $i<=(int)$orv['rating'] ? '-fill text-warning' : ' text-muted' ?> small"></i>
                        <?php endfor; ?>
                      </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                      <?php if ($hasReply): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle small">Replied</span>
                      <?php else: ?>
                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle small">Needs Reply</span>
                      <?php endif; ?>
                      <span class="text-muted small"><?= date('d M Y', strtotime($orv['created_at'])) ?></span>
                    </div>
                  </div>

                  <p class="mb-3 text-muted small"><?= nl2br(h($orv['comment'] ?? '')) ?></p>

                  <?php if ($hasReply):
                    $dashReplyAvatar = !empty($orv['listing_logo'])
                        ? UPLOAD_URL . h($orv['listing_logo'])
                        : (!empty($orv['listing_image']) ? UPLOAD_URL . h($orv['listing_image']) : '');
                    $dashReplyInit = mb_strtoupper(mb_substr(trim((string)($orv['listing_name'] ?? 'B')), 0, 1));
                  ?>
                    <div class="bi-owner-reply-box mb-3">
                      <div class="d-flex align-items-center gap-2 mb-1">
                        <?php if ($dashReplyAvatar !== ''): ?>
                          <img src="<?= $dashReplyAvatar ?>" alt="<?= h($orv['listing_name']) ?>" width="26" height="26" loading="lazy" decoding="async"
                               class="bi-owner-reply-avatar" onerror="this.style.display='none'">
                        <?php else: ?>
                          <span class="bi-owner-reply-avatar bi-owner-reply-avatar--monogram" aria-hidden="true"><?= h($dashReplyInit) ?></span>
                        <?php endif; ?>
                        <span class="fw-700 small" style="color:var(--bi-hibiscus-dk);">
                          <i class="bi bi-patch-check-fill me-1"></i>Your Public Response
                        </span>
                      </div>
                      <p class="mb-0 small text-dark bi-owner-reply-text"><?= nl2br(h((string)$orv['owner_reply'])) ?></p>
                    </div>
                  <?php endif; ?>

                  <form action="<?= APP_URL ?>index.php?page=reply_review" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="review_id" value="<?= $orid ?>">
                    <input type="hidden" name="return_to" value="dashboard">
                    <textarea name="owner_reply" rows="2" maxlength="1000" required
                              class="form-control form-control-sm bi-form-input mb-2"
                              placeholder="Write your public reply to <?= h($orv['user_name']) ?>…"><?= h((string)($orv['owner_reply'] ?? '')) ?></textarea>
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                      <button type="submit" class="btn btn-sm fw-700 px-4 py-2 rounded-pill"
                              style="background:var(--bi-hibiscus);color:#fff;border:none;white-space:nowrap;">
                        <i class="bi bi-send me-1"></i><?= $hasReply ? 'Update Reply' : 'Post Reply' ?>
                      </button>
                    </div>
                  </form>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
