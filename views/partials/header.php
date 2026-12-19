<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light only">
  <meta name="supported-color-schemes" content="light">
  <title><?= h($pageTitle ?? APP_NAME) ?> – <?= APP_NAME ?></title>
  <meta name="description" content="<?= h($pageDesc ?? APP_TAGLINE) ?>">

  <?php
  // Canonical URL calculation (S3)
  if (empty($canonicalUrl)) {
      $reqPage = $_GET['page'] ?? 'home';
      if ($reqPage === 'home' || empty($_GET)) {
          $canonicalUrl = APP_URL;
      } else {
          $allowedParams = ['page', 'slug', 'cat', 'cat_slug', 'id'];
          $filteredParams = array_intersect_key($_GET, array_flip($allowedParams));
          $canonicalUrl = APP_URL . 'index.php' . (!empty($filteredParams) ? '?' . http_build_query($filteredParams) : '');
      }
  }
  // Open Graph & Twitter Card defaults (S2)
  $ogTitle = $ogTitle ?? ($pageTitle ?? APP_NAME);
  $ogDesc  = $ogDesc  ?? ($pageDesc ?? APP_TAGLINE);
  $ogImage = $ogImage ?? (APP_URL . 'assets/images/logo-full.png');
  $ogType  = $ogType  ?? 'website';
  ?>
  <link rel="canonical" href="<?= h($canonicalUrl) ?>">

  <!-- Open Graph / Social Sharing (WhatsApp, Facebook, LinkedIn) -->
  <meta property="og:type" content="<?= h($ogType) ?>">
  <meta property="og:title" content="<?= h($ogTitle) ?>">
  <meta property="og:description" content="<?= h($ogDesc) ?>">
  <meta property="og:url" content="<?= h($canonicalUrl) ?>">
  <meta property="og:image" content="<?= h($ogImage) ?>">
  <meta property="og:site_name" content="<?= h(APP_NAME) ?>">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= h($ogTitle) ?>">
  <meta name="twitter:description" content="<?= h($ogDesc) ?>">
  <meta name="twitter:image" content="<?= h($ogImage) ?>">

  <!-- Preconnect external resources -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdn.jsdelivr.net">

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,500;0,600;0,700;0,800;0,900;1,600&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Custom CSS -->
  <link href="<?= APP_URL ?>assets/css/style.css?v=<?= filemtime(BASE_PATH.'assets/css/style.css') ?>" rel="stylesheet">
  <!-- Mobile layer (phones & tablets) -->
  <link href="<?= APP_URL ?>assets/css/mobile.css?v=<?= filemtime(BASE_PATH.'assets/css/mobile.css') ?>" rel="stylesheet">

  <!-- Favicon -->
  <link rel="icon"             type="image/png" href="<?= APP_URL ?>assets/images/logo-icon.png">
  <link rel="shortcut icon"    type="image/png" href="<?= APP_URL ?>assets/images/logo-icon.png">
  <link rel="apple-touch-icon"                  href="<?= APP_URL ?>assets/images/logo-icon.png">
  <meta name="theme-color" content="#a62a60">

  <?= $extraHead ?? '' ?>
  <!-- Expose PHP config to JS -->
  <script>window.APP_URL = '<?= APP_URL ?>';</script>
</head>
<body>

<!-- Accessible skip-to-content link (WCAG 2.2 AA) -->
<a href="#main-content" class="bi-skip-link">Skip to main content</a>

<!-- ═══ NAVBAR ═══════════════════════════════════════════════ -->
<nav class="navbar navbar-expand-lg bi-navbar sticky-top">
  <div class="container-xl">

    <!-- Logo -->
    <a class="navbar-brand" href="<?= APP_URL ?>">
      <?php
      $logoFull = BASE_PATH . 'assets/images/logo-full.png';
      if (file_exists($logoFull)): ?>
        <img src="<?= APP_URL ?>assets/images/logo-full.png"
             class="bi-brand-logo" height="44" alt="<?= APP_NAME ?>">
      <?php else: ?>
        <div class="d-flex flex-column notranslate" translate="no">
          <span class="bi-brand-text"><?= APP_NAME ?></span>
          <span class="bi-brand-tag"><?= APP_TAGLINE ?></span>
        </div>
      <?php endif; ?>
    </a>

    <!-- Mobile controls: Search icon + Language toggle + Hamburger -->
    <div class="d-flex align-items-center gap-2 d-lg-none">
      <button type="button"
              class="btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center"
              style="width:36px;height:36px;"
              aria-label="Open search"
              title="Search"
              onclick="var nav=document.getElementById('mainNav');if(nav&&typeof bootstrap!=='undefined'){bootstrap.Collapse.getOrCreateInstance(nav).show();setTimeout(function(){var inp=nav.querySelector('.bi-ham-input');if(inp)inp.focus();},260);}">
        <i class="bi bi-search" style="color:var(--bi-hibiscus);"></i>
      </button>
      <button type="button"
              class="btn btn-sm bi-lang-toggle notranslate"
              translate="no"
              aria-label="Switch language to Malayalam"
              title="മലയാളത്തിലേക്ക് മാറ്റുക">
        <i class="bi bi-translate"></i>
        <span class="bi-lang-label">മലയാളം</span>
      </button>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
              aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse bi-nav-collapse" id="mainNav">

      <!-- Desktop search bar (hidden on homepage where hero search is primary) -->
      <?php
      $navCurPage = $GLOBALS['currentPage'] ?? ($_GET['page'] ?? 'home');
      $isHomeNav  = ($navCurPage === 'home' || $navCurPage === '');
      if (!$isHomeNav): ?>
      <form class="d-none d-lg-flex mx-3 flex-grow-1 bi-navbar-search position-relative"
            action="<?= APP_URL ?>index.php" method="GET">
        <input type="hidden" name="page" value="search">
        <div class="input-group">
          <input type="text" name="q" class="form-control bi-search-input"
                 value="<?= h($_GET['q'] ?? '') ?>"
                 placeholder="Search services, salons, artists…">
          <input type="text" name="city" id="navCityInput" class="form-control bi-city-input"
                 value="<?= h($_GET['city'] ?? '') ?>"
                 placeholder="City or area">
          <button class="btn btn-search px-3" type="submit">
            <i class="bi bi-search"></i>
          </button>
        </div>
      </form>
      <?php endif; ?>

      <!-- Mobile search (inside hamburger, hidden on lg+) -->
      <div class="bi-hamburger-search d-lg-none px-2 pt-3 pb-2">
        <form action="<?= APP_URL ?>index.php" method="GET" class="position-relative">
          <input type="hidden" name="page" value="search">
          <div class="bi-ham-search-pill">
            <input type="text" name="q" class="bi-ham-input"
                   placeholder="Search salons, artists…"
                   value="<?= h($_GET['q'] ?? '') ?>">
            <input type="text" name="city" class="bi-ham-input bi-ham-city"
                   placeholder="City or area"
                   value="<?= h($_GET['city'] ?? '') ?>">
            <button class="bi-ham-search-btn" type="submit">
              <i class="bi bi-search"></i>
            </button>
          </div>
        </form>
      </div>

      <!-- Nav links -->
      <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('home') ?>" href="<?= APP_URL ?>">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('search') ?>" href="<?= APP_URL ?>index.php?page=search">Browse</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('events') ?>" href="<?= APP_URL ?>index.php?page=events">Events</a>
        </li>
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('shop') ?>" href="<?= APP_URL ?>index.php?page=shop">Shop</a>
        </li>

        <!-- Desktop single-button language switch (EN <-> മലയാളം) -->
        <li class="nav-item d-none d-lg-flex align-items-center ms-lg-1">
          <button type="button"
                  class="btn btn-sm bi-lang-toggle notranslate"
                  translate="no"
                  aria-label="Switch language to Malayalam"
                  title="മലയാളത്തിലേക്ക് മാറ്റുക">
            <i class="bi bi-translate"></i>
            <span class="bi-lang-label">മലയാളം</span>
          </button>
        </li>

        <?php if (isLoggedIn()): $u = currentUser(); ?>
          <?php if (isAdmin()): ?>
            <li class="nav-item">
              <a class="nav-link bi-nav-link <?= activeTab('admin') ?>" href="<?= APP_URL ?>index.php?page=admin">
                <i class="bi bi-shield-lock me-1" style="color:var(--bi-hibiscus)"></i>Admin
              </a>
            </li>
          <?php endif; ?>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
              <?php if ($u['avatar']): ?>
                <img src="<?= safeUrl($u['avatar']) ?>" class="rounded-circle" width="30" height="30" alt="">
              <?php else: ?>
                <div class="bi-avatar-placeholder"><i class="bi bi-person-fill"></i></div>
              <?php endif; ?>
              <?= h($u['name']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow">
              <li><a class="dropdown-item" href="<?= APP_URL ?>index.php?page=dashboard">
                <i class="bi bi-grid me-2"></i>My Dashboard
              </a></li>
              <li><a class="dropdown-item" href="<?= APP_URL ?>index.php?page=add_listing">
                <i class="bi bi-plus-circle me-2"></i>Add Listing
              </a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form action="<?= APP_URL ?>index.php?page=logout" method="POST" class="m-0">
                  <?= csrfField() ?>
                  <button type="submit" class="dropdown-item text-danger w-100 text-start">
                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                  </button>
                </form>
              </li>
            </ul>
          </li>

        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link bi-nav-link" href="<?= APP_URL ?>index.php?page=login">Login</a>
          </li>
          <li class="nav-item">
            <a class="btn btn-sm px-4 bi-btn-cta bi-cta-nav-btn"
               href="<?= APP_URL ?>index.php?page=register">
              <i class="bi bi-plus-circle me-1"></i>List Your Business
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Flash messages -->
<?php $flash = getFlash(); if ($flash): ?>
<div class="container-xl mt-3">
  <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show shadow-sm" role="alert" aria-live="polite" aria-atomic="true">
    <i class="bi bi-info-circle me-2"></i>
    <?= h($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php endif; ?>
<!-- Hidden Google Translate mount point (controlled by single-button toggle) -->
<div id="google_translate_element" class="bi-gt-hidden" aria-hidden="true"></div>

<!-- Main Content Anchor (WCAG 2.2 AA) -->
<main id="main-content">
