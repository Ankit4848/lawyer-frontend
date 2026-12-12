<?php
// Phase 3: sitemaps, robots.txt, llms.txt, redirects (one hop, www, chains, loops, 410), dead-link fix
require_once __DIR__ . '/../../include/seo-tools.php';
require_once __DIR__ . '/../../include/redirects.php';
t_section('Sitemaps');
redirects_ready();
$wipe = function () {
    db()->exec("DELETE FROM redirects WHERE from_path LIKE 'zz-test%' OR note = 'zz-test'");
    db()->exec("DELETE FROM site_not_found WHERE path LIKE 'zz-test%'");
};
$wipe();
t_cleanup($wipe);

$idx = t_http('sitemap.xml');
$xml = @simplexml_load_string($idx['body']);
t_ok($idx['status'] === 200 && $xml && $xml->getName() === 'sitemapindex', '/sitemap.xml is a valid sitemap index');
$locs = [];
foreach ($xml ? $xml->sitemap : [] as $s) {
    $locs[] = (string) $s->loc;
}
t_eq(count($locs), count(SITEMAP_SECTIONS), 'it points to every section sitemap');
$all = [];
foreach (array_keys(SITEMAP_SECTIONS) as $sec) {
    $r = t_http('sitemap-' . $sec . '.xml');
    $x = @simplexml_load_string($r['body']);
    $ok = $r['status'] === 200 && $x && $x->getName() === 'urlset';
    $n = 0;
    foreach ($x ? $x->url : [] as $u) {
        $all[] = (string) $u->loc;
        $n++;
        $ok = $ok && preg_match('~^\d{4}-\d{2}-\d{2}$~', (string) $u->lastmod);
    }
    t_ok($ok && $n > 0, "sitemap-$sec.xml is a valid urlset with lastmod ($n pages)");
}
$private = array_filter($all, function ($u) {
    return preg_match('~/(admin|include|tools|content|captcha|consent|enquiry|chat)/|login|404\.php|preview=|\?q=~i', $u);
});
t_eq(array_values($private), [], 'no private, admin, captcha, login or preview links in any sitemap');
t_eq(count($all), count(array_unique($all)), 'no address is listed twice');
t_eq(t_http('sitemap-nope.xml')['status'], 404, 'an unknown section answers 404');

t_section('robots.txt and llms.txt');
$rb = t_http('robots.txt');
t_ok($rb['status'] === 200 && preg_match('~^Sitemap: https?://\S+/sitemap\.xml$~m', $rb['body']), 'robots.txt has the Sitemap line');
t_ok(strpos($rb['body'], 'admin/') !== false && strpos($rb['body'], 'captcha/') !== false, 'robots.txt disallows admin and private paths');
t_eq(t_http('content/blog/posts/divorce-in-india-grounds-process.php')['status'] === 200, false, 'article source files cannot be opened directly');
t_ok(strpos((string) shell_exec(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/../../content/blog/posts/divorce-in-india-grounds-process.php')), '<!--meta') === false, '…even where .htaccess is ignored');
t_ok(!is_file(__DIR__ . '/../../robots.txt'), 'no static robots.txt file overrides the dynamic one');
$ll = t_http('llms.txt');
t_ok($ll['status'] === 200 && stripos($ll['headers'], 'text/plain') !== false && strpos($ll['body'], '# ' . site('brand_name')) === 0, 'llms.txt is plain text with the site summary');

t_section('Redirects');
$add = function ($from, $to, $code = 301, $regex = 0, $active = 1) {
    db()->prepare("INSERT INTO redirects (from_path, to_path, code, is_regex, active, note, created_at) VALUES (?, ?, ?, ?, ?, 'zz-test', ?)")
        ->execute([$from, $to, $code, $regex, $active, site_dt(site_now())]);
    return (int) db()->lastInsertId();
};
$loc = function ($r) { return preg_match('~^Location:\s*(\S+)~mi', $r['headers'], $m) ? $m[1] : ''; };
$id = $add('zz-test-old-fees.php', 'about.php');
$r = t_http('zz-test-old-fees.php?utm_source=x');
t_ok($r['status'] === 301 && preg_match('~/about\.php\?utm_source=x$~', $loc($r)), 'a 301 rule sends the old address to the new page (query kept)');
t_eq((int) t_val('SELECT hits FROM redirects WHERE id = ?', [$id]), 1, 'the rule counts its hits');
$add('zz-test-temp.php', 'contact.php', 302);
t_eq(t_http('zz-test-temp.php')['status'], 302, 'a temporary rule answers 302');
$add('zz-test-removed.php', '', 410);
$r = t_http('zz-test-removed.php');
t_ok($r['status'] === 410 && strpos($r['body'], 'removed') !== false, 'a gone rule answers 410');
$add('zz-test-blog/([a-z0-9-]+)', 'legal-article.php?slug=$1', 301, 1);
$r = t_http('zz-test-blog/cheque-bounce');
t_ok($r['status'] === 301 && preg_match('~legal-article\.php\?slug=cheque-bounce$~', $loc($r)), 'a pattern rule fills in $1');
$add('zz-test-off.php', 'about.php', 301, 0, 0);
t_eq(t_http('zz-test-off.php')['status'], 404, 'a switched-off rule does nothing');

// chains are followed on the server: one hop
$add('zz-test-a.php', 'zz-test-b.php');
$add('zz-test-b.php', 'team.php');
$r = t_http('zz-test-a.php');
t_ok($r['status'] === 301 && preg_match('~/team\.php$~', $loc($r)), 'a chain A → B → page is one hop straight to the page');
// www → bare domain, combined with a rule, is still one 301
$r = t_http('zz-test-old-fees.php', ['headers' => ['Host: www.localhost']]);
$to = $loc($r);
t_ok($r['status'] === 301 && strpos($to, '://localhost/') !== false && preg_match('~/about\.php$~', $to), 'www + a rule is one 301 to the bare domain and the final page');
$r2 = t_http(preg_replace('~^https?://localhost/lawyer-frontend/~', '', $to));
t_eq($r2['status'], 200, 'the target of that single hop is the final page (no second redirect)');
$r = t_http('about.php', ['headers' => ['Host: www.localhost']]);
t_ok($r['status'] === 301 && preg_match('~^http://localhost/.*about\.php$~', $loc($r)), 'www alone is a single 301 to the bare domain');

// loops: refused when saved, ignored if they exist
[$ok, $msg] = redirect_save_rule(0, ['from_path' => 'zz-test-b.php-x', 'to_path' => 'zz-test-a.php', 'code' => 301, 'note' => 'zz-test']);
$add('zz-test-loop1.php', 'zz-test-loop2.php');
[$ok, $msg] = redirect_save_rule(0, ['from_path' => 'zz-test-loop2.php', 'to_path' => 'zz-test-loop1.php', 'code' => 301]);
t_ok(!$ok && stripos($msg, 'loop') !== false, 'saving a rule that makes a loop is refused');
[$ok] = redirect_save_rule(0, ['from_path' => 'zz-test-self.php', 'to_path' => '/zz-test-self.php', 'code' => 301]);
t_ok(!$ok, 'a rule pointing at itself is refused');
$add('zz-test-loop2.php', 'zz-test-loop1.php');   // forced in directly
$pb = redirect_problems();
$loops = array_filter($pb, function ($p) { return $p[0] === 'loop'; });
t_ok(count($loops) >= 2, 'existing loops are detected for the admin pages');
$r = t_http('zz-test-loop1.php');
t_ok($r['status'] !== 301 && $r['status'] !== 302, 'a loop is never followed (no endless redirects)');
$chains = array_filter($pb, function ($p) { return $p[0] === 'chain'; });
t_ok(count($chains) >= 1, 'chains are reported so they can be shortened');

t_section('Dead links → Fix');
db()->prepare("INSERT INTO site_not_found (path, hits, human_hits, first_seen, last_seen) VALUES ('zz-test-dead.php', 3, 2, ?, ?)")
    ->execute([site_dt(site_now()), site_dt(site_now())]);
$jar = t_admin_login();
$page = t_http('admin/redirects.php?from=zz-test-dead.php', ['cookies' => $jar]);
t_ok(strpos($page['body'], 'value="zz-test-dead.php"') !== false, 'the Fix button opens Redirects with the old address filled in');
[$ok] = redirect_save_rule(0, ['from_path' => 'zz-test-dead.php', 'to_path' => 'contact.php', 'code' => 301, 'note' => 'zz-test']);
t_ok($ok && (int) t_val("SELECT COUNT(*) FROM site_not_found WHERE path = 'zz-test-dead.php'") === 0, 'saving the rule removes that dead link from the lists');
$page = t_http('admin/seo-health.php', ['cookies' => $jar]);
t_ok($page['status'] === 200 && strpos($page['body'], 'Redirect chains and loops') !== false, 'SEO health lists the redirect chains and loops');
