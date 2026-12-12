<?php
// Phase 5: live chat — live/away, triggers, automatic answers, questions, privacy between visitors
require_once __DIR__ . '/../../include/chat.php';
require_once __DIR__ . '/../../include/firewall.php';
t_section('Chat: live or away');
chat_db_ready();
$TEST_ADMIN = 999990;
$wipe = function () use ($TEST_ADMIN) {
    db()->exec("DELETE FROM staff_activity WHERE admin_id = $TEST_ADMIN");
    db()->exec("DELETE m FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id WHERE c.ip LIKE '203.0.113.%' OR c.name LIKE 'zz-test%'");
    db()->exec("DELETE FROM chat_conversations WHERE ip LIKE '203.0.113.%' OR name LIKE 'zz-test%'");
    db()->exec("DELETE FROM chat_triggers WHERE name LIKE 'zz-test%'");
    db()->exec("DELETE FROM chat_auto_replies WHERE name LIKE 'zz-test%'");
    db()->exec("DELETE FROM rate_limits WHERE name LIKE 'chat-%'");
    db()->exec("DELETE FROM firewall_events WHERE ip LIKE '203.0.113.5_'");
};
$wipe();
t_cleanup($wipe);
// the "Used" counters of the real rules are put back after the tests
$fired = [];
foreach (['chat_auto_replies', 'chat_triggers'] as $tbl) {
    $fired[$tbl] = db()->query("SELECT id, fired FROM $tbl")->fetchAll(PDO::FETCH_KEY_PAIR);
}
t_cleanup(function () use ($fired) {
    foreach ($fired as $tbl => $rows) {
        foreach ($rows as $id => $n) {
            db()->prepare("UPDATE $tbl SET fired = ? WHERE id = ?")->execute([$n, $id]);
        }
    }
});
$real_staff = db()->query('SELECT * FROM staff_activity')->fetchAll();
db()->exec('DELETE FROM staff_activity');   // start with nobody online; restored at the end
t_cleanup(function () use ($real_staff) {
    foreach ($real_staff as $r) {
        db()->prepare('REPLACE INTO staff_activity (admin_id, last_active) VALUES (?, ?)')->execute([$r['admin_id'], $r['last_active']]);
    }
});

$s = chat_settings();
$s['timezone'] = 'Asia/Kolkata';
foreach (range(1, 7) as $d) {
    $s['hours'][$d] = ['open' => $d <= 6, 'from' => '10:00', 'to' => '18:00'];
}
$ist = new DateTimeZone('Asia/Kolkata');
$wed_noon = new DateTimeImmutable('2026-12-09 12:00', $ist);
$wed_late = new DateTimeImmutable('2026-12-09 19:30', $ist);
$sun_noon = new DateTimeImmutable('2026-12-13 12:00', $ist);
t_ok(chat_in_hours($s, $wed_noon) && !chat_in_hours($s, $wed_late) && !chat_in_hours($s, $sun_noon), 'staffed hours follow the weekday and time zone');
t_ok(chat_in_hours($s, new DateTimeImmutable('2026-12-09 06:30', new DateTimeZone('UTC'))), '06:30 UTC is 12:00 in India: inside hours');
t_ok(!chat_is_live($s, site_now()->setTimezone($ist)->setDate(2026, 12, 9)->setTime(12, 0)), 'inside hours but no admin active → away');
db()->prepare('REPLACE INTO staff_activity (admin_id, last_active) VALUES (?, ?)')->execute([$TEST_ADMIN, site_dt(site_now()->modify('-2 minutes'))]);
t_ok(staff_online(), 'an admin active 2 minutes ago counts as online');
t_ok(chat_in_hours($s, $wed_noon) && staff_online(), 'inside hours + admin active → live');
db()->prepare('REPLACE INTO staff_activity (admin_id, last_active) VALUES (?, ?)')->execute([$TEST_ADMIN, site_dt(site_now()->modify('-6 minutes'))]);
t_ok(!staff_online(), 'an admin last active 6 minutes ago no longer counts');
t_eq(chat_back_label($s, $wed_late), 'tomorrow from 10:00 AM', 'away message says when the office is back');
t_eq(chat_back_label($s, new DateTimeImmutable('2026-12-12 19:00', $ist)), 'on Monday from 10:00 AM', 'after Saturday closing it says Monday');
$_SESSION = [];
db()->exec("DELETE FROM staff_activity WHERE admin_id = $TEST_ADMIN");
staff_touch($TEST_ADMIN);
$first = t_val("SELECT last_active FROM staff_activity WHERE admin_id = $TEST_ADMIN");
db()->exec("UPDATE staff_activity SET last_active = '2000-01-01 00:00:00' WHERE admin_id = $TEST_ADMIN");
staff_touch($TEST_ADMIN);
t_ok($first && t_val("SELECT last_active FROM staff_activity WHERE admin_id = $TEST_ADMIN") === '2000-01-01 00:00:00', 'last-active is written at most once a minute');

t_section('Chat: opening messages');
$names = function ($list) { return array_map(function ($t) { return db()->query('SELECT name FROM chat_triggers WHERE id = ' . (int) $t['id'])->fetchColumn(); }, $list); };
t_ok(in_array('Contact page', $names(chat_triggers_for('contact.php', 'Desktop', true, false, 1)), true), 'the contact-page message shows on contact.php');
t_ok(!in_array('Contact page', $names(chat_triggers_for('about.php', 'Desktop', true, false, 1)), true), '…and not on about.php');
db()->prepare("INSERT INTO chat_triggers (name, message, device, show_paths, exclude_paths, delay_seconds) VALUES ('zz-test mobile', 'hi phone', 'Mobile', 'legal-article.php*', 'legal-article.php?slug=zz-skip', 0)")->execute();
t_ok(in_array('zz-test mobile', $names(chat_triggers_for('legal-article.php?slug=abc', 'Mobile', true, false, 1)), true), 'a Mobile-only message shows on a phone, * matches any page address');
t_ok(!in_array('zz-test mobile', $names(chat_triggers_for('legal-article.php?slug=abc', 'Desktop', true, false, 1)), true), '…not on a desktop');
t_ok(!in_array('zz-test mobile', $names(chat_triggers_for('legal-article.php?slug=zz-skip', 'Mobile', true, false, 1)), true), 'excluded pages are respected');
t_ok(!in_array('Reading 4 or more pages', $names(chat_triggers_for('about.php', 'Desktop', true, false, 3)), true)
    && in_array('Reading 4 or more pages', $names(chat_triggers_for('about.php', 'Desktop', true, false, 4)), true), '“after 4 pages” waits for the 4th page');
t_ok(in_array('Returning visitor', $names(chat_triggers_for('about.php', 'Desktop', true, true, 1)), true)
    && !in_array('Returning visitor', $names(chat_triggers_for('about.php', 'Desktop', true, false, 1)), true), 'returning-visitor message only for returning visitors');
t_ok(in_array('Away: leave your number', $names(chat_triggers_for('about.php', 'Desktop', false, false, 1)), true)
    && !in_array('Away: leave your number', $names(chat_triggers_for('about.php', 'Desktop', true, false, 1)), true), 'the away message shows only when nobody is online');

t_section('Chat: automatic answers');
t_ok(chat_has_word('My cheque bounced', 'cheque') && !chat_has_word('my chequebook is lost', 'cheque'), 'keywords match whole words only');
t_ok(chat_has_word('नमस्ते जी', 'नमस्ते') && !chat_has_word('नमस्तेजी', 'नमस्ते'), 'whole-word matching works for Hindi (Unicode)');
t_ok(chat_has_word('please CALL   me today', 'call me'), 'phrases match across spaces and case');
db()->exec("INSERT INTO chat_conversations (token, visitor_id, name, ip, last_message_at, created_at) VALUES ('" . str_repeat('a', 40) . "', 'test-chat-v', 'zz-test', '203.0.113.50', NOW(), NOW())");
$cid = (int) db()->lastInsertId();
$cases = [
    ['My cheque bounced, what now?', 'Cheque bounce'],
    ['Where is your office located?', 'Office address'],
    ['What are your fees for a divorce case?', 'Fees'],
    ['Hi', 'Hello'],
    ['thank you so much', 'Thanks'],
    ['Someone hacked my UPI and took money', 'Online fraud'],
    ['Can I talk to a real person?', 'Wants a person'],
    ['What is your WhatsApp number?', 'WhatsApp'],
    ['Are you open on Sunday?', 'Timings'],
    ['The bank sent a SARFAESI possession notice', 'Loans and banks'],
    ['I received a legal notice from my landlord', 'Received a legal notice'],
    ['Police filed an FIR against my son', 'Police, FIR or bail'],
    ['Is this chat confidential?', 'Privacy of this chat'],
    ['My chequebook is lost', null],
    ['pizza recipe please', null],
    ['I want to book an appointment for a property matter', 'Appointment'],
];
$ok = 0;
foreach ($cases as [$msg, $want]) {
    db()->exec("DELETE FROM chat_messages WHERE conversation_id = $cid");
    $r = chat_auto_reply($cid, $msg, true);
    $got = $r ? $r['name'] : null;
    if ($got === $want) {
        $ok++;
    } else {
        echo "    '$msg' → " . var_export($got, true) . ' (expected ' . var_export($want, true) . ")\n";
    }
}
t_eq($ok, count($cases), count($cases) . ' sample messages each get the right answer, or none');
$away = chat_auto_reply($cid, 'Can I talk to a real person?', false);
t_eq($away ? $away['name'] : null, 'Wants a person (away)', 'live/away answers: the away version is used when nobody is online');
db()->exec("DELETE FROM chat_messages WHERE conversation_id = $cid");
chat_visitor_message(['id' => $cid], 'hello', true);
chat_visitor_message(['id' => $cid], 'hello again', true);
t_eq((int) t_val("SELECT COUNT(*) FROM chat_messages WHERE conversation_id = $cid AND rule_type = 'reply'"), 1, 'an answer stops after its limit per chat (1)');
t_ok((int) t_val("SELECT fired FROM chat_auto_replies WHERE name = 'Hello'") >= 1, 'uses are counted');
$fill = chat_fill('{address} {phone_1} {guides:cheque-bounce}');
t_ok(strpos($fill, site('phone_1')) !== false && strpos($fill, 'legal-awareness.php?cat=cheque-bounce') !== false && strpos($fill, '{') === false, 'placeholders are filled from Site Settings');

t_section('Chat: before-chat questions');
$fields = chat_fields_for(false);
[$a, $err] = chat_validate_fields($fields, ['topic' => 'Property or land', 'phone' => '9876543210']);
t_ok($a === null && strpos($err, 'name') !== false, 'a required question must be answered');
[$a, $err] = chat_validate_fields($fields, ['name' => 'A', 'phone' => '9876543210', 'topic' => 'Free iPhone']);
t_ok($a === null && strpos($err, 'options') !== false, 'a list answer outside its options is refused');
[$a, $err] = chat_validate_fields($fields, ['name' => 'A', 'phone' => '9876543210', 'topic' => '']);
t_ok($a === null, 'the empty “Choose one” is not accepted for a required list');
[$a, $err] = chat_validate_fields($fields, ['name' => 'A', 'phone' => 'call me', 'topic' => 'Property or land']);
t_ok($a === null && strpos($err, 'phone') !== false, 'a phone answer must look like a phone number');
[$a, $err] = chat_validate_fields($fields, ['name' => 'Asha', 'phone' => '+91 98765 43210', 'topic' => 'Property or land', 'evil' => 'x']);
t_ok(is_array($a) && $a['topic'] === 'Property or land' && !isset($a['evil']), 'valid answers are kept; unknown fields are dropped');
t_ok(!array_filter(chat_fields_for(true), function ($f) { return $f['name'] === 'phone'; }), 'the away-only phone question is not asked while live');

t_section('Chat: visitor side over HTTP');
t_setting('chat_enabled', '1');
t_setting('client_ip_header', 'HTTP_X_FORWARDED_FOR');
$origin = ['Origin: ' . rtrim(preg_replace('~^(https?://[^/]+).*$~', '$1', TEST_BASE), '/')];
$visitor = function ($vid, $ip) use ($origin) {
    return ['cookies' => ['lawyer_vid' => $vid], 'headers' => array_merge($origin, ['X-Forwarded-For: ' . $ip])];
};
$A = $visitor(str_repeat('a', 31) . '1', '203.0.113.51');
$B = $visitor(str_repeat('b', 31) . '2', '203.0.113.52');
$st = json_decode(t_http('chat/api.php?a=state&path=' . rawurlencode('/contact.php'), $A)['body'], true);
t_ok(!empty($st['enabled']) && isset($st['fields'], $st['triggers'], $st['form']), 'state: questions, opening messages and the form timer');
$ts = (string) (time() - 5);
$form = ['a' => 'start', 'form_ts' => $ts . '.' . substr(hash_hmac('sha256', 'form-ts|' . $ts, app_secret()), 0, 20), 'website' => '',
    'name' => 'zz-test Asha', 'phone' => '9876543210', 'topic' => 'Cheque bounce (Section 138)', 'path' => '/contact.php',
    'message' => "<script>alert('x')</script> My cheque bounced"];
$r = t_http('chat/api.php', $A + ['post' => $form]);
$j = json_decode($r['body'], true);
t_ok($r['status'] === 200 && !empty($j['token']) && count($j['messages']) >= 2, 'a chat starts and gets an automatic answer');
$token = $j['token'] ?? '';
$conv = db()->prepare('SELECT * FROM chat_conversations WHERE token = ?');
$conv->execute([$token]);
$conv = $conv->fetch();
t_ok($conv && json_decode($conv['details'], true)['topic'] === 'Cheque bounce (Section 138)', 'answers are stored in the details');
t_eq(t_val('SELECT body FROM chat_messages WHERE conversation_id = ? ORDER BY id LIMIT 1', [$conv['id']]), "<script>alert('x')</script> My cheque bounced", 'visitor text is stored exactly as typed (plain text)');
$last = max(array_column($j['messages'], 'id'));
$p = t_http('chat/api.php?a=poll&token=' . $token . '&since=' . $last, $A);
t_eq($p['status'], 304, 'polling answers 304 when nothing is new');
$p = t_http('chat/api.php?a=poll&token=' . $token . '&since=' . $last, $B);
t_eq($p['status'], 404, 'another visitor cannot read the chat, even with its token');
$sB = json_decode(t_http('chat/api.php?a=state&token=' . $token, $B)['body'], true);
t_ok(array_key_exists('conversation', $sB) && $sB['conversation'] === null, '…and the state call does not reveal it either');
$r = t_http('chat/api.php', $B + ['post' => ['a' => 'send', 'token' => $token, 'message' => 'hijack']]);
t_eq($r['status'], 404, '…and cannot write into it');
chat_add_message($conv['id'], 'staff', 'Hello Asha, the office here.', '', null, 1);
$p = t_http('chat/api.php?a=poll&token=' . $token . '&since=' . $last, $A);
$pj = json_decode($p['body'], true);
t_ok($p['status'] === 200 && end($pj['messages'])['text'] === 'Hello Asha, the office here.', 'the visitor receives the office reply');
$r = t_http('chat/api.php', $A + ['post' => array_merge($form, ['name' => 'zz-test bot', 'website' => 'http://spam.example'])]);
t_ok((json_decode($r['body'], true)['token'] ?? 'x') === '' && (int) t_val("SELECT COUNT(*) FROM chat_conversations WHERE name = 'zz-test bot'") === 0, 'a filled honeypot starts no chat');
$r = t_http('chat/api.php', $A + ['post' => array_merge($form, ['topic' => 'Not an option'])]);
t_eq($r['status'], 422, 'the server refuses a list answer outside its options');
$r = t_http('chat/api.php', ['cookies' => $A['cookies'], 'headers' => ['X-Forwarded-For: 203.0.113.51', 'Origin: https://evil.example'], 'post' => $form]);
t_eq($r['status'], 403, 'posts from another website are refused');

$jar = t_admin_login();
$page = t_http('admin/chat.php?id=' . $conv['id'], ['cookies' => $jar]);
t_ok(strpos($page['body'], '&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;') !== false && strpos($page['body'], "<script>alert('x')") === false, 'admins see visitor HTML as text');
$inbox = t_http('admin/chats.php?q=' . rawurlencode('cheque bounced'), ['cookies' => $jar]);
t_ok(strpos($inbox['body'], 'zz-test Asha') !== false, 'inbox search finds words inside messages');
$js = file_get_contents(__DIR__ . '/../../assets/js/chat.js');
t_ok(substr_count($js, 'innerHTML') === 1 && strpos($js, 'bubble.innerHTML = \'<svg') !== false && strpos($js, 'a.href = a.textContent') !== false, 'the widget uses textContent for all text (innerHTML only for its own icon)');
