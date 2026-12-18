<?php
// views/admin/reviews.php
$pageTitle = 'Admin – Reviews';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>
    
    <h2 class="fw-800 fs-4 mb-4">All Reviews</h2>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Listing</th>
              <th>Reviewer</th>
              <th>Rating</th>
              <th>Comment</th>
              <th>Date</th>
              <th>Status</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($reviews)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">No reviews yet.</td></tr>
            <?php else: foreach ($reviews as $r): ?>
              <tr>
                <td class="fw-600 small"><?= h($r['listing_name'] ?? '—') ?></td>
                <td><?= h($r['user_name']) ?></td>
                <td>
                  <?php for ($i=1;$i<=5;$i++): ?>
                    <i class="bi bi-star<?= $i<=(int)$r['rating']?'-fill text-warning':' text-muted'?> small"></i>
                  <?php endfor; ?>
                </td>
                <td class="small" style="max-width:200px"><?= h(mb_substr($r['comment'] ?? '', 0, 100)) ?><?= strlen($r['comment'] ?? '') > 100 ? '…' : '' ?></td>
                <td class="small text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                <td>
                  <?php if (!empty($r['is_approved'])): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Approved</span>
                  <?php else: ?>
                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning">Pending</span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <div class="d-inline-flex gap-1 align-items-center">
                    <?php if (empty($r['is_approved'])): ?>
                      <form action="<?= APP_URL ?>index.php?page=admin_approve_review" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int)$r['review_id'] ?>">
                        <button class="btn btn-sm btn-outline-success" type="submit" title="Approve Review">
                          <i class="bi bi-check-lg"></i>
                        </button>
                      </form>
                    <?php endif; ?>
                    <form action="<?= APP_URL ?>index.php?page=admin_delete_review" method="POST"
                          onsubmit="return confirm('Delete this review?')">
                      <?= csrfField() ?>
                      <input type="hidden" name="id" value="<?= (int)$r['review_id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" type="submit" title="Delete Review">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php include BASE_PATH . 'views/partials/footer.php'; ?>
