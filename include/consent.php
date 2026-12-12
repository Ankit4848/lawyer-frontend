<?php
// ==================== visitor consent ("I Agree" popup)
// Consent is checked on the server for every page. A visitor is identified by a random
// visitor ID (cookie) together with their IP address: a new IP, a new browser or a
// cleared cookie counts as a new visitor and is asked again. Each "I Agree" is valid
// for CONSENT_TTL seconds and is logged for admin → Consent Logs.
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/visitor.php';   // visitor ID, IP address (shared with analytics, chat, security log)

define('CONSENT_HOURS', 8);                   // the popup comes back this long after each "I Agree"
define('CONSENT_TTL', CONSENT_HOURS * 60 * 60);
define('CONSENT_COOKIE', VISITOR_COOKIE);
define('CONSENT_TIMEZONE', 'Asia/Kolkata');
define('CONSENT_MAX_PER_IP_HOUR', 60);        // flood guard for the "I Agree" endpoint
define('CONSENT_EXEMPT_PAGES', ['disclaimer.php']); // the full disclaimer must stay readable

function consent_tz()
{
    return site_tz();
}

// Current time (IST) as a DateTimeImmutable
function consent_now()
{
    return new DateTimeImmutable('now', consent_tz());
}

function consent_fmt(DateTimeImmutable $dt)
{
    return $dt->format('Y-m-d H:i:s');
}

// Visitor's IP address (include/visitor.php decides)
function consent_ip()
{
    return client_ip();
}

// Web path of the site folder (e.g. "/lawyer/"), so the cookie covers every page
function consent_base_path()
{
    return site_base_path();
}

// Random visitor ID from the cookie (include/visitor.php); issued when missing
function consent_visitor_id($create = true)
{
    return visitor_id($create);
}

// Version of the popup text: editing the popup in admin asks everyone again
function consent_version()
{
    $text = '';
    foreach (['', '_hi'] as $sfx) {
        $text .= site('popup_heading' . $sfx) . site('popup_body' . $sfx) . site('popup_box_text' . $sfx);
    }
    return substr(md5($text), 0, 8);
}

// Current page as a short site-relative path, e.g. "about.php" or "page.php?slug=fees"
function consent_clean_page($page)
{
    $page = trim((string) $page);
    $parts = parse_url($page);
    if ($parts === false) {
        return '';
    }
    $path = isset($parts['path']) ? $parts['path'] : '';
    $base = consent_base_path();
    if ($base !== '/' && stripos($path, $base) === 0) {
        $path = substr($path, strlen($base));
    }
    $path = ltrim($path, '/');
    if ($path === '') {
        $path = 'index.php';
    }
    if (!preg_match('~^[A-Za-z0-9._/-]{1,120}$~', $path)) {
        return '';
    }
    if (!empty($parts['query'])) {
        $path .= '?' . substr(preg_replace('~[^A-Za-z0-9=&._%-]~', '', $parts['query']), 0, 120);
    }
    return substr($path, 0, 255);
}

// Creates the consent_logs table the first time it is needed
function consent_db_ready()
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        db()->query('SELECT 1 FROM consent_logs LIMIT 1');
        // When CONSENT_HOURS is shortened, consents already given are shortened too (runs once per value)
        if (get_setting('consent_hours_applied') !== (string) CONSENT_HOURS) {
            db()->exec('UPDATE consent_logs SET expires_at = consented_at + INTERVAL ' . CONSENT_HOURS . ' HOUR
                WHERE expires_at > consented_at + INTERVAL ' . CONSENT_HOURS . ' HOUR');
            set_setting('consent_hours_applied', (string) CONSENT_HOURS);
        }
        return $ready = true;
    } catch (PDOException $ex) {
        // table missing: create it below
    }
    try {
        db()->exec(consent_table_sql());
        return $ready = true;
    } catch (PDOException $ex) {
        error_log('Consent table unavailable: ' . $ex->getMessage());
        return $ready = false;
    }
}

function consent_table_sql()
{
    return "CREATE TABLE IF NOT EXISTS `consent_logs` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `visitor_id` char(32) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `device_type` varchar(20) NOT NULL DEFAULT '',
  `device_name` varchar(80) NOT NULL DEFAULT '',
  `os` varchar(60) NOT NULL DEFAULT '',
  `browser` varchar(60) NOT NULL DEFAULT '',
  `browser_version` varchar(30) NOT NULL DEFAULT '',
  `landing_page` varchar(255) NOT NULL DEFAULT '',
  `last_page` varchar(255) NOT NULL DEFAULT '',
  `language` varchar(5) NOT NULL DEFAULT 'en',
  `consent_version` char(8) NOT NULL DEFAULT '',
  `consented_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `last_visit_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `visitor` (`visitor_id`, `ip`, `expires_at`),
  KEY `consented_at` (`consented_at`),
  KEY `ip` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
}

// The visitor's current, unexpired consent record (or null)
function consent_active_record($vid, $ip)
{
    if ($vid === '' || !consent_db_ready()) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM consent_logs
        WHERE visitor_id = ? AND ip = ? AND consent_version = ? AND expires_at > ?
        ORDER BY id DESC LIMIT 1');
    $stmt->execute([$vid, $ip, consent_version(), consent_fmt(consent_now())]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function consent_seconds_left($row)
{
    $expires = new DateTimeImmutable($row['expires_at'], consent_tz());
    return max(0, $expires->getTimestamp() - consent_now()->getTimestamp());
}

// Called at the top of every page, before any output.
// Returns ['show' => bool, 'required' => bool, 'remaining' => seconds, 'fallback' => bool]
function consent_page_state($page)
{
    $state = ['show' => false, 'required' => false, 'remaining' => 0, 'fallback' => false];
    if (site('popup_enabled') !== '1') {
        return $state;
    }
    if (in_array(basename(parse_url($page, PHP_URL_PATH) ?: ''), CONSENT_EXEMPT_PAGES, true)) {
        return $state;
    }
    $state['show'] = true;
    $vid = consent_visitor_id(true);
    try {
        $row = consent_active_record($vid, consent_ip());
    } catch (PDOException $ex) {
        error_log('Consent check failed: ' . $ex->getMessage());
        $row = null;
    }
    if (!consent_db_ready()) {
        // database unavailable: still ask, and let the browser remember the answer for this visit
        $state['required'] = true;
        $state['fallback'] = true;
        return $state;
    }
    if (!$row) {
        $state['required'] = true;
        return $state;
    }
    $state['remaining'] = consent_seconds_left($row);
    // last visit, at most one write a minute per visitor
    $now = consent_now();
    if ($now->getTimestamp() - (new DateTimeImmutable($row['last_visit_at'], consent_tz()))->getTimestamp() >= 60
        || $row['last_page'] !== consent_clean_page($page)) {
        try {
            db()->prepare('UPDATE consent_logs SET last_visit_at = ?, last_page = ? WHERE id = ?')
                ->execute([consent_fmt($now), consent_clean_page($page), $row['id']]);
        } catch (PDOException $ex) {
            error_log('Consent visit update failed: ' . $ex->getMessage());
        }
    }
    return $state;
}

// Records an "I Agree". Returns ['ok' => bool, 'remaining' => int, 'error' => string]
function consent_record($page, $lang, $hints)
{
    $vid = consent_visitor_id(true);
    $ip = consent_ip();
    if ($vid === '') {
        return ['ok' => false, 'remaining' => 0, 'error' => 'Please enable cookies for this website and try again.'];
    }
    // Already agreed (another tab, double click): keep the existing record
    $row = consent_active_record($vid, $ip);
    if ($row) {
        return ['ok' => true, 'remaining' => consent_seconds_left($row), 'error' => ''];
    }
    $now = consent_now();
    $stmt = db()->prepare('SELECT COUNT(*) FROM consent_logs WHERE ip = ? AND consented_at > ?');
    $stmt->execute([$ip, consent_fmt($now->modify('-1 hour'))]);
    if ((int) $stmt->fetchColumn() >= CONSENT_MAX_PER_IP_HOUR) {
        return ['ok' => false, 'remaining' => 0, 'error' => 'Too many requests. Please try again later.'];
    }
    $ua = consent_parse_ua(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '', $hints);
    $page = consent_clean_page($page);
    $expires = $now->modify('+' . CONSENT_TTL . ' seconds');
    db()->prepare('INSERT INTO consent_logs
        (visitor_id, ip, device_type, device_name, os, browser, browser_version, landing_page, last_page,
         language, consent_version, consented_at, expires_at, last_visit_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            $vid, $ip, $ua['device_type'], $ua['device_name'], $ua['os'], $ua['browser'], $ua['browser_version'],
            $page, $page, $lang === 'hi' ? 'hi' : 'en', consent_version(),
            consent_fmt($now), consent_fmt($expires), consent_fmt($now),
        ]);
    return ['ok' => true, 'remaining' => CONSENT_TTL, 'error' => ''];
}

// Only the details shown in the admin log are kept; the raw user-agent string is not stored.
// $hints: optional browser "client hints" (more exact Windows / Android model / version).
function consent_parse_ua($ua, $hints = [])
{
    $ua = substr((string) $ua, 0, 512);
    $hint = function ($key) use ($hints) {
        return isset($hints[$key]) && is_string($hints[$key]) ? substr(trim($hints[$key]), 0, 60) : '';
    };
    $out = ['device_type' => 'Desktop', 'device_name' => '', 'os' => 'Unknown', 'browser' => 'Unknown', 'browser_version' => ''];

    // ---- operating system
    if (preg_match('~Windows NT ([\d.]+)~', $ua, $m)) {
        $map = ['10.0' => 'Windows 10', '6.3' => 'Windows 8.1', '6.2' => 'Windows 8', '6.1' => 'Windows 7'];
        $out['os'] = isset($map[$m[1]]) ? $map[$m[1]] : 'Windows';
        $pv = $hint('platformVersion');
        if ($m[1] === '10.0' && preg_match('~^(\d+)~', $pv, $v)) {
            $out['os'] = (int) $v[1] >= 13 ? 'Windows 11' : 'Windows 10';
        }
        $out['device_name'] = 'Windows PC';
    } elseif (preg_match('~(iPhone|iPad|iPod).*? OS ([\d_]+)~', $ua, $m)) {
        $out['os'] = ($m[1] === 'iPad' ? 'iPadOS ' : 'iOS ') . str_replace('_', '.', $m[2]);
        $out['device_name'] = $m[1];
    } elseif (preg_match('~Android ?([\d.]*)~', $ua, $m)) {
        $out['os'] = trim('Android ' . $m[1]);
        $model = $hint('model');
        if ($model === '' && preg_match('~Android [\d.]+; (?:[a-z]{2}(?:-[a-z]{2})?; )?([^;)]+?)(?: Build/[^;)]*)?\)~i', $ua, $d)) {
            $model = trim($d[1]);
        }
        if ($model !== '' && strtoupper($model) !== 'K' && !preg_match('~^(Linux|U|wv|Mobile)$~i', $model)) {
            if (preg_match('~^SM-~i', $model)) {
                $model = 'Samsung ' . $model;
            } elseif (preg_match('~^(Redmi|POCO|Mi )~i', $model)) {
                $model = 'Xiaomi ' . $model;
            }
            $out['device_name'] = $model;
        } else {
            $out['device_name'] = 'Android device';
        }
    } elseif (strpos($ua, 'CrOS') !== false) {
        $out['os'] = 'ChromeOS';
        $out['device_name'] = 'Chromebook';
    } elseif (preg_match('~Mac OS X~', $ua)) {
        $out['os'] = 'macOS';
        $out['device_name'] = 'Mac';
        if ($hint('ipad') === '1') {      // iPadOS asks for desktop sites and reports a Mac
            $out['os'] = 'iPadOS';
            $out['device_name'] = 'iPad';
        }
    } elseif (stripos($ua, 'Linux') !== false) {
        $out['os'] = 'Linux';
        $out['device_name'] = 'Linux PC';
    }

    // ---- device type
    if (preg_match('~bot|crawl|spider|slurp|facebookexternalhit|bingpreview~i', $ua)) {
        $out['device_type'] = 'Bot';
    } elseif ($out['device_name'] === 'iPad' || preg_match('~Tablet|PlayBook|Silk|Kindle~i', $ua)
        || (strpos($ua, 'Android') !== false && strpos($ua, 'Mobile') === false)) {
        $out['device_type'] = 'Tablet';
        if ($out['device_name'] === 'Android device') {
            $out['device_name'] = 'Android tablet';
        }
    } elseif (preg_match('~Mobi|iPhone|iPod|Windows Phone~', $ua) || $hint('mobile') === '1') {
        $out['device_type'] = 'Mobile';
        if ($out['device_name'] === 'Android device') {
            $out['device_name'] = 'Android phone';
        }
    }

    // ---- browser (order matters: most browsers also say "Chrome" and "Safari")
    $browsers = [
        'Edge' => '~Edg(?:e|A|iOS)?/([\d.]+)~',
        'Opera' => '~(?:OPR|Opera|OPT)/([\d.]+)~',
        'Samsung Internet' => '~SamsungBrowser/([\d.]+)~',
        'UC Browser' => '~UCBrowser/([\d.]+)~',
        'Yandex' => '~YaBrowser/([\d.]+)~',
        'Facebook App' => '~FBAV/([\d.]+)~',
        'Instagram App' => '~Instagram ([\d.]+)~',
        'Firefox' => '~(?:Firefox|FxiOS)/([\d.]+)~',
        'Chrome' => '~(?:CriOS|Chrome)/([\d.]+)~',
        'Safari' => '~Version/([\d.]+).*Safari/~',
    ];
    foreach ($browsers as $name => $re) {
        if (preg_match($re, $ua, $m)) {
            $out['browser'] = $name;
            $out['browser_version'] = $m[1];
            break;
        }
    }
    if ($out['browser'] === 'Chrome' && strpos($ua, '; wv)') !== false) {
        $out['browser'] = 'Android WebView';
    }
    // exact version from client hints when the browser hides it (e.g. "120.0.0.0")
    $brands = $hint('fullVersion_' . $out['browser']);
    if ($brands !== '' && preg_match('~^[\d.]{1,30}$~', $brands)) {
        $out['browser_version'] = $brands;
    }
    $out['browser_version'] = substr($out['browser_version'], 0, 30);
    foreach (['device_name' => 80, 'os' => 60, 'browser' => 60] as $k => $max) {
        $out[$k] = substr(preg_replace('~[^\w .,()/+-]~u', '', $out[$k]), 0, $max);
    }
    return $out;
}

// JSON response helper for the consent endpoints
function consent_json($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($data);
    exit;
}

// Requests to the consent endpoints must come from this website
function consent_same_origin()
{
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $h) {
        if (!empty($_SERVER[$h])) {
            $p = parse_url($_SERVER[$h]);
            $origin = isset($p['host']) ? strtolower($p['host'] . (isset($p['port']) ? ':' . $p['port'] : '')) : '';
            return $origin !== '' && $origin === $host;
        }
    }
    return false;
}
