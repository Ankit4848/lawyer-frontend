<?php
include_once __DIR__ . '/links.php';
require_once __DIR__ . '/consent.php';
// "I Agree" popup: checked on the server for every page, before any output (sets the visitor cookie)
$consent_state = consent_page_state(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '');
$current_page = basename($_SERVER['PHP_SELF']);
// custom pages are served by page.php but have their own address (e.g. fees.php)
$canonical_page = ($current_page === 'page.php' && isset($_GET['slug'])) ? page_url($_GET['slug']) : $current_page;
if (isset($canonical_override)) {   // e.g. legal-article.php?slug=… (set by the page)
    $canonical_page = $canonical_override;
}

// ---- SEO for this page (include/seo.php; editable in admin → SEO)
require_once __DIR__ . '/seo.php';
$seo = empty($seo_dynamic) ? seo_for_page($current_page) : null;
$brand_name = site('brand_name');
if ($seo) {
    $meta_title = $seo['title'];
    $meta_description = $seo['description'];
    $meta_keywords = $seo['keywords'] !== '' ? $seo['keywords'] : (isset($page_keywords) ? $page_keywords : '');
    $meta_image = !empty($seo['image']) ? $seo['image'] : 'assets/images/logo/og-cover.jpg';
    $meta_noindex = !empty($seo['noindex']) && $seo['noindex'] !== '0';
    $meta_type = $seo['type'] ?? 'website';
    if (!empty($seo['canonical'])) {
        $canonical_page = $seo['canonical'];
    }
    $seo_trail_items = seo_trail($current_page);
} else {
    $meta_title = isset($page_title) ? $page_title : $brand_name;
    $meta_description = isset($page_description) ? $page_description : seo_for_page('index.php')['description'];
    $meta_keywords = isset($page_keywords) ? $page_keywords : '';
    $meta_image = isset($og_image) ? $og_image : 'assets/images/logo/og-cover.jpg';
    $meta_noindex = !empty($page_noindex);
    $meta_type = isset($og_type) ? $og_type : 'website';
    $seo_trail_items = isset($seo_trail) ? $seo_trail : [['Home', 'index.php'], [$meta_title, null]];
}
$meta_url = abs_url($current_page === 'index.php' && !isset($canonical_override) ? '' : $canonical_page);
// visitor analytics: cookies now, the page view is written after the page is sent
require_once __DIR__ . '/analytics.php';
analytics_begin($meta_title);
$nav = nav_tree();          // admin → Navigation
$nav_flat = nav_flat($nav);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

  <title><?php echo e($meta_title); ?></title>
  <meta name="description" content="<?php echo e($meta_description); ?>">
  <?php if ($meta_keywords !== ''): ?>
    <meta name="keywords" content="<?php echo e($meta_keywords); ?>">
  <?php endif; ?>
  <meta name="author" content="<?php echo e($brand_name); ?>">
  <meta name="robots" content="<?php echo $meta_noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large'; ?>">
  <link rel="canonical" href="<?php echo e($meta_url); ?>">
  <?php if (site('google_site_verification') !== ''): ?>
    <meta name="google-site-verification" content="<?php echo e(site('google_site_verification')); ?>">
  <?php endif; ?>

  <!-- Icons -->
  <link rel="icon" type="image/png" sizes="32x32" href="assets/images/logo/favicon-32.png">
  <link rel="icon" type="image/png" sizes="192x192" href="assets/images/logo/favicon-192.png">
  <link rel="apple-touch-icon" href="assets/images/logo/apple-touch-icon.png">

  <!-- Open Graph -->
  <meta property="og:type" content="<?php echo e($meta_type); ?>">
  <meta property="og:site_name" content="<?php echo e($brand_name . ' – ' . site('brand_tagline')); ?>">
  <meta property="og:title" content="<?php echo e($meta_title); ?>">
  <meta property="og:description" content="<?php echo e($meta_description); ?>">
  <meta property="og:url" content="<?php echo e($meta_url); ?>">
  <meta property="og:image" content="<?php echo e(abs_url($meta_image)); ?>">
  <?php if ($meta_image === 'assets/images/logo/og-cover.jpg'): ?>
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
  <?php endif; ?>
  <meta property="og:image:alt" content="<?php echo e($meta_title); ?>">
  <meta property="og:locale" content="en_IN">

  <!-- Twitter / X -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo e($meta_title); ?>">
  <meta name="twitter:description" content="<?php echo e($meta_description); ?>">
  <meta name="twitter:image" content="<?php echo e(abs_url($meta_image)); ?>">

  <meta name="theme-color" content="#031525">
  <?php echo isset($page_head_extra) ? $page_head_extra : ''; /* page-specific tags, e.g. article data */ ?>
  <?php echo seo_schema_graph($meta_url, $meta_title, $meta_description, $seo_trail_items, isset($schema_extra) ? $schema_extra : []); ?>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Gujarati:wght@400;500;600;700&family=Noto+Serif+Devanagari:wght@400;600;700&display=swap"
    rel="stylesheet">

  <!-- Bootstrap 5 (grid + utilities only) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Swiper Slider CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

  <!-- Site styles -->
  <link rel="stylesheet"
    href="assets/css/style.css?v=<?php echo file_exists(__DIR__ . '/../assets/css/style.css') ? filemtime(__DIR__ . '/../assets/css/style.css') : time(); ?>">
  <link rel="stylesheet"
    href="assets/css/responsive.css?v=<?php echo file_exists(__DIR__ . '/../assets/css/responsive.css') ? filemtime(__DIR__ . '/../assets/css/responsive.css') : time(); ?>">

  <!-- Without JavaScript the scroll-reveal states must not hide content -->
  <noscript>
    <style>
      [data-reveal],
      [data-reveal-group]>* {
        opacity: 1 !important;
        transform: none !important;
        clip-path: none !important
      }

      .hero__content>* {
        opacity: 1 !important;
        transform: none !important
      }

      .hero__portrait img {
        clip-path: none !important
      }

      .hero__frame {
        opacity: 1 !important;
        transform: none !important
      }

      .justice-line::before {
        inset: 0 !important
      }

      .journey__item::before,
      .process-step__dot {
        transform: rotate(45deg) scale(1) !important
      }

      .mobile-menu__link {
        opacity: 1 !important;
        transform: none !important
      }
    </style>
  </noscript>

</head>

<body>

  <a class="skip-link" href="#main">Skip to main content</a>

  <!-- ==================================================================
     HEADER
     ================================================================== -->
  <header class="site-header" id="siteHeader">
    <div class="site-header__top">
      <div class="site-header__top-inner">
        <span class="site-header__top-sanskrit">|| सत्यमेव जयते ||</span>
      </div>
    </div>
    <div class="site-header__inner">

      <a class="brand" href="index.php" aria-label="Adv. Jay A. Tamakuwala — home">
        <span class="brand__emblem">
          <svg class="brand__emblem-fallback brand__emblem-fallback--on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
            <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
            <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
          </svg>
        </span>
        <span class="brand__text">
          <span class="brand__name"><?php echo e(site('brand_name')); ?></span>
          <span class="brand__sub"><?php echo e(site('brand_tagline')); ?></span>
        </span>
      </a>

      <nav class="nav-primary" aria-label="Primary">
        <?php foreach ($nav as $item): ?>
          <?php if ($item['children']): ?>
            <div class="nav-primary__dropdown">
              <button class="nav-primary__dropdown-trigger <?php echo nav_is_active($item, $current_page) ? 'is-active' : ''; ?>"
                aria-haspopup="true" aria-expanded="false">
                <?php echo e($item['label']); ?>
                <svg class="dropdown-chevron" viewBox="0 0 10 6" fill="none" aria-hidden="true">
                  <path d="M1 1l4 4 4-4" stroke="currentColor" stroke-width="1.25" stroke-linecap="round"
                    stroke-linejoin="round" />
                </svg>
              </button>
              <div class="nav-primary__dropdown-menu">
                <?php foreach ($item['children'] as $child): ?>
                  <a class="nav-primary__dropdown-link <?php echo nav_is_active($child, $current_page) ? 'is-active' : ''; ?>"
                    href="<?php echo e(nav_href($child)); ?>"<?php echo nav_target_attrs($child); ?>><?php echo e($child['label']); ?></a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php elseif ($item['link_type'] !== 'none'): ?>
            <a class="nav-primary__link <?php echo nav_is_active($item, $current_page) ? 'is-active' : ''; ?>"
              href="<?php echo e(nav_href($item)); ?>"<?php echo nav_target_attrs($item); ?>><?php echo e($item['label']); ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>

      <div class="header__cta">
        <a class="btn-adv btn-adv--sm" href="contact.php">
          Consult Now
          <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
            <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
          </svg>
        </a>
      </div>

      <button class="nav-toggle" type="button" aria-label="Open navigation menu" aria-expanded="false"
        aria-controls="mobileMenu">
        <span class="nav-toggle__bars" aria-hidden="true">
          <span class="nav-toggle__bar"></span>
          <span class="nav-toggle__bar"></span>
          <span class="nav-toggle__bar"></span>
        </span>
      </button>

    </div>
  </header>

  <!-- ==================================================================
     MOBILE MENU
     ================================================================== -->
  <div class="mobile-menu" id="mobileMenu" aria-hidden="true">
    <nav class="mobile-menu__nav" aria-label="Mobile">
      <?php foreach ($nav_flat as $i => $item): ?>
        <a class="mobile-menu__link" href="<?php echo e(nav_href($item)); ?>"<?php echo nav_target_attrs($item); ?>><span
            class="mobile-menu__idx"><?php echo str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?></span> <?php echo e($item['label']); ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="mobile-menu__foot">
      <span class="justice-line is-on" aria-hidden="true"></span>
      <a class="btn-adv btn-adv--block" href="contact.php">Consult With Us</a>
      <div class="mobile-menu__contact">
        <?php foreach (site_phones() as $phone): ?>
          <a href="<?php echo e(tel_href($phone['number'])); ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path
                d="M21 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.1 4.2 2 2 0 0 1 3.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
            </svg>
            <?php echo e($phone['label'] !== '' ? $phone['label'] . ' — ' . $phone['number'] : $phone['number']); ?>
          </a>
        <?php endforeach; ?>
        <?php if (site('email') !== ''): ?>
          <a href="mailto:<?php echo e(site('email')); ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <rect x="2.5" y="4.5" width="19" height="15" rx="1.5" />
              <path d="m3 6 9 7 9-7" />
            </svg>
            <?php echo e(site('email')); ?>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>