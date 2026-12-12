<?php
// Sitemaps, built from the live list of public pages (include/seo-tools.php):
//   /sitemap.xml                    → sitemap index pointing to the section sitemaps
//   /sitemap-<section>.xml          → pages | practice-areas | legal-awareness | legal
// Admin, login, captcha, consent, API and preview links are never listed.
require_once __DIR__ . '/include/seo-tools.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$section = isset($_GET['section']) && is_string($_GET['section']) ? $_GET['section'] : '';
if ($section === '') {
    echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach (array_keys(SITEMAP_SECTIONS) as $sec) {
        $rows = sitemap_rows($sec);
        if (!$rows) {
            continue;
        }
        $last = max(array_map(function ($r) { return (string) $r['lastmod']; }, $rows));
        echo "  <sitemap>\n    <loc>" . xml_e(sitemap_section_url($sec)) . "</loc>\n";
        if ($last !== '') {
            echo '    <lastmod>' . xml_e($last) . "</lastmod>\n";
        }
        echo "  </sitemap>\n";
    }
    echo "</sitemapindex>\n";
    exit;
}

if (!isset(SITEMAP_SECTIONS[$section])) {
    http_response_code(404);
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>' . "\n";
    exit;
}
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (sitemap_rows($section) as $u) {
    echo "  <url>\n    <loc>" . xml_e(abs_url($u['path'])) . "</loc>\n";
    if ($u['lastmod']) {
        echo '    <lastmod>' . xml_e($u['lastmod']) . "</lastmod>\n";
    }
    echo '    <priority>' . xml_e($u['priority']) . "</priority>\n  </url>\n";
}
echo "</urlset>\n";
