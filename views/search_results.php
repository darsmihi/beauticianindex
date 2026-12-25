<?php
// views/search_results.php
$pageTitle = 'Search Results';
if (!empty($query) || !empty($city)) {
    $parts = [];
    if ($query) $parts[] = '"' . h($query) . '"';
    if ($city)  $parts[] = h($city);
    $pageTitle = 'Results for ' . implode(' in ', $parts);
}
include BASE_PATH . 'views/partials/header.php';

$selectedCatId = $categoryId;
?>

<section class="bi-section py-4">
  <div class="container-xl">

    <!-- Search refinement bar -->
    <form action="<?= APP_URL ?>index.php" method="GET" class="bi-search-refine-bar mb-4 position-relative">
      <input type="hidden" name="page" value="search">
      <div class="row g-2">
        <div class="col-md-4 col-sm-6">
          <input type="text" name="q" class="form-control" placeholder="Service or business…"
                 value="<?= h($query) ?>">
        </div>
        <div class="col-md-3 col-sm-6">
          <input type="text" name="city" class="form-control" placeholder="City or area"
                 value="<?= h($city) ?>">
        </div>
        <div class="col-md-3 col-sm-6">
          <select name="cat" class="form-select">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['category_id'] ?>"
                <?= $selectedCatId === (int)$cat['category_id'] ? 'selected' : '' ?>>
                <?= h($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 col-sm-6">
          <button class="btn btn-warning w-100 fw-600" type="submit">
            <i class="bi bi-search me-1"></i>Filter
          </button>
        </div>
      </div>
    </form>

    <!-- Active filter chips -->
    <?php
    $activeFilters = [];
    if ($query !== '') {
        $activeFilters[] = ['label' => 'Search: "' . $query . '"', 'params' => array_filter(['page' => 'search', 'city' => $city, 'cat' => $selectedCatId ?: null, 'featured' => !empty($featuredOnly) ? 1 : null])];
    }
    if ($city !== '') {
        $activeFilters[] = ['label' => 'City: ' . $city, 'params' => array_filter(['page' => 'search', 'q' => $query, 'cat' => $selectedCatId ?: null, 'featured' => !empty($featuredOnly) ? 1 : null])];
    }
    if ($selectedCatId > 0) {
        $selCatName = 'Category';
        foreach ($categories as $c) {
            if ((int)$c['category_id'] === $selectedCatId) { $selCatName = $c['name']; break; }
        }
        $activeFilters[] = ['label' => $selCatName, 'params' => array_filter(['page' => 'search', 'q' => $query, 'city' => $city, 'featured' => !empty($featuredOnly) ? 1 : null])];
    }
    if (!empty($featuredOnly)) {
        $activeFilters[] = ['label' => 'Featured Only', 'params' => array_filter(['page' => 'search', 'q' => $query, 'city' => $city, 'cat' => $selectedCatId ?: null])];
    }
    if (!empty($activeFilters)): ?>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="small text-muted fw-600">Active filters:</span>
        <?php foreach ($activeFilters as $af): ?>
          <a href="<?= APP_URL . 'index.php?' . http_build_query($af['params']) ?>"
             class="badge rounded-pill bg-white text-dark border px-3 py-2 text-decoration-none d-inline-flex align-items-center gap-1 shadow-sm"
             title="Remove filter">
            <?= h($af['label']) ?> <i class="bi bi-x-lg text-muted" style="font-size:0.7rem;"></i>
          </a>
        <?php endforeach; ?>
        <a href="<?= APP_URL ?>index.php?page=search" class="small fw-600 text-decoration-none ms-1" style="color:var(--bi-hibiscus);">
          Clear All
        </a>
      </div>
    <?php endif; ?>

    <!-- Results header -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <h2 class="fs-5 fw-700 mb-0">
        <?= $total ?> listing<?= $total !== 1 ? 's' : '' ?> found
        <?php if ($query): ?> for <em><?= h($query) ?></em><?php endif; ?>
        <?php if ($city):  ?> in <em><?= h($city) ?></em><?php endif; ?>
      </h2>
      <div class="d-flex align-items-center gap-2">
        <?php $curSort = $sort ?? 'featured'; ?>
        <form action="<?= APP_URL ?>index.php" method="GET" class="d-inline-flex align-items-center m-0">
          <input type="hidden" name="page" value="search">
          <?php if ($query !== ''): ?><input type="hidden" name="q" value="<?= h($query) ?>"><?php endif; ?>
          <?php if ($city !== ''): ?><input type="hidden" name="city" value="<?= h($city) ?>"><?php endif; ?>
          <?php if ($selectedCatId > 0): ?><input type="hidden" name="cat" value="<?= (int)$selectedCatId ?>"><?php endif; ?>
          <?php if (!empty($featuredOnly)): ?><input type="hidden" name="featured" value="1"><?php endif; ?>
          <select name="sort" class="form-select form-select-sm" aria-label="Sort listings" onchange="this.form.submit()" style="min-width:165px;">
            <option value="featured" <?= $curSort === 'featured' ? 'selected' : '' ?>>Best Match (Rated &amp; Engaged)</option>
            <option value="rating" <?= $curSort === 'rating' ? 'selected' : '' ?>>Top Rated &amp; Quality</option>
            <option value="popular" <?= $curSort === 'popular' ? 'selected' : '' ?>>Most Engaged &amp; Viewed</option>
            <option value="newest" <?= $curSort === 'newest' ? 'selected' : '' ?>>Newest</option>
          </select>
        </form>
        <div class="btn-group btn-group-sm" role="group" aria-label="Results layout switcher">
          <button type="button" class="btn btn-outline-secondary active" id="gridViewBtn" title="Grid view" aria-pressed="true">
            <i class="bi bi-grid-3x3-gap"></i>
          </button>
          <button type="button" class="btn btn-outline-secondary" id="listViewBtn" title="List view" aria-pressed="false">
            <i class="bi bi-list-ul"></i>
          </button>
        </div>
      </div>
    </div>

    <?php if (empty($listings)): ?>
      <div class="bi-empty-state text-center py-5 px-3 my-4 mx-auto bg-white rounded-4 shadow-sm" style="max-width: 600px;">
        <svg class="bi-empty-svg mb-3" width="160" height="140" viewBox="0 0 160 140" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <circle cx="80" cy="70" r="56" fill="#FFF0F3"/>
          <circle cx="80" cy="70" r="42" fill="#FFE2E7"/>
          <!-- Magnifying glass -->
          <circle cx="72" cy="62" r="26" stroke="#A62A60" stroke-width="4.5" fill="#FFFFFF"/>
          <path d="M91 81L114 104" stroke="#A62A60" stroke-width="5" stroke-linecap="round"/>
          <!-- Sparkles & beauty accents -->
          <path d="M72 48V56M72 68V76M58 62H66M78 62H86" stroke="#DB6C7C" stroke-width="2.5" stroke-linecap="round"/>
          <path d="M112 42L114 46L118 48L114 50L112 54L110 50L106 48L110 46L112 42Z" fill="#F59E0B"/>
          <circle cx="44" cy="52" r="3" fill="#DB6C7C"/>
          <circle cx="120" cy="82" r="2.5" fill="#F59E0B"/>
        </svg>
        <h4 class="fw-700 mb-2" style="color: var(--bi-dark);">No matching professionals found</h4>
        <p class="text-muted mb-3" style="max-width: 440px; margin: 0 auto;">
          <?php if (!empty($query)): ?>
            We couldn't find matches for "<strong><?= h($query) ?></strong>"<?= !empty($city) ? ' in ' . h($city) : '' ?>.
          <?php else: ?>
            No listings matched your selected filters.
          <?php endif; ?>
          Try searching for popular beauty services:
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
          <?php $cityQ = $city !== '' ? '&city=' . urlencode($city) : ''; ?>
          <a href="<?= APP_URL ?>index.php?page=search&q=Bridal<?= $cityQ ?>" class="badge rounded-pill bg-light text-dark border px-3 py-2 text-decoration-none">Bridal Makeup</a>
          <a href="<?= APP_URL ?>index.php?page=search&q=Hair<?= $cityQ ?>" class="badge rounded-pill bg-light text-dark border px-3 py-2 text-decoration-none">Hair Styling</a>
          <a href="<?= APP_URL ?>index.php?page=search&q=Parlour<?= $cityQ ?>" class="badge rounded-pill bg-light text-dark border px-3 py-2 text-decoration-none">Beauty Parlour</a>
          <a href="<?= APP_URL ?>index.php?page=search&q=Skin<?= $cityQ ?>" class="badge rounded-pill bg-light text-dark border px-3 py-2 text-decoration-none">Skin Care</a>
          <?php if ($city !== '' && $query !== ''): ?>
            <a href="<?= APP_URL ?>index.php?page=search&city=<?= urlencode($city) ?>" class="badge rounded-pill bg-light text-dark border px-3 py-2 text-decoration-none">All in <?= h($city) ?></a>
          <?php endif; ?>
        </div>
        <div>
          <a href="<?= APP_URL ?>index.php?page=search" class="btn bi-btn-cta px-4 py-2">
            <i class="bi bi-arrow-counterclockwise me-2"></i>Clear Filters & View All
          </a>
        </div>
      </div>
    <?php else: ?>
      <!-- Grid view -->
      <div id="gridView" class="row g-4 row-cols-1 row-cols-sm-2 row-cols-lg-3">
        <?php foreach ($listings as $listing): ?>
          <?php include BASE_PATH . 'views/partials/listing_card.php'; ?>
        <?php endforeach; ?>
      </div>

      <!-- List view (hidden by default) -->
      <div id="listView" style="display:none">
        <?php foreach ($listings as $l): ?>
          <?php
          $imgS = !empty($l['image']) ? UPLOAD_URL . h($l['image']) : APP_URL . 'assets/images/placeholder.jpg';
          $starsS = '';
          $avgS = round((float)($l['avg_rating'] ?? 0));
          for ($i=1;$i<=5;$i++) $starsS .= '<i class="bi bi-star'.($i<=$avgS?'-fill text-warning':' text-muted').'"></i>';
          ?>
          <div class="bi-list-card d-flex gap-3 mb-3 p-3 bg-white shadow-sm">
            <img src="<?= $imgS ?>" alt="<?= h($l['name']) ?>"
                 class="bi-list-thumb rounded" width="120" height="90" loading="lazy" decoding="async">
            <div class="flex-grow-1 min-w-0">
              <h5 class="fw-700 mb-1">
                <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($l['slug']) ?>"
                   class="text-decoration-none text-dark"><?= h($l['name']) ?></a>
              </h5>
              <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <?= $starsS ?>
                <?php if ((float)($l['avg_rating'] ?? 0) > 0): ?>
                  <span class="fw-700 small text-dark"><?= number_format((float)$l['avg_rating'], 1) ?></span>
                <?php endif; ?>
                <span class="text-muted small">(<?= (int)($l['review_count'] ?? 0) ?>)</span>
                <?php $listEng = (int)($l['engagement_count'] ?? 0); if ($listEng > 0): ?>
                  <span class="text-muted small">· <i class="bi bi-eye me-1"></i><?= number_format($listEng) ?> engaged</span>
                <?php endif; ?>
                <span class="badge bg-light text-dark border small"><?= h($l['category_name']) ?></span>
              </div>
              <?php
              $listLocParts = array_filter([
                  trim((string)($l['city'] ?? '')),
                  trim((string)($l['state'] ?? '')),
              ]);
              $listLocText = implode(', ', array_unique($listLocParts));
              ?>
              <?php if ($listLocText !== ''): ?>
              <p class="text-muted small mb-2">
                <i class="bi bi-geo-alt me-1 text-danger"></i><?= h($listLocText) ?>
              </p>
              <?php endif; ?>
              <div class="d-flex gap-2 flex-wrap">
                <?php $listLid = (int)($l['listing_id'] ?? 0); ?>
                <?php if (!empty($l['phone'])): ?>
                  <a href="tel:<?= h($l['phone']) ?>" data-lead-id="<?= $listLid ?>" data-lead-type="call" class="btn btn-sm fw-600" style="background:var(--bi-hibiscus);color:#fff;border:none;">
                    <i class="bi bi-telephone-fill me-1"></i>Call
                  </a>
                <?php endif; ?>
                <?php if ($l['whatsapp']): ?>
                  <a href="<?= formatWhatsAppUrl($l['whatsapp']) ?>" data-lead-id="<?= $listLid ?>" data-lead-type="whatsapp"
                     target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm fw-600">
                    <i class="bi bi-whatsapp me-1"></i>WhatsApp
                  </a>
                <?php endif; ?>
                <a href="<?= APP_URL ?>index.php?page=listing&slug=<?= h($l['slug']) ?>"
                   class="btn btn-light border btn-sm fw-600">
                  View Details
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
        <nav class="mt-4">
          <ul class="pagination justify-content-center">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link"
                   href="<?= APP_URL ?>index.php?page=search&q=<?= urlencode($query) ?>&city=<?= urlencode($city) ?>&cat=<?= $selectedCatId ?><?= !empty($featuredOnly) ? '&featured=1' : '' ?>&sort=<?= urlencode($curSort ?? 'featured') ?>&p=<?= $p ?>">
                  <?= $p ?>
                </a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>

    <?php endif; ?>

  </div>
</section>

<?php
$extraFooter = '<script>
(function(){
  var gBtn = document.getElementById("gridViewBtn");
  var lBtn = document.getElementById("listViewBtn");
  var gEl  = document.getElementById("gridView");
  var lEl  = document.getElementById("listView");
  if (!gBtn || !lBtn || !gEl || !lEl) return;

  function applyMode(mode, animate) {
    var isList = (mode === "list");
    gEl.style.display = isList ? "none" : "";
    lEl.style.display = isList ? "" : "none";
    gBtn.classList.toggle("active", !isList);
    lBtn.classList.toggle("active", isList);
    gBtn.setAttribute("aria-pressed", !isList ? "true" : "false");
    lBtn.setAttribute("aria-pressed", isList ? "true" : "false");
    var activePanel = isList ? lEl : gEl;
    if (animate) {
      activePanel.classList.remove("bi-panel-enter");
      void activePanel.offsetWidth;
      activePanel.classList.add("bi-panel-enter");
    }
    try { sessionStorage.setItem("bi_search_layout", mode); } catch (e) {}
  }

  try {
    if (sessionStorage.getItem("bi_search_layout") === "list") {
      applyMode("list", false);
    }
  } catch (e) {}

  gBtn.addEventListener("click", function(){ applyMode("grid", true); });
  lBtn.addEventListener("click", function(){ applyMode("list", true); });
})();
</script>';
include BASE_PATH . 'views/partials/footer.php'; ?>
