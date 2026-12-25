<?php
// views/admin/users.php – Admin Users List
$pageTitle = 'Registered Users';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
 <div class="container-xl">

  <!-- Admin Top Nav -->
  <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>

  <div class="row g-4">
    <div class="col-12">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-700 mb-0"><i class="bi bi-people me-2 text-primary"></i>All Registered Users (<?= count($users) ?>)</h5>
      </div>

      <?php if (empty($users)): ?>
        <div class="alert alert-info border-0 shadow-sm rounded-3">No registered users found.</div>
      <?php else: ?>
        <div class="table-responsive bg-white rounded-3 shadow-sm border p-0">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4">User</th>
                <th>Contact</th>
                <th>Registration Date</th>
                <th>Payment Status</th>
                <th>Listing Status</th>
                <?php if (function_exists('isDeveloper') && isDeveloper()): ?>
                  <th class="text-end pe-4">User Preview</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
              <tr>
                <td class="ps-4">
                  <div class="fw-bold text-dark">
                    <?= h($u['name']) ?>
                    <?php if (function_exists('isDeveloper') && isDeveloper() && defined('DEVELOPER_EMAIL') && strcasecmp((string)$u['email'], DEVELOPER_EMAIL) === 0): ?>
                      <span class="badge badge-sm ms-1" style="background:var(--bi-hibiscus);color:#fff;font-size:0.65rem;">Developer</span>
                    <?php elseif ($u['role'] === 'admin'): ?>
                      <span class="badge badge-sm bg-dark ms-1" style="font-size:0.65rem;">Admin</span>
                    <?php endif; ?>
                  </div>
                </td>
                <td>
                  <div class="small">
                    <div class="text-muted"><i class="bi bi-envelope me-1"></i> <a href="mailto:<?= h($u['email']) ?>" class="text-decoration-none text-primary"><?= h($u['email']) ?></a></div>
                    <?php if (!empty($u['phone'])): ?>
                      <div class="text-muted mt-1"><i class="bi bi-telephone me-1"></i> <?= h($u['phone']) ?></div>
                    <?php endif; ?>
                  </div>
                </td>
                <td>
                  <span class="text-muted small">
                    <i class="bi bi-calendar3 me-1"></i> <?= date('d M Y, h:i A', strtotime($u['created_at'])) ?>
                  </span>
                </td>
                <td>
                  <?php if ($u['paid_count'] > 0): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-3 py-2 fw-600">
                      <i class="bi bi-check-circle-fill me-1"></i> Paid
                    </span>
                  <?php else: ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-3 py-2 fw-600">
                      <i class="bi bi-clock-history me-1"></i> Unpaid
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($u['listing_count'] > 0): ?>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-3 py-2 fw-600">
                      <i class="bi bi-shop me-1"></i> Listed
                    </span>
                  <?php else: ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-3 py-2 fw-600">
                      <i class="bi bi-x-circle me-1"></i> Unlisted
                    </span>
                  <?php endif; ?>
                </td>
                <?php if (function_exists('isDeveloper') && isDeveloper()): ?>
                  <td class="text-end pe-4">
                    <?php if (($u['role'] ?? '') !== ROLE_ADMIN): ?>
                      <form action="<?= APP_URL ?>index.php?page=dev_switch_user" method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="target_user_id" value="<?= (int)$u['user_id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-dark fw-600">
                          <i class="bi bi-person-workspace me-1"></i>View Dashboard
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">—</span>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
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
