<?php
// Sample visitors for screenshots and manual checks. Uses documentation-only IP addresses
// (203.0.113.x) and "test-" visitor IDs, so it never mixes with real data.
//   php tools/tests/sample-data.php add
//   php tools/tests/sample-data.php remove
require __DIR__ . '/lib.php';
require_once __DIR__ . '/../../include/firewall.php';
$GLOBALS['sample_cleanup'][] = "DELETE FROM firewall_events WHERE user_agent LIKE 'sample-%'";
$GLOBALS['sample_cleanup'][] = "DELETE FROM firewall_blocks WHERE reason LIKE '(sample)%'";
$GLOBALS['sample_cleanup'][] = "DELETE FROM firewall_allow WHERE note LIKE '(sample)%'";
$GLOBALS['sample_cleanup'][] = "DELETE FROM redirects WHERE note LIKE '(sample)%'";
$GLOBALS['sample_cleanup'][] = "DELETE m FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id WHERE c.note = '(sample)'";
$GLOBALS['sample_cleanup'][] = "DELETE FROM chat_conversations WHERE note = '(sample)'";
$GLOBALS['sample_cleanup'][] = "DELETE FROM enquiries WHERE page = '(sample)'";

$mode = $argv[1] ?? 'add';
$remove = function () {
    db()->exec("DELETE FROM page_views WHERE visitor_id LIKE 'test-s%'");
    db()->exec("DELETE FROM site_visitors WHERE visitor_id LIKE 'test-s%'");
    db()->exec("DELETE FROM ip_locations WHERE ip LIKE '203.0.113.%' AND provider = 'sample'");
    db()->exec("DELETE FROM site_not_found WHERE path LIKE 'sample-%'");
    foreach ($GLOBALS['sample_cleanup'] ?? [] as $sql) {
        db()->exec($sql);
    }
    if (get_setting('gsc_property') === 'sc-domain:sample.example') {
        set_setting('gsc_key', '');
        set_setting('gsc_property', '');
        db()->exec("DELETE FROM site_cache WHERE k LIKE 'gsc:%'");
    }
};
if ($mode === 'remove') {
    $remove();
    echo "Sample data removed.\n";
    exit;
}
analytics_db_ready();
$remove();

$places = [
    ['Surat', 'Gujarat', 'India', 21.1702, 72.8311, 'Reliance Jio Infocomm', 0],
    ['Surat', 'Gujarat', 'India', 21.1702, 72.8311, 'Bharti Airtel', 0],
    ['Ahmedabad', 'Gujarat', 'India', 23.0225, 72.5714, 'Vodafone Idea', 0],
    ['Mumbai', 'Maharashtra', 'India', 19.0760, 72.8777, 'Reliance Jio Infocomm', 0],
    ['New Delhi', 'Delhi', 'India', 28.6139, 77.2090, 'Bharti Airtel', 0],
    ['Bengaluru', 'Karnataka', 'India', 12.9716, 77.5946, 'ACT Fibernet', 0],
    ['Dubai', 'Dubai', 'United Arab Emirates', 25.2048, 55.2708, 'Emirates Telecommunications', 0],
    ['London', 'England', 'United Kingdom', 51.5072, -0.1276, 'BT', 0],
    ['Toronto', 'Ontario', 'Canada', 43.6532, -79.3832, 'Rogers', 0],
    ['Ashburn', 'Virginia', 'United States', 39.0438, -77.4874, 'Amazon.com, Inc.', 1],
    ['Vadodara', 'Gujarat', 'India', 22.3072, 73.1812, 'BSNL', 0],
    ['Navsari', 'Gujarat', 'India', 20.9467, 72.9520, 'Reliance Jio Infocomm', 0],
];
$pages = [
    ['/', 'Advocates & Legal Consultants in Surat | Jay & Sonal'],
    ['about.php', 'About the Advocates | Jay & Sonal, Surat'],
    ['practice-areas.php', 'Practice Areas | Jay & Sonal'],
    ['criminal-law.php', 'Criminal Law Advocate in Surat | Jay & Sonal'],
    ['family-law.php', 'Family & Matrimonial Law | Jay & Sonal'],
    ['legal-awareness.php', 'Legal Awareness | Jay & Sonal'],
    ['legal-article.php?slug=cheque-bounce-section-138-explained', 'Cheque Bounce under Section 138 Explained | Jay & Sonal'],
    ['contact.php', 'Contact the Office | Jay & Sonal'],
    ['consulting-form.php', 'Consultation Request | Jay & Sonal'],
];
$sources = [['search', 'google.com'], ['search', 'google.com'], ['direct', ''], ['social', 'facebook.com'], ['social', 'instagram.com'],
    ['referral', 'justdial.com'], ['search', 'bing.com'], ['campaign', '']];
$browsers = [['Mobile', 'Chrome', 'Android 14'], ['Desktop', 'Chrome', 'Windows 11'], ['Mobile', 'Safari', 'iOS 18.1'],
    ['Desktop', 'Edge', 'Windows 10'], ['Tablet', 'Safari', 'iPadOS 18.0'], ['Mobile', 'Samsung Internet', 'Android 13']];

mt_srand(42);
$now = site_now();
$n = 0;
foreach ($places as $i => $pl) {
    $ip = '203.0.113.' . (20 + $i);
    db()->prepare("INSERT INTO ip_locations (ip, status, city, region, country, country_code, lat, lon, isp, is_proxy, provider, looked_up_at)
        VALUES (?, 'ok', ?, ?, ?, '', ?, ?, ?, ?, 'sample', ?)")
        ->execute([$ip, $pl[0], $pl[1], $pl[2], $pl[3], $pl[4], $pl[5], $pl[6], site_dt($now)]);
}
for ($v = 0; $v < 46; $v++) {
    $pi = $v % count($places);
    $pl = $places[$pi];
    $ip = '203.0.113.' . (20 + $pi);
    $vid = sprintf('test-s%03d', $v);
    $br = $browsers[$v % count($browsers)];
    $visits = 1 + ($v % 5 === 0 ? 2 : ($v % 3 === 0 ? 1 : 0));
    for ($k = 0; $k < $visits; $k++) {
        $online = $v < 5 && $k === $visits - 1;      // five people on the site now
        $start = $online ? $now->modify('-' . (2 + $v) . ' minutes') : $now->modify('-' . mt_rand(1, 29) . ' days')->setTime(mt_rand(8, 22), mt_rand(0, 59));
        $src = $sources[($v + $k) % count($sources)];
        $sid = $vid . '-' . $k;
        $count = $online ? 2 + $v % 3 : 1 + mt_rand(0, 5);
        $t = $start;
        for ($p = 0; $p < $count; $p++) {
            $pg = $p === 0 ? $pages[($v + $k) % count($pages)] : $pages[mt_rand(0, count($pages) - 1)];
            if ($online && $p === $count - 1) {
                $t = $now->modify('-' . ($v % 3) . ' minutes')->modify('-' . (10 + $v * 7) . ' seconds');
            }
            db()->prepare('INSERT INTO page_views (visitor_id, session_id, ip, path, title, source, referrer_host, utm_source, utm_medium, utm_campaign,
                device, browser, os, country, region, city, is_new, is_entry, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$vid, $sid, $ip, $pg[0], $pg[1], $src[0], $src[1], $src[0] === 'campaign' ? 'whatsapp' : '',
                    $src[0] === 'campaign' ? 'status' : '', $src[0] === 'campaign' ? 'diwali-legal-camp' : '',
                    $br[0], $br[1], $br[2], $pl[2], $pl[1], $pl[0], $k === 0 && $p === 0 ? 1 : 0, $p === 0 ? 1 : 0, site_dt($t)]);
            $n++;
            $t = $t->modify('+' . mt_rand(20, 240) . ' seconds');
        }
    }
    $first = db()->query("SELECT * FROM page_views WHERE visitor_id = '$vid' ORDER BY created_at, id LIMIT 1")->fetch();
    $last = db()->query("SELECT * FROM page_views WHERE visitor_id = '$vid' ORDER BY created_at DESC, id DESC LIMIT 1")->fetch();
    $views = (int) db()->query("SELECT COUNT(*) FROM page_views WHERE visitor_id = '$vid'")->fetchColumn();
    db()->prepare('INSERT INTO site_visitors (visitor_id, first_seen, last_seen, visits, views, first_path, last_path, first_source, first_referrer,
        ip, country, region, city, device, browser, os) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$vid, $first['created_at'], $last['created_at'], $visits, $views, $first['path'], $last['path'], $first['source'],
            $first['referrer_host'], $ip, $pl[2], $pl[1], $pl[0], $br[0], $br[1], $br[2]]);
}
foreach ([['sample-old-fees-page.php', 9, 7, 'https://www.google.com/'], ['sample-wp-content/uploads/brochure.pdf', 4, 1, 'https://justdial.com/surat/lawyers'],
    ['sample-team-old.php', 3, 3, '']] as $d) {
    db()->prepare('INSERT INTO site_not_found (path, hits, human_hits, referrer, referrer_host, first_seen, last_seen) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$d[0], $d[1], $d[2], $d[3], $d[3] ? parse_url($d[3], PHP_URL_HOST) : '', site_dt($now->modify('-9 days')), site_dt($now->modify('-3 hours'))]);
}
// security log samples
fw_db_ready();
$ev = [
    ['203.0.113.90', 'scanner', 'wordpress', 'path', '/wp-login.php', '', '', 1],
    ['203.0.113.90', 'scanner', 'dotenv', 'path', '/.env', '', '', 2],
    ['203.0.113.90', 'scanner', 'phpmyadmin', 'path', '/phpmyadmin/', '', '', 3],
    ['203.0.113.91', 'sql', 'or-equals', 'query', '/legal-awareness.php?q=1%27+OR+%271%27%3D%271', 'q', "1' OR '1'='1", 30],
    ['203.0.113.92', 'script', 'script-tag', 'field', '/contact.php', 'message', '<script>alert(document.cookie)</script>', 300],
    ['203.0.113.20', 'sql', 'union-select', 'field', '/contact.php', 'message', "Error: query('x' UNION SELECT id FROM users') failed at line 21", 900],
    ['203.0.113.93', 'spam', 'honeypot', 'field', '/contact.php', 'contact', 'Hidden field filled: http://cheap-seo.example', 2000],
    ['203.0.113.94', 'traversal', 'dot-dot-slash', 'query', '/page.php?slug=../../../../etc/passwd', 'slug', '../../../../etc/passwd', 4000],
];
foreach ($ev as $i => $e) {
    db()->prepare('INSERT INTO firewall_events (ip, category, rule, found_in, path, method, field, excerpt, user_agent, blocked, trusted, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)')
        ->execute([$e[0], $e[1], $e[2], $e[3], $e[4], $e[3] === 'field' ? 'POST' : 'GET', $e[5], $e[6],
            'sample-Mozilla/5.0 (compatible; scanner)', $i === 2 ? 1 : 0, site_dt($now->modify('-' . $e[7] . ' minutes'))]);
}
db()->prepare("INSERT INTO firewall_blocks (ip, reason, manual, hits, created_at, until) VALUES ('203.0.113.90', '(sample) Scanning for weak spots (phpmyadmin)', 0, 14, ?, ?)
    ON DUPLICATE KEY UPDATE reason = VALUES(reason)")->execute([site_dt($now->modify('-3 minutes')), site_dt($now->modify('+1437 minutes'))]);
db()->prepare("INSERT IGNORE INTO firewall_allow (ip, note, created_at) VALUES ('198.51.100.0/29', '(sample) Office broadband', ?)")->execute([site_dt($now)]);

// redirects samples
require_once __DIR__ . '/../../include/redirects.php';
redirects_ready();
db()->exec("DELETE FROM redirects WHERE note LIKE '(sample)%'");
foreach ([['sample-old-fees.php', 'contact.php', 301, 12], ['sample-services.php', 'practice-areas.php', 301, 30],
    ['sample-blog/(.+)', 'legal-article.php?slug=$1', 301, 4], ['sample-chain-a.php', 'sample-services.php', 301, 0],
    ['sample-holiday-notice.php', 'contact.php', 302, 2], ['sample-old-brochure.pdf', '', 410, 7]] as $rd) {
    db()->prepare("INSERT INTO redirects (from_path, to_path, code, is_regex, active, hits, last_hit, note, created_at) VALUES (?, ?, ?, ?, 1, ?, ?, '(sample)', ?)")
        ->execute([$rd[0], $rd[1], $rd[2], strpos($rd[0], '(') !== false ? 1 : 0, $rd[3], $rd[3] ? site_dt($now->modify('-2 days')) : null, site_dt($now->modify('-20 days'))]);
}
// Search Console sample (only when not really connected): a saved report, no Google calls
require_once __DIR__ . '/../../include/search-console.php';
if (get_setting('gsc_property') === '' || get_setting('gsc_property') === 'sc-domain:sample.example') {
    set_setting('gsc_key', secret_encrypt(json_encode(['client_email' => 'website-reader@sample-project.iam.gserviceaccount.com', 'private_key' => '(sample)'])));
    set_setting('gsc_property', 'sc-domain:sample.example');
    $qs = [['advocate in surat', 41, 980, 6.1], ['lawyer near udhana darwaja', 22, 310, 3.4], ['cheque bounce notice section 138', 18, 1210, 9.8],
        ['divorce lawyer surat', 15, 640, 8.2], ['sarfaesi notice what to do', 9, 820, 12.5], ['legal notice reply format', 7, 1430, 14.9],
        ['pocso act explained', 5, 560, 17.2], ['property registration documents gujarat', 4, 390, 11.0], ['cyber crime complaint surat', 3, 450, 15.6]];
    $rows = array_map(function ($q) { return ['key' => $q[0], 'clicks' => $q[1], 'impressions' => $q[2], 'ctr' => $q[1] / $q[2], 'position' => $q[3]]; }, $qs);
    $end = site_now()->modify('-3 days');
    cache_set('gsc:report:' . md5('sc-domain:sample.example') . ':28', [
        'from' => $end->modify('-27 days')->format('Y-m-d'), 'to' => $end->format('Y-m-d'),
        'now' => ['clicks' => 124, 'impressions' => 6790, 'ctr' => 0.0183, 'position' => 10.4],
        'before' => ['clicks' => 97, 'impressions' => 5120, 'ctr' => 0.0189, 'position' => 11.6],
        'queries' => $rows,
        'pages' => [['key' => 'https://sample.example/', 'clicks' => 52, 'impressions' => 2100, 'ctr' => 0.025, 'position' => 7.3],
            ['key' => 'https://sample.example/legal-article.php?slug=cheque-bounce-section-138-explained', 'clicks' => 30, 'impressions' => 1900, 'ctr' => 0.016, 'position' => 9.1],
            ['key' => 'https://sample.example/contact.php', 'clicks' => 21, 'impressions' => 640, 'ctr' => 0.033, 'position' => 4.0]],
        'fetched' => site_now()->format('Y-m-d H:i'),
    ], 86400);
}

// chat samples
require_once __DIR__ . '/../../include/chat.php';
chat_db_ready();
foreach ([
    ['test-s001', 'Ramesh Patel', '9825012345', 'Cheque bounce (Section 138)', '203.0.113.21', 'Surat, Gujarat, India', 'away', 40,
        [['visitor', 'My client gave me a cheque of 2 lakh and it bounced. What should I do?'], ['bot', 'Under the Bar Council of India rules, this chat cannot give advice on your case.'], ['bot', 'Thank you. Your message has reached the office.']]],
    ['test-s002', 'Neha Shah', '', 'Property or land', '203.0.113.22', 'Ahmedabad, Gujarat, India', 'live', 5,
        [['visitor', 'Where is your office?'], ['bot', 'The office is at Udhana Darwaja, Surat.'], ['staff', 'Hello Neha, the office is near Udhana Darwaja. Would you like an appointment?'], ['visitor', 'Yes, Monday morning if possible <b>please</b>']]],
    ['test-s003', 'Imran Khan', '9909011122', 'Bank, loan or recovery', '203.0.113.23', 'Mumbai, Maharashtra, India', 'away', 1500,
        [['visitor', 'Bank sent a SARFAESI notice, can someone call me back?'], ['bot', 'Guides on loans and banking are here.']]],
] as $i => $c) {
    db()->prepare("INSERT INTO chat_conversations (token, visitor_id, session_id, name, phone, details, status, started_when, unread_staff, last_author, path, ip, place, note, last_message_at, created_at)
        VALUES (?, ?, '', ?, ?, ?, ?, ?, ?, ?, 'contact.php', ?, ?, '(sample)', ?, ?)")
        ->execute([bin2hex(random_bytes(20)), $c[0], $c[1], $c[2], json_encode(['name' => $c[1], 'phone' => $c[2], 'topic' => $c[3]]), $i === 2 ? 'open' : 'open',
            $c[6], end($c[8])[0] === 'visitor' ? 1 : 0, end($c[8])[0], $c[4], $c[5], site_dt($now->modify('-' . $c[7] . ' minutes')), site_dt($now->modify('-' . ($c[7] + 3) . ' minutes'))]);
    $cid = (int) db()->lastInsertId();
    foreach ($c[8] as $k => [$who, $text]) {
        db()->prepare('INSERT INTO chat_messages (conversation_id, author, rule_type, body, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$cid, $who, $who === 'bot' ? 'reply' : '', $text, site_dt($now->modify('-' . ($c[7] + 3 - $k) . ' minutes'))]);
    }
}

// enquiry samples
require_once __DIR__ . '/../../include/enquiries.php';
enquiries_ready();
foreach ([['contact', 'Kiran Desai', '9825044444', 'kiran@example.com', 'Enquiry: Family Law', "New General Enquiry\nPractice Area: Family Law\nMessage: Want to understand the process for mutual consent divorce.", 'new', 25, 'test-s004'],
    ['consulting', 'Suresh Mehta', '9909055555', '', 'Consultation: Property (Ongoing case)', "New Consultation Request\nCase Status: Ongoing case\nDistrict: Surat\nTopic: Property", 'new', 300, 'test-s005'],
    ['practice', 'Farah Sheikh', '9825066666', '', 'Practice area: SARFAESI Matters', "Enquiry: SARFAESI Matters\nHello, I would like to discuss a matter related to SARFAESI Matters.", 'answered', 2900, 'test-s006']] as $q) {
    db()->prepare("INSERT INTO enquiries (kind, name, phone, email, subject, message, status, visitor_id, ip, place, page, answered_at, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, '203.0.113.25', 'Surat, Gujarat, India', '(sample)', ?, ?)")
        ->execute([$q[0], $q[1], $q[2], $q[3], $q[4], $q[5], $q[6], $q[8], $q[6] === 'answered' ? site_dt($now->modify('-1 day')) : null, site_dt($now->modify('-' . $q[7] . ' minutes'))]);
}

foreach ($GLOBALS['sample_seeders'] ?? [] as $fn) {
    $fn($now);
}
echo "Sample data added: 46 visitors, $n page views, 3 dead links.\n";
