<?php
// ==================== firewall, spam checks and the security log
// firewall_gate() runs for every PHP request (called at the end of include/config.php):
//   1. turns away blocked addresses early (403);
//   2. path scanners (/.env, /wp-admin, /phpmyadmin, .git, xmlrpc.php, ...): 3 strikes in an hour = 24-hour block;
//   3. attack text in guest form fields / query values (SQL injection, script tags, path tricks): logged only,
//      10 in an hour = block. One match never blocks: people paste code and error messages into forms.
// Never blocked: private and local addresses, the "never blocked" list (IP or CIDR), and addresses
// that signed in to admin in the last 30 days. A mistyped captcha is not a security event.
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/visitor.php';

define('FW_SCANNER_STRIKES', 3);
define('FW_ATTACK_STRIKES', 10);
define('FW_BLOCK_HOURS', 24);
define('FW_RETENTION_DAYS', 90);
define('FW_MIN_FORM_SECONDS', 2);

// ---------------------------------------------------------------- tables
function fw_db_ready()
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    if (get_setting('firewall_schema') === '1') {
        return $ok = true;
    }
    $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `firewall_events` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `category` varchar(12) NOT NULL,
  `rule` varchar(40) NOT NULL DEFAULT '',
  `found_in` varchar(10) NOT NULL DEFAULT 'path',
  `path` varchar(255) NOT NULL DEFAULT '',
  `method` varchar(8) NOT NULL DEFAULT 'GET',
  `field` varchar(80) NOT NULL DEFAULT '',
  `excerpt` varchar(255) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `visitor_id` varchar(32) NOT NULL DEFAULT '',
  `blocked` tinyint(1) NOT NULL DEFAULT 0,
  `trusted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ip_time` (`ip`, `created_at`),
  KEY `created_at` (`created_at`),
  KEY `category` (`category`, `created_at`)
) $t");
        db()->exec("CREATE TABLE IF NOT EXISTS `firewall_blocks` (
  `ip` varchar(45) NOT NULL,
  `reason` varchar(120) NOT NULL DEFAULT '',
  `manual` tinyint(1) NOT NULL DEFAULT 0,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `until` datetime NOT NULL,
  PRIMARY KEY (`ip`),
  KEY `until` (`until`)
) $t");
        db()->exec("CREATE TABLE IF NOT EXISTS `firewall_allow` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` varchar(64) NOT NULL,
  `note` varchar(120) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ip` (`ip`)
) $t");
        db()->exec("CREATE TABLE IF NOT EXISTS `rate_limits` (
  `name` varchar(30) NOT NULL,
  `k` varchar(64) NOT NULL,
  `window_start` int(10) UNSIGNED NOT NULL,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`name`, `k`)
) $t");
        set_setting('firewall_schema', '1');
        return $ok = true;
    } catch (PDOException $ex) {
        error_log('Firewall tables unavailable: ' . $ex->getMessage());
        return $ok = false;
    }
}

// retention: security events follow the same 90-day schedule as visitor data
$GLOBALS['privacy_retention_hooks']['firewall_events'] = 'DELETE FROM firewall_events WHERE created_at < ?';
$GLOBALS['privacy_retention_hooks']['firewall_blocks'] = 'DELETE FROM firewall_blocks WHERE until < ?';
$GLOBALS['privacy_visitor_tables']['firewall_events'] = 'visitor_id';

// ---------------------------------------------------------------- named rate limits
// Each limit has its own name, so unrelated routes never share one counter.
// Returns true while under the limit (and counts this hit).
function rate_limit($name, $key, $max, $window_seconds)
{
    if (!fw_db_ready()) {
        return true;
    }
    $now = time();
    $k = substr(hash('sha256', (string) $key), 0, 64);
    $stmt = db()->prepare('SELECT window_start, hits FROM rate_limits WHERE name = ? AND k = ?');
    $stmt->execute([$name, $k]);
    $row = $stmt->fetch();
    if (!$row || $now - (int) $row['window_start'] >= $window_seconds) {
        db()->prepare('REPLACE INTO rate_limits (name, k, window_start, hits) VALUES (?, ?, ?, 1)')->execute([$name, $k, $now]);
        if (mt_rand(1, 50) === 1) {   // tidy old counters now and then
            db()->prepare('DELETE FROM rate_limits WHERE window_start < ?')->execute([$now - 86400]);
        }
        return true;
    }
    if ((int) $row['hits'] >= $max) {
        return false;
    }
    db()->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE name = ? AND k = ?')->execute([$name, $k]);
    return true;
}

// ---------------------------------------------------------------- trust
function ip_in_cidr($ip, $cidr)
{
    if (strpos($cidr, '/') === false) {
        return inet_pton($ip) !== false && inet_pton($ip) === @inet_pton($cidr);
    }
    [$net, $bits] = explode('/', $cidr, 2);
    $ipb = @inet_pton($ip);
    $netb = @inet_pton($net);
    if ($ipb === false || $netb === false || strlen($ipb) !== strlen($netb) || !ctype_digit($bits)) {
        return false;
    }
    $bits = (int) $bits;
    if ($bits > strlen($ipb) * 8) {
        return false;
    }
    $bytes = intdiv($bits, 8);
    if (substr($ipb, 0, $bytes) !== substr($netb, 0, $bytes)) {
        return false;
    }
    $rest = $bits % 8;
    if ($rest === 0) {
        return true;
    }
    $mask = chr((0xFF << (8 - $rest)) & 0xFF);
    return (ord($ipb[$bytes]) & ord($mask)) === (ord($netb[$bytes]) & ord($mask));
}

// "1.2.3.4" or "1.2.3.0/24" (IPv4 or IPv6) → normalised string, or '' when invalid
function fw_normalise_cidr($value)
{
    $value = trim((string) $value);
    if (filter_var($value, FILTER_VALIDATE_IP)) {
        return inet_ntop(inet_pton($value));
    }
    if (preg_match('~^([0-9a-f:.]+)/(\d{1,3})$~i', $value, $m) && filter_var($m[1], FILTER_VALIDATE_IP)) {
        $max = strpos($m[1], ':') !== false ? 128 : 32;
        if ((int) $m[2] <= $max && (int) $m[2] >= ($max === 32 ? 8 : 16)) {
            return inet_ntop(inet_pton($m[1])) . '/' . (int) $m[2];
        }
    }
    return '';
}

// Trusted addresses are logged but never blocked
function fw_trusted($ip)
{
    static $cache = [];
    if (isset($cache[$ip])) {
        return $cache[$ip];
    }
    if (ip_is_local($ip) || staff_request()) {
        return $cache[$ip] = true;
    }
    try {
        foreach (db()->query('SELECT ip FROM firewall_allow') as $r) {
            if (ip_in_cidr($ip, $r['ip'])) {
                return $cache[$ip] = true;
            }
        }
    } catch (PDOException $ex) {
    }
    return $cache[$ip] = staff_ip_recent($ip, 30);
}

// ---------------------------------------------------------------- rules
function fw_scanner_rule($path)
{
    $rules = [
        'dotenv' => '~(^|/)\.env(\.|$|/)~i',
        'git' => '~(^|/)\.(git|svn|hg)(/|$)~i',
        'wordpress' => '~(^|/)(wp-admin|wp-login\.php|wp-content|wp-includes|wp-json|wp-config|xmlrpc\.php|wlwmanifest\.xml)~i',
        'phpmyadmin' => '~(^|/)(phpmyadmin|pma|myadmin|mysqladmin|adminer|dbadmin)(/|\.php|$)~i',
        'config-file' => '~(^|/)(config\.(json|yml|yaml|bak|old)|\.aws/|\.ssh/|id_rsa|\.DS_Store|\.vscode|\.idea/|composer\.(json|lock)|package\.json|web\.config|docker-compose)~i',
        'backup-file' => '~\.(sql|bak|old|orig|swp|save|tar|tar\.gz|tgz|zip|rar|7z)$~i',
        'exploit' => '~(vendor/phpunit|eval-stdin\.php|cgi-bin/|/boaform|HNAP1|actuator/|server-status|_profiler|telescope|\.php7?\~|(shell|cmd|alfa|wso|c99|r57)[a-z0-9_-]*\.php|sites/default/files)~i',
        'other-cms' => '~(^|/)(administrator/index\.php|user/login|magento|owa/auth|autodiscover/|ecp/|vpn/|remote/login|solr/|jenkins|manager/html)~i',
    ];
    foreach ($rules as $name => $re) {
        if (preg_match($re, $path)) {
            return $name;
        }
    }
    return '';
}

// Attack text in one value: ['category', 'rule', 'excerpt'] or null
function fw_attack_rule($value)
{
    $value = (string) $value;
    if ($value === '' || strlen($value) < 4) {
        return null;
    }
    $decoded = rawurldecode(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $rules = [
        ['sql', 'union-select', '~\bunion\b[\s(/*]+(all\s+)?select\b~i'],
        ['sql', 'or-equals', '~[\'"`)]\s*(or|and)\s+[\'"`(]?\w+[\'"`)]?\s*(=|like)\s*[\'"`(]?\w+~i'],
        ['sql', 'sleep-benchmark', '~\b(sleep|benchmark|pg_sleep|waitfor\s+delay)\s*\(~i'],
        ['sql', 'stacked-query', '~[\'"`;]\s*;?\s*(drop|truncate|alter)\s+table\b~i'],
        ['sql', 'schema-probe', '~\b(information_schema|sysobjects|pg_catalog|xp_cmdshell|load_file\s*\(|into\s+outfile)\b~i'],
        ['script', 'script-tag', '~<\s*script\b~i'],
        ['script', 'event-handler', '~<[a-z][^>]*\s+on(error|load|click|mouseover|focus|toggle|animationstart)\s*=~i'],
        ['script', 'js-url', '~\b(javascript|vbscript)\s*:\s*[a-z(]~i'],
        ['script', 'iframe-object', '~<\s*(iframe|object|embed|svg[^>]*\bonload)\b~i'],
        ['traversal', 'dot-dot-slash', '~(\.\.[\\\\/]){2,}~'],
        ['traversal', 'system-file', '~(/etc/(passwd|shadow|hosts)|c:\\\\windows\\\\|win\.ini|boot\.ini|/proc/self/)~i'],
        ['traversal', 'stream-wrapper', '~\b(php|file|phar|expect|zip|data)://~i'],
    ];
    foreach ($rules as [$cat, $rule, $re]) {
        if (preg_match($re, $decoded, $m, PREG_OFFSET_CAPTURE)) {
            $pos = max(0, $m[0][1] - 40);
            $excerpt = mb_substr(mb_strcut($decoded, $pos, 200), 0, 120);
            return [$cat, $rule, preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~', '', $excerpt)];
        }
    }
    return null;
}

// ---------------------------------------------------------------- events + blocks
function fw_log($ip, $category, $rule, $found_in, $field = '', $excerpt = '', $trusted = null)
{
    if (!fw_db_ready()) {
        return 0;
    }
    $trusted = $trusted === null ? fw_trusted($ip) : $trusted;
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    db()->prepare('INSERT INTO firewall_events (ip, category, rule, found_in, path, method, field, excerpt, user_agent, visitor_id, trusted, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$ip, $category, $rule, $found_in, mb_substr($uri, 0, 255), substr($_SERVER['REQUEST_METHOD'] ?? 'GET', 0, 8),
            mb_substr($field, 0, 80), mb_substr($excerpt, 0, 255), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            visitor_id(false), $trusted ? 1 : 0, site_dt(site_now())]);
    return (int) db()->lastInsertId();
}

function fw_recent_count($ip, $categories, $minutes = 60)
{
    $in = implode(',', array_fill(0, count($categories), '?'));
    $stmt = db()->prepare("SELECT COUNT(*) FROM firewall_events WHERE ip = ? AND trusted = 0 AND category IN ($in) AND created_at > ?");
    $stmt->execute(array_merge([$ip], $categories, [site_dt(site_now()->modify("-$minutes minutes"))]));
    return (int) $stmt->fetchColumn();
}

function fw_block($ip, $reason, $hours = FW_BLOCK_HOURS, $manual = false)
{
    if (!fw_db_ready() || (!$manual && fw_trusted($ip))) {
        return false;
    }
    $now = site_now();
    db()->prepare('INSERT INTO firewall_blocks (ip, reason, manual, hits, created_at, until) VALUES (?, ?, ?, 0, ?, ?)
        ON DUPLICATE KEY UPDATE reason = VALUES(reason), manual = VALUES(manual), created_at = VALUES(created_at), until = VALUES(until)')
        ->execute([$ip, mb_substr($reason, 0, 120), $manual ? 1 : 0, site_dt($now), site_dt($now->modify('+' . (int) $hours . ' hours'))]);
    return true;
}

function fw_is_blocked($ip)
{
    try {
        $stmt = db()->prepare('SELECT 1 FROM firewall_blocks WHERE ip = ? AND until > ?');
        $stmt->execute([$ip, site_dt(site_now())]);
        return (bool) $stmt->fetchColumn();
    } catch (PDOException $ex) {
        return false;   // tables not created yet
    }
}

// After an event: block when the strikes are reached (never for trusted addresses)
function fw_maybe_block($ip, $event_id, $categories, $strikes, $reason)
{
    if (client_ip_uncertain() || fw_trusted($ip) || fw_recent_count($ip, $categories) < $strikes) {
        return false;
    }
    fw_block($ip, $reason);
    db()->prepare('UPDATE firewall_events SET blocked = 1 WHERE id = ?')->execute([$event_id]);
    return true;
}

// ---------------------------------------------------------------- the gate (every request)
function firewall_gate()
{
    static $done = false;
    if ($done || PHP_SAPI === 'cli' || defined('FIREWALL_OFF')) {
        return;
    }
    $done = true;
    try {
        $ip = client_ip();
        if (get_setting('firewall_schema') !== '1') {
            fw_db_ready();
        }
        // 1. turned away early
        if (fw_is_blocked($ip) && !fw_trusted($ip)) {
            db()->prepare('UPDATE firewall_blocks SET hits = hits + 1 WHERE ip = ?')->execute([$ip]);
            fw_refuse();
        }
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        // 2. path scanners
        $rule = fw_scanner_rule($path);
        if ($rule !== '') {
            $id = fw_log($ip, 'scanner', $rule, 'path');
            if (fw_maybe_block($ip, $id, ['scanner'], FW_SCANNER_STRIKES, 'Scanning for weak spots (' . $rule . ')')) {
                fw_refuse();
            }
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Not found');
        }
        // 3. guests only: attack text in what was sent
        if (!staff_request()) {
            firewall_inspect($ip, $path);
        }
    } catch (Throwable $ex) {
        error_log('Firewall check failed: ' . $ex->getMessage());
    }
}

// Logs attack text found in the query string, form fields or path. Logging only; 10 in an hour blocks.
function firewall_inspect($ip, $path)
{
    $hits = [];
    $walk = function ($arr, $where, $prefix = '') use (&$walk, &$hits) {
        foreach ((array) $arr as $k => $v) {
            $name = $prefix === '' ? (string) $k : $prefix . '[' . $k . ']';
            if (is_array($v)) {
                $walk($v, $where, $name);
            } elseif (count($hits) < 5 && ($found = fw_attack_rule($v))) {
                $hits[] = [$found, $where, $name];
            }
        }
    };
    $walk($_GET, 'query');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $walk($_POST, 'field');
    }
    if (!$hits && ($found = fw_attack_rule($path))) {
        $hits[] = [$found, 'path', ''];
    }
    foreach ($hits as [$found, $where, $field]) {
        $id = fw_log($ip, $found[0], $found[1], $where, $field, $found[2]);
        if (fw_maybe_block($ip, $id, ['sql', 'script', 'traversal'], FW_ATTACK_STRIKES, 'Repeated attack text in requests')) {
            fw_refuse();
        }
    }
}

function fw_refuse()
{
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Access paused</title>'
        . '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:60px auto;padding:0 18px;line-height:1.6;color:#142235">'
        . '<h1 style="font-size:1.5rem">Access from your network is paused</h1>'
        . '<p>Requests from your address looked automated, so this website has paused access for a while. '
        . 'It will open again automatically. If you need the office urgently, please call or message us.</p></body>';
    exit;
}

// ---------------------------------------------------------------- form spam (honeypot + timer)
// Hidden fields for a public form: a honeypot people never see, and the signed time the form was shown.
function spam_fields_html()
{
    $ts = (string) time();
    $sig = substr(hash_hmac('sha256', 'form-ts|' . $ts, app_secret()), 0, 20);
    return '<div class="hp-field" aria-hidden="true"><label>Leave this empty<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label></div>'
        . '<input type="hidden" name="form_ts" value="' . $ts . '.' . $sig . '">';
}

// '' = looks human; otherwise the reason ('honeypot' or 'too-fast'), already logged as "spam"
function spam_check($post, $form_name = 'form')
{
    $reason = '';
    if (isset($post['website']) && trim((string) $post['website']) !== '') {
        $reason = 'honeypot';
    } else {
        $ts = isset($post['form_ts']) ? (string) $post['form_ts'] : '';
        if (preg_match('/^(\d{9,11})\.([a-f0-9]{20})$/', $ts, $m)
            && hash_equals(substr(hash_hmac('sha256', 'form-ts|' . $m[1], app_secret()), 0, 20), $m[2])) {
            if (time() - (int) $m[1] < FW_MIN_FORM_SECONDS) {
                $reason = 'too-fast';
            }
        } else {
            $reason = 'too-fast';   // missing or forged timer: the form was not loaded normally
        }
    }
    if ($reason !== '') {
        fw_log(client_ip(), 'spam', $reason, 'field', $form_name,
            $reason === 'honeypot' ? 'Hidden field filled: ' . mb_substr((string) $post['website'], 0, 80) : 'Sent within ' . FW_MIN_FORM_SECONDS . ' seconds of loading');
    }
    return $reason;
}

function fw_category_labels()
{
    return ['scanner' => 'Scanner', 'sql' => 'SQL injection', 'script' => 'Script injection', 'traversal' => 'Path tricks', 'spam' => 'Form spam'];
}

define('FIREWALL_READY', true);
run_request_gates();   // include/config.php: runs once all three files are loaded
