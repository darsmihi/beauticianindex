<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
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

  <!-- Google Fonts (non-blocking so slow font CDN never stalls first paint) -->
  <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Open+Sans:wght@400;500;600;700&display=swap">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
  <noscript><link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,500;0,600;0,700;0,800;1,600&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>

  <!-- Preload Bootstrap Icons woff2 for instant icon paint -->
  <link rel="preload" as="font" type="font/woff2" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2?dd67030699838ea613ee6dbda90effa6" crossorigin>

  <!-- Bootstrap 5.3.6 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.6/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- Custom CSS -->
  <link href="<?= APP_URL ?>assets/css/style.css?v=<?= filemtime(BASE_PATH.'assets/css/style.css') ?>" rel="stylesheet">
  <!-- Mobile layer (phones & tablets) -->
  <link href="<?= APP_URL ?>assets/css/mobile.css?v=<?= filemtime(BASE_PATH.'assets/css/mobile.css') ?>" rel="stylesheet">
  <!-- Universal Liquid Glass optical overlay layer -->
  <link href="<?= APP_URL ?>assets/css/liquid-glass.css?v=<?= filemtime(BASE_PATH.'assets/css/liquid-glass.css') ?>" rel="stylesheet">

  <!-- Favicon -->
  <link rel="icon"             type="image/png" href="<?= APP_URL ?>assets/images/logo-icon.png">
  <link rel="shortcut icon"    type="image/png" href="<?= APP_URL ?>assets/images/logo-icon.png">
  <link rel="apple-touch-icon"                  href="<?= APP_URL ?>assets/images/logo-icon.png">
  <meta name="theme-color" content="#a62a60" media="(prefers-color-scheme: light)">
  <meta name="theme-color" content="#a62a60" media="(prefers-color-scheme: dark)">
  <meta name="theme-color" content="#a62a60">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">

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
        <picture class="d-inline-flex align-items-center">
          <?php if (file_exists(BASE_PATH . 'assets/images/logo-full.webp')): ?>
            <source type="image/webp" srcset="<?= APP_URL ?>assets/images/logo-full.webp">
          <?php endif; ?>
          <img src="<?= APP_URL ?>assets/images/logo-full.png"
               class="bi-brand-logo" width="193" height="44" decoding="async" alt="<?= APP_NAME ?>">
        </picture>
      <?php else: ?>
        <div class="d-flex flex-column">
          <span class="bi-brand-text"><?= APP_NAME ?></span>
          <span class="bi-brand-tag"><?= APP_TAGLINE ?></span>
        </div>
      <?php endif; ?>
    </a>

    <!-- Mobile controls: Search icon + Hamburger -->
    <div class="d-flex align-items-center gap-2 d-lg-none bi-mobile-nav-controls">
      <button type="button"
              id="biMobileSearchBtn"
              class="bi-mobile-icon-btn bi-nav-search-trigger"
              aria-label="Open search"
              aria-controls="mainNav"
              aria-expanded="false"
              title="Search">
        <i class="bi bi-search" aria-hidden="true"></i>
      </button>
      <button class="navbar-toggler bi-mobile-icon-btn bi-mobile-toggler" type="button"
              data-bs-toggle="collapse" data-bs-target="#mainNav"
              aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="bi-ham-bars" aria-hidden="true">
          <span></span>
          <span></span>
          <span></span>
        </span>
      </button>
    </div>

    <div class="collapse navbar-collapse bi-nav-collapse" id="mainNav">
      <div class="bi-nav-drawer-body">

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
      <div class="bi-hamburger-search d-lg-none">
        <form action="<?= APP_URL ?>index.php" method="GET" class="position-relative">
          <input type="hidden" name="page" value="search">
          <div class="bi-ham-search-pill">
            <input type="text" name="q" class="bi-ham-input"
                   placeholder="Search salons, artists…"
                   value="<?= h($_GET['q'] ?? '') ?>">
            <input type="text" name="city" class="bi-ham-input bi-ham-city"
                   placeholder="City or area"
                   value="<?= h($_GET['city'] ?? '') ?>">
            <button class="bi-ham-search-btn" type="submit" aria-label="Submit search">
              <i class="bi bi-search" aria-hidden="true"></i>
            </button>
          </div>
        </form>
      </div>

      <!-- Nav links -->
      <ul class="navbar-nav ms-auto align-items-lg-center gap-1 bi-nav-list">
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('home') ?>" href="<?= APP_URL ?>">
            <i class="bi bi-house d-lg-none bi-nav-mob-icon" aria-hidden="true"></i><span>Home</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('search') ?>" href="<?= APP_URL ?>index.php?page=search">
            <i class="bi bi-compass d-lg-none bi-nav-mob-icon" aria-hidden="true"></i><span>Browse</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('events') ?>" href="<?= APP_URL ?>index.php?page=events">
            <i class="bi bi-calendar-event d-lg-none bi-nav-mob-icon" aria-hidden="true"></i><span>Events</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link bi-nav-link <?= activeTab('shop') ?>" href="<?= APP_URL ?>index.php?page=shop">
            <i class="bi bi-bag d-lg-none bi-nav-mob-icon" aria-hidden="true"></i><span>Shop</span>
          </a>
        </li>

        <?php if (isLoggedIn()): $u = currentUser(); ?>
          <?php if (isAdmin()): ?>
            <li class="nav-item">
              <a class="nav-link bi-nav-link <?= activeTab('admin') ?>" href="<?= APP_URL ?>index.php?page=admin">
                <i class="bi bi-shield-lock bi-nav-mob-icon me-lg-1" style="color:var(--bi-hibiscus)" aria-hidden="true"></i><span>Admin</span>
              </a>
            </li>
          <?php endif; ?>

          <!-- Desktop user dropdown (lg+) -->
          <li class="nav-item dropdown d-none d-lg-block">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
              <?php if (!empty($u['avatar'])): ?>
                <img src="<?= safeUrl($u['avatar']) ?>" class="rounded-circle" width="30" height="30" alt="">
              <?php else: ?>
                <div class="bi-avatar-placeholder"><i class="bi bi-person-fill"></i></div>
              <?php endif; ?>
              <?= h($u['name'] ?? '') ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow">
              <?php if (isAdmin()): ?>
                <li><a class="dropdown-item" href="<?= APP_URL ?>index.php?page=admin">
                  <i class="bi bi-shield-lock me-2" style="color:var(--bi-hibiscus)"></i>Admin Panel
                </a></li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="<?= APP_URL ?>index.php?page=dashboard">
                <i class="bi bi-grid me-2"></i><?= isDeveloper() ? 'User Dashboard View' : 'My Dashboard' ?>
              </a></li>
              <?php if (isDeveloper()): ?>
                <li><a class="dropdown-item" href="<?= APP_URL ?>index.php?page=admin_add_listing">
                  <i class="bi bi-plus-square me-2"></i>Add Listing (Dev)
                </a></li>
              <?php endif; ?>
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

          <!-- Mobile/Tablet inline account panel (< lg) -->
          <li class="nav-item d-lg-none bi-mobile-account-block">
            <div class="bi-mobile-user-card">
              <?php if (!empty($u['avatar'])): ?>
                <img src="<?= safeUrl($u['avatar']) ?>" class="bi-mobile-user-avatar" width="34" height="34" alt="">
              <?php else: ?>
                <div class="bi-avatar-placeholder bi-mobile-user-avatar"><i class="bi bi-person-fill" aria-hidden="true"></i></div>
              <?php endif; ?>
              <div class="bi-mobile-user-meta">
                <span class="bi-mobile-user-name"><?= h($u['name'] ?? 'Account') ?></span>
                <span class="bi-mobile-user-role"><?= isDeveloper() ? 'Developer' : (isAdmin() ? 'Administrator' : 'Business Account') ?></span>
              </div>
            </div>
            <div class="bi-mobile-account-links">
              <a class="nav-link bi-nav-link <?= $navCurPage === 'dashboard' ? 'active' : '' ?>" href="<?= APP_URL ?>index.php?page=dashboard">
                <i class="bi bi-grid bi-nav-mob-icon" aria-hidden="true"></i><span><?= isDeveloper() ? 'User Dashboard View' : 'My Dashboard' ?></span>
              </a>
              <?php if (isDeveloper()): ?>
                <a class="nav-link bi-nav-link <?= $navCurPage === 'admin_add_listing' ? 'active' : '' ?>" href="<?= APP_URL ?>index.php?page=admin_add_listing">
                  <i class="bi bi-plus-square bi-nav-mob-icon" aria-hidden="true"></i><span>Add Listing (Dev)</span>
                </a>
              <?php endif; ?>
              <a class="nav-link bi-nav-link <?= $navCurPage === 'add_listing' ? 'active' : '' ?>" href="<?= APP_URL ?>index.php?page=add_listing">
                <i class="bi bi-plus-circle bi-nav-mob-icon" aria-hidden="true"></i><span>Add Listing</span>
              </a>
              <form action="<?= APP_URL ?>index.php?page=logout" method="POST" class="m-0 bi-nav-logout-form">
                <?= csrfField() ?>
                <button type="submit" class="nav-link bi-nav-link bi-nav-logout-btn text-danger w-100 text-start">
                  <i class="bi bi-box-arrow-right bi-nav-mob-icon" aria-hidden="true"></i><span>Logout</span>
                </button>
              </form>
            </div>
          </li>

        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link bi-nav-link <?= $navCurPage === 'login' ? 'active' : '' ?>" href="<?= APP_URL ?>index.php?page=login">
              <i class="bi bi-box-arrow-in-right d-lg-none bi-nav-mob-icon" aria-hidden="true"></i><span>Login</span>
            </a>
          </li>
          <li class="nav-item bi-nav-cta-item">
            <a class="btn btn-sm px-4 bi-btn-cta bi-cta-nav-btn"
               href="<?= APP_URL ?>index.php?page=register">
              <i class="bi bi-plus-circle me-1" aria-hidden="true"></i><span>List Your Business</span>
            </a>
          </li>
        <?php endif; ?>
      </ul>
      </div>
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
<!-- Main Content Anchor (WCAG 2.2 AA) -->
<main id="main-content">
