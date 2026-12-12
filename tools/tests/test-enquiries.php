<?php
// Phase 6: enquiries from the website forms, the inbox, and privacy (delete a visitor = everything)
require_once __DIR__ . '/../../include/enquiries.php';
require_once __DIR__ . '/../../include/chat.php';
t_section('Enquiries');
enquiries_ready();
$IP = '203.0.113.60';
$wipe = function () use ($IP) {
    db()->prepare('DELETE FROM enquiries WHERE ip = ? OR name LIKE ?')->execute([$IP, 'zz-test%']);
    db()->prepare('DELETE FROM firewall_events WHERE ip = ?')->execute([$IP]);
    db()->exec("DELETE FROM rate_limits WHERE name = 'enquiry-send'");
    t_forget_ips([$IP]);   // page views, visitor row and location from the form visits
};
$wipe();
t_cleanup($wipe);
t_setting('client_ip_header', 'HTTP_X_FORWARDED_FOR');

// The captcha code lives in the visitor's PHP session. On this local server the session files can be
// read (XAMPP: session.save_path), which lets the test answer the code like a person would.
$session_dir = getenv('TEST_SESSION_DIR') ?: 'E:/LocalServer/tmp';
$captcha_code = function ($jar, $form) use ($session_dir) {
    $file = rtrim($session_dir, '/\\') . '/sess_' . ($jar['lawyer_site'] ?? '');
    $raw = is_file($file) ? (string) file_get_contents($file) : '';
    return preg_match('~"' . $form . '";a:3:\{s:4:"code";s:5:"([A-Z0-9]{5})"~', $raw, $m) ? $m[1] : null;
};
$origin = 'Origin: ' . rtrim(preg_replace('~^(https?://[^/]+).*$~', '$1', TEST_BASE), '/');
$page = t_http('contact.php', ['headers' => ['X-Forwarded-For: ' . $IP]]);
preg_match('~name="form_ts" value="([^"]+)"~', $page['body'], $ts);
t_ok(!empty($ts[1]) && strpos($page['body'], 'name="website"') !== false, 'the contact form carries the spam traps (hidden field + timer)');
$img = t_http('captcha/image.php?form=contact', ['headers' => ['X-Forwarded-For: ' . $IP], 'cookies' => $page['cookies']]);
$jar = array_merge($page['cookies'], $img['cookies']);
$code = $captcha_code($jar, 'contact');
if ($code === null) {
    t_ok(false, 'captcha code could not be read from the local session files (set TEST_SESSION_DIR) — HTTP enquiry tests skipped');
} else {
    sleep(2);   // a person needs more than 2 seconds to fill in the form
    $post = ['form' => 'contact', 'code' => $code, 'name' => 'zz-test Meera', 'phone' => '98250 11111', 'email' => 'meera@example.com',
        'subject' => 'Enquiry: Property', 'summary' => "New General Enquiry\nMessage: <b>Boundary dispute</b> with neighbour",
        'page' => '/lawyer-frontend/contact.php', 'website' => '', 'form_ts' => $ts[1] ?? ''];
    $r = t_http('enquiry/send.php', ['headers' => ['X-Forwarded-For: ' . $IP, $origin], 'cookies' => $jar, 'post' => $post]);
    t_eq(json_decode($r['body'], true)['ok'] ?? null, true, 'a correct code is accepted');
    $row = db()->prepare('SELECT * FROM enquiries WHERE ip = ? ORDER BY id DESC LIMIT 1');
    $row->execute([$IP]);
    $row = $row->fetch();
    t_ok($row && $row['name'] === 'zz-test Meera' && $row['status'] === 'new' && $row['page'] === 'contact.php', 'a copy of the enquiry is stored, marked “to answer”');
    t_ok($row && strpos($row['message'], '<b>Boundary dispute</b>') !== false, 'the message is stored as plain text');
    $r = t_http('enquiry/send.php', ['headers' => ['X-Forwarded-For: ' . $IP, $origin], 'cookies' => $jar, 'post' => $post]);
    t_eq(json_decode($r['body'], true)['ok'] ?? null, false, 'the same captcha code cannot be used twice');

    // honeypot: looks like success to the robot, nothing stored, logged as spam
    $img = t_http('captcha/image.php?form=contact', ['headers' => ['X-Forwarded-For: ' . $IP], 'cookies' => $jar]);
    $code2 = $captcha_code($jar, 'contact');
    $before = (int) t_val('SELECT COUNT(*) FROM enquiries WHERE ip = ?', [$IP]);
    $r = t_http('enquiry/send.php', ['headers' => ['X-Forwarded-For: ' . $IP, $origin], 'cookies' => $jar,
        'post' => array_merge($post, ['code' => $code2, 'website' => 'http://spam.example', 'name' => 'zz-test bot'])]);
    t_ok((json_decode($r['body'], true)['ok'] ?? null) === true && (int) t_val('SELECT COUNT(*) FROM enquiries WHERE ip = ?', [$IP]) === $before,
        'honeypot spam is answered “ok” but not stored');
    t_ok((int) t_val("SELECT COUNT(*) FROM firewall_events WHERE ip = ? AND category = 'spam' AND rule = 'honeypot'", [$IP]) === 1, 'honeypot spam is logged in the security log');
    // a mistyped captcha is not a security event
    $img = t_http('captcha/image.php?form=contact', ['headers' => ['X-Forwarded-For: ' . $IP], 'cookies' => $jar]);
    $events = (int) t_val('SELECT COUNT(*) FROM firewall_events WHERE ip = ?', [$IP]);
    t_http('enquiry/send.php', ['headers' => ['X-Forwarded-For: ' . $IP, $origin], 'cookies' => $jar, 'post' => array_merge($post, ['code' => 'ZZZZZ'])]);
    t_eq((int) t_val('SELECT COUNT(*) FROM firewall_events WHERE ip = ?', [$IP]), $events, 'a mistyped captcha adds nothing to the security log');
}

t_section('Enquiries inbox');
db()->prepare("INSERT INTO enquiries (kind, name, phone, email, subject, message, visitor_id, ip, page, created_at)
    VALUES ('consulting', 'zz-test Ravi', '9825022222', '', 'Consultation: Property', 'Plot registration problem', 'test-enq-v', ?, 'consulting-form.php', ?)")
    ->execute([$IP, site_dt(site_now())]);
$eid = (int) db()->lastInsertId();
db()->prepare("INSERT INTO page_views (visitor_id, session_id, ip, path, title, created_at) VALUES ('test-enq-v', 'test-enq-s', ?, 'property-law.php', 'Property Law | x', ?)")
    ->execute([$IP, site_dt(site_now()->modify('-3 minutes'))]);
t_cleanup(function () { db()->exec("DELETE FROM page_views WHERE visitor_id = 'test-enq-v'"); });
$jarA = t_admin_login();
$list = t_http('admin/enquiries.php', ['cookies' => $jarA]);
t_ok(strpos($list['body'], 'zz-test Ravi') !== false, '“To answer” lists the new enquiry');
$one = t_http('admin/enquiry.php?id=' . $eid, ['cookies' => $jarA]);
t_ok(strpos($one['body'], 'api.whatsapp.com/send?phone=919825022222') !== false, 'a WhatsApp reply link is offered when a phone number was given');
t_ok(strpos($one['body'], 'property-law.php') !== false, 'the pages read before writing are shown');
preg_match('/name="csrf" value="([a-f0-9]+)"/', $one['body'], $csrf);
t_http('admin/enquiry.php?id=' . $eid, ['cookies' => $jarA, 'post' => ['csrf' => $csrf[1] ?? '', 'do' => 'answered']]);
t_eq(t_val('SELECT status FROM enquiries WHERE id = ?', [$eid]), 'answered', 'it can be marked answered');
$list = t_http('admin/enquiries.php?show=answered&q=' . rawurlencode('Plot registration'), ['cookies' => $jarA]);
t_ok(strpos($list['body'], 'zz-test Ravi') !== false, 'search finds words in the message, in the Answered tab');
t_eq(enquiries_open_count(), (int) t_val("SELECT COUNT(*) FROM enquiries WHERE status = 'new'"), 'the “to answer” count used by the sidebar badge is right');

t_section('Delete a visitor and everything they did');
$vid = 'test-forget-v';
db()->prepare("INSERT INTO enquiries (kind, name, message, visitor_id, ip, created_at) VALUES ('contact', 'zz-test forget', 'x', ?, ?, ?)")->execute([$vid, $IP, site_dt(site_now())]);
db()->prepare("INSERT INTO chat_conversations (token, visitor_id, name, ip, last_message_at, created_at) VALUES (?, ?, 'zz-test forget', ?, NOW(), NOW())")
    ->execute([bin2hex(random_bytes(20)), $vid, $IP]);
db()->prepare("INSERT INTO page_views (visitor_id, session_id, ip, path, created_at) VALUES (?, 'test-forget-s', ?, 'about.php', ?)")->execute([$vid, $IP, site_dt(site_now())]);
db()->prepare("INSERT INTO firewall_events (ip, category, rule, visitor_id, created_at) VALUES (?, 'spam', 'honeypot', ?, ?)")->execute([$IP, $vid, site_dt(site_now())]);
analytics_forget_visitor($vid);
$left = 0;
foreach (['enquiries', 'chat_conversations', 'page_views', 'firewall_events'] as $t) {
    $left += (int) t_val("SELECT COUNT(*) FROM `$t` WHERE visitor_id = ?", [$vid]);
}
t_eq($left, 0, 'their page views, enquiries, chats and security events are all deleted');
