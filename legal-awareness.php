<?php
require_once 'include/blog.php';

// ---- filters: ?q=search&cat=category&sub=subcategory&page=n
$blog_cats = blog_categories();
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 80)) : '';
$cat = isset($_GET['cat']) && is_string($_GET['cat']) && isset($blog_cats[$_GET['cat']]) ? $_GET['cat'] : '';
$sub = $cat !== '' && isset($_GET['sub']) && is_string($_GET['sub']) && isset($blog_cats[$cat]['subcategories'][$_GET['sub']]) ? $_GET['sub'] : '';
$filtered = ($q !== '' || $cat !== '');
$results = blog_filter($q, $cat, $sub);
$counts = blog_counts();
$per_page = 12;
$pages = max(1, (int) ceil(count($results) / $per_page));
$page_no = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$page_items = array_slice($results, ($page_no - 1) * $per_page, $per_page);
$all_posts = blog_posts();
$featured = array_values(array_filter($all_posts, function ($p) { return $p['featured']; }));
$latest = array_slice(array_values(array_filter($all_posts, function ($p) { return !$p['legacy']; })), 0, 6);
$filters = ['q' => $q, 'cat' => $cat, 'sub' => $sub];

$page_title = ($cat !== '' ? $blog_cats[$cat]['name'] . ($sub !== '' ? ' – ' . $blog_cats[$cat]['subcategories'][$sub] : '') . ' | ' : '')
    . 'Legal Awareness Articles | ' . site('brand_name') . ($page_no > 1 ? ' – Page ' . $page_no : '');
if ($sub !== '') {
    $page_description = 'Articles on ' . mb_strtolower($blog_cats[$cat]['subcategories'][$sub]) . ' in ' . $blog_cats[$cat]['name']
        . ': the law, the procedure, your rights and remedies, explained in plain language with FAQs.';
} elseif ($cat !== '') {
    $page_description = $blog_cats[$cat]['description'];
} else {
    $page_description = 'Plain-language legal guides on matrimonial law, property, cyber crime, loans and banking, the POCSO Act and cheque bounce cases under Section 138 — from a practising advocate.';
}
if ($page_no > 1) {
    $page_description .= ' Page ' . $page_no . ' of ' . $pages . '.';
}
$page_keywords = 'legal awareness, legal articles India, matrimonial law, property law, cyber crime law, loan recovery, POCSO Act, cheque bounce section 138, advocate Surat';
$canonical_override = blog_list_url(['cat' => $cat, 'sub' => $sub, 'page' => $page_no > 1 ? $page_no : '']);
$seo_dynamic = ($cat !== '' || $q !== '' || $page_no > 1);   // unfiltered page uses admin → SEO
$page_noindex = ($q !== '' || $sub !== '');                   // search results and single-topic lists: noindex, follow
$seo_trail = [['Home', 'index.php'], ['Legal Awareness', 'legal-awareness.php']];
if ($cat !== '') {
    $seo_trail[] = [$blog_cats[$cat]['name'], $sub !== '' ? blog_list_url(['cat' => $cat]) : null];
    if ($sub !== '') {
        $seo_trail[] = [$blog_cats[$cat]['subcategories'][$sub], null];
    }
}
include 'include/header.php';

// one article card (markup shared with the home page: blog_card_html in include/blog.php)
function blog_card($p)
{
    return blog_card_html($p);
}
?>
<main id="main">

  <?php render_custom_sections('awareness', 0); ?>

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
        stroke-width="0.4" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H19v15H5.5A1.5 1.5 0 0 0 4 19.5V4.5Z" />
        <path d="M4 19.5A1.5 1.5 0 0 0 5.5 21H19v-3" />
        <path d="M8 7.5h7M8 10.5h5" />
      </svg></div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li aria-current="page">Legal Awareness</li>
        </ol>
        <!-- <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> Legal Awareness</p> -->
        <h1 class="page-head__title" id="pageTitle"><?php echo cms('awareness.001'); ?><br><em><?php echo cms('awareness.002'); ?></em></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo cms('awareness.003'); ?></p>
      </div>
    </div>
  </section>

  <?php render_custom_sections('awareness', 1); ?>


  <section class="section awareness blog surface-white" aria-labelledby="awTitle" id="library">
    <div class="shell">

      <div class="sec-head-split">
        <div class="sec-head" data-reveal>
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <span class="gu" lang="gu"><?php echo cms('awareness.004'); ?></span></p>
          <h2 class="t-h2" id="awTitle"><?php echo cms('awareness.005'); ?><br><?php echo cms('awareness.006'); ?></h2>
          <span class="justice-line" aria-hidden="true"></span>
        </div>
        <div class="sec-head-split__aside" data-reveal data-reveal-delay="0.12">
          <p class="t-lead">
            <?php echo cms('awareness.007'); ?>
          </p>
        </div>
      </div>

      <!-- search -->
      <form class="blog-search" method="get" action="legal-awareness.php#library" role="search" data-reveal>
        <label class="sr-only" for="blogSearch">Search legal articles</label>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true">
          <circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" />
        </svg>
        <input id="blogSearch" type="search" name="q" value="<?php echo e($q); ?>"
          placeholder="Search articles — e.g. mutual divorce, UPI fraud, SARFAESI, cheque notice" maxlength="80">
        <label class="sr-only" for="blogSearchCat">Category</label>
        <select id="blogSearchCat" name="cat">
          <option value="">All categories</option>
          <?php foreach ($blog_cats as $key => $c): ?>
            <option value="<?php echo e($key); ?>" <?php echo $cat === $key ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn-adv" type="submit">Search</button>
      </form>

      <!-- categories -->
      <nav class="blog-cats" aria-label="Article categories">
        <?php foreach ($blog_cats as $key => $c): ?>
          <?php $minor = $key === 'general-legal-guidance'; ?>
          <a class="blog-cat<?php echo $minor ? ' blog-cat--minor' : ''; ?><?php echo $cat === $key ? ' is-active' : ''; ?>" style="--cat: <?php echo e($c['colour']); ?>"
            href="<?php echo e(blog_list_url(['cat' => $key])); ?>#library" <?php echo $cat === $key ? 'aria-current="true"' : ''; ?>>
            <span class="blog-cat__icon" aria-hidden="true"><?php echo practice_icon_svg($c['icon']); ?></span>
            <span class="blog-cat__name"><?php echo e($c['name']); ?></span>
            <span class="blog-cat__count"><?php echo (int) ($counts[$key] ?? 0); ?> articles · <?php echo count($c['subcategories']); ?> topics</span>
            <?php if (!$minor): ?><span class="blog-cat__desc"><?php echo e($c['description']); ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <?php if ($cat !== ''): ?>
        <!-- subcategories of the chosen category -->
        <div class="blog-subs" role="group" aria-label="<?php echo e($blog_cats[$cat]['name']); ?> topics">
          <p class="blog-subs__desc"><?php echo e($blog_cats[$cat]['description']); ?></p>
          <div class="blog-subs__list">
            <a class="blog-chip<?php echo $sub === '' ? ' is-active' : ''; ?>" href="<?php echo e(blog_list_url(['cat' => $cat, 'q' => $q])); ?>#library">
              All topics <span><?php echo (int) ($counts[$cat] ?? 0); ?></span></a>
            <?php foreach ($blog_cats[$cat]['subcategories'] as $skey => $sname): ?>
              <a class="blog-chip<?php echo $sub === $skey ? ' is-active' : ''; ?>" href="<?php echo e(blog_list_url(['cat' => $cat, 'sub' => $skey, 'q' => $q])); ?>#library">
                <?php echo e($sname); ?> <span><?php echo (int) ($counts[$cat . '/' . $skey] ?? 0); ?></span></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!$filtered && $page_no === 1): ?>
        <?php if ($featured): ?>
          <div class="blog-block">
            <div class="blog-block__head">
              <h3 class="blog-block__title">Featured Guides</h3>
              <p class="blog-block__sub">One essential guide from each area of law</p>
            </div>
            <div class="blog-grid blog-grid--featured">
              <?php foreach ($featured as $i => $p): ?>
                <?php echo blog_card($p); ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($latest): ?>
          <div class="blog-block">
            <div class="blog-block__head">
              <h3 class="blog-block__title">Latest Articles</h3>
              <p class="blog-block__sub">Recently published</p>
            </div>
            <ul class="blog-latest">
              <?php foreach ($latest as $p): $c = blog_category($p['category']); ?>
                <li style="--cat: <?php echo e($c['colour']); ?>">
                  <a href="<?php echo e($p['url']); ?>">
                    <span class="blog-latest__cat"><?php echo e($c['short']); ?></span>
                    <span class="blog-latest__title"><?php echo e($p['title']); ?></span>
                    <span class="blog-latest__meta"><?php echo e(blog_date($p['published'])); ?> · <?php echo (int) $p['minutes']; ?> min read</span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <!-- all articles / results -->
      <div class="blog-block">
        <div class="blog-block__head">
          <h3 class="blog-block__title">
            <?php if ($q !== ''): ?>
              <?php echo count($results); ?> result<?php echo count($results) === 1 ? '' : 's'; ?> for “<?php echo e($q); ?>”
            <?php elseif ($cat !== ''): ?>
              <?php echo e($sub !== '' ? $blog_cats[$cat]['subcategories'][$sub] : $blog_cats[$cat]['name']); ?>
            <?php else: ?>
              All Articles
            <?php endif; ?>
          </h3>
          <p class="blog-block__sub">
            <?php echo count($results); ?> article<?php echo count($results) === 1 ? '' : 's'; ?>
            <?php if ($cat !== '' && $q !== ''): ?> in <?php echo e($blog_cats[$cat]['name']); ?><?php endif; ?>
            <?php if ($filtered): ?> · <a href="legal-awareness.php#library">Clear filters</a><?php endif; ?>
          </p>
        </div>

        <?php if (!$page_items): ?>
          <div class="blog-empty">
            <p>No articles match your search. Try fewer or different words, or browse a category above.</p>
            <a class="btn-adv" href="legal-awareness.php#library">Show all articles</a>
          </div>
        <?php else: ?>
          <div class="blog-grid">
            <?php foreach ($page_items as $p): ?>
              <?php echo blog_card($p); ?>
            <?php endforeach; ?>
          </div>
          <?php if ($pages > 1): ?>
            <nav class="blog-pager" aria-label="Article pages">
              <?php for ($i = 1; $i <= $pages; $i++): ?>
                <?php if ($i === $page_no): ?>
                  <span class="is-current" aria-current="page"><?php echo $i; ?></span>
                <?php else: ?>
                  <a href="<?php echo e(blog_list_url($filters + ['page' => $i])); ?>#library"><?php echo $i; ?></a>
                <?php endif; ?>
              <?php endfor; ?>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <p class="blog-disclaimer">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
          stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.2" /><path d="M12 8.2v4.6M12 16h.01" /></svg>
        These articles explain the law in general terms for public awareness. They are not legal advice and do not
        create an advocate-client relationship. Laws and procedures change, and every case depends on its own facts.
      </p>

    </div>
  </section>

  <?php render_custom_sections('awareness', 2); ?>

  <!-- FEATURED AWARENESS BANNER -->
  <section class="section aw-banner has-grain" aria-labelledby="awBannerTitle">
    <div class="shell">
      <div class="aw-banner__top">
        <div data-reveal="left">
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> <?php echo cms('awareness.008'); ?></p>
          <h2 class="aw-banner__title" id="awBannerTitle"><?php echo cms('awareness.009'); ?><br><?php echo cms('awareness.010'); ?><br><em><?php echo cms('awareness.011'); ?></em></h2>
          <span class="justice-line" aria-hidden="true"></span>
          <p class="aw-banner__text">
            <?php echo cms('awareness.012'); ?>
          </p>
          <a class="btn-adv" href="article-divorce-mistakes.php"><?php echo cms('awareness.013'); ?> <svg class="btn-arrow"
              viewBox="0 0 15 9" fill="none" aria-hidden="true">
              <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
            </svg></a>
        </div>

        <div class="aw-banner__visual" data-reveal="scale" aria-hidden="true">
          <span class="aw-banner__visual-ring"></span>
          <span class="aw-banner__visual-ring"></span>
          <span class="aw-banner__visual-ring"></span>
          <div class="aw-banner__visual-core">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.7" stroke-linecap="round"
              stroke-linejoin="round">
              <path d="M12 4v16M7.5 20h9M3.5 7.5h17M12 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2" />
              <path d="M6.5 7.5 3 14.5h7L6.5 7.5Z" />
              <path d="M17.5 7.5 14 14.5h7l-3.5-7Z" />
            </svg>
          </div>
        </div>
      </div>

      <ol class="aw-points" data-reveal-group>
        <li class="aw-point"><span class="aw-point__num" aria-hidden="true">01</span>
          <h3 class="aw-point__title"><?php echo cms('awareness.014'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('awareness.015'); ?></p>
        </li>
        <li class="aw-point"><span class="aw-point__num" aria-hidden="true">02</span>
          <h3 class="aw-point__title"><?php echo cms('awareness.016'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('awareness.017'); ?></p>
        </li>
        <li class="aw-point"><span class="aw-point__num" aria-hidden="true">03</span>
          <h3 class="aw-point__title"><?php echo cms('awareness.018'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('awareness.019'); ?></p>
        </li>
        <li class="aw-point"><span class="aw-point__num" aria-hidden="true">04</span>
          <h3 class="aw-point__title"><?php echo cms('awareness.020'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('awareness.021'); ?></p>
        </li>
        <li class="aw-point"><span class="aw-point__num" aria-hidden="true">05</span>
          <h3 class="aw-point__title"><?php echo cms('awareness.022'); ?></h3>
          <p class="aw-point__desc"><?php echo cms('awareness.023'); ?></p>
        </li>
      </ol>

      <div class="aw-banner__foot" data-reveal>
        <p class="aw-banner__disclaimer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9.2" />
            <path d="M12 8.2v4.6M12 16h.01" />
          </svg>
          <?php echo cms('awareness.024'); ?>
        </p>
        <a class="btn-adv btn-adv--ghost" href="contact.php"><?php echo cms('awareness.025'); ?> <svg class="btn-arrow"
            viewBox="0 0 15 9" fill="none" aria-hidden="true">
            <path d="M0 4.5h13M9.5 1 13 4.5 9.5 8" stroke="currentColor" stroke-width="1.3" />
          </svg></a>
      </div>
    </div>
  </section>

  <?php render_custom_sections('awareness', 3); ?>


  <?php include 'include/cta-band.php'; ?>

  <?php render_custom_sections('awareness', 4); ?>

</main>
<?php include 'include/footer.php'; ?>