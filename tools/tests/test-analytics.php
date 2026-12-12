<?php
// Phase 1: tracking, online now, live map pins, geo cache, dead links, retention
t_section('Visitor tracking');
analytics_db_ready();
$ips = [TEST_IP_A, TEST_IP_B, TEST_IP_C];
t_forget_ips($ips);
t_cleanup(function () use ($ips) { t_forget_ips($ips); });
t_setting('client_ip_header', 'HTTP_X_FORWARDED_FOR');   // lets the tests act as outside visitors
t_place(TEST_IP_A, 'Surat', 'Gujarat', 'India', 21.1702, 72.8311);
t_place(TEST_IP_B, 'Surat', 'Gujarat', 'India', 21.1702, 72.8311);
t_place(TEST_IP_C, 'Mumbai', 'Maharashtra', 'India', 19.0760, 72.8777);
$views = function ($ip) { return (int) t_val('SELECT COUNT(*) FROM page_views WHERE ip = ?', [$ip]); };

// a real page request from an outside address is recorded, with its source
$r = t_http('about.php', ['headers' => ['X-Forwarded-For: ' . TEST_IP_A], 'referer' => 'https://www.google.com/']);
t_eq($r['status'], 200, 'about.php answers 200');
t_ok(isset($r['cookies']['lawyer_vid'], $r['cookies']['lawyer_sid']), 'visitor and session cookies are set');
t_eq($views(TEST_IP_A), 1, 'a page view is recorded');
$row = db()->prepare('SELECT * FROM page_views WHERE ip = ?');
$row->execute([TEST_IP_A]);
$row = $row->fetch();
t_eq($row['source'], 'search', 'source from google.com is "search"');
t_eq((int) $row['is_new'] . (int) $row['is_entry'], '11', 'first view is a new visitor and starts a visit');
t_eq($row['city'], 'Surat', 'place comes from the cached location');
t_eq($row['visitor_id'], $r['cookies']['lawyer_vid'], 'page view uses the one visitor ID (same cookie as consent)');

// second page in the same visit keeps the source and is not an entry
$jar = ['lawyer_vid' => $r['cookies']['lawyer_vid'], 'lawyer_sid' => $r['cookies']['lawyer_sid']];
t_http('contact.php', ['headers' => ['X-Forwarded-For: ' . TEST_IP_A], 'cookies' => $jar, 'referer' => TEST_BASE . 'about.php']);
$second = db()->prepare('SELECT source, is_entry, is_new, session_id FROM page_views WHERE ip = ? ORDER BY id DESC LIMIT 1');
$second->execute([TEST_IP_A]);
$second = $second->fetch();
t_ok($second && $second['source'] === 'search' && !$second['is_entry'] && !$second['is_new'], 'next page keeps the visit source and is not a new visit');
t_eq((int) t_val('SELECT views FROM site_visitors WHERE visitor_id = ?', [$jar['lawyer_vid']]), 2, 'site_visitors counts 2 views');

// not counted: robots, uptime checkers, admins, the server itself, HEAD requests
t_http('about.php', ['headers' => ['X-Forwarded-For: ' . TEST_IP_B], 'ua' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']);
t_http('about.php', ['headers' => ['X-Forwarded-For: ' . TEST_IP_B], 'ua' => 'UptimeRobot/2.0; http://www.uptimerobot.com/']);
t_http('about.php', ['headers' => ['X-Forwarded-For: ' . TEST_IP_B], 'method' => 'HEAD']);
t_eq($views(TEST_IP_B), 0, 'robots, uptime checkers and HEAD requests are not counted');
$exp = time() + 3600;
$staff = '1.' . $exp . '.' . hash_hmac('sha256', '1.' . $exp, app_secret());
t_http('about.php', ['headers' => ['X-Forwarded-For: ' . TEST_IP_B], 'cookies' => ['lawyer_staff' => $staff]]);
t_eq($views(TEST_IP_B), 0, 'a signed-in admin browser is not counted');
t_http('about.php', ['headers' => ['X-Forwarded-For: ' . TEST_IP_B], 'cookies' => ['lawyer_staff' => '1.' . $exp . '.' . str_repeat('a', 64)]]);
t_eq($views(TEST_IP_B), 1, 'a forged admin cookie does not hide a visitor');
foreach (['127.0.0.1', '::1', '10.0.0.5'] as $local) {
    t_eq(analytics_skip_reason(['ip' => $local, 'ua' => TEST_UA, 'method' => 'GET', 'purpose' => '', 'staff' => false]), 'local', "requests from $local are not counted");
}
t_eq(analytics_skip_reason(['ip' => TEST_IP_A, 'ua' => TEST_UA, 'method' => 'GET', 'purpose' => 'prefetch', 'staff' => false]), 'prefetch', 'browser prefetches are not counted');

t_section('Online now and live map');
db()->prepare('DELETE FROM page_views WHERE ip IN (?, ?, ?)')->execute($ips);
$now = site_now();
$mk = function ($vid, $ip, $path, $mins_ago) use ($now) {
    $data = ['ctx' => ['ip' => $ip, 'ua' => TEST_UA, 'method' => 'GET', 'uri' => '/' . $path, 'referer' => '', 'host' => 'localhost', 'purpose' => '', 'staff' => false],
        'path' => $path, 'title' => 'Test page', 'human' => true, 'vid' => $vid, 'sid' => $vid . '-s', 'new_visitor' => true, 'entry' => true];
    analytics_record_view($data, $now->modify("-$mins_ago minutes"));
};
$before = analytics_online_count();
$mk('test-a', TEST_IP_A, 'about.php', 1);
$mk('test-b', TEST_IP_B, 'contact.php', 2);
$mk('test-c', TEST_IP_C, 'team.php', 12);   // left 12 minutes ago
t_eq(analytics_online_count() - $before, 2, 'online now counts only views in the last 5 minutes');
$pins = analytics_pins(array_filter(analytics_online(), function ($r) { return in_array($r['ip'], [TEST_IP_A, TEST_IP_B, TEST_IP_C], true); }));
$surat = array_values(array_filter($pins, function ($p) { return $p['city'] === 'Surat'; }));
t_eq(count($surat), 1, 'two visitors in the same place make one pin');
t_eq($surat[0]['count'] ?? 0, 2, 'that pin has count 2');
$ips_on_pin = array_column($surat[0]['people'] ?? [], 'ip');
sort($ips_on_pin);
t_eq($ips_on_pin, [TEST_IP_A, TEST_IP_B], 'the pin lists both IP addresses');
$paths = array_column($surat[0]['people'] ?? [], 'path');
sort($paths);
t_eq($paths, ['about.php', 'contact.php'], 'the pin lists both current pages');
[$x, $y] = map_xy(21.1702, 72.8311);
t_ok(abs($x - (72.8311 + 180) / 360 * 100) < 0.01 && abs($y - (84 - 21.1702) / 140 * 100) < 0.01, 'pin position follows x=(lon+180)/360, y=(84-lat)/140');
t_eq(count(array_filter($pins, function ($p) { return $p['city'] === 'Mumbai'; })), 0, 'someone who left is not on the map');

t_section('Durations');
db()->prepare("DELETE FROM page_views WHERE visitor_id = 'test-d'")->execute();
$sid = 'test-d-s';
foreach ([[0, 'a.php'], [65, 'b.php'], [200, 'c.php']] as [$sec, $p]) {
    db()->prepare("INSERT INTO page_views (visitor_id, session_id, ip, path, created_at) VALUES ('test-d', ?, ?, ?, ?)")
        ->execute([$sid, TEST_IP_C, $p, site_dt($now->modify('-1 hour')->modify("+$sec seconds"))]);
}
$tl = analytics_timeline('test-d');
t_eq(array_map(function ($r) { return $r['seconds'] === null ? null : (int) $r['seconds']; }, $tl), [65, 135, null], 'time on page = time to the next page; last page has none');
t_eq(duration_label(null), '—', 'a missing duration shows "—", never 0');
t_eq(duration_label(65), '1m 5s', 'durations are readable');

t_section('Geo lookups');
$geo_ip = '198.51.100.99';
t_forget_ips([$geo_ip]);
t_cleanup(function () use ($geo_ip) { t_forget_ips([$geo_ip]); });
$calls = 0;
$failing = function ($url) use (&$calls) { $calls++; return null; };
t_eq(ip_location($geo_ip, true, $failing), null, 'a failed lookup returns no place');
t_eq($calls, 2, 'both providers were asked once');
t_eq(t_val('SELECT status FROM ip_locations WHERE ip = ?', [$geo_ip]), 'failed', 'the failure is stored');
ip_location($geo_ip, true, $failing);
t_eq($calls, 2, 'a failed lookup is not retried within 24 hours');
db()->prepare('UPDATE ip_locations SET looked_up_at = ? WHERE ip = ?')->execute([site_dt($now->modify('-25 hours')), $geo_ip]);
$ok = function ($url) use (&$calls) {
    $calls++;
    return json_encode(['success' => true, 'city' => 'Pune', 'region' => 'Maharashtra', 'country' => 'India', 'country_code' => 'IN',
        'latitude' => 18.52, 'longitude' => 73.85, 'connection' => ['isp' => 'DigitalOcean, LLC']]);
};
$loc = ip_location($geo_ip, true, $ok);
t_ok($calls === 3 && $loc && $loc['city'] === 'Pune', 'after 24 hours it is looked up again');
t_eq((int) $loc['is_proxy'], 1, 'a data-centre network is flagged (VPN badge)');
$calls = 0;
ip_location($geo_ip, true, $ok);
t_eq($calls, 0, 'a known address is read from the cache, not looked up again');

t_section('Dead links');
$miss = 'zz-test-missing-' . bin2hex(random_bytes(3)) . '/old-page';
t_cleanup(function () use ($miss) { db()->prepare('DELETE FROM site_not_found WHERE path = ?')->execute([$miss]); });
$r = t_http($miss, ['headers' => ['X-Forwarded-For: ' . TEST_IP_C], 'referer' => 'https://example.org/links.html']);
t_eq($r['status'], 404, 'a missing address answers 404');
$d = db()->prepare('SELECT * FROM site_not_found WHERE path = ?');
$d->execute([$miss]);
$d = $d->fetch();
t_ok($d && $d['referrer_host'] === 'example.org' && (int) $d['human_hits'] === 1, 'the 404 is logged with its referring site');
t_http($miss, ['headers' => ['X-Forwarded-For: ' . TEST_IP_C], 'ua' => 'Mozilla/5.0 (compatible; bingbot/2.0)']);
$d = db()->prepare('SELECT hits, human_hits FROM site_not_found WHERE path = ?');
$d->execute([$miss]);
$d = $d->fetch();
t_ok($d && (int) $d['hits'] === 2 && (int) $d['human_hits'] === 1, 'robot hits are counted apart from people');
$r = t_http('zz-test-missing.webp', ['headers' => ['X-Forwarded-For: ' . TEST_IP_C]]);
t_cleanup(function () { db()->exec("DELETE FROM site_not_found WHERE path = 'zz-test-missing.webp'"); });
t_ok($r['status'] === 404 && trim($r['body']) === 'Not found', 'missing files get a short plain answer');

t_section('Privacy');
db()->prepare("INSERT INTO page_views (visitor_id, session_id, ip, path, created_at) VALUES ('test-old', 'test-old-s', ?, 'old.php', ?)")
    ->execute([TEST_IP_C, site_dt($now->modify('-' . (ANALYTICS_RETENTION_DAYS + 1) . ' days'))]);
analytics_cleanup();
t_eq((int) t_val("SELECT COUNT(*) FROM page_views WHERE visitor_id = 'test-old'"), 0, 'views older than ' . ANALYTICS_RETENTION_DAYS . ' days are deleted by the daily job');
t_ok((int) t_val("SELECT COUNT(*) FROM page_views WHERE visitor_id = 'test-a'") === 1, 'recent views are kept');
$n = analytics_forget_visitor('test-a');
t_ok($n >= 2 && (int) t_val("SELECT COUNT(*) FROM page_views WHERE visitor_id = 'test-a'") === 0
    && (int) t_val("SELECT COUNT(*) FROM site_visitors WHERE visitor_id = 'test-a'") === 0, 'deleting a visitor removes their views and visitor row');
