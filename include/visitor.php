<?php
// ==================== who is this visitor — the ONE place that decides it
// Every feature (page views, consent, chat, enquiries, security log) asks these helpers:
//   visitor_id()       random visitor ID, first-party cookie, about 2 years
//   visitor_session()  session ID, first-party cookie, 30 minutes, sliding
//   client_ip()        the visitor's IP address
//   staff_request()    true for a browser that is signed in to admin (never counted)
// Never create another visitor or session ID anywhere else.
require_once __DIR__ . '/site.php';

define('VISITOR_COOKIE', 'lawyer_vid');           // same cookie the consent popup has always used
define('VISITOR_COOKIE_DAYS', 730);
define('VISITOR_SESSION_COOKIE', 'lawyer_sid');
define('VISITOR_SESSION_MINUTES', 30);
define('STAFF_COOKIE', 'lawyer_staff');
define('STAFF_COOKIE_DAYS', 30);
define('SITE_TIMEZONE', 'Asia/Kolkata');

function site_tz()
{
    static $tz = null;
    return $tz ?: ($tz = new DateTimeZone(SITE_TIMEZONE));
}

function site_now()
{
    return new DateTimeImmutable('now', site_tz());
}

function site_dt(DateTimeInterface $dt)
{
    return $dt->format('Y-m-d H:i:s');
}

// Web path of the site folder (e.g. "/lawyer/"), so cookies cover every page
function site_base_path()
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $root = str_replace('\\', '/', dirname(__DIR__));
    $file = str_replace('\\', '/', isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : '');
    $name = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/';
    if ($file !== '' && stripos($file, $root) === 0) {
        $rel = substr($file, strlen($root));                  // e.g. /consent/agree.php
        if ($rel !== '' && substr($name, -strlen($rel)) === $rel) {
            return $base = rtrim(substr($name, 0, -strlen($rel)), '/') . '/';
        }
    }
    return $base = rtrim(dirname($name), '/\\') . '/';
}

function visitor_cookie($name, $value, $expires)
{
    if (headers_sent()) {
        return false;
    }
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => site_base_path(),
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    $_COOKIE[$name] = $value;
    return true;
}

// ---------------------------------------------------------------- secret key
// Random key used to sign the staff cookie and encrypt stored credentials. Kept in
// include/app-key.php (created on first use, never uploaded from a local copy);
// falls back to the settings table when the folder is not writable.
function app_secret()
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $file = __DIR__ . '/app-key.php';
    if (is_file($file)) {
        $k = include $file;
        if (is_string($k) && strlen($k) === 64) {
            return $key = hex2bin($k);
        }
    }
    $stored = get_setting('app_secret_fallback');
    if (strlen($stored) === 64) {
        return $key = hex2bin($stored);
    }
    $hex = bin2hex(random_bytes(32));
    if (@file_put_contents($file, "<?php\n// Secret key for this website. Do not share or upload elsewhere.\nreturn '" . $hex . "';\n", LOCK_EX) === false) {
        set_setting('app_secret_fallback', $hex);
    }
    return $key = hex2bin($hex);
}

// ---------------------------------------------------------------- IP address
// Optional header to read the visitor's address from when the site sits behind a
// proxy or CDN that replaces REMOTE_ADDR (admin → Visitors → "Your address").
// The LAST address in X-Forwarded-For is the one the proxy itself added.
function client_ip_header_options()
{
    return [
        '' => 'Not confirmed yet (uses the connecting address)',
        'REMOTE_ADDR' => 'Connecting address (REMOTE_ADDR)',
        'HTTP_X_FORWARDED_FOR' => 'X-Forwarded-For (last address)',
        'HTTP_X_REAL_IP' => 'X-Real-IP',
        'HTTP_CF_CONNECTING_IP' => 'CF-Connecting-IP',
    ];
}

// True while nobody has confirmed where the visitor's address comes from AND the request carries a
// different forwarded address: the site may be behind a proxy / CDN, where many visitors share one
// connecting address. The firewall then only logs; blocking could lock everybody out.
function client_ip_uncertain()
{
    if (get_setting('client_ip_header') !== '') {
        return false;
    }
    $remote = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP'] as $h) {
        $parts = array_map('trim', explode(',', (string) ($_SERVER[$h] ?? '')));
        foreach ($parts as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) && $ip !== $remote) {
                return true;
            }
        }
    }
    return false;
}

function client_ip()
{
    static $ip = null;
    if ($ip !== null) {
        return $ip;
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $header = get_setting('client_ip_header');
    if ($header !== '' && array_key_exists($header, client_ip_header_options()) && !empty($_SERVER[$header])) {
        $parts = array_map('trim', explode(',', (string) $_SERVER[$header]));
        $last = end($parts);
        if (filter_var($last, FILTER_VALIDATE_IP)) {
            $ip = $last;
        }
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = '0.0.0.0';
    }
    return $ip;
}

// Loopback, private and reserved addresses (the server itself, office LAN, health checks)
function ip_is_local($ip)
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return true;
    }
    return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
}

// ---------------------------------------------------------------- visitor + session IDs
// Returns the visitor ID; $is_new is set to true when this request issued it.
function visitor_id($create = true, &$is_new = null)
{
    $is_new = false;
    static $issued = null;   // ID issued earlier in this same request (e.g. by the consent check)
    $vid = isset($_COOKIE[VISITOR_COOKIE]) ? (string) $_COOKIE[VISITOR_COOKIE] : '';
    if (preg_match('/^[a-f0-9]{32}$/', $vid)) {
        $is_new = $vid === $issued;
        return $vid;
    }
    if (!$create || headers_sent()) {
        return '';
    }
    $vid = bin2hex(random_bytes(16));
    visitor_cookie(VISITOR_COOKIE, $vid, time() + VISITOR_COOKIE_DAYS * 86400);
    $issued = $vid;
    $is_new = true;
    return $vid;
}

// Session ID, extended by 30 minutes on every tracked page. $is_new = a new visit started.
// A new visit also renews the visitor cookie, so regular visitors keep the same ID.
function visitor_session(&$is_new = null)
{
    static $done = null;
    if ($done !== null) {
        $is_new = $done[1];
        return $done[0];
    }
    $sid = isset($_COOKIE[VISITOR_SESSION_COOKIE]) ? (string) $_COOKIE[VISITOR_SESSION_COOKIE] : '';
    $is_new = !preg_match('/^[a-f0-9]{32}$/', $sid);
    if ($is_new) {
        $sid = bin2hex(random_bytes(16));
        $vid = visitor_id(false);
        if ($vid !== '') {
            visitor_cookie(VISITOR_COOKIE, $vid, time() + VISITOR_COOKIE_DAYS * 86400);
        }
    }
    if (!visitor_cookie(VISITOR_SESSION_COOKIE, $sid, time() + VISITOR_SESSION_MINUTES * 60) && $is_new) {
        $sid = '';
    }
    $done = [$sid, $is_new];
    return $sid;
}

// ---------------------------------------------------------------- staff (admin) browsers
// Signed cookie set while an admin uses the admin panel; the public site then knows
// not to count that browser. Value: admin id . expiry . HMAC.
function staff_mark($admin_id)
{
    $exp = time() + STAFF_COOKIE_DAYS * 86400;
    $payload = (int) $admin_id . '.' . $exp;
    visitor_cookie(STAFF_COOKIE, $payload . '.' . hash_hmac('sha256', $payload, app_secret()), $exp);
    staff_ip_seen(client_ip());
}

function staff_request()
{
    $v = isset($_COOKIE[STAFF_COOKIE]) ? (string) $_COOKIE[STAFF_COOKIE] : '';
    if (!preg_match('/^(\d+)\.(\d+)\.([a-f0-9]{64})$/', $v, $m)) {
        return false;
    }
    return (int) $m[2] > time() && hash_equals(hash_hmac('sha256', $m[1] . '.' . $m[2], app_secret()), $m[3]);
}

// Addresses admins have used: never counted, never blocked by the firewall (30 days)
function staff_ips_ready()
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `staff_ips` (
  `ip` varchar(45) NOT NULL,
  `last_seen` datetime NOT NULL,
  PRIMARY KEY (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        return $ok = true;
    } catch (PDOException $ex) {
        error_log('staff_ips unavailable: ' . $ex->getMessage());
        return $ok = false;
    }
}

function staff_ip_seen($ip)
{
    if (!filter_var($ip, FILTER_VALIDATE_IP) || !staff_ips_ready()) {
        return;
    }
    db()->prepare('INSERT INTO staff_ips (ip, last_seen) VALUES (?, ?) ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen)')
        ->execute([$ip, site_dt(site_now())]);
}

function staff_ip_recent($ip, $days = 30)
{
    if (!staff_ips_ready()) {
        return false;
    }
    $stmt = db()->prepare('SELECT 1 FROM staff_ips WHERE ip = ? AND last_seen > ?');
    $stmt->execute([$ip, site_dt(site_now()->modify('-' . (int) $days . ' days'))]);
    return (bool) $stmt->fetchColumn();
}

define('VISITOR_READY', true);
run_request_gates();   // include/config.php: runs once all three files are loaded
