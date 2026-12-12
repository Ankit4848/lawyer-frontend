<?php
// SEO health: figures and a list of problems, each with the pages affected and where to fix them
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/seo-tools.php';
require_once __DIR__ . '/../include/redirects.php';
require_once __DIR__ . '/includes/ui.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_caches'])) {
    verify_csrf();
    $n = cache_clear();
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    flash('success', 'Caches cleared (' . (int) $n . ' stored results). Search Console figures and other saved results will be fetched again.');
    redirect('seo-health.php');
}

redirects_ready();
analytics_db_ready();
$inv = seo_inventory();
$indexable = array_filter($inv, function ($p) { return $p['indexable']; });
$fig = [
    'pages' => count($inv),
    'sitemap' => count(array_filter($inv, function ($p) { return $p['in_sitemap']; })),
    'redirects' => (int) db()->query('SELECT COUNT(*) FROM redirects WHERE active = 1 AND code <> 410')->fetchColumn(),
    'gone' => (int) db()->query('SELECT COUNT(*) FROM redirects WHERE active = 1 AND code = 410')->fetchColumn(),
    'hits' => (int) db()->query('SELECT COALESCE(SUM(hits), 0) FROM redirects')->fetchColumn(),
    'dead' => (int) db()->query('SELECT COUNT(*) FROM site_not_found WHERE dismissed = 0')->fetchColumn(),
];

// ---- problems: [tag (Fix|Check|Note), title, explanation, rows [label, detail, href]]
$problems = [];
$short = function ($p) { return $p['path'] === '' ? 'Home page' : $p['path']; };
$missing_t = $missing_d = $long_t = $long_d = $short_d = [];
$by_title = [];
foreach ($indexable as $p) {
    $t = trim($p['title']);
    $d = trim($p['description']);
    $plain_title = trim(preg_replace('~\s*\|\s*' . preg_quote(site('brand_name'), '~') . '\s*$~', '', $t));
    if ($plain_title === '' || $plain_title === site('brand_name')) {
        $missing_t[] = [$short($p), 'No page title', $p['edit']];
    } else {
        $by_title[mb_strtolower($t)][] = $p;
    }
    if ($d === '') {
        $missing_d[] = [$short($p), 'No meta description', $p['edit']];
    } elseif (mb_strlen($d) > 165) {
        $long_d[] = [$short($p), mb_strlen($d) . ' characters', $p['edit']];
    } elseif (mb_strlen($d) < 70) {
        $short_d[] = [$short($p), mb_strlen($d) . ' characters: “' . $d . '”', $p['edit']];
    }
    if (mb_strlen($t) > 65) {
        $long_t[] = [$short($p), mb_strlen($t) . ' characters: “' . $t . '”', $p['edit']];
    }
}
$dupes = [];
foreach ($by_title as $title => $list) {
    if (count($list) > 1) {
        foreach ($list as $p) {
            $dupes[] = [$short($p), '“' . $p['title'] . '” (' . count($list) . ' pages)', $p['edit']];
        }
    }
}
if ($missing_t) {
    $problems[] = ['Fix', 'Pages without a title', 'Search results show the title first; every page needs its own.', $missing_t];
}
if ($missing_d) {
    $problems[] = ['Fix', 'Pages without a description', 'Without one, search engines pick a random sentence from the page.', $missing_d];
}
if ($dupes) {
    $problems[] = ['Fix', 'Duplicate titles', 'Two pages with the same title compete with each other in search results.', $dupes];
}

// links in the menu and footer that point at pages missing from the sitemap, or at nothing
$linked = [];
foreach (nav_flat(nav_tree()) as $item) {
    $linked[] = [nav_href($item), 'Menu: ' . $item['label']];
}
foreach (array_keys(footer_link_areas()) as $area) {
    foreach (footer_links($area) as $l) {
        $linked[] = [$l['url'], 'Footer: ' . $l['label']];
    }
}
$not_in_sitemap = $broken = [];
$root = dirname(__DIR__);
foreach ($linked as [$href, $where]) {
    if ($href === '' || $href === '#' || preg_match('~^(https?:|mailto:|tel:|#|javascript:)~i', $href)) {
        continue;
    }
    $path = ltrim(preg_replace('~#.*$~', '', $href), '/');
    $key = $path === 'index.php' ? '' : $path;
    if (isset($inv[$key])) {
        if (!$inv[$key]['in_sitemap'] && $inv[$key]['indexable']) {
            $not_in_sitemap[] = [$path, $where, $inv[$key]['edit']];
        }
    } elseif (!is_file($root . '/' . strtok($path, '?')) && !preg_match('~^[a-z0-9-]+\.php$~', strtok($path, '?'))) {
        $broken[] = [$path, $where . ' links to a page that does not exist', 'navigation.php'];
    }
}
if ($broken) {
    $problems[] = ['Fix', 'Menu or footer links to missing pages', 'Visitors and search engines hit a dead end.', $broken];
}
if ($not_in_sitemap) {
    $problems[] = ['Fix', 'Linked pages missing from the sitemap', 'These pages are in the menu or footer but not in the sitemap.', $not_in_sitemap];
}
$chains = [];
foreach (redirect_problems() as $id => [$kind, $res]) {
    $r = db()->prepare('SELECT from_path FROM redirects WHERE id = ?');
    $r->execute([$id]);
    $from = (string) $r->fetchColumn();
    $chains[] = [$from, $kind === 'loop' ? 'Loop: ignored until fixed' : $res['hops'] . ' rules in a row, ends at ' . ($res['to'] ?: '(gone)'), 'redirects.php?q=' . rawurlencode($from)];
}
if ($chains) {
    $problems[] = ['Fix', 'Redirect chains and loops', 'Point each rule straight at the final page.', $chains];
}
if ($long_t) {
    $problems[] = ['Check', 'Long titles', 'Titles over about 65 characters are cut short in search results.', $long_t];
}
if ($long_d) {
    $problems[] = ['Check', 'Long descriptions', 'Descriptions over about 160 characters are cut short.', $long_d];
}
if ($short_d) {
    $problems[] = ['Check', 'Very short descriptions', 'A sentence or two (about 120–160 characters) works best.', $short_d];
}
if ($fig['dead'] > 0) {
    $dead = db()->query('SELECT path, human_hits, hits FROM site_not_found WHERE dismissed = 0 ORDER BY human_hits DESC, hits DESC LIMIT 10')->fetchAll();
    $problems[] = ['Check', 'Dead links people asked for', 'Addresses that do not exist. Redirect them to the right page or hide them.',
        array_map(function ($d) { return [$d['path'], $d['human_hits'] . ' people · ' . ($d['hits'] - $d['human_hits']) . ' robots', 'redirects.php?from=' . rawurlencode($d['path'])]; }, $dead)];
}
$noindex = array_filter($inv, function ($p) { return !$p['indexable']; });
if ($noindex) {
    $problems[] = ['Note', 'Pages hidden from search', 'Left out of the sitemap on purpose (copies, or set to “noindex”).',
        array_map(function ($p) use ($short) { return [$short($p), $p['note'] ?: 'noindex', $p['edit']]; }, array_values($noindex))];
}
if ((parse_url(site_base_url(), PHP_URL_PATH) ?: '/') !== '/') {
    $problems[] = ['Note', 'Site runs in a folder', 'Search engines read robots.txt and llms.txt only at the root of a domain. They take full effect once the site has its own domain (set it in Page titles & SEO → Website address).',
        [[site_base_url(), 'Current website address', 'seo.php']]];
}

$admin_title = 'SEO health';
$admin_nav = 'seo-health';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1>SEO health</h1>
    <p>A check of every public page: titles, descriptions, the sitemap and redirects. Website address: <strong><?php echo e(site_base_url()); ?></strong></p>
  </div>
  <div class="actions">
    <a class="btn btn--ghost" href="../<?php echo generated_file_url('sitemap.xml'); ?>" target="_blank" rel="noopener">sitemap.xml</a>
    <a class="btn btn--ghost" href="../<?php echo generated_file_url('robots.txt'); ?>" target="_blank" rel="noopener">robots.txt</a>
    <a class="btn btn--ghost" href="../<?php echo generated_file_url('llms.txt'); ?>" target="_blank" rel="noopener">llms.txt</a>
    <form method="post" action="seo-health.php">
      <?php echo csrf_field(); ?>
      <button class="btn" type="submit" name="clear_caches" value="1">Clear caches</button>
    </form>
  </div>
</div>

<div class="stat-grid stat-grid--6">
  <?php
  echo stat_html('Public pages', $fig['pages']);
  echo stat_html('In the sitemap', $fig['sitemap'], '', '../' . generated_file_url('sitemap.xml'));
  echo stat_html('Redirects', $fig['redirects'], '', 'redirects.php?show=moved');
  echo stat_html('Gone (410)', $fig['gone'], '', 'redirects.php?show=gone');
  echo stat_html('Redirect hits', $fig['hits'], '', 'redirects.php?sort=used');
  echo stat_html('Dead links', $fig['dead'], '', 'visitor-report.php#dead-links', $fig['dead'] > 0);
  ?>
</div>

<?php if (!$problems): ?>
  <section class="card"><p class="empty">No problems found. Every public page has a title and description, and the sitemap is complete.</p></section>
<?php endif; ?>
<?php foreach ($problems as [$tag, $title, $why, $rows]): ?>
  <section class="card card--flush problem problem--<?php echo strtolower($tag); ?>">
    <div class="card__head">
      <h2 class="card__title"><span class="tag tag--<?php echo strtolower($tag); ?>"><?php echo e($tag); ?></span> <?php echo e($title); ?>
        <small class="muted">(<?php echo count($rows); ?>)</small></h2>
      <p class="card__hint"><?php echo e($why); ?></p>
    </div>
    <ul class="row-list">
      <?php foreach (array_slice($rows, 0, 25) as [$label, $detail, $href]): ?>
        <li>
          <span class="row-list__main"><span class="mono"><?php echo e($label); ?></span><small class="muted"><?php echo e($detail); ?></small></span>
          <?php if ($href): ?><a class="btn btn--sm" href="<?php echo e($href); ?>"><?php echo $tag === 'Note' ? 'Open' : 'Fix'; ?></a><?php endif; ?>
        </li>
      <?php endforeach; ?>
      <?php if (count($rows) > 25): ?><li class="muted">and <?php echo count($rows) - 25; ?> more</li><?php endif; ?>
    </ul>
  </section>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
