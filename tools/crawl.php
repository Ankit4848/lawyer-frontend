<?php
// Site crawler for QA: php tools/crawl.php [base-url]
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$base = rtrim($argv[1] ?? 'http://localhost/lawyer-frontend', '/') . '/';
$queue = [$base]; $seen = []; $pages = []; $assets = []; $broken = [];
$get = function ($url, $head = false) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20, CURLOPT_NOBODY => $head]);
    $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $loc = curl_getinfo($ch, CURLINFO_REDIRECT_URL); curl_close($ch);
    return [$code, $body, $loc];
};
$resolve = function ($href, $from) use ($base) {
    $href = html_entity_decode(trim($href));
    if ($href === '' || $href[0] === '#' || preg_match('~^(mailto|tel|javascript|data|whatsapp):~i', $href)) return null;
    if (preg_match('~^https?://~i', $href)) return $href;
    $href = preg_replace('~#.*$~', '', $href);
    if ($href === '') return null;
    $dir = preg_replace('~[^/]*$~', '', strtok($from, '?'));
    $url = $dir . $href;
    while (preg_match('~/[^/]+/\.\./~', $url)) $url = preg_replace('~/[^/]+/\.\./~', '/', $url, 1);
    return $url;
};
while ($queue && count($seen) < 400) {
    $url = array_shift($queue);
    if (isset($seen[$url])) continue;
    $seen[$url] = 1;
    [$code, $html, $loc] = $get($url);
    $p = ['code' => $code, 'title' => '', 'desc' => '', 'h1' => 0, 'errors' => 0];
    if ($code >= 300 && $code < 400) { $p['redirect'] = $loc; if (strpos($loc, $base) === 0) $queue[] = $loc; $pages[$url] = $p; continue; }
    if ($code !== 200) { $pages[$url] = $p; continue; }
    preg_match('~<title>(.*?)</title>~s', $html, $m); $p['title'] = trim(html_entity_decode($m[1] ?? ''));
    preg_match('~<meta name="description" content="([^"]*)"~', $html, $m); $p['desc'] = html_entity_decode($m[1] ?? '');
    $p['h1'] = preg_match_all('~<h1[\s>]~', $html);
    $p['errors'] = preg_match_all('~<b>(Warning|Fatal error|Notice|Deprecated)</b>~', $html);
    $p['noindex'] = (bool) preg_match('~name="robots" content="noindex~', $html);
    $pages[$url] = $p;
    preg_match_all('~<a\s[^>]*href="([^"]+)"~i', $html, $links);
    foreach ($links[1] as $h) {
        $u = $resolve($h, $url);
        if (!$u) continue;
        if (strpos($u, $base) === 0) {
            if (preg_match('~/(admin|consent|captcha)/~', $u) || preg_match('~\.(pdf|jpg|png|webp)$~i', $u)) { $assets[$u][] = $url; continue; }
            if (!isset($seen[$u])) $queue[] = $u;
        }
    }
    preg_match_all('~<(?:img|script|source)\s[^>]*src="([^"]+)"|<link\s[^>]*href="([^"]+)"~i', $html, $as, PREG_SET_ORDER);
    foreach ($as as $a) {
        $u = $resolve($a[1] !== '' ? $a[1] : ($a[2] ?? ''), $url);
        if ($u && strpos($u, $base) === 0) $assets[$u][] = $url;
    }
}
foreach ($assets as $u => $from) {
    [$code] = $get($u, true);
    if ($code >= 400) $broken[$u] = [$code, array_unique($from)];
}
// report
$bad = array_filter($pages, fn($p) => $p['code'] >= 400 || $p['errors'] || ($p['code'] === 200 && $p['h1'] !== 1));
printf("Pages crawled: %d (200: %d, redirects: %d, errors: %d)\n", count($pages), count(array_filter($pages, fn($p) => $p['code'] === 200)),
    count(array_filter($pages, fn($p) => $p['code'] >= 300 && $p['code'] < 400)), count(array_filter($pages, fn($p) => $p['code'] >= 400)));
foreach ($bad as $u => $p) printf("  ! %s  status %d, php errors %d, h1 %d\n", str_replace($base, '', $u), $p['code'], $p['errors'], $p['h1']);
echo "\nBroken assets/links: " . count($broken) . "\n";
foreach ($broken as $u => [$c, $f]) printf("  ! %s (%d) on %s\n", str_replace($base, '', $u), $c, implode(', ', array_map(fn($x) => str_replace($base, '', $x) ?: 'home', array_slice($f, 0, 3))));
$idx = array_filter($pages, fn($p) => $p['code'] === 200 && empty($p['noindex']));
foreach (['title', 'desc'] as $f) {
    $groups = [];
    foreach ($idx as $u => $p) $groups[mb_strtolower($p[$f])][] = str_replace($base, '', $u) ?: 'home';
    $d = array_filter($groups, fn($g) => count($g) > 1);
    echo "\nDuplicate {$f}s (indexable pages): " . count($d) . "\n";
    foreach ($d as $k => $g) echo "  ! \"" . mb_strimwidth($k, 0, 70, '…') . '" on ' . implode(', ', array_slice($g, 0, 6)) . (count($g) > 6 ? ' …' : '') . "\n";
}
$empty = array_filter($idx, fn($p) => $p['desc'] === '' || $p['title'] === '');
echo "\nMissing title/description: " . count($empty) . "\n";
