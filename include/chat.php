<?php
// ==================== live chat
// "Live" only when BOTH: inside staffed hours (per weekday, in the chat time zone) AND an admin used the
// admin panel in the last 5 minutes (written at most once a minute). Otherwise the widget says nobody is
// online, when the office is back, and asks for contact details.
// Visitor text is stored as plain text and always shown as text (never HTML).
// Nothing here gives legal advice: automatic answers point to pages, contact details and appointments.
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/visitor.php';
require_once __DIR__ . '/site.php';

define('CHAT_PRESENCE_MINUTES', 5);
define('CHAT_MAX_MESSAGE', 2000);
define('CHAT_RETENTION_DAYS', 90);

// ---------------------------------------------------------------- tables + starter content ("migration")
function chat_db_ready()
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        if (get_setting('chat_schema') !== '1') {
            $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            db()->exec("CREATE TABLE IF NOT EXISTS `chat_conversations` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `token` char(40) NOT NULL,
  `visitor_id` varchar(32) NOT NULL DEFAULT '',
  `session_id` varchar(32) NOT NULL DEFAULT '',
  `name` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `details` text,
  `status` varchar(10) NOT NULL DEFAULT 'open',
  `started_when` varchar(5) NOT NULL DEFAULT 'live',
  `unread_staff` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `unread_visitor` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_author` varchar(8) NOT NULL DEFAULT 'visitor',
  `path` varchar(255) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `place` varchar(160) NOT NULL DEFAULT '',
  `assigned_to` int(10) UNSIGNED DEFAULT NULL,
  `note` text,
  `last_message_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `visitor` (`visitor_id`),
  KEY `last_message_at` (`last_message_at`)
) $t");
            db()->exec("CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` int(10) UNSIGNED NOT NULL,
  `author` varchar(8) NOT NULL,
  `staff_id` int(10) UNSIGNED DEFAULT NULL,
  `rule_type` varchar(8) NOT NULL DEFAULT '',
  `rule_id` int(10) UNSIGNED DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `conversation` (`conversation_id`, `id`),
  KEY `rule` (`rule_type`, `rule_id`)
) $t");
            $common = "`name` varchar(100) NOT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `fired` int(10) UNSIGNED NOT NULL DEFAULT 0,";
            db()->exec("CREATE TABLE IF NOT EXISTS `chat_triggers` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  $common
  `message` text NOT NULL,
  `when_status` varchar(5) NOT NULL DEFAULT 'any',
  `delay_seconds` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `min_pages` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `device` varchar(10) NOT NULL DEFAULT 'any',
  `visitor_type` varchar(10) NOT NULL DEFAULT 'any',
  `frequency` varchar(8) NOT NULL DEFAULT 'session',
  `show_paths` text,
  `exclude_paths` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) $t");
            db()->exec("CREATE TABLE IF NOT EXISTS `chat_auto_replies` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  $common
  `keywords` varchar(500) NOT NULL,
  `match_mode` varchar(3) NOT NULL DEFAULT 'any',
  `reply` text NOT NULL,
  `when_status` varchar(5) NOT NULL DEFAULT 'any',
  `max_per_chat` int(10) UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) $t");
            db()->exec("CREATE TABLE IF NOT EXISTS `chat_fields` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  $common
  `label` varchar(120) NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'text',
  `options` text,
  `required` tinyint(1) NOT NULL DEFAULT 0,
  `when_status` varchar(5) NOT NULL DEFAULT 'any',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) $t");
            db()->exec("CREATE TABLE IF NOT EXISTS `staff_activity` (
  `admin_id` int(10) UNSIGNED NOT NULL,
  `last_active` datetime NOT NULL,
  PRIMARY KEY (`admin_id`)
) $t");
            set_setting('chat_schema', '1');
        }
        if (get_setting('chat_starter') !== '1') {
            chat_install_starter_content();
            set_setting('chat_starter', '1');
        }
        return $ok = true;
    } catch (PDOException $ex) {
        error_log('Chat tables unavailable: ' . $ex->getMessage());
        return $ok = false;
    }
}

$GLOBALS['privacy_retention_hooks']['chat_messages'] = 'DELETE m FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id WHERE c.last_message_at < ?';
$GLOBALS['privacy_retention_hooks']['chat_conversations'] = 'DELETE FROM chat_conversations WHERE last_message_at < ?';
$GLOBALS['privacy_visitor_tables']['chat_conversations'] = 'visitor_id';

// Starter content for this law office. Inserts only names that do not exist yet, so an admin's edits
// and deletions are never overwritten. Facts come from Site Settings through {placeholders}.
function chat_install_starter_content()
{
    $ins = function ($table, $rows) {
        $sort = 0;
        foreach ($rows as $r) {
            $sort += 10;
            $exists = db()->prepare("SELECT 1 FROM `$table` WHERE name = ?");
            $exists->execute([$r['name']]);
            if ($exists->fetchColumn()) {
                continue;
            }
            $r += ['sort' => $sort, 'is_active' => 1];
            $cols = array_keys($r);
            db()->prepare("INSERT INTO `$table` (`" . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
                ->execute(array_values($r));
        }
    };
    $ins('chat_triggers', [
        ['name' => 'Practice areas page', 'message' => 'Not sure which practice area your matter falls under? Type a line about it and the office will point you the right way.',
            'show_paths' => "practice-areas.php", 'delay_seconds' => 25],
        ['name' => 'A practice area page', 'message' => 'Questions about this kind of matter? You can ask here; the office replies during working hours.',
            'show_paths' => "*-law.php\n*-matters.php\npractice-area-detail.php*\ngst-taxation.php\ncustoms-law.php\narbitration.php\nland-acquisition.php\nspecial-laws.php", 'delay_seconds' => 40],
        ['name' => 'Stuck on the consultation form', 'message' => 'Need help with the consultation request? Ask here, or leave your number and the office will call you.',
            'show_paths' => 'consulting-form.php', 'delay_seconds' => 60],
        ['name' => 'Contact page', 'message' => 'Prefer to type? Leave a message here and the office will get back to you.',
            'show_paths' => 'contact.php', 'delay_seconds' => 20],
        ['name' => 'Privacy and disclaimer page', 'message' => 'Questions about how your information is handled? Ask here.',
            'show_paths' => 'disclaimer.php', 'delay_seconds' => 30],
        ['name' => 'Returning visitor', 'message' => 'Welcome back. If you have written to the office before, mention your name so your earlier message can be found.',
            'visitor_type' => 'returning', 'delay_seconds' => 15, 'frequency' => 'day'],
        ['name' => 'Reading 4 or more pages', 'message' => 'Found what you were looking for? If not, ask here.',
            'min_pages' => 4, 'delay_seconds' => 10],
        ['name' => 'Reading a Legal Awareness guide', 'message' => 'These guides are general information, not advice on your own case. For your matter, leave a message and the office will reply.',
            'show_paths' => "legal-article.php*\narticle-*.php", 'delay_seconds' => 90],
        ['name' => 'Team page', 'message' => 'Want to reach a particular advocate? Say who in your message.',
            'show_paths' => 'team.php', 'delay_seconds' => 30],
        ['name' => 'Away: leave your number', 'message' => 'Nobody is at the desk right now. Leave your name and phone number and the office will call you back.',
            'when_status' => 'away', 'delay_seconds' => 45, 'exclude_paths' => 'disclaimer.php'],
    ]);
    $consult = '{consultation_link}';
    $ins('chat_auto_replies', [
        ['name' => 'Urgent or unsafe', 'keywords' => 'urgent, emergency, danger, threat, attack, arrested', 'match_mode' => 'any',
            'reply' => 'If anyone is in danger right now, call 112. To reach the office quickly, call {phone_1} or {phone_2}.'],
        ['name' => 'Legal advice in chat', 'keywords' => 'advice, advise, suggest, what should i do, free, opinion', 'match_mode' => 'any',
            'reply' => 'Under the Bar Council of India rules, this chat cannot give advice on your case. The advocate can look at your matter in a consultation: ' . $consult],
        ['name' => 'Fees', 'keywords' => 'fee, fees, charges, charge, cost, price, rate, how much, kitna', 'match_mode' => 'any',
            'reply' => 'The website does not list fees. Once the advocate understands your matter, the likely cost and timeline are explained before any work begins. Leave your name and number and the office will get back to you.'],
        ['name' => 'Appointment', 'keywords' => 'appointment, consultation, consult, meeting, meet, book, visit', 'match_mode' => 'any',
            'reply' => '{hours} You can request one with the consultation form: ' . $consult . ' — or leave your number here.'],
        ['name' => 'Office address', 'keywords' => 'address, location, where, directions, map, route', 'match_mode' => 'any',
            'reply' => 'The office is at {address} The contact page has a map with directions: {contact_link}'],
        ['name' => 'Online fraud', 'keywords' => 'cyber, fraud, scam, hacked, upi fraud, otp, online fraud, digital arrest', 'match_mode' => 'any',
            'reply' => 'If money was taken online, report it at once on the national cyber crime helpline 1930 or cybercrime.gov.in. Guides: {guides:cyber-crime-law}'],
        ['name' => 'POCSO and child safety', 'keywords' => 'pocso, child, minor, abuse', 'match_mode' => 'any',
            'reply' => 'If a child is in danger now, call 112 or Childline 1098. Guides on the POCSO Act are here: {guides:pocso-act}'],
        ['name' => 'Cheque bounce', 'keywords' => 'cheque, check bounce, bounce, 138, dishonour, dishonoured', 'match_mode' => 'any',
            'reply' => 'There are plain-language guides on cheque bounce cases under Section 138 here: {guides:cheque-bounce} For your own matter, leave your details and the office will reply.'],
        ['name' => 'Marriage and divorce', 'keywords' => 'divorce, marriage, matrimonial, maintenance, husband, wife, 498a, custody, alimony', 'match_mode' => 'any',
            'reply' => 'Guides on matrimonial law are here: {guides:matrimonial-law} For your own matter, leave your details and the office will reply.'],
        ['name' => 'Loans and banks', 'keywords' => 'loan, bank, emi, sarfaesi, recovery, drt, npa, possession notice', 'match_mode' => 'any',
            'reply' => 'Guides on loans and banking are here: {guides:loans-banking-law} For your own matter, leave your details and the office will reply.'],
        ['name' => 'Property', 'keywords' => 'property, land, plot, flat, registration, sale deed, 7/12, mutation, tenant, rent', 'match_mode' => 'any',
            'reply' => 'Guides on property law are here: {guides:property-law} For your own matter, leave your details and the office will reply.'],
        ['name' => 'Police, FIR or bail', 'keywords' => 'police, fir, bail, arrest, police complaint, criminal, chargesheet', 'match_mode' => 'any',
            'reply' => 'Criminal matters are covered on this page: {practice:criminal-law} Leave your name and number and the office will get back to you.'],
        ['name' => 'Received a legal notice', 'keywords' => 'notice, legal notice, summons, received notice', 'match_mode' => 'any',
            'reply' => 'There is a guide on what to do when you receive a legal notice: {page:article-legal-notice-received.php} Note any deadline in the notice, and leave your details for the office.'],
        ['name' => 'Wants a person', 'keywords' => 'person, human, someone, real person, talk, speak, call me, call back, agent', 'match_mode' => 'any',
            'reply' => 'I will pass this to the office. If nobody answers here soon, leave your phone number and they will call you back.', 'when_status' => 'live'],
        ['name' => 'Wants a person (away)', 'keywords' => 'person, human, someone, real person, talk, speak, call me, call back, agent', 'match_mode' => 'any',
            'reply' => 'Nobody is at the desk right now. Leave your name and phone number here and the office will call you back. You can also call {phone_1} or {phone_2}.', 'when_status' => 'away'],
        ['name' => 'WhatsApp', 'keywords' => 'whatsapp, wa', 'match_mode' => 'any',
            'reply' => 'The office WhatsApp number is {whatsapp}.'],
        ['name' => 'Phone numbers', 'keywords' => 'phone, number, mobile, contact, call', 'match_mode' => 'any',
            'reply' => 'You can call {phone_1_label} on {phone_1} or {phone_2_label} on {phone_2}.'],
        ['name' => 'Timings', 'keywords' => 'time, timing, timings, hours, open, closed, today, sunday', 'match_mode' => 'any',
            'reply' => '{hours} This chat is answered {chat_hours}.'],
        ['name' => 'Privacy of this chat', 'keywords' => 'private, privacy, confidential, secret, data, safe', 'match_mode' => 'any',
            'reply' => 'Messages here are seen only by the office and are deleted automatically after ' . CHAT_RETENTION_DAYS . ' days. Please do not send passwords, OTPs or bank details.'],
        ['name' => 'Hello', 'keywords' => 'hello, hi, hey, namaste, namaskar, kem cho, good morning, good evening', 'match_mode' => 'any',
            'reply' => 'Hello! How can the office help? Please write a line about your query.', 'max_per_chat' => 1],
        ['name' => 'Thanks', 'keywords' => 'thanks, thank you, thankyou, dhanyavad, aabhar', 'match_mode' => 'any',
            'reply' => 'You are welcome.', 'max_per_chat' => 1],
    ]);
    $ins('chat_fields', [
        ['name' => 'name', 'label' => 'Your name', 'type' => 'text', 'required' => 1, 'when_status' => 'any'],
        ['name' => 'phone', 'label' => 'Phone number', 'type' => 'phone', 'required' => 1, 'when_status' => 'away'],
        ['name' => 'phone_live', 'label' => 'Phone number (optional)', 'type' => 'phone', 'required' => 0, 'when_status' => 'live'],
        ['name' => 'email', 'label' => 'Email (optional)', 'type' => 'email', 'required' => 0, 'when_status' => 'any'],
        ['name' => 'company', 'label' => 'Company or organisation (if any)', 'type' => 'text', 'required' => 0, 'when_status' => 'any'],
        ['name' => 'topic', 'label' => 'What can we help with?', 'type' => 'select', 'required' => 1, 'when_status' => 'any',
            'options' => "Family or matrimonial\nProperty or land\nCriminal matter\nCheque bounce (Section 138)\nBank, loan or recovery\nCyber crime or online fraud\nConsumer complaint\nTax, GST or customs\nEmployment or service matter\nSomething else"],
    ]);
}

// ---------------------------------------------------------------- settings
function chat_settings()
{
    $hours = json_decode((string) get_setting('chat_hours'), true);
    if (!is_array($hours) || count($hours) !== 7) {
        // example hours, shown in admin → Hours & messages until changed
        $hours = [];
        foreach ([1, 2, 3, 4, 5, 6, 7] as $d) {
            $hours[$d] = $d === 7 ? ['open' => false, 'from' => '10:00', 'to' => '18:00'] : ['open' => true, 'from' => '10:00', 'to' => '18:00'];
        }
    }
    return [
        'enabled' => get_setting('chat_enabled') === '1',
        'timezone' => in_array(get_setting('chat_timezone'), DateTimeZone::listIdentifiers(), true) ? get_setting('chat_timezone') : 'Asia/Kolkata',
        'hours' => $hours,
        'title' => get_setting('chat_title', 'Message the office'),
        'greeting_live' => get_setting('chat_greeting_live', 'Hello! Someone from the office is online. Please note: this chat cannot give legal advice on your case.'),
        'greeting_away' => get_setting('chat_greeting_away', 'Nobody is at the desk right now. Leave your details and a short message, and the office will get back to you.'),
        'thanks_away' => get_setting('chat_thanks_away', 'Thank you. Your message has reached the office, and they will get back to you {back}.'),
    ];
}

// Placeholders in bot texts, filled from Site Settings at send time
function chat_fill($text)
{
    $s = chat_settings();
    if (!function_exists('abs_url')) {
        require_once __DIR__ . '/seo.php';
    }
    $map = [
        '{address}' => rtrim(site('address'), '.') . '.',
        '{phone_1}' => site('phone_1'), '{phone_2}' => site('phone_2'),
        '{phone_1_label}' => site('phone_1_label') ?: 'the office', '{phone_2_label}' => site('phone_2_label') ?: 'the office',
        '{whatsapp}' => function_exists('whatsapp_number_display') ? whatsapp_number_display() : site('phone_1'),
        '{hours}' => rtrim(site('working_hours') ?: 'Consultations by prior appointment.', '.') . '.',
        '{chat_hours}' => chat_hours_label($s),
        '{consultation_link}' => abs_url('consulting-form.php'),
        '{contact_link}' => abs_url('contact.php'),
        '{back}' => chat_back_label($s),
    ];
    $text = strtr($text, $map);
    return preg_replace_callback('~\{(guides|practice|page):([a-z0-9.-]+)\}~', function ($m) {
        if ($m[1] === 'guides') {
            return abs_url('legal-awareness.php?cat=' . $m[2]);
        }
        if ($m[1] === 'practice') {
            return abs_url(function_exists('clean_urls_enabled') && clean_urls_enabled() ? $m[2] . '.php' : 'practice-area-detail.php?area=' . $m[2]);
        }
        return abs_url($m[2]);
    }, $text);
}

// ---------------------------------------------------------------- live / away
function chat_in_hours($s, ?DateTimeImmutable $at = null)
{
    $at = ($at ?: new DateTimeImmutable('now'))->setTimezone(new DateTimeZone($s['timezone']));
    $d = $s['hours'][(int) $at->format('N')] ?? null;
    if (!$d || empty($d['open'])) {
        return false;
    }
    $hm = $at->format('H:i');
    return $hm >= $d['from'] && $hm < $d['to'];
}

function staff_touch($admin_id)
{
    // at most one write a minute per admin (remembered in their session)
    if (!empty($_SESSION['staff_touch']) && $_SESSION['staff_touch'] > time() - 60) {
        return;
    }
    if (chat_db_ready()) {
        db()->prepare('REPLACE INTO staff_activity (admin_id, last_active) VALUES (?, ?)')->execute([(int) $admin_id, site_dt(site_now())]);
        $_SESSION['staff_touch'] = time();
    }
}

function staff_online(?DateTimeImmutable $at = null)
{
    $at = $at ?: site_now();
    $stmt = db()->prepare('SELECT COUNT(*) FROM staff_activity WHERE last_active >= ?');
    $stmt->execute([site_dt($at->setTimezone(site_tz())->modify('-' . CHAT_PRESENCE_MINUTES . ' minutes'))]);
    return (int) $stmt->fetchColumn() > 0;
}

function chat_is_live($s = null, ?DateTimeImmutable $at = null)
{
    $s = $s ?: chat_settings();
    return chat_in_hours($s, $at) && staff_online($at);
}

// "today at 10:00 AM", "tomorrow at 10:00 AM", "on Monday at 10:00 AM"
function chat_back_label($s, ?DateTimeImmutable $from = null)
{
    $tz = new DateTimeZone($s['timezone']);
    $from = ($from ?: new DateTimeImmutable('now'))->setTimezone($tz);
    for ($i = 0; $i < 8; $i++) {
        $day = $from->modify("+$i days");
        $d = $s['hours'][(int) $day->format('N')] ?? null;
        if (!$d || empty($d['open'])) {
            continue;
        }
        $open = DateTimeImmutable::createFromFormat('Y-m-d H:i', $day->format('Y-m-d') . ' ' . $d['from'], $tz);
        $close = DateTimeImmutable::createFromFormat('Y-m-d H:i', $day->format('Y-m-d') . ' ' . $d['to'], $tz);
        if ($i === 0 && $from >= $close) {
            continue;
        }
        if ($i === 0 && $from >= $open) {
            return 'as soon as someone is free';
        }
        $when = $i === 0 ? 'today' : ($i === 1 ? 'tomorrow' : 'on ' . $day->format('l'));
        return $when . ' from ' . $open->format('g:i A');
    }
    return 'as soon as possible';
}

function chat_hours_label($s)
{
    $names = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
    $groups = [];
    foreach ($names as $n => $label) {
        $d = $s['hours'][$n];
        $key = !empty($d['open']) ? $d['from'] . '–' . $d['to'] : '';
        if ($key === '') {
            continue;
        }
        $last = end($groups);
        if ($last && $last['key'] === $key && $last['to'] === $n - 1) {
            $groups[key($groups)]['to'] = $n;
        } else {
            $groups[] = ['key' => $key, 'from' => $n, 'to' => $n];
        }
    }
    if (!$groups) {
        return 'by message only';
    }
    $fmt = function ($hm) { return date('g:i A', strtotime('2000-01-01 ' . $hm)); };
    return implode(', ', array_map(function ($g) use ($names, $fmt) {
        [$a, $b] = explode('–', $g['key']);
        return $names[$g['from']] . ($g['to'] !== $g['from'] ? '–' . $names[$g['to']] : '') . ' ' . $fmt($a) . '–' . $fmt($b);
    }, $groups));
}

// ---------------------------------------------------------------- rules
// "*" = any characters; one pattern per line; matched against the page path ("about.php", "legal-article.php?slug=x")
function chat_path_matches($path, $patterns)
{
    $path = ltrim((string) $path, '/');
    foreach (preg_split('~\R~', (string) $patterns) as $p) {
        $p = ltrim(trim($p), '/');
        if ($p === '') {
            continue;
        }
        $re = '~^' . str_replace('\*', '.*', preg_quote($p, '~')) . '$~i';
        if (preg_match($re, $path) || ($p === 'index.php' && $path === '')) {
            return true;
        }
    }
    return false;
}

// Opening messages for this page view: path, device, live/away, new/returning and pages-seen are checked
// here; the browser handles "after N seconds" and "at most once per session/day/visitor".
function chat_triggers_for($path, $device, $live, $returning, $pages_seen)
{
    $out = [];
    foreach (db()->query('SELECT * FROM chat_triggers WHERE is_active = 1 ORDER BY sort, id') as $t) {
        if ($t['when_status'] !== 'any' && $t['when_status'] !== ($live ? 'live' : 'away')) {
            continue;
        }
        if ($t['device'] !== 'any' && strcasecmp($t['device'], $device) !== 0) {
            continue;
        }
        if ($t['visitor_type'] === 'new' && $returning || $t['visitor_type'] === 'returning' && !$returning) {
            continue;
        }
        if ((int) $t['min_pages'] > 0 && $pages_seen < (int) $t['min_pages']) {
            continue;
        }
        if (trim((string) $t['show_paths']) !== '' && !chat_path_matches($path, $t['show_paths'])) {
            continue;
        }
        if (trim((string) $t['exclude_paths']) !== '' && chat_path_matches($path, $t['exclude_paths'])) {
            continue;
        }
        $out[] = ['id' => (int) $t['id'], 'message' => chat_fill($t['message']), 'delay' => (int) $t['delay_seconds'], 'frequency' => $t['frequency']];
    }
    return $out;
}

// Whole-word, Unicode-safe keyword test
function chat_has_word($text, $word)
{
    $word = trim(mb_strtolower($word));
    if ($word === '') {
        return false;
    }
    $re = '~(?<![\p{L}\p{N}])' . preg_replace('~\s+~u', '\s+', preg_quote($word, '~')) . '(?![\p{L}\p{N}])~iu';
    return (bool) preg_match($re, mb_strtolower($text));
}

// First matching automatic answer for a visitor message (order matters), or null
function chat_auto_reply($conversation_id, $text, $live)
{
    foreach (db()->query('SELECT * FROM chat_auto_replies WHERE is_active = 1 ORDER BY sort, id') as $r) {
        if ($r['when_status'] !== 'any' && $r['when_status'] !== ($live ? 'live' : 'away')) {
            continue;
        }
        $words = array_filter(array_map('trim', explode(',', $r['keywords'])), 'strlen');
        if (!$words) {
            continue;
        }
        $hits = array_filter($words, function ($w) use ($text) { return chat_has_word($text, $w); });
        $match = $r['match_mode'] === 'all' ? count($hits) === count($words) : count($hits) > 0;
        if (!$match) {
            continue;
        }
        if ((int) $r['max_per_chat'] > 0) {
            $used = db()->prepare("SELECT COUNT(*) FROM chat_messages WHERE conversation_id = ? AND rule_type = 'reply' AND rule_id = ?");
            $used->execute([$conversation_id, $r['id']]);
            if ((int) $used->fetchColumn() >= (int) $r['max_per_chat']) {
                continue;
            }
        }
        return $r;
    }
    return null;
}

// Before-chat questions shown now (live or away)
function chat_fields_for($live)
{
    $out = [];
    foreach (db()->query('SELECT * FROM chat_fields WHERE is_active = 1 ORDER BY sort, id') as $f) {
        if ($f['when_status'] !== 'any' && $f['when_status'] !== ($live ? 'live' : 'away')) {
            continue;
        }
        $out[] = ['name' => $f['name'], 'label' => $f['label'], 'type' => $f['type'], 'required' => (bool) $f['required'],
            'options' => $f['type'] === 'select' ? array_values(array_filter(array_map('trim', preg_split('~\R~', (string) $f['options'])), 'strlen')) : []];
    }
    return $out;
}

// Checks answers against the questions. Returns [clean answers, error message]
function chat_validate_fields($fields, $input)
{
    $clean = [];
    foreach ($fields as $f) {
        $v = isset($input[$f['name']]) && is_string($input[$f['name']]) ? trim($input[$f['name']]) : '';
        $v = mb_substr(preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~u', '', $v), 0, $f['type'] === 'textarea' ? 1000 : 150);
        if ($v === '') {
            if ($f['required']) {
                return [null, 'Please fill in “' . $f['label'] . '”.'];
            }
            continue;
        }
        if ($f['type'] === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            return [null, 'Please check the email address.'];
        }
        if ($f['type'] === 'phone' && !preg_match('~^\+?[0-9 ()-]{7,20}$~', $v)) {
            return [null, 'Please check the phone number (digits only).'];
        }
        if ($f['type'] === 'select' && !in_array($v, $f['options'], true)) {
            return [null, 'Please choose one of the options for “' . $f['label'] . '”.'];
        }
        $clean[$f['name']] = $v;
    }
    return [$clean, ''];
}

// ---------------------------------------------------------------- conversations
function chat_find($token, $vid)
{
    if (!preg_match('~^[a-f0-9]{40}$~', (string) $token)) {
        return null;
    }
    $s = db()->prepare('SELECT * FROM chat_conversations WHERE token = ?');
    $s->execute([$token]);
    $c = $s->fetch();
    // the token alone is not enough: it must belong to this browser
    return $c && $vid !== '' && hash_equals($c['visitor_id'], (string) $vid) ? $c : null;
}

function chat_add_message($conversation_id, $author, $body, $rule_type = '', $rule_id = null, $staff_id = null)
{
    $now = site_dt(site_now());
    db()->prepare('INSERT INTO chat_messages (conversation_id, author, staff_id, rule_type, rule_id, body, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$conversation_id, $author, $staff_id, $rule_type, $rule_id, mb_substr($body, 0, CHAT_MAX_MESSAGE), $now]);
    $id = (int) db()->lastInsertId();
    if ($author === 'visitor') {
        db()->prepare("UPDATE chat_conversations SET last_message_at = ?, last_author = 'visitor', unread_staff = unread_staff + 1, status = 'open' WHERE id = ?")
            ->execute([$now, $conversation_id]);
    } else {
        db()->prepare('UPDATE chat_conversations SET last_message_at = ?, last_author = ?, unread_visitor = unread_visitor + 1 WHERE id = ?')
            ->execute([$now, $author, $conversation_id]);
    }
    return $id;
}

// Visitor sends a message: stores it, then the first matching automatic answer (if any)
function chat_visitor_message($conv, $text, $live)
{
    $id = chat_add_message($conv['id'], 'visitor', $text);
    $rule = chat_auto_reply($conv['id'], $text, $live);
    if ($rule) {
        chat_add_message($conv['id'], 'bot', chat_fill($rule['reply']), 'reply', $rule['id']);
        db()->prepare('UPDATE chat_auto_replies SET fired = fired + 1 WHERE id = ?')->execute([$rule['id']]);
    }
    return $id;
}

function chat_messages_after($conversation_id, $after_id)
{
    $s = db()->prepare('SELECT id, author, body, created_at FROM chat_messages WHERE conversation_id = ? AND id > ? ORDER BY id LIMIT 200');
    $s->execute([$conversation_id, (int) $after_id]);
    return array_map(function ($m) {
        return ['id' => (int) $m['id'], 'author' => $m['author'], 'text' => $m['body'], 'time' => substr($m['created_at'], 11, 5)];
    }, $s->fetchAll());
}

function chat_unread_count()
{
    try {
        return (int) db()->query("SELECT COUNT(*) FROM chat_conversations WHERE unread_staff > 0 AND status = 'open'")->fetchColumn();
    } catch (PDOException $ex) {
        return 0;
    }
}
