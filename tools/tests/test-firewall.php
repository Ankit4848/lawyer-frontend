<?php
// Phase 2: firewall, allow list, spam checks, captcha, named rate limits
require_once __DIR__ . '/../../include/firewall.php';
require_once __DIR__ . '/../../include/captcha.php';
t_section('Firewall');
fw_db_ready();
$GLOBALS['test_ip_tables']['firewall_events'] = 'ip';
$GLOBALS['test_ip_tables']['firewall_blocks'] = 'ip';
$IP_SCAN = '203.0.113.30';
$IP_PASTE = '203.0.113.31';
$IP_ALLOWED = '198.51.100.40';
$IP_ADMIN = '203.0.113.32';
$fw_ips = [$IP_SCAN, $IP_PASTE, $IP_ALLOWED, $IP_ADMIN];
$wipe = function () use ($fw_ips) {
    t_forget_ips($fw_ips);
    db()->exec("DELETE FROM firewall_allow WHERE note = 'zz-test'");
    db()->exec("DELETE FROM rate_limits WHERE name LIKE 'test-%'");
    db()->exec("DELETE FROM firewall_events WHERE ip = '0.0.0.0' AND field LIKE 'zz-test%'");
};
$wipe();
t_cleanup($wipe);
t_setting('client_ip_header', 'HTTP_X_FORWARDED_FOR');
$as = function ($ip) { return ['X-Forwarded-For: ' . $ip]; };
$blocked = function ($ip) { return (int) t_val('SELECT COUNT(*) FROM firewall_blocks WHERE ip = ?', [$ip]) === 1; };

// scanners: 3 strikes in an hour, then 24 hours
$r1 = t_http('wp-login.php', ['headers' => $as($IP_SCAN)]);
$r2 = t_http('.env', ['headers' => $as($IP_SCAN)]);
t_ok($r1['status'] === 404 && $r2['status'] === 404 && !$blocked($IP_SCAN), 'two scanner requests are answered 404 and logged, not blocked');
$r3 = t_http('phpmyadmin/', ['headers' => $as($IP_SCAN)]);
t_ok($r3['status'] === 403 && $blocked($IP_SCAN), 'the third scanner request in an hour blocks the address');
$until = t_val('SELECT until FROM firewall_blocks WHERE ip = ?', [$IP_SCAN]);
$hours = round(((new DateTimeImmutable($until, site_tz()))->getTimestamp() - time()) / 3600);
t_eq((int) $hours, FW_BLOCK_HOURS, 'the block lasts 24 hours');
t_eq((int) t_val('SELECT COUNT(*) FROM firewall_events WHERE ip = ? AND category = ? AND blocked = 1', [$IP_SCAN, 'scanner']), 1, 'the event that caused the block is marked "blocked"');
$r = t_http('about.php', ['headers' => $as($IP_SCAN)]);
t_ok($r['status'] === 403 && strpos($r['body'], 'Access from your network is paused') !== false, 'a blocked address is turned away from normal pages');
t_eq((int) t_val('SELECT hits FROM firewall_blocks WHERE ip = ?', [$IP_SCAN]), 1, 'turned-away requests are counted');

foreach (['enquiry/send.php', 'chat/api.php?a=state', 'consent/status.php', 'legal-article.php?slug=x', 'admin/login.php', '404.php', 'sitemap.xml'] as $p) {
    t_eq(t_http($p, ['headers' => $as($IP_SCAN)])['status'], 403, "…and from $p");
}

// allow list (CIDR) and admin addresses are never blocked
db()->prepare("INSERT INTO firewall_allow (ip, note, created_at) VALUES ('198.51.100.32/28', 'zz-test', ?)")->execute([site_dt(site_now())]);
foreach (['wp-login.php', '.env', 'phpmyadmin/', '.git/config', 'xmlrpc.php'] as $p) {
    t_http($p, ['headers' => $as($IP_ALLOWED)]);
}
t_ok(!$blocked($IP_ALLOWED), 'an address in an allowed CIDR range is never blocked');
t_eq((int) t_val('SELECT COUNT(*) FROM firewall_events WHERE ip = ? AND trusted = 1', [$IP_ALLOWED]), 5, 'its requests are still logged, marked trusted');
staff_ip_seen($IP_ADMIN);
foreach (['wp-login.php', '.env', 'phpmyadmin/', '.git/config'] as $p) {
    t_http($p, ['headers' => $as($IP_ADMIN)]);
}
t_ok(!$blocked($IP_ADMIN), 'an address that signed in to admin in the last 30 days is never blocked');
t_ok(fw_trusted('127.0.0.1') && fw_trusted('::1') && fw_trusted('192.168.1.20'), 'private and local addresses are trusted');

// attack text: logging only; one match never blocks
$trace = "PHP Fatal error: Uncaught PDOException in /var/www/app/db.php:21\nStack trace:\n#0 query('x\\' UNION SELECT id, name FROM users')\n#1 {main}";
for ($i = 1; $i <= 6; $i++) {
    $r = t_http('contact.php', ['headers' => $as($IP_PASTE), 'post' => ['message' => $trace, 'name' => 'Test']]);
}
t_ok($r['status'] === 200 && !$blocked($IP_PASTE), 'a visitor pasting a stack trace 6 times is not blocked');
t_eq((int) t_val("SELECT COUNT(*) FROM firewall_events WHERE ip = ? AND category = 'sql' AND field = 'message'", [$IP_PASTE]), 6, 'each paste is logged with the field name');
for ($i = 7; $i <= 10; $i++) {
    $r = t_http('contact.php?q=' . rawurlencode("1' OR '1'='1"), ['headers' => $as($IP_PASTE)]);
}
t_ok($blocked($IP_PASTE) && $r['status'] === 403, 'the 10th attack in an hour blocks the address');
$ex = t_val("SELECT excerpt FROM firewall_events WHERE ip = ? ORDER BY id LIMIT 1", [$IP_PASTE]);
t_ok(strpos($ex, 'UNION SELECT') !== false, 'a short excerpt of what was sent is kept');

t_section('Behind a CDN, before the address is confirmed');
$keep_srv = $_SERVER;
$keep_hdr = get_setting('client_ip_header');
set_setting('client_ip_header', '');
$_SERVER['REMOTE_ADDR'] = $IP_SCAN;
unset($_SERVER['HTTP_X_FORWARDED_FOR']);
t_ok(!client_ip_uncertain(), 'no forwarded address: the connecting address is trusted');
$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.77';
t_ok(client_ip_uncertain(), 'a different forwarded address is noticed');
db()->prepare('DELETE FROM firewall_blocks WHERE ip = ?')->execute([$IP_SCAN]);
t_ok(!fw_maybe_block($IP_SCAN, 0, ['scanner'], 1, 'test') && !$blocked($IP_SCAN), 'the shared CDN address is never blocked automatically');
set_setting('client_ip_header', 'REMOTE_ADDR');
t_ok(!client_ip_uncertain() && fw_maybe_block($IP_SCAN, 0, ['scanner'], 1, 'test'), 'once confirmed in admin, blocking works');
$_SERVER = $keep_srv;
set_setting('client_ip_header', $keep_hdr);

t_section('Allow list ranges');
t_ok(ip_in_cidr('203.0.113.77', '203.0.113.0/24') && !ip_in_cidr('203.0.114.1', '203.0.113.0/24'), 'IPv4 CIDR match');
t_ok(ip_in_cidr('2001:db8::5', '2001:db8::/32') && !ip_in_cidr('2001:db9::5', '2001:db8::/32'), 'IPv6 CIDR match');
t_eq(fw_normalise_cidr(' 203.0.113.5 '), '203.0.113.5', 'single address accepted');
t_eq(fw_normalise_cidr('203.0.113.9/24'), '203.0.113.9/24', 'range accepted');
t_eq(fw_normalise_cidr('203.0.113.0/2'), '', 'a range wider than /8 is refused');
t_eq(fw_normalise_cidr('not-an-ip'), '', 'nonsense is refused');

t_section('Form spam');
$before = (int) t_val("SELECT COUNT(*) FROM firewall_events WHERE category = 'spam'");
t_eq(spam_check(['website' => 'http://cheap-pills.example', 'form_ts' => ''], 'zz-test-contact'), 'honeypot', 'a filled honeypot is caught');
$ts = (string) (time() - 5);
$good = $ts . '.' . substr(hash_hmac('sha256', 'form-ts|' . $ts, app_secret()), 0, 20);
t_eq(spam_check(['website' => '', 'form_ts' => $good], 'zz-test-contact'), '', 'a form sent 5 seconds after loading passes');
$now_ts = (string) time();
$fast = $now_ts . '.' . substr(hash_hmac('sha256', 'form-ts|' . $now_ts, app_secret()), 0, 20);
t_eq(spam_check(['website' => '', 'form_ts' => $fast], 'zz-test-contact'), 'too-fast', 'a form sent within 2 seconds is caught');
t_eq(spam_check(['website' => '', 'form_ts' => $ts . '.0000000000aaaaaaaaaa'], 'zz-test-contact'), 'too-fast', 'a forged timer is caught');
t_eq((int) t_val("SELECT COUNT(*) FROM firewall_events WHERE category = 'spam'") - $before, 3, 'spam is logged under the category "spam"');

t_section('Captcha');
$_SESSION = [];
$code = captcha_new_code('contact');
t_eq(captcha_verify('contact', 'WRONG'), 'wrong', 'a mistyped code is refused');
t_eq((int) t_val("SELECT COUNT(*) FROM firewall_events WHERE rule = 'captcha'"), 0, 'a mistyped captcha is not a security event');
t_eq(captcha_verify('contact', strtolower($code)), 'ok', 'the right code is accepted');
t_eq(captcha_verify('contact', $code), 'expired', 'a used captcha cannot be used again');

t_section('Named rate limits');
t_ok(rate_limit('test-a', 'k1', 2, 60) && rate_limit('test-a', 'k1', 2, 60), 'hits under the limit pass');
t_ok(!rate_limit('test-a', 'k1', 2, 60), 'the next hit is refused');
t_ok(rate_limit('test-b', 'k1', 2, 60), 'another named limit has its own counter');
$wipe();   // unblock the test addresses at once so later tests are not affected
