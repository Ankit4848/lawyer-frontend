<?php
// Custom pages created in admin → Pages (linked from the menu as page.php?slug=...)
require_once 'include/site.php';

$slug = isset($_GET['slug']) ? (string) $_GET['slug'] : '';

// practice area pages share the clean address style: criminal-law.php
require_once 'include/practice-data.php';
if ($slug !== '' && get_practice_area_by_slug($slug)) {
    $practice_slug = $slug;
    require __DIR__ . '/practice-area-detail.php';
    exit;
}

$page = $slug !== '' ? get_page_by_slug($slug) : null;

if (!$page) {
    http_response_code(404);
}

$seo_dynamic = true;
$page_noindex = !$page;
$page_title = ($page ? $page['title'] : 'Page not found') . ' | ' . site('brand_name');
$seo_trail = [['Home', 'index.php'], [$page ? $page['title'] : 'Page not found', null]];
if ($page) {
    $canonical_override = page_url($page['slug']);
}
$page_description = $page && trim((string) $page['meta_description']) !== ''
    ? $page['meta_description']
    : ($page ? mb_strimwidth(trim(strip_tags($page['intro'] ?: $page['content'])), 0, 160, '…') : 'The page you are looking for is not available.');
include 'include/header.php';
?>
<main id="main">

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
        <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
        <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
      </svg></div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li aria-current="page"><?php echo e($page ? $page['title'] : 'Page not found'); ?></li>
        </ol>
        <h1 class="page-head__title" id="pageTitle"><?php echo e($page ? ($page['heading'] ?: $page['title']) : 'Page not found'); ?></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <?php if ($page && trim((string) $page['intro']) !== ''): ?>
          <p class="page-head__text"><?php echo nl2br(e($page['intro'])); ?></p>
        <?php elseif (!$page): ?>
          <p class="page-head__text">This page may have been moved or is no longer available.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="section surface-white">
    <div class="shell shell--narrow">
      <?php if ($page): ?>
        <div class="prose" data-reveal>
          <?php echo sanitize_rich_html($page['content']); ?>
        </div>
      <?php else: ?>
        <div class="prose" data-reveal>
          <p>Please use the menu above, or return to the <a href="index.php">home page</a>.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <?php include 'include/cta-band.php'; ?>

</main>
<?php include 'include/footer.php'; ?>
