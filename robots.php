<?php
// robots.txt, served by PHP (.htaccess: /robots.txt → robots.php). There must be NO static robots.txt
// file in the folder, or it would be served instead. Search engines only read robots.txt at the root of
// a domain, so this takes full effect once the site runs on its own domain (admin → SEO → Website address).
require_once __DIR__ . '/include/seo.php';

$base = parse_url(site_base_url(), PHP_URL_PATH) ?: '/';
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
echo "User-agent: *\n";
// admin, private code, endpoints the browser calls (consent, captcha, enquiries, chat) and error pages
foreach (['admin/', 'include/', 'content/', 'tools/', 'database/', 'captcha/', 'consent/', 'enquiry/', 'chat/', '404.php'] as $dir) {
    echo 'Disallow: ' . $base . $dir . "\n";
}
echo 'Disallow: ' . $base . "*?preview=\n";               // admin previews of unpublished articles
echo 'Disallow: ' . $base . "legal-awareness.php?q=\n";   // search results
echo 'Allow: ' . $base . "\n\n";
echo 'Sitemap: ' . abs_url(generated_file_url('sitemap.xml')) . "\n";
