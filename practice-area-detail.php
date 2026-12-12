<?php
// One practice area's page: <slug>.php (via page.php) or practice-area-detail.php?area=<slug>.
// Title, summary, points and icon: admin → Practice Areas. Page text, SEO and FAQs: the same
// admin form, or by default content/practice-areas/<slug>.html.
require_once __DIR__ . '/include/practice-data.php';
require_once __DIR__ . '/include/blog.php';

$slug = isset($practice_slug) ? $practice_slug : (isset($_GET['area']) && is_string($_GET['area']) ? $_GET['area'] : '');

// the old single "practice-area-detail.php" page was about civil law: keep that address working
if ($slug === '') {
    $civil = get_practice_area_by_slug('civil-law');
    header('Location: ' . ($civil ? $civil['url'] : 'practice-areas.php'), true, 301);
    exit;
}

$area = preg_match('/^[a-z0-9-]{1,120}$/', $slug) ? get_practice_area_by_slug($slug) : null;
if (!$area) {
    http_response_code(404);
    $seo_dynamic = true;
    $page_noindex = true;
    $page_title = 'Practice area not found | ' . site('brand_name');
    $page_description = 'The practice area you are looking for could not be found.';
    include __DIR__ . '/include/header.php';
    ?>
    <main id="main">
      <section class="page-head has-grain" aria-labelledby="pageTitle">
        <div class="shell">
          <div class="page-head__inner">
            <ol class="crumbs">
              <li><a href="index.php">Home</a></li>
              <li><a href="practice-areas.php">Practice Areas</a></li>
              <li aria-current="page">Not found</li>
            </ol>
            <h1 class="page-head__title" id="pageTitle">Practice area <em>not found</em></h1>
            <span class="justice-line" aria-hidden="true"></span>
            <p><a class="btn-adv" href="practice-areas.php">View all practice areas</a></p>
          </div>
        </div>
      </section>
    </main>
    <?php
    include __DIR__ . '/include/footer.php';
    exit;
}

$page = practice_area_page($area);
[$body, $toc] = blog_toc($page['body']);
$brand = site('brand_name');

// other areas: same category first
$others = array_values(array_filter(get_practice_areas(), function ($a) use ($area) { return $a['id'] !== $area['id']; }));
usort($others, function ($a, $b) use ($area) {
    return [($a['category_id'] !== $area['category_id']), 0] <=> [($b['category_id'] !== $area['category_id']), 0];
});
$others = array_slice($others, 0, 8);

// related reading from the Legal Awareness categories set for this area
$related = [];
foreach ($page['related'] as $cat_key) {
    foreach (blog_posts() as $p) {
        if ($p['category'] === $cat_key) {
            $related[$p['slug']] = $p;
        }
    }
}
usort($related, function ($a, $b) { return [$b['featured'], $a['order']] <=> [$a['featured'], $b['order']]; });
$related = array_slice($related, 0, 3);

// ---- SEO
$seo_dynamic = true;
$page_title = $page['meta_title'] . ' | ' . $brand;
$page_description = $page['meta_description'];
$page_keywords = implode(', ', $page['keywords']);
$canonical_override = $area['url'];
$seo_trail = [['Home', 'index.php'], ['Practice Areas', 'practice-areas.php'], [$area['title'], null]];
$schema_extra = [[
    '@type' => 'Service',
    '@id' => abs_url($area['url']) . '#service',
    'name' => $area['title'],
    'serviceType' => $area['title'],
    'description' => $area['description'],
    'provider' => ['@id' => site_base_url() . '#legalservice'],
    'areaServed' => ['@type' => 'City', 'name' => 'Surat'],
    'url' => abs_url($area['url']),
]];

include __DIR__ . '/include/header.php';
?>
<main id="main">

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true"><?php echo practice_icon_svg($area['icon']); ?></div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li><a href="practice-areas.php">Practice Areas</a></li>
          <li aria-current="page"><?php echo e($area['title']); ?></li>
        </ol>
        <p class="t-eyebrow page-head__eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo e($area['category_name']); ?></p>
        <h1 class="page-head__title page-head__title--article" id="pageTitle"><?php echo e($area['title']); ?></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo e($area['description']); ?></p>
        <div class="practice-head__actions">
          <a class="btn-adv" href="contact.php">Request a Consultation <svg class="btn-arrow" viewBox="0 0 15 9" fill="none" aria-hidden="true">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" /></svg></a>
          <a class="practice-head__wa" href="<?php echo e(practice_whatsapp_url($area)); ?>" target="_blank" rel="noopener"
            data-enquiry-area="<?php echo e($area['title']); ?>"><?php echo whatsapp_icon_svg(); ?> Enquire on WhatsApp</a>
        </div>
      </div>
    </div>
  </section>

  <section class="section surface-white">
    <div class="shell">
      <div class="article__layout blog-layout">

        <article class="prose practice-page">

          <?php if ($area['items']): ?>
            <div class="blog-laws practice-glance">
              <p class="blog-laws__title">At a glance</p>
              <ul>
                <?php foreach ($area['items'] as $item): ?>
                  <li><?php echo e($item); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <?php echo $body; ?>

          <?php if ($page['faqs']): ?>
            <h2 id="faqs">Frequently Asked Questions</h2>
            <div class="blog-faqs">
              <?php foreach ($page['faqs'] as $i => $f): ?>
                <details class="blog-faq" <?php echo $i === 0 ? 'open' : ''; ?>>
                  <summary><?php echo e($f['q']); ?></summary>
                  <p><?php echo e($f['a']); ?></p>
                </details>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="callout blog-cta">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
              stroke-linejoin="round" aria-hidden="true">
              <path d="M20.5 12.5c0 4-3.8 7.2-8.5 7.2-1.1 0-2.2-.2-3.2-.5L3.5 21l1.7-4.1c-1-1.2-1.7-2.7-1.7-4.4 0-4 3.8-7.2 8.5-7.2s8.5 3.2 8.5 7.2Z" />
            </svg>
            <div>
              <h4>Discuss your <?php echo e(mb_strtolower($area['title'])); ?> matter</h4>
              <p>Consultations are confidential and by prior appointment. Please keep your documents and any notices
                received ready, so that your position can be assessed properly.</p>
              <p class="blog-cta__actions">
                <a class="btn-adv btn-adv--sm" href="contact.php">Request a Consultation</a>
                <a class="blog-cta__wa" href="<?php echo e(practice_whatsapp_url($area)); ?>" target="_blank" rel="noopener"
                  data-enquiry-area="<?php echo e($area['title']); ?>"><?php echo whatsapp_icon_svg(); ?> Enquire on WhatsApp</a>
              </p>
            </div>
          </div>

          <p class="blog-article__disclaimer"><strong>Please note:</strong> this page describes the area of practice in
            general terms for information only. It is not legal advice and does not create an advocate-client
            relationship; no outcome can be assured in any matter. See our full <a href="disclaimer.php">Legal Disclaimer</a>.</p>
        </article>

        <aside class="article__aside">
          <?php if ($toc || $page['faqs']): ?>
            <div class="aside-card blog-toc">
              <h2 class="aside-card__title">On This Page</h2>
              <ol class="toc">
                <?php foreach ($toc as [$id, $text]): ?>
                  <li><a href="#<?php echo e($id); ?>"><?php echo e($text); ?></a></li>
                <?php endforeach; ?>
                <?php if ($page['faqs']): ?><li><a href="#faqs">Frequently Asked Questions</a></li><?php endif; ?>
              </ol>
            </div>
          <?php endif; ?>

          <?php if ($others): ?>
            <div class="aside-card aside-card--dark">
              <h2 class="aside-card__title">Other Practice Areas</h2>
              <ul class="footer__list blog-aside-topics">
                <?php foreach ($others as $o): ?>
                  <li><a href="<?php echo e($o['url']); ?>"><?php echo e($o['title']); ?></a></li>
                <?php endforeach; ?>
                <li><a href="practice-areas.php"><strong>All practice areas →</strong></a></li>
              </ul>
            </div>
          <?php endif; ?>

          <div class="aside-card aside-card--dark">
            <h2 class="aside-card__title">Discuss This Matter</h2>
            <p>Consultations are confidential and by prior appointment.</p>
            <a class="btn-adv btn-adv--block" href="contact.php">Consult With Us <svg class="btn-arrow"
                viewBox="0 0 15 9" fill="none" aria-hidden="true">
                <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
              </svg></a>
          </div>
        </aside>

      </div>
    </div>
  </section>

  <?php if ($related): ?>
    <section class="section surface-light blog-related" aria-labelledby="relatedTitle">
      <div class="shell">
        <div class="sec-head">
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> Legal Awareness</p>
          <h2 class="t-h2" id="relatedTitle">Related Reading</h2>
        </div>
        <div class="blog-grid">
          <?php foreach ($related as $p): $c = blog_category($p['category']); ?>
            <article class="blog-card" style="--cat: <?php echo e($c['colour']); ?>">
              <a class="blog-card__media" href="<?php echo e($p['url']); ?>" tabindex="-1" aria-hidden="true"><?php echo blog_thumb($p); ?></a>
              <div class="blog-card__body">
                <p class="blog-card__cat"><a href="<?php echo e(blog_list_url(['cat' => $p['category'], 'sub' => $p['subcategory']])); ?>#library"><?php echo e($c['short'] . ' › ' . blog_subcategory_name($p)); ?></a></p>
                <h3 class="blog-card__title"><a href="<?php echo e($p['url']); ?>"><?php echo e($p['title']); ?></a></h3>
                <p class="blog-card__excerpt"><?php echo e($p['excerpt']); ?></p>
                <p class="blog-card__meta"><time datetime="<?php echo e($p['published']); ?>"><?php echo e(blog_date($p['published'])); ?></time>
                  <span aria-hidden="true">·</span> <span><?php echo (int) $p['minutes']; ?> min read</span></p>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php include __DIR__ . '/include/cta-band.php'; ?>

</main>
<?php render_practice_enquiry_modal([$area]); ?>
<?php include __DIR__ . '/include/footer.php'; ?>
