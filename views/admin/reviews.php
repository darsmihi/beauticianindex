<?php
// views/admin/reviews.php
$pageTitle = 'Admin – Reviews';
include BASE_PATH . 'views/partials/header.php';
?>

<section class="bi-section py-4">
  <div class="container-xl">
    <?php include BASE_PATH . 'views/partials/admin_nav.php'; ?>
    
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <h2 class="fw-800 fs-4 mb-0">All Reviews</h2>
      <?php if (!empty($spamCount)): ?>
        <form action="<?= APP_URL ?>index.php?page=admin_purge_spam_reviews" method="POST"
              onsubmit="return confirm('Permanently delete <?= (int)$spamCount ?> detected bot/spam review(s) from the database?');">
          <?= csrfField() ?>
          <button type="submit" class="btn btn-danger btn-sm fw-700">
            <i class="bi bi-shield-x me-1"></i>Purge <?= (int)$spamCount ?> Bot / Spam Review<?= (int)$spamCount !== 1 ? 's' : '' ?>
          </button>
        </form>
      <?php endif; ?>
    </div>

    <?php if (!empty($spamCount)): ?>
      <div class="alert alert-warning small mb-4">
        <i class="bi bi-robot me-1"></i>
        Detected <strong><?= (int)$spamCount ?></strong> legacy bot/spam review(s) in the database (already hidden from public listings). Click <strong>Purge</strong> above to delete them permanently.
      </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Listing</th>
              <th>Reviewer</th>
              <th>Rating</th>
              <th>Comment &amp; Reply</th>
              <th>Date</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($reviews)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">No reviews yet.</td></tr>
            <?php else: foreach ($reviews as $r): ?>
              <tr>
                <td class="fw-600 small"><?= h($r['listing_name'] ?? '—') ?></td>
                <td>
                  <?= h($r['user_name']) ?>
                  <?php if (ReviewModel::isBotReview($r)): ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">Bot/Spam</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php for ($i=1;$i<=5;$i++): ?>
                    <i class="bi bi-star<?= $i<=(int)$r['rating']?'-fill text-warning':' text-muted'?> small"></i>
                  <?php endfor; ?>
                </td>
                <td class="small" style="max-width:240px">
                  <?= h(mb_substr($r['comment'] ?? '', 0, 100)) ?><?= strlen($r['comment'] ?? '') > 100 ? '…' : '' ?>
                  <?php if (!empty($r['owner_reply'])): ?>
                    <div class="mt-1 text-success" style="font-size:.76rem;"><i class="bi bi-reply-fill me-1"></i>Owner replied: <?= h(mb_substr((string)$r['owner_reply'], 0, 60)) ?></div>
                  <?php endif; ?>
                </td>
                <td class="small text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                <td class="text-center">
                  <div class="d-inline-flex gap-1 align-items-center">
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
