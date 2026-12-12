<?php
// ==================== Legal Awareness (blog) engine
// Articles: content/blog/posts/<slug>.php (format in content/blog/README.md) plus the original
// article-*.php pages listed in include/blog-data.php. Used by legal-awareness.php (listing)
// and legal-article.php (article page).
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/blog-data.php';
require_once __DIR__ . '/practice-data.php';   // icons
require_once __DIR__ . '/seo.php';             // abs_url() for article data

define('BLOG_POSTS_DIR', __DIR__ . '/../content/blog/posts');
define('BLOG_WORDS_PER_MINUTE', 200);

// All articles, newest first (featured order is kept within a date).
// $with_unpublished = true (admin) also returns drafts and hidden articles, with 'status' set.
function blog_posts($with_unpublished = false)
{
    static $cache = [];
    if (isset($cache[$with_unpublished])) {
        return $cache[$with_unpublished];
    }
    $posts = [];
    $cats = blog_categories($with_unpublished);
    $order = 0;

    foreach (glob(BLOG_POSTS_DIR . '/*.php') ?: [] as $file) {
        $post = blog_parse_file($file);
        if (!$post || !isset($cats[$post['category']]['subcategories'][$post['subcategory']])) {
            continue;
        }
        $post['order'] = $order++;
        $posts[$post['slug']] = $post;
    }

    foreach (blog_legacy_posts() as $legacy) {
        $path = __DIR__ . '/../' . $legacy['file'];
        if (!is_file($path)) {
            continue;
        }
        $html = (string) file_get_contents($path);
        // reading time as shown on the page itself ("6 min read")
        $minutes = preg_match('~(\d+)\s*min read~', $html, $mm) ? (int) $mm[1] : 5;
        $posts[$legacy['slug']] = $legacy + [
            'legacy' => true,
            'meta_title' => $legacy['title'],
            'meta_description' => $legacy['excerpt'],
            'keywords' => [],
            'laws' => [],
            'faqs' => [],
            'body' => '',
            'featured' => false,
            'published' => $legacy['published'] ?? BLOG_LEGACY_PUBLISHED,
            'minutes' => $minutes,
            'order' => $order++,
        ];
    }

    // articles added or edited in admin → Legal Awareness (table blog_posts)
    foreach (blog_db_rows() as $slug => $row) {
        $base = $posts[$slug] ?? null;
        if ($base && !empty($base['legacy'])) {
            continue;   // the original article-*.php pages are edited as files
        }
        $post = blog_row_to_post($row, $base);
        $post['order'] = $base['order'] ?? $order++;
        if (!isset($cats[$post['category']]['subcategories'][$post['subcategory']])
            || ($post['status'] !== 'published' && !$with_unpublished)) {
            unset($posts[$slug]);
            continue;
        }
        $posts[$slug] = $post;
    }
    foreach ($posts as &$p) {
        $p += ['status' => 'published', 'source' => $p['legacy'] ? 'page' : 'file', 'image_alt' => ''];
    }
    unset($p);

    uasort($posts, function ($a, $b) {
        return [$b['published'], $a['order']] <=> [$a['published'], $b['order']];
    });
    return $cache[$with_unpublished] = $posts;
}

// ---- admin-managed articles: table blog_posts (created when first needed)
function blog_db_ready()
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM blog_posts LIMIT 1');
        return $ready = true;
    } catch (PDOException $ex) {
        // missing: create it
    }
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `blog_posts` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(120) NOT NULL,
  `title` varchar(200) NOT NULL DEFAULT '',
  `meta_title` varchar(120) NOT NULL DEFAULT '',
  `meta_description` varchar(300) NOT NULL DEFAULT '',
  `keywords` varchar(400) NOT NULL DEFAULT '',
  `category` varchar(60) NOT NULL DEFAULT '',
  `subcategory` varchar(80) NOT NULL DEFAULT '',
  `published` date NULL,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(10) NOT NULL DEFAULT 'published',
  `excerpt` text NULL,
  `laws` text NULL,
  `faqs` text NULL,
  `body` mediumtext NULL,
  `image` varchar(255) NOT NULL DEFAULT '',
  `image_alt` varchar(200) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        return $ready = true;
    } catch (PDOException $ex) {
        error_log('blog_posts table unavailable: ' . $ex->getMessage());
        return $ready = false;
    }
}

function blog_db_rows()
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    $rows = [];
    if (!function_exists('db') || !blog_db_ready()) {
        return $rows;
    }
    try {
        foreach (db()->query('SELECT * FROM blog_posts') as $row) {
            $rows[$row['slug']] = $row;
        }
    } catch (PDOException $ex) {
        error_log('blog_posts query failed: ' . $ex->getMessage());
    }
    return $rows;
}

// A database row as an article, on top of the file version ($base) when there is one
function blog_row_to_post($row, $base = null)
{
    $faqs = json_decode((string) $row['faqs'], true);
    $body = $row['body'] !== null && trim(strip_tags((string) $row['body'])) !== '' ? blog_clean_html($row['body']) : ($base['body'] ?? '');
    $lines = function ($text) {
        return array_values(array_filter(array_map('trim', preg_split('~\R~', (string) $text))));
    };
    $post = [
        'slug' => $row['slug'],
        'legacy' => false,
        'url' => 'legal-article.php?slug=' . $row['slug'],
        'title' => $row['title'] !== '' ? $row['title'] : ($base['title'] ?? $row['slug']),
        'meta_title' => $row['meta_title'] !== '' ? $row['meta_title'] : ($base['meta_title'] ?? $row['title']),
        'meta_description' => $row['meta_description'] !== '' ? $row['meta_description'] : ($base['meta_description'] ?? (string) $row['excerpt']),
        'keywords' => trim($row['keywords']) !== '' ? array_values(array_filter(array_map('trim', explode(',', $row['keywords'])))) : ($base['keywords'] ?? []),
        'category' => $row['category'] !== '' ? $row['category'] : ($base['category'] ?? ''),
        'subcategory' => $row['subcategory'] !== '' ? $row['subcategory'] : ($base['subcategory'] ?? ''),
        'published' => $row['published'] ?: ($base['published'] ?? date('Y-m-d')),
        'featured' => (bool) $row['featured'],
        'excerpt' => trim((string) $row['excerpt']) !== '' ? (string) $row['excerpt'] : ($base['excerpt'] ?? ''),
        'laws' => trim((string) $row['laws']) !== '' ? $lines($row['laws']) : ($base['laws'] ?? []),
        'faqs' => is_array($faqs) && $faqs ? array_values(array_filter($faqs, function ($f) { return !empty($f['q']) && !empty($f['a']); })) : ($base['faqs'] ?? []),
        'body' => $body,
        'image' => $row['image'] !== '' ? $row['image'] : ($base['image'] ?? ''),
        'image_alt' => $row['image_alt'],
        'status' => in_array($row['status'], ['published', 'draft', 'hidden'], true) ? $row['status'] : 'published',
        'source' => $base ? 'edited' : 'admin',
        'custom_body' => $row['body'] !== null && trim(strip_tags((string) $row['body'])) !== '',
    ];
    $post['minutes'] = blog_minutes(strip_tags($post['body']) . ' ' . implode(' ', array_map(function ($f) { return $f['q'] . ' ' . $f['a']; }, $post['faqs'])));
    return $post;
}

function blog_parse_file($file)
{
    $raw = (string) @file_get_contents($file);
    if (!preg_match('~^\s*(?:<\?php[^?]*\?>\s*)?<!--meta\s*(\{.*?\})\s*-->\s*(.*)$~s', $raw, $m)) {
        return null;
    }
    $meta = json_decode($m[1], true);
    if (!is_array($meta) || empty($meta['title']) || empty($meta['category']) || empty($meta['subcategory'])) {
        return null;
    }
    $slug = basename($file, '.php');
    $body = blog_clean_html($m[2]);
    return [
        'slug' => $slug,
        'legacy' => false,
        'url' => 'legal-article.php?slug=' . $slug,
        'title' => (string) $meta['title'],
        'meta_title' => (string) ($meta['meta_title'] ?? $meta['title']),
        'meta_description' => (string) ($meta['meta_description'] ?? ($meta['excerpt'] ?? '')),
        'keywords' => array_values(array_filter((array) ($meta['keywords'] ?? []), 'is_string')),
        'category' => (string) $meta['category'],
        'subcategory' => (string) $meta['subcategory'],
        'published' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $meta['published'] ?? '') ? $meta['published'] : date('Y-m-d', filemtime($file)),
        'featured' => !empty($meta['featured']),
        'excerpt' => (string) ($meta['excerpt'] ?? ''),
        'laws' => array_values(array_filter((array) ($meta['laws'] ?? []), 'is_string')),
        'faqs' => array_values(array_filter((array) ($meta['faqs'] ?? []), function ($f) {
            return is_array($f) && !empty($f['q']) && !empty($f['a']);
        })),
        'body' => $body,
        'minutes' => blog_minutes(strip_tags($body) . ' ' . implode(' ', array_map(function ($f) {
            return is_array($f) ? ($f['q'] ?? '') . ' ' . ($f['a'] ?? '') : '';
        }, (array) ($meta['faqs'] ?? [])))),
        'image' => '',
    ];
}

function blog_minutes($text, $factor = 1)
{
    $words = str_word_count(html_entity_decode($text)) * $factor;
    return max(1, (int) round($words / BLOG_WORDS_PER_MINUTE));
}

// Keeps only the tags articles may use (content/blog/README.md); strips everything else
function blog_clean_html($html)
{
    $html = preg_replace('~<(script|style|iframe|object|embed|form)\b.*?</\1>~is', '', $html);
    $html = strip_tags($html, '<p><h2><h3><ul><ol><li><strong><em><blockquote><table><thead><tbody><tr><th><td><a><div><br>');
    // attributes: keep class="lead"/"note" and safe internal hrefs only
    return preg_replace_callback('~<([a-z0-9]+)(\s[^>]*)?>~i', function ($m) {
        $tag = strtolower($m[1]);
        $attrs = $m[2] ?? '';
        $keep = '';
        if (preg_match('~class="(lead|note)"~', $attrs, $c) && in_array($tag, ['p', 'div'], true)) {
            $keep .= ' class="' . $c[1] . '"';
        }
        if ($tag === 'a' && preg_match('~href="((?:legal-article\.php\?slug=[a-z0-9-]+)|(?:legal-awareness\.php\?cat=[a-z-]+)|(?:article-[a-z-]+\.php)|contact\.php|consulting-form\.php)"~', $attrs, $h)) {
            $keep .= ' href="' . $h[1] . '"';
        }
        return '<' . $tag . $keep . '>';
    }, $html);
}

function blog_post($slug)
{
    $posts = blog_posts();
    return isset($posts[$slug]) ? $posts[$slug] : null;
}

function blog_category($key)
{
    $cats = blog_categories();
    return isset($cats[$key]) ? $cats[$key] : null;
}

function blog_subcategory_name($post)
{
    $cat = blog_category($post['category']);
    return $cat && isset($cat['subcategories'][$post['subcategory']]) ? $cat['subcategories'][$post['subcategory']] : '';
}

// Number of articles per category and per "category/subcategory"
function blog_counts()
{
    $counts = [];
    foreach (blog_posts() as $p) {
        $counts[$p['category']] = ($counts[$p['category']] ?? 0) + 1;
        $counts[$p['category'] . '/' . $p['subcategory']] = ($counts[$p['category'] . '/' . $p['subcategory']] ?? 0) + 1;
    }
    return $counts;
}

// Search + filters. Words in $q must all appear (title, excerpt, keywords, laws, category names count more)
function blog_filter($q = '', $cat = '', $sub = '')
{
    $words = array_filter(preg_split('~\s+~', mb_strtolower(trim($q))), function ($w) { return mb_strlen($w) > 1; });
    $results = [];
    foreach (blog_posts() as $p) {
        if ($cat !== '' && $p['category'] !== $cat) {
            continue;
        }
        if ($sub !== '' && $p['subcategory'] !== $sub) {
            continue;
        }
        $score = 0;
        if ($words) {
            $c = blog_category($p['category']);
            $head = mb_strtolower($p['title'] . ' ' . $p['excerpt'] . ' ' . implode(' ', $p['keywords']) . ' '
                . implode(' ', $p['laws']) . ' ' . ($c ? $c['name'] : '') . ' ' . blog_subcategory_name($p));
            $text = mb_strtolower(strip_tags($p['body']));
            foreach ($words as $w) {
                $inHead = mb_strpos($head, $w) !== false;
                $inText = $inHead || mb_strpos($text, $w) !== false;
                if (!$inText) {
                    continue 2;
                }
                $score += $inHead ? 5 : 1;
            }
            if (mb_strpos(mb_strtolower($p['title']), mb_strtolower(trim($q))) !== false) {
                $score += 20;
            }
        }
        $p['score'] = $score;
        $results[] = $p;
    }
    if ($words) {
        usort($results, function ($a, $b) { return $b['score'] <=> $a['score']; });
    }
    return $results;
}

// Related: same subcategory, then same category, then featured from elsewhere
function blog_related($post, $limit = 3)
{
    $same_sub = $same_cat = $others = [];
    foreach (blog_posts() as $p) {
        if ($p['slug'] === $post['slug']) {
            continue;
        }
        if ($p['category'] === $post['category'] && $p['subcategory'] === $post['subcategory']) {
            $same_sub[] = $p;
        } elseif ($p['category'] === $post['category']) {
            $same_cat[] = $p;
        } elseif ($p['featured']) {
            $others[] = $p;
        }
    }
    // a stable "random" spread across the category so neighbours differ per article
    $seed = crc32($post['slug']);
    usort($same_cat, function ($a, $b) use ($seed) { return (crc32($a['slug']) ^ $seed) <=> (crc32($b['slug']) ^ $seed); });
    return array_slice(array_merge($same_sub, $same_cat, $others), 0, $limit);
}

// Adds ids to <h2> headings; returns [html, [[id, text], …]]
function blog_toc($html)
{
    $toc = [];
    $used = [];
    $html = preg_replace_callback('~<h2>(.*?)</h2>~s', function ($m) use (&$toc, &$used) {
        $text = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
        $id = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower($text)), '-') ?: 'section';
        $base = $id;
        $n = 2;
        while (isset($used[$id])) {
            $id = $base . '-' . $n++;
        }
        $used[$id] = true;
        $toc[] = [$id, $text];
        return '<h2 id="' . $id . '">' . $m[1] . '</h2>';
    }, $html);
    return [$html, $toc];
}

function blog_date($ymd, $format = 'd M Y')
{
    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    return $d ? $d->format($format) : '';
}

// Listing URL keeping the given filters
function blog_list_url($params = [])
{
    $params = array_filter($params, function ($v) { return $v !== '' && $v !== null && $v !== 1; });
    return 'legal-awareness.php' . ($params ? '?' . http_build_query($params) : '') ;
}

// Thumbnail: the article's own image (original pages) or an illustrated card in the category colour
function blog_thumb($post, $class = '')
{
    if (!empty($post['image'])) {
        return '<img class="' . e($class) . '" src="' . e($post['image']) . '" alt="' . e(!empty($post['image_alt']) ? $post['image_alt'] : $post['title']) . '" loading="lazy">';
    }
    $cat = blog_category($post['category']);
    $colour = $cat ? $cat['colour'] : '#3d4f66';
    $icon = practice_icon_svg($cat ? $cat['icon'] : 'book');
    $sub = blog_subcategory_name($post);
    $id = 'g' . substr(md5($post['slug']), 0, 6);
    // a different pattern position per article so cards in one category are not identical
    $h = hexdec(substr(md5($post['slug']), 0, 4));
    $cx = 300 + ($h % 140);
    $cy = 40 + (($h >> 4) % 160);
    return '<svg class="blog-thumb ' . e($class) . '" viewBox="0 0 480 270" role="img" aria-label="' . e($post['title']) . '" preserveAspectRatio="xMidYMid slice">'
        . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0" stop-color="#031525"/><stop offset="1" stop-color="' . e($colour) . '"/></linearGradient></defs>'
        . '<rect width="480" height="270" fill="url(#' . $id . ')"/>'
        . '<circle cx="' . $cx . '" cy="' . $cy . '" r="120" fill="none" stroke="rgba(217,154,34,.35)" stroke-width="1"/>'
        . '<circle cx="' . $cx . '" cy="' . $cy . '" r="78" fill="none" stroke="rgba(217,154,34,.22)" stroke-width="1"/>'
        . '<circle cx="' . $cx . '" cy="' . $cy . '" r="40" fill="rgba(255,255,255,.06)"/>'
        . '<path d="M30 236h420" stroke="rgba(217,154,34,.5)" stroke-width="1"/>'
        . '<path d="M30 236l8-8 8 8-8 8z" fill="#d99a22"/>'
        . '<text x="30" y="56" fill="#d99a22" font-family="Plus Jakarta Sans, Segoe UI, sans-serif" font-size="13" font-weight="700" letter-spacing="3">'
        . e(mb_strtoupper($cat ? $cat['short'] : '')) . '</text>'
        . '<text x="30" y="214" fill="#ffffff" font-family="Cormorant Garamond, Georgia, serif" font-size="30" font-weight="600">'
        . e(mb_strimwidth($sub, 0, 26, '…')) . '</text>'
        . '<g transform="translate(' . ($cx - 26) . ' ' . ($cy - 26) . ') scale(2.2)" color="#f0c15a">' . str_replace('<svg', '<svg width="24" height="24"', $icon) . '</g>'
        . '</svg>';
}

// One article card (listing page, home page)
function blog_card_html($p)
{
    $c = blog_category($p['category']);
    ob_start(); ?>
    <article class="blog-card" style="--cat: <?php echo e($c['colour']); ?>">
      <a class="blog-card__media" href="<?php echo e($p['url']); ?>" tabindex="-1" aria-hidden="true">
        <?php echo blog_thumb($p); ?>
      </a>
      <div class="blog-card__body">
        <p class="blog-card__cat">
          <a href="<?php echo e(blog_list_url(['cat' => $p['category']])); ?>"><?php echo e($c['short']); ?></a>
          <span aria-hidden="true">›</span>
          <a href="<?php echo e(blog_list_url(['cat' => $p['category'], 'sub' => $p['subcategory']])); ?>"><?php echo e(blog_subcategory_name($p)); ?></a>
        </p>
        <h3 class="blog-card__title"><a href="<?php echo e($p['url']); ?>"><?php echo e($p['title']); ?></a></h3>
        <p class="blog-card__excerpt"><?php echo e($p['excerpt']); ?></p>
        <p class="blog-card__meta">
          <time datetime="<?php echo e($p['published']); ?>"><?php echo e(blog_date($p['published'])); ?></time>
          <span aria-hidden="true">·</span>
          <span><?php echo (int) $p['minutes']; ?> min read</span>
        </p>
      </div>
    </article>
    <?php return ob_get_clean();
}

