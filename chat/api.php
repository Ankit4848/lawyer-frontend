<?php
// Visitor side of the live chat (called by assets/js/chat.js with relative URLs).
//   GET  ?a=state&path=…&token=…   widget settings, live/away, questions, opening messages, the chat so far
//   POST a=start                   answers + first message → new conversation (token kept in localStorage)
//   POST a=send                    one more message
//   GET  ?a=poll&token=…&since=ID  new messages; 304 when nothing is new
//   POST a=fired                   an opening message was shown (counts uses)
// A conversation is readable only with its token AND the visitor cookie it was started with.
require_once __DIR__ . '/../include/chat.php';
require_once __DIR__ . '/../include/firewall.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/consent.php';

function chat_json($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$s = chat_settings();
if (!$s['enabled'] || !chat_db_ready()) {
    chat_json(['enabled' => false]);
}
$a = (string) ($_REQUEST['a'] ?? '');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !consent_same_origin()) {
    chat_json(['error' => 'Please reload the page and try again.'], 403);
}
$vid = visitor_id(true);
$ip = client_ip();
$live = chat_is_live($s);

if ($a === 'state') {
    $path = analytics_path((string) ($_GET['path'] ?? ''));
    $path = $path === '/' ? '' : $path;
    $device = consent_parse_ua($_SERVER['HTTP_USER_AGENT'] ?? '')['device_type'];
    $visits = 0;
    $pages = 0;
    if (analytics_db_ready() && $vid !== '') {
        $v = db()->prepare('SELECT visits FROM site_visitors WHERE visitor_id = ?');
        $v->execute([$vid]);
        $visits = (int) $v->fetchColumn();
        $sid = isset($_COOKIE[VISITOR_SESSION_COOKIE]) ? (string) $_COOKIE[VISITOR_SESSION_COOKIE] : '';
        $p = db()->prepare('SELECT COUNT(*) FROM page_views WHERE session_id = ?');
        $p->execute([$sid]);
        $pages = (int) $p->fetchColumn();
    }
    $conv = chat_find((string) ($_GET['token'] ?? ''), $vid);
    chat_json([
        'enabled' => true,
        'live' => $live,
        'title' => $s['title'],
        'greeting' => $live ? $s['greeting_live'] : $s['greeting_away'],
        'back' => $live ? '' : 'Back ' . chat_back_label($s) . '.',
        'fields' => chat_fields_for($live),
        'triggers' => $conv ? [] : chat_triggers_for($path, $device, $live, $visits > 1, $pages),
        'conversation' => $conv ? ['status' => $conv['status'], 'messages' => chat_messages_after($conv['id'], 0)] : null,
        'form' => ['ts' => (string) time(), 'sig' => substr(hash_hmac('sha256', 'form-ts|' . time(), app_secret()), 0, 20)],
    ]);
}

if ($a === 'start' && $post) {
    if (!rate_limit('chat-start', $ip, 6, 3600)) {
        chat_json(['error' => 'Too many new chats from your connection. Please try again later, or call the office.'], 429);
    }
    if (spam_check($_POST, 'chat') !== '') {
        chat_json(['ok' => true, 'token' => '', 'messages' => []]);   // look normal to the robot, store nothing
    }
    $text = trim((string) ($_POST['message'] ?? ''));
    if ($text === '') {
        chat_json(['error' => 'Please write your message.'], 422);
    }
    [$answers, $err] = chat_validate_fields(chat_fields_for($live), $_POST);
    if ($answers === null) {
        chat_json(['error' => $err], 422);
    }
    if ($vid === '') {
        chat_json(['error' => 'Please allow cookies for this website, then try again.'], 422);
    }
    $loc = analytics_db_ready() ? ip_location($ip, false) : null;
    $now = site_dt(site_now());
    $token = bin2hex(random_bytes(20));
    $path = analytics_path((string) ($_POST['path'] ?? ''));
    db()->prepare('INSERT INTO chat_conversations (token, visitor_id, session_id, name, email, phone, details, status, started_when, path, ip, place, last_message_at, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, \'open\', ?, ?, ?, ?, ?, ?)')
        ->execute([$token, $vid, (string) ($_COOKIE[VISITOR_SESSION_COOKIE] ?? ''), $answers['name'] ?? '', $answers['email'] ?? '',
            $answers['phone'] ?? ($answers['phone_live'] ?? ''), json_encode($answers, JSON_UNESCAPED_UNICODE), $live ? 'live' : 'away',
            $path, $ip, $loc ? place_label($loc) : '', $now, $now]);
    $conv = ['id' => (int) db()->lastInsertId()];
    chat_visitor_message($conv, mb_substr($text, 0, CHAT_MAX_MESSAGE), $live);
    if (!$live) {
        chat_add_message($conv['id'], 'bot', chat_fill($s['thanks_away']), 'system');
    }
    chat_json(['ok' => true, 'token' => $token, 'messages' => chat_messages_after($conv['id'], 0)]);
}

$conv = chat_find((string) ($_REQUEST['token'] ?? ''), $vid);

if ($a === 'send' && $post) {
    if (!$conv) {
        chat_json(['error' => 'This chat has ended. Please start a new one.', 'reset' => true], 404);
    }
    if (!rate_limit('chat-send', $conv['token'], 30, 600)) {
        chat_json(['error' => 'You are sending messages very quickly. Please wait a moment.'], 429);
    }
    $text = trim((string) ($_POST['message'] ?? ''));
    if ($text === '') {
        chat_json(['error' => 'Please write your message.'], 422);
    }
    $since = (int) ($_POST['since'] ?? 0);
    chat_visitor_message($conv, mb_substr($text, 0, CHAT_MAX_MESSAGE), $live);
    db()->prepare('UPDATE chat_conversations SET unread_visitor = 0 WHERE id = ?')->execute([$conv['id']]);
    chat_json(['ok' => true, 'messages' => chat_messages_after($conv['id'], $since)]);
}

if ($a === 'poll') {
    if (!$conv) {
        chat_json(['error' => 'not found', 'reset' => true], 404);
    }
    $since = (int) ($_GET['since'] ?? 0);
    $msgs = chat_messages_after($conv['id'], $since);
    if (!$msgs) {
        http_response_code(304);   // nothing new
        exit;
    }
    db()->prepare('UPDATE chat_conversations SET unread_visitor = 0 WHERE id = ?')->execute([$conv['id']]);
    chat_json(['messages' => $msgs, 'status' => $conv['status'], 'live' => $live]);
}

if ($a === 'fired' && $post) {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && rate_limit('chat-fired', $vid . '|' . $id, 3, 86400)) {
        db()->prepare('UPDATE chat_triggers SET fired = fired + 1 WHERE id = ? AND is_active = 1')->execute([$id]);
    }
    chat_json(['ok' => true]);
}

chat_json(['error' => 'Unknown request.'], 400);
