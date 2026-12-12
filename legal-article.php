<?php
// Legal Awareness article page: legal-article.php?slug=<slug> (content in content/blog/posts/)
require_once 'include/blog.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$post = preg_match('/^[a-z0-9-]{1,120}$/', $slug) ? blog_post($slug) : null;

// ?preview=1: an admin can view a draft or hidden article (not indexed)
$is_preview = false;
if (!$post && !empty($_GET['preview']) && isset($_COOKIE['lawyer_admin'])) {
    session_name('lawyer_admin');
    session_start(['read_and_close' => true]);
    if (!empty($_SESSION['admin_id'])) {
        $all = blog_posts(true);
        $post = $all[$slug] ?? null;
        $is_preview = (bool) $post;
    }
}

// the original article pages keep their own addresses
if ($post && $post['legacy']) {
    header('Location: ' . $post['url'], true, 301);
    exit;
}

if (!$post) {
    http_response_code(404);
    $seo_dynamic = true;
    $page_noindex = true;
    $page_title = 'Article not found | Legal Awareness';
    $page_description = 'The article you are looking for could not be found.';
    include 'include/header.php';
    ?>
    <main id="main">
      <section class="page-head has-grain" aria-labelledby="pageTitle">
        <div class="shell">
          <div class="page-head__inner">
            <ol class="crumbs">
              <li><a href="index.php">Home</a></li>
              <li><a href="legal-awareness.php">Legal Awareness</a></li>
              <li aria-current="page">Not found</li>
            </ol>
            <h1 class="page-head__title" id="pageTitle">Article <em>not found</em></h1>
            <span class="justice-line" aria-hidden="true"></span>
            <p class="page-head__text">This article may have moved. Browse or search all legal awareness articles instead.</p>
            <p><a class="btn-adv" href="legal-awareness.php">View all articles</a></p>
          </div>
        </div>
      </section>
    </main>
    <?php
    include 'include/footer.php';
    exit;
}

$cat = blog_category($post['category']);
$sub_name = blog_subcategory_name($post);
[$body, $toc] = blog_toc($post['body']);
$related = blog_related($post, 3);
$brand = site('brand_name');
$article_url = 'legal-article.php?slug=' . $post['slug'];
$cat_url = blog_list_url(['cat' => $post['category']]);
$sub_url = blog_list_url(['cat' => $post['category'], 'sub' => $post['subcategory']]);

// ---- SEO (include/header.php prints the tags and the site-wide structured data)
$seo_dynamic = true;
$page_noindex = $is_preview;
$page_title = $post['meta_title'] . ' | ' . $brand;
$page_description = $post['meta_description'];
$page_keywords = implode(', ', $post['keywords']);
$canonical_override = $article_url;
$og_type = 'article';
$seo_trail = [['Home', 'index.php'], ['Legal Awareness', 'legal-awareness.php'], [$cat['name'], $cat_url], [$post['title'], null]];
$schema_extra = [[
    '@type' => 'BlogPosting',
    '@id' => abs_url($article_url) . '#article',
    'headline' => $post['title'],
    'description' => $post['meta_description'],
    'keywords' => $page_keywords,
    'articleSection' => $cat['name'] . ' – ' . $sub_name,
    'datePublished' => $post['published'],
    'dateModified' => $post['published'],
    'inLanguage' => 'en-IN',
    'wordCount' => str_word_count(strip_tags($post['body'])),
    'image' => abs_url('assets/images/logo/og-cover.jpg'),
    'mainEntityOfPage' => ['@id' => abs_url($article_url) . '#webpage'],
    'author' => ['@id' => site_base_url() . '#legalservice'],
    'publisher' => ['@id' => site_base_url() . '#legalservice'],
]];
// FAQ structured data is left out: Google only shows FAQ results for government and health sites.
$page_head_extra = '<meta property="article:published_time" content="' . e($post['published']) . '">' . "\n"
    . '  <meta property="article:section" content="' . e($cat['name']) . '">' . "\n";

include 'include/header.php';
?>
<main id="main">

  <section class="page-head has-grain" aria-labelledby="pageTitle">
    <div class="page-head__motif" aria-hidden="true"><?php echo practice_icon_svg($cat['icon']); ?></div>
    <div class="shell">
      <div class="page-head__inner">
        <ol class="crumbs">
          <li><a href="index.php">Home</a></li>
          <li><a href="legal-awareness.php">Legal Awareness</a></li>
          <li><a href="<?php echo e($cat_url); ?>#library"><?php echo e($cat['short']); ?></a></li>
          <li aria-current="page"><?php echo e($sub_name); ?></li>
        </ol>
        <?php if ($is_preview): ?>
          <p class="preview-flag">Preview — this article is <?php echo e($post['status']); ?> and not visible to visitors.</p>
        <?php endif; ?>
        <h1 class="page-head__title page-head__title--article" id="pageTitle"><?php echo e($post['title']); ?></h1>
        <span class="justice-line" aria-hidden="true"></span>
        <p class="page-head__text"><?php echo e($post['excerpt']); ?></p>
      </div>
    </div>
  </section>

  <section class="section surface-white">
    <div class="shell">
      <div class="article__layout blog-layout">

        <article class="prose blog-article" style="--cat: <?php echo e($cat['colour']); ?>">

          <div class="article__meta">
            <a class="tag" href="<?php echo e($cat_url); ?>#library"><?php echo e($cat['short']); ?></a>
            <span class="sep" aria-hidden="true"></span>
            <a href="<?php echo e($sub_url); ?>#library"><?php echo e($sub_name); ?></a>
            <span class="sep" aria-hidden="true"></span>
            <time datetime="<?php echo e($post['published']); ?>"><?php echo e(blog_date($post['published'])); ?></time>
            <span class="sep" aria-hidden="true"></span>
            <span><?php echo (int) $post['minutes']; ?> min read</span>
          </div>

          <div class="article__hero blog-article__hero"><?php echo blog_thumb($post); ?></div>

          <?php if ($post['laws']): ?>
            <div class="blog-laws">
              <p class="blog-laws__title">Key laws in this article</p>
              <ul>
                <?php foreach ($post['laws'] as $law): ?>
                  <li><?php echo e($law); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <?php echo $body; ?>

          <?php if ($post['faqs']): ?>
            <h2 id="faqs">Frequently Asked Questions</h2>
            <div class="blog-faqs">
              <?php foreach ($post['faqs'] as $i => $f): ?>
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
              <h4>Need advice on your own situation?</h4>
              <p>Every matter turns on its own facts and documents. If you would like your situation in
                <?php echo e(mb_strtolower($sub_name)); ?> reviewed, you may request a confidential consultation by prior appointment.</p>
              <p class="blog-cta__actions">
                <a class="btn-adv btn-adv--sm" href="contact.php">Request a Consultation</a>
                <a class="blog-cta__wa" href="<?php echo e(whatsapp_chat_url('Hello, I read “' . $post['title'] . '” on your website and would like to discuss my matter.')); ?>"
                  target="_blank" rel="noopener"><?php echo whatsapp_icon_svg(); ?> WhatsApp the office</a>
              </p>
            </div>
          </div>

          <p class="blog-article__disclaimer"><strong>Disclaimer:</strong> This article is general legal information
            for public awareness, written with reference to Indian law as on <?php echo e(blog_date($post['published'], 'j F Y')); ?>.
            It is not legal advice, and reading it does not create an advocate-client relationship. Laws, rules and
            court interpretations change, and procedures can differ by state and court; please take advice on your own
            facts before acting. See our full <a href="disclaimer.php">Legal Disclaimer</a>.</p>

          <div class="share">
            <span>Ask about this</span>
            <a href="<?php echo e(whatsapp_chat_url('Hello, I read “' . $post['title'] . '” on your website and would like to discuss it.')); ?>"
              target="_blank" rel="noopener" aria-label="Message the office on WhatsApp about this"><?php echo whatsapp_icon_svg(); ?></a>
          </div>
        </article>

        <aside class="article__aside">
          <?php if ($toc || $post['faqs']): ?>
            <div class="aside-card blog-toc">
              <h2 class="aside-card__title">In This Article</h2>
              <ol class="toc">
                <?php foreach ($toc as [$id, $text]): ?>
                  <li><a href="#<?php echo e($id); ?>"><?php echo e($text); ?></a></li>
                <?php endforeach; ?>
                <?php if ($post['faqs']): ?><li><a href="#faqs">Frequently Asked Questions</a></li><?php endif; ?>
              </ol>
            </div>
          <?php endif; ?>

          <div class="aside-card aside-card--dark">
            <h2 class="aside-card__title"><?php echo e($cat['short']); ?> Topics</h2>
            <ul class="footer__list blog-aside-topics">
              <?php foreach ($cat['subcategories'] as $skey => $sname): ?>
                <li><a href="<?php echo e(blog_list_url(['cat' => $post['category'], 'sub' => $skey])); ?>#library"
                    <?php echo $skey === $post['subcategory'] ? 'aria-current="true"' : ''; ?>><?php echo e($sname); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="aside-card aside-card--dark">
            <h2 class="aside-card__title">Discuss Your Matter</h2>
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
          <p class="t-eyebrow"><span class="eyebrow-mark" aria-hidden="true"></span> Keep Reading</p>
          <h2 class="t-h2" id="relatedTitle">Related Articles</h2>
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
        <p class="blog-related__all"><a class="btn-adv" href="<?php echo e($cat_url); ?>#library">More in <?php echo e($cat['name']); ?></a></p>
      </div>
    </section>
  <?php endif; ?>

</main>
<?php include 'include/footer.php'; ?>
