<?php
// /llms.txt: a short plain-text guide to this website for AI assistants and crawlers
// (.htaccess: /llms.txt → llms.php). Built from the same page list as the sitemap.
require_once __DIR__ . '/include/seo-tools.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');
echo llms_text();
