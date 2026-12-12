<?php
// ==================== SEO tools: page inventory, sitemap sections, small cache
// seo_inventory() is the one list of public pages; the sitemap, llms.txt and the SEO health
// page are all built from it, so they can never disagree.
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/blog.php';
require_once __DIR__ . '/practice-data.php';

define('SITEMAP_SECTIONS', [
    'pages' => 'Main pages',
    'practice-areas' => 'Practice areas',
    'legal-awareness' => 'Legal Awareness articles',
    'legal' => 'Legal and policy pages',
]);

// ---------------------------------------------------------------- tiny cache (cleared from SEO health)
function cache_ready()
{
    static $ok = null;
    if ($ok === null) {
        try {
            db()->exec("CREATE TABLE IF NOT EXISTS `site_cache` (
  `k` varchar(100) NOT NULL,
  `v` mediumtext NOT NULL,
  `expires` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $ok = true;
        } catch (PDOException $ex) {
            $ok = false;
        }
    }
    return $ok;
}

function cache_get($key)
{
    if (!cache_ready()) {
        return null;
    }
    $s = db()->prepare('SELECT v FROM site_cache WHERE k = ? AND expires > ?');
    $s->execute([$key, time()]);
    $v = $s->fetchColumn();
    return $v === false ? null : json_decode($v, true);
}

function cache_set($key, $value, $seconds)
{
    if (cache_ready()) {
        db()->prepare('REPLACE INTO site_cache (k, v, expires) VALUES (?, ?, ?)')->execute([$key, json_encode($value), time() + (int) $seconds]);
    }
}

function cache_clear($prefix = '')
{
    if (!cache_ready()) {
        return 0;
    }
    if ($prefix === '') {
        return db()->exec('DELETE FROM site_cache');
    }
    $s = db()->prepare('DELETE FROM site_cache WHERE k LIKE ?');
    $s->execute([addcslashes($prefix, '%_\\') . '%']);
    return $s->rowCount();
}

// ---------------------------------------------------------------- inventory
// Every public page: path, section, title, description, lastmod, indexable, in_sitemap, edit (admin link)
function seo_inventory()
{
    $brand = site('brand_name');
    $out = [];
    $add = function ($row) use (&$out) {
        $row += ['lastmod' => null, 'priority' => '0.6', 'indexable' => true, 'edit' => '', 'note' => ''];
        $row['in_sitemap'] = $row['indexable'];
        $out[$row['path']] = $row;
    };
    $root = dirname(__DIR__);
    $priorities = ['index.php' => '1.0', 'practice-areas.php' => '0.9', 'contact.php' => '0.9', 'about.php' => '0.8',
        'team.php' => '0.8', 'legal-awareness.php' => '0.8', 'consulting-form.php' => '0.7'];

    // built-in pages
    foreach (seo_pages() as $file => $p) {
        if (!is_file($root . '/' . $file)) {
            continue;
        }
        $meta = seo_for_page($file);
        $copy = !empty($p['canonical']);
        $noindex = !empty($meta['noindex']) && $meta['noindex'] !== '0';
        $legacy_article = isset($p['type']) && $p['type'] === 'article';
        $add([
            'path' => $file === 'index.php' ? '' : $file,
            'section' => $file === 'disclaimer.php' ? 'legal' : ($legacy_article ? 'legal-awareness' : 'pages'),
            'title' => $meta['title'],
            'description' => $meta['description'],
            'lastmod' => date('Y-m-d', filemtime($root . '/' . $file)),
            'priority' => $priorities[$file] ?? '0.5',
            'indexable' => !$copy && !$noindex,
            'edit' => 'seo.php#seo-' . preg_replace('~[^a-z0-9]~', '-', $file),
            'note' => $copy ? 'Copy of ' . $p['canonical'] : ($noindex ? 'Hidden from search (noindex)' : ''),
        ]);
    }

    // practice area pages
    foreach (get_practice_areas() as $area) {
        $page = practice_area_page($area);
        $add([
            'path' => $area['url'],
            'section' => 'practice-areas',
            'title' => $page['meta_title'] . ' | ' . $brand,
            'description' => $page['meta_description'],
            'lastmod' => !empty($area['updated_at']) ? substr($area['updated_at'], 0, 10)
                : (is_file($cf = PRACTICE_CONTENT_DIR . '/' . practice_area_slug($area) . '.php') ? date('Y-m-d', filemtime($cf)) : null),
            'priority' => '0.8',
            'edit' => 'practice-area-form.php?id=' . (int) $area['id'],
        ]);
    }

    // custom pages (admin → Pages)
    try {
        foreach (db()->query('SELECT id, slug, title, meta_description, intro, content, updated_at FROM pages WHERE is_active = 1') as $row) {
            $desc = trim((string) $row['meta_description']) !== '' ? $row['meta_description']
                : mb_strimwidth(trim(strip_tags($row['intro'] ?: $row['content'])), 0, 160, '…');
            $add([
                'path' => page_url($row['slug']),
                'section' => 'pages',
                'title' => $row['title'] . ' | ' . $brand,
                'description' => $desc,
                'lastmod' => substr((string) $row['updated_at'], 0, 10) ?: null,
                'priority' => '0.5',
                'edit' => 'page-form.php?id=' . (int) $row['id'],
            ]);
        }
    } catch (PDOException $ex) {
        error_log('SEO inventory pages: ' . $ex->getMessage());
    }

    // Legal Awareness categories and articles
    $latest = [];
    foreach (blog_posts() as $post) {
        $latest[$post['category']] = max($latest[$post['category']] ?? '', (string) $post['published']);
    }
    foreach (blog_categories() as $key => $c) {
        $add([
            'lastmod' => ($latest[$key] ?? '') !== '' ? $latest[$key] : null,
            'path' => blog_list_url(['cat' => $key]),
            'section' => 'legal-awareness',
            'title' => $c['name'] . ' | Legal Awareness | ' . $brand,
            'description' => (string) $c['description'],
            'priority' => '0.6',
            'edit' => 'blog-categories.php',
        ]);
    }
    foreach (blog_posts() as $post) {
        if (isset($out[$post['url']])) {
            continue;
        }
        $add([
            'path' => $post['url'],
            'section' => 'legal-awareness',
            'title' => $post['meta_title'] . ' | ' . $brand,
            'description' => $post['meta_description'],
            'lastmod' => $post['published'],
            'priority' => $post['featured'] ? '0.7' : '0.6',
            'edit' => empty($post['legacy']) ? 'blog-form.php?slug=' . rawurlencode($post['slug']) : 'seo.php',
        ]);
    }
    return $out;
}

// Sitemap rows for one section (indexable pages only)
function sitemap_rows($section)
{
    return array_values(array_filter(seo_inventory(), function ($p) use ($section) {
        return $p['in_sitemap'] && $p['section'] === $section;
    }));
}

function sitemap_section_url($section)
{
    return abs_url(clean_urls_enabled() ? 'sitemap-' . $section . '.xml' : 'sitemap.php?section=' . $section);
}

function xml_e($s)
{
    return htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------- llms.txt
function llms_text()
{
    $brand = site('brand_name');
    $inv = seo_inventory();
    $lines = [];
    $lines[] = '# ' . $brand;
    $lines[] = '';
    $lines[] = '> ' . seo_for_page('index.php')['description'];
    $lines[] = '';
    $lines[] = 'This is the website of a law practice in Surat, Gujarat, India. Under the Bar Council of India rules it offers '
        . 'information only: it does not advertise or solicit work, and nothing on it is legal advice. '
        . 'Contact details and the office address are on the contact page.';
    $lines[] = '';
    $groups = ['pages' => 'Main pages', 'practice-areas' => 'Practice areas', 'legal-awareness' => 'Legal Awareness guides', 'legal' => 'Legal'];
    foreach ($groups as $sec => $label) {
        $rows = array_filter($inv, function ($p) use ($sec) { return $p['in_sitemap'] && $p['section'] === $sec; });
        if (!$rows) {
            continue;
        }
        $lines[] = '## ' . $label;
        $lines[] = '';
        $n = 0;
        foreach ($rows as $p) {
            if ($sec === 'legal-awareness' && ++$n > 40) {
                $lines[] = '- More guides: ' . abs_url('legal-awareness.php');
                break;
            }
            $title = preg_replace('~\s*\|.*$~', '', $p['title']);
            $lines[] = '- [' . $title . '](' . abs_url($p['path']) . '): ' . mb_strimwidth(trim($p['description']), 0, 150, '…');
        }
        $lines[] = '';
    }
    return implode("\n", $lines);
}
