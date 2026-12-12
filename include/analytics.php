<?php
// ==================== visitor analytics
// analytics_begin() runs from include/header.php (and 404.php) before any output. The page
// view itself is written AFTER the response has been sent (shutdown function), so tracking
// never slows a page. Not counted: bots and crawlers, uptime checkers, signed-in admins,
// and requests from the server itself or a private network (health checks, cron).
// Times are stored in Indian Standard Time (site_tz()).
require_once __DIR__ . '/visitor.php';

define('ANALYTICS_RETENTION_DAYS', 90);
define('ANALYTICS_ONLINE_MINUTES', 5);
define('GEO_RETRY_HOURS', 24);
define('GEO_TIMEOUT', 3);

// ---------------------------------------------------------------- tables
function analytics_db_ready()
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    if (get_setting('analytics_schema') === '1') {
        return $ok = true;
    }
    try {
        foreach (analytics_tables_sql() as $sql) {
            db()->exec($sql);
        }
        staff_ips_ready();
        set_setting('analytics_schema', '1');
        return $ok = true;
    } catch (PDOException $ex) {
        error_log('Analytics tables unavailable: ' . $ex->getMessage());
        return $ok = false;
    }
}

function analytics_tables_sql()
{
    $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
        "CREATE TABLE IF NOT EXISTS `ip_locations` (
  `ip` varchar(45) NOT NULL,
  `status` varchar(8) NOT NULL DEFAULT 'ok',
  `city` varchar(80) NOT NULL DEFAULT '',
  `region` varchar(80) NOT NULL DEFAULT '',
  `country` varchar(80) NOT NULL DEFAULT '',
  `country_code` char(2) NOT NULL DEFAULT '',
  `lat` decimal(7,4) DEFAULT NULL,
  `lon` decimal(7,4) DEFAULT NULL,
  `isp` varchar(120) NOT NULL DEFAULT '',
  `is_proxy` tinyint(1) NOT NULL DEFAULT 0,
  `provider` varchar(20) NOT NULL DEFAULT '',
  `looked_up_at` datetime NOT NULL,
  PRIMARY KEY (`ip`),
  KEY `looked_up_at` (`looked_up_at`)
) $t",
        "CREATE TABLE IF NOT EXISTS `page_views` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `visitor_id` char(32) NOT NULL,
  `session_id` char(32) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `path` varchar(255) NOT NULL,
  `title` varchar(200) NOT NULL DEFAULT '',
  `source` varchar(10) NOT NULL DEFAULT 'direct',
  `referrer_host` varchar(120) NOT NULL DEFAULT '',
  `utm_source` varchar(100) NOT NULL DEFAULT '',
  `utm_medium` varchar(100) NOT NULL DEFAULT '',
  `utm_campaign` varchar(100) NOT NULL DEFAULT '',
  `device` varchar(20) NOT NULL DEFAULT '',
  `browser` varchar(60) NOT NULL DEFAULT '',
  `os` varchar(60) NOT NULL DEFAULT '',
  `country` varchar(80) NOT NULL DEFAULT '',
  `region` varchar(80) NOT NULL DEFAULT '',
  `city` varchar(80) NOT NULL DEFAULT '',
  `is_new` tinyint(1) NOT NULL DEFAULT 0,
  `is_entry` tinyint(1) NOT NULL DEFAULT 0,
  `in_app` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`),
  KEY `visitor` (`visitor_id`, `created_at`),
  KEY `session` (`session_id`, `id`),
  KEY `ip` (`ip`),
  KEY `path` (`path`(100))
) $t",
        "CREATE TABLE IF NOT EXISTS `site_visitors` (
  `visitor_id` char(32) NOT NULL,
  `first_seen` datetime NOT NULL,
  `last_seen` datetime NOT NULL,
  `visits` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `views` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `first_path` varchar(255) NOT NULL DEFAULT '',
  `last_path` varchar(255) NOT NULL DEFAULT '',
  `first_source` varchar(10) NOT NULL DEFAULT 'direct',
  `first_referrer` varchar(120) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `country` varchar(80) NOT NULL DEFAULT '',
  `region` varchar(80) NOT NULL DEFAULT '',
  `city` varchar(80) NOT NULL DEFAULT '',
  `device` varchar(20) NOT NULL DEFAULT '',
  `browser` varchar(60) NOT NULL DEFAULT '',
  `os` varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY (`visitor_id`),
  KEY `last_seen` (`last_seen`),
  KEY `ip` (`ip`)
) $t",
        "CREATE TABLE IF NOT EXISTS `site_not_found` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `path` varchar(255) NOT NULL,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `human_hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `referrer` varchar(255) NOT NULL DEFAULT '',
  `referrer_host` varchar(120) NOT NULL DEFAULT '',
  `first_seen` datetime NOT NULL,
  `last_seen` datetime NOT NULL,
  `dismissed` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `path` (`path`(191)),
  KEY `last_seen` (`last_seen`)
) $t",
    ];
}

// ---------------------------------------------------------------- request checks
function analytics_is_bot($ua)
{
    $ua = (string) $ua;
    if (trim($ua) === '' || strlen($ua) < 20) {
        return true;
    }
    return (bool) preg_match('~bot\b|bot/|crawl|spider|slurp|scrap|fetch|archiver|preview|facebookexternalhit|'
        . 'whatsapp|telegram|skype|discord|slack|embedly|quora link|pinterest|bingpreview|'
        . 'curl|wget|python|httpclient|http_request|java/|okhttp|go-http|node-fetch|axios|guzzle|libwww|'
        . 'headless|phantom|puppeteer|playwright|selenium|lighthouse|pagespeed|gtmetrix|chrome-lighthouse|'
        . 'uptime|pingdom|monitor|statuscake|site24x7|newrelic|datadog|nagios|zabbix|check_http|'
        . 'semrush|ahrefs|mj12|dotbot|petalbot|bytespider|yandex|baidu|sogou|exabot|seznam|'
        . 'gptbot|chatgpt|claude|anthropic|perplexity|ccbot|cohere|amazonbot|applebot|duckassist|'
        . 'feed|rss|validator|w3c_|scanner|nmap|nikto|sqlmap|masscan|zgrab|censys|shodan~i', $ua);
}

// Why a request is not counted ('' = count it)
function analytics_skip_reason($ctx)
{
    if (ip_is_local($ctx['ip'])) {
        return 'local';
    }
    if (!empty($ctx['staff'])) {
        return 'staff';
    }
    if (analytics_is_bot($ctx['ua'])) {
        return 'bot';
    }
    if ($ctx['method'] !== 'GET') {
        return 'method';
    }
    if (preg_match('~prefetch|prerender~i', $ctx['purpose'])) {
        return 'prefetch';
    }
    return '';
}

function analytics_request()
{
    $s = $_SERVER;
    return [
        'ip' => client_ip(),
        'ua' => isset($s['HTTP_USER_AGENT']) ? substr((string) $s['HTTP_USER_AGENT'], 0, 512) : '',
        'method' => isset($s['REQUEST_METHOD']) ? strtoupper($s['REQUEST_METHOD']) : 'GET',
        'uri' => isset($s['REQUEST_URI']) ? (string) $s['REQUEST_URI'] : '/',
        'referer' => isset($s['HTTP_REFERER']) ? substr((string) $s['HTTP_REFERER'], 0, 500) : '',
        'host' => isset($s['HTTP_HOST']) ? strtolower((string) $s['HTTP_HOST']) : '',
        'purpose' => (string) ($s['HTTP_SEC_PURPOSE'] ?? ($s['HTTP_PURPOSE'] ?? ($s['HTTP_X_MOZ'] ?? ''))),
        'staff' => staff_request(),
    ];
}

// Site-relative path of a request URI, without tracking parameters, e.g. "about.php"
// or "legal-article.php?slug=xyz". Returns '' for anything unusable.
function analytics_path($uri)
{
    $parts = parse_url((string) $uri);
    if ($parts === false) {
        return '';
    }
    $path = isset($parts['path']) ? rawurldecode($parts['path']) : '/';
    $base = site_base_path();
    if ($base !== '/' && stripos($path, $base) === 0) {
        $path = substr($path, strlen($base));
    }
    $path = ltrim($path, '/');
    if ($path === '' || $path === 'index.php') {
        $path = '/';
    }
    $path = preg_replace('~[\x00-\x1F\x7F]~', '', $path);
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $q);
        $drop = '~^(utm_|fbclid$|gclid$|gbraid$|wbraid$|msclkid$|mc_|_ga$|ref$|igshid$|si$)~';
        $keep = [];
        foreach ((array) $q as $k => $v) {
            if (!preg_match($drop, (string) $k) && is_string($v)) {
                $keep[$k] = $v;
            }
        }
        if ($keep) {
            ksort($keep);
            $path .= '?' . http_build_query($keep);
        }
    }
    return mb_substr($path, 0, 255);
}

// ---------------------------------------------------------------- traffic source
function analytics_source($referer, $own_host, $utm)
{
    $host = '';
    if ($referer !== '') {
        $h = parse_url($referer, PHP_URL_HOST);
        $host = $h ? preg_replace('~^www\.~', '', strtolower($h)) : '';
    }
    $own = preg_replace('~^www\.~', '', preg_replace('~:\d+$~', '', strtolower($own_host)));
    $medium = strtolower($utm['utm_medium']);
    if ($medium === 'email' || $medium === 'e-mail' || $medium === 'newsletter') {
        return ['email', $host];
    }
    if ($utm['utm_source'] !== '' || $utm['utm_campaign'] !== '' || $medium !== '') {
        return ['campaign', $host];
    }
    if ($host === '') {
        return ['direct', ''];
    }
    if ($host === $own || preg_replace('~:\d+$~', '', $host) === $own) {
        return ['internal', ''];
    }
    if (preg_match('~(^|\.)(google\.[a-z.]+|bing\.com|duckduckgo\.com|search\.yahoo\.com|yahoo\.com|yandex\.[a-z.]+|'
        . 'baidu\.com|ecosia\.org|search\.brave\.com|qwant\.com|startpage\.com|naver\.com|seznam\.cz)$~', $host)
        && !preg_match('~^(mail|accounts|docs|drive)\.~', $host)) {
        return ['search', $host];
    }
    if (preg_match('~(^|\.)(facebook\.com|fb\.com|fb\.me|instagram\.com|t\.co|twitter\.com|x\.com|linkedin\.com|lnkd\.in|'
        . 'youtube\.com|youtu\.be|whatsapp\.com|wa\.me|reddit\.com|pinterest\.[a-z.]+|telegram\.org|t\.me|'
        . 'quora\.com|threads\.net|snapchat\.com|sharechat\.com|koo\.in)$~', $host)) {
        return ['social', $host];
    }
    if (preg_match('~^(mail\.google\.com|outlook\.live\.com|outlook\.office\.com|outlook\.office365\.com|mail\.yahoo\.com|'
        . 'mail\.zoho\.[a-z.]+|mail\.rediff\.com)$~', $host)) {
        return ['email', $host];
    }
    return ['referral', $host];
}

function analytics_source_labels()
{
    return ['direct' => 'Direct', 'search' => 'Search', 'social' => 'Social', 'referral' => 'Other websites',
        'email' => 'Email', 'campaign' => 'Campaign'];
}

// ---------------------------------------------------------------- start (before output)
// $title: the page's <title>. Sets the visitor + session cookies and schedules the write.
function analytics_begin($title = '')
{
    static $started = false;
    if ($started || PHP_SAPI === 'cli') {
        return;
    }
    $started = true;
    try {
        $ctx = analytics_request();
        $reason = analytics_skip_reason($ctx);
        if ($reason === 'local' || $reason === 'staff') {
            return;
        }
        $path = analytics_path($ctx['uri']);
        if ($path === '') {
            return;
        }
        $data = ['ctx' => $ctx, 'path' => $path, 'title' => mb_substr(trim((string) $title), 0, 200),
            'human' => $reason === '', 'vid' => '', 'sid' => '', 'new_visitor' => false, 'entry' => false];
        if ($reason === '') {
            $data['vid'] = visitor_id(true, $data['new_visitor']);
            $data['sid'] = visitor_session($data['entry']);
        }
        register_shutdown_function('analytics_finish', $data);
    } catch (Throwable $ex) {
        error_log('Analytics start failed: ' . $ex->getMessage());
    }
}

// Runs after the page has been sent
function analytics_finish($data)
{
    $status = http_response_code();
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        @litespeed_finish_request();
    }
    ignore_user_abort(true);
    try {
        if (!analytics_db_ready()) {
            return;
        }
        if ($status === 404) {
            analytics_log_404($data['path'], $data['ctx']['referer'], $data['ctx']['host'], $data['human']);
        } elseif ($status === 200 && $data['human'] && $data['vid'] !== '' && $data['sid'] !== '') {
            analytics_record_view($data);
        }
        analytics_cleanup_if_due();
    } catch (Throwable $ex) {
        error_log('Analytics write failed: ' . $ex->getMessage());
    }
}

function analytics_record_view($data, $now = null)
{
    $ctx = $data['ctx'];
    $now = $now ?: site_now();
    $loc = ip_location($ctx['ip']);
    $query = [];
    parse_str((string) parse_url($ctx['uri'], PHP_URL_QUERY), $query);
    $utm = [];
    foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $k) {
        $utm[$k] = isset($query[$k]) && is_string($query[$k]) ? mb_substr(trim($query[$k]), 0, 100) : '';
    }
    [$source, $ref_host] = analytics_source($ctx['referer'], $ctx['host'], $utm);
    $entry = !empty($data['entry']);
    if ($source === 'internal') {
        // a page inside the visit keeps the visit's source; a visit that starts from our own page is "direct"
        $source = 'direct';
        if (!$entry) {
            $stmt = db()->prepare('SELECT source, referrer_host FROM page_views WHERE session_id = ? ORDER BY id LIMIT 1');
            $stmt->execute([$data['sid']]);
            if ($first = $stmt->fetch()) {
                [$source, $ref_host] = [$first['source'], ''];
            }
        }
    }
    $ua = consent_parse_ua_lite($ctx['ua']);
    $place = [
        'country' => $loc ? $loc['country'] : '',
        'region' => $loc ? $loc['region'] : '',
        'city' => $loc ? $loc['city'] : '',
    ];
    $at = site_dt($now);
    db()->prepare('INSERT INTO page_views
        (visitor_id, session_id, ip, path, title, source, referrer_host, utm_source, utm_medium, utm_campaign,
         device, browser, os, country, region, city, is_new, is_entry, in_app, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)')
        ->execute([
            $data['vid'], $data['sid'], $ctx['ip'], $data['path'], $data['title'], $source, mb_substr($ref_host, 0, 120),
            $utm['utm_source'], $utm['utm_medium'], $utm['utm_campaign'],
            $ua['device_type'], $ua['browser'], $ua['os'], $place['country'], $place['region'], $place['city'],
            !empty($data['new_visitor']) ? 1 : 0, $entry ? 1 : 0, $at,
        ]);
    db()->prepare('INSERT INTO site_visitors
        (visitor_id, first_seen, last_seen, visits, views, first_path, last_path, first_source, first_referrer,
         ip, country, region, city, device, browser, os)
        VALUES (?, ?, ?, 1, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), visits = visits + ?, views = views + 1,
          last_path = VALUES(last_path), ip = VALUES(ip), country = VALUES(country), region = VALUES(region),
          city = VALUES(city), device = VALUES(device), browser = VALUES(browser), os = VALUES(os)')
        ->execute([
            $data['vid'], $at, $at, $data['path'], $data['path'], $source, mb_substr($ref_host, 0, 120),
            $ctx['ip'], $place['country'], $place['region'], $place['city'], $ua['device_type'], $ua['browser'], $ua['os'],
            $entry ? 1 : 0,
        ]);
}

// Device / browser / OS without client hints (shared parser from the consent log)
function consent_parse_ua_lite($ua)
{
    if (!function_exists('consent_parse_ua')) {
        require_once __DIR__ . '/consent.php';
    }
    return consent_parse_ua($ua);
}

// ---------------------------------------------------------------- dead links (404)
function analytics_log_404($path, $referer, $own_host, $human, $now = null)
{
    $now = site_dt($now ?: site_now());
    $ref_host = '';
    if ($referer !== '') {
        $h = parse_url($referer, PHP_URL_HOST);
        $ref_host = $h ? strtolower($h) : '';
    }
    db()->prepare('INSERT INTO site_not_found (path, hits, human_hits, referrer, referrer_host, first_seen, last_seen)
        VALUES (?, 1, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE hits = hits + 1, human_hits = human_hits + VALUES(human_hits),
          referrer = IF(VALUES(referrer) = \'\', referrer, VALUES(referrer)),
          referrer_host = IF(VALUES(referrer_host) = \'\', referrer_host, VALUES(referrer_host)),
          last_seen = VALUES(last_seen)')
        ->execute([mb_substr($path, 0, 255), $human ? 1 : 0, mb_substr($referer, 0, 255), mb_substr($ref_host, 0, 120), $now, $now]);
}

// ---------------------------------------------------------------- IP location (cached per address)
// Returns the ip_locations row, or null when unknown. A failed lookup is not retried for 24 hours.
function ip_location($ip, $lookup = true, $fetch = null)
{
    if (ip_is_local($ip)) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM ip_locations WHERE ip = ?');
    $stmt->execute([$ip]);
    $row = $stmt->fetch();
    if ($row) {
        if ($row['status'] === 'ok') {
            return $row;
        }
        $age = site_now()->getTimestamp() - (new DateTimeImmutable($row['looked_up_at'], site_tz()))->getTimestamp();
        if ($age < GEO_RETRY_HOURS * 3600 || !$lookup) {
            return null;
        }
    }
    if (!$lookup) {
        return null;
    }
    $geo = geo_lookup($ip, $fetch);
    $now = site_dt(site_now());
    if (!$geo) {
        db()->prepare("INSERT INTO ip_locations (ip, status, looked_up_at) VALUES (?, 'failed', ?)
            ON DUPLICATE KEY UPDATE status = 'failed', looked_up_at = VALUES(looked_up_at)")->execute([$ip, $now]);
        return null;
    }
    ip_location_save($ip, $geo, $now);
    $stmt->execute([$ip]);
    return $stmt->fetch() ?: null;
}

function ip_location_save($ip, $geo, $now)
{
    db()->prepare("INSERT INTO ip_locations (ip, status, city, region, country, country_code, lat, lon, isp, is_proxy, provider, looked_up_at)
        VALUES (?, 'ok', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = 'ok', city = VALUES(city), region = VALUES(region), country = VALUES(country),
          country_code = VALUES(country_code), lat = VALUES(lat), lon = VALUES(lon), isp = VALUES(isp),
          is_proxy = VALUES(is_proxy), provider = VALUES(provider), looked_up_at = VALUES(looked_up_at)")
        ->execute([$ip, $geo['city'], $geo['region'], $geo['country'], $geo['country_code'], $geo['lat'], $geo['lon'],
            $geo['isp'], $geo['is_proxy'] ? 1 : 0, $geo['provider'], $now]);
}

// Free geo services, first answer wins: ipwho.is, then ipapi.co. Returns a normalised array or null.
// $fetch can be replaced in tests.
function geo_lookup($ip, $fetch = null)
{
    $fetch = $fetch ?: 'geo_http_get';
    $providers = [
        'ipwho.is' => function ($ip) use ($fetch) {
            $j = json_decode((string) $fetch('https://ipwho.is/' . rawurlencode($ip) . '?fields=success,city,region,country,country_code,latitude,longitude,connection'), true);
            if (!is_array($j) || empty($j['success'])) {
                return null;
            }
            $c = isset($j['connection']) && is_array($j['connection']) ? $j['connection'] : [];
            return ['city' => $j['city'] ?? '', 'region' => $j['region'] ?? '', 'country' => $j['country'] ?? '',
                'country_code' => $j['country_code'] ?? '', 'lat' => $j['latitude'] ?? null, 'lon' => $j['longitude'] ?? null,
                'isp' => trim(($c['isp'] ?? '') ?: ($c['org'] ?? ''))];
        },
        'ipapi.co' => function ($ip) use ($fetch) {
            $j = json_decode((string) $fetch('https://ipapi.co/' . rawurlencode($ip) . '/json/'), true);
            if (!is_array($j) || !empty($j['error']) || !isset($j['latitude'])) {
                return null;
            }
            return ['city' => $j['city'] ?? '', 'region' => $j['region'] ?? '', 'country' => $j['country_name'] ?? '',
                'country_code' => $j['country_code'] ?? '', 'lat' => $j['latitude'], 'lon' => $j['longitude'],
                'isp' => $j['org'] ?? ''];
        },
    ];
    foreach ($providers as $name => $call) {
        try {
            $g = $call($ip);
        } catch (Throwable $ex) {
            $g = null;
        }
        if ($g && is_numeric($g['lat']) && is_numeric($g['lon'])) {
            foreach (['city', 'region', 'country', 'isp'] as $k) {
                $g[$k] = mb_substr(trim(strip_tags((string) $g[$k])), 0, $k === 'isp' ? 120 : 80);
            }
            $g['country_code'] = strtoupper(substr(preg_replace('~[^A-Za-z]~', '', (string) $g['country_code']), 0, 2));
            $g['lat'] = round((float) $g['lat'], 4);
            $g['lon'] = round((float) $g['lon'], 4);
            $g['is_proxy'] = geo_is_datacentre($g['isp']);
            $g['provider'] = $name;
            return $g;
        }
    }
    return null;
}

function geo_http_get($url)
{
    if (!function_exists('curl_init')) {
        $ctx = stream_context_create(['http' => ['timeout' => GEO_TIMEOUT, 'header' => "User-Agent: site-analytics\r\n"]]);
        return @file_get_contents($url, false, $ctx);
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => GEO_TIMEOUT,
        CURLOPT_TIMEOUT => GEO_TIMEOUT,
        CURLOPT_USERAGENT => 'site-analytics',
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code === 200 ? $body : null;
}

// Free geo services give no VPN flag, so hosting / cloud / VPN networks are recognised by name
function geo_is_datacentre($isp)
{
    return (bool) preg_match('~amazon|aws|google cloud|google llc|microsoft|azure|digitalocean|linode|akamai|ovh|hetzner|'
        . 'vultr|contabo|oracle|alibaba|tencent|cloudflare|fastly|leaseweb|choopa|m247|datacamp|hostinger|godaddy|'
        . 'hosting|server|data ?cent|colo|vpn|proxy|tor exit|nord|expressvpn|surfshark|private internet|mullvad|'
        . 'packethub|cdn77|zenlayer|scaleway|ionos|hostwinds|kamatera|psychz|quadranet|ipxo~i', (string) $isp);
}

// ---------------------------------------------------------------- privacy: retention + forget
// Deletes everything older than the retention period. Returns counts per table.
function analytics_cleanup($days = ANALYTICS_RETENTION_DAYS)
{
    $cut = site_dt(site_now()->modify('-' . (int) $days . ' days'));
    $out = [];
    $jobs = [
        'page_views' => 'DELETE FROM page_views WHERE created_at < ?',
        'site_visitors' => 'DELETE FROM site_visitors WHERE last_seen < ?',
        'site_not_found' => 'DELETE FROM site_not_found WHERE last_seen < ?',
        'ip_locations' => 'DELETE FROM ip_locations WHERE looked_up_at < ?',
    ];
    foreach (privacy_retention_jobs() as $table => $sql) {
        $jobs[$table] = $sql;
    }
    foreach ($jobs as $table => $sql) {
        try {
            $stmt = db()->prepare($sql);
            $stmt->execute([$cut]);
            $out[$table] = $stmt->rowCount();
        } catch (PDOException $ex) {
            $out[$table] = 'skipped';
        }
    }
    set_setting('analytics_last_cleanup', site_now()->format('Y-m-d'));
    return $out;
}

// Other features add their own "delete older than ?" statements here
function privacy_retention_jobs()
{
    privacy_load_hooks();
    $jobs = [];
    foreach ($GLOBALS['privacy_retention_hooks'] ?? [] as $table => $sql) {
        $jobs[$table] = $sql;
    }
    return $jobs;
}

// Loads every feature that stores personal data, so its retention and delete rules are known
function privacy_load_hooks()
{
    foreach (['firewall.php', 'chat.php', 'enquiries.php'] as $f) {
        if (is_file(__DIR__ . '/' . $f)) {
            require_once __DIR__ . '/' . $f;
        }
    }
}

// Backup for when the hosting cron job is not set up: once a day, after a page view
function analytics_cleanup_if_due()
{
    if (get_setting('analytics_last_cleanup') !== site_now()->format('Y-m-d')) {
        analytics_cleanup();
    }
}

// Deletes one visitor and everything recorded about them. Returns rows deleted.
function analytics_forget_visitor($vid)
{
    if (!preg_match('/^[a-f0-9]{32}$|^test[a-z0-9-]{1,28}$/', (string) $vid)) {
        return 0;
    }
    $n = 0;
    privacy_load_hooks();
    $tables = ['page_views' => 'visitor_id', 'site_visitors' => 'visitor_id', 'consent_logs' => 'visitor_id'];
    foreach ($GLOBALS['privacy_visitor_tables'] ?? [] as $table => $col) {
        $tables[$table] = $col;
    }
    foreach ($tables as $table => $col) {
        try {
            $stmt = db()->prepare("DELETE FROM `$table` WHERE `$col` = ?");
            $stmt->execute([$vid]);
            $n += $stmt->rowCount();
        } catch (PDOException $ex) {
            // table not created yet
        }
    }
    return $n;
}

// ==================================================================== stats
function analytics_online_count($now = null)
{
    $now = $now ?: site_now();
    $stmt = db()->prepare('SELECT COUNT(DISTINCT visitor_id) FROM page_views WHERE created_at >= ?');
    $stmt->execute([site_dt($now->modify('-' . ANALYTICS_ONLINE_MINUTES . ' minutes'))]);
    return (int) $stmt->fetchColumn();
}

// Everyone whose latest page view is within 5 minutes, newest first, with their visit so far
function analytics_online($now = null)
{
    $now = $now ?: site_now();
    $stmt = db()->prepare('SELECT pv.*, l.lat, l.lon, l.isp, l.is_proxy, l.country_code
        FROM page_views pv
        JOIN (SELECT visitor_id, MAX(id) AS mid FROM page_views WHERE created_at >= ? GROUP BY visitor_id) t ON t.mid = pv.id
        LEFT JOIN ip_locations l ON l.ip = pv.ip AND l.status = \'ok\'
        ORDER BY pv.id DESC LIMIT 500');
    $stmt->execute([site_dt($now->modify('-' . ANALYTICS_ONLINE_MINUTES . ' minutes'))]);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return [];
    }
    $sids = array_column($rows, 'session_id');
    $in = implode(',', array_fill(0, count($sids), '?'));
    $s = db()->prepare("SELECT session_id, COUNT(*) AS pages, MIN(created_at) AS started, MIN(id) AS first_id
        FROM page_views WHERE session_id IN ($in) GROUP BY session_id");
    $s->execute($sids);
    $visits = [];
    $first_ids = [];
    foreach ($s as $r) {
        $visits[$r['session_id']] = $r;
        $first_ids[] = (int) $r['first_id'];
    }
    $firsts = [];
    if ($first_ids) {
        $f = db()->query('SELECT id, session_id, path, source, referrer_host FROM page_views WHERE id IN (' . implode(',', $first_ids) . ')');
        foreach ($f as $r) {
            $firsts[$r['session_id']] = $r;
        }
    }
    $ts = $now->getTimestamp();
    foreach ($rows as &$r) {
        $v = $visits[$r['session_id']] ?? ['pages' => 1, 'started' => $r['created_at']];
        $first = $firsts[$r['session_id']] ?? $r;
        $r['pages'] = (int) $v['pages'];
        $r['landing'] = $first['path'];
        $r['entry_source'] = $first['source'];
        $r['entry_referrer'] = $first['referrer_host'];
        $r['on_page_seconds'] = max(0, $ts - (new DateTimeImmutable($r['created_at'], site_tz()))->getTimestamp());
        $r['on_site_seconds'] = max(0, $ts - (new DateTimeImmutable($v['started'], site_tz()))->getTimestamp());
    }
    return $rows;
}

// Map position of a place: one unit = one degree; latitude +84 (top) to -56 (bottom)
function map_xy($lat, $lon)
{
    $x = ((float) $lon + 180) / 360 * 100;
    $y = (84 - (float) $lat) / 140 * 100;
    return [round(max(0, min(100, $x)), 3), round(max(0, min(100, $y)), 3)];
}

// Groups online visitors by place (lat/lon rounded to 0.1) into map pins
function analytics_pins($online)
{
    $pins = [];
    foreach ($online as $r) {
        if ($r['lat'] === null || $r['lon'] === null) {
            continue;
        }
        $lat = round((float) $r['lat'], 1);
        $lon = round((float) $r['lon'], 1);
        $key = $lat . ',' . $lon;
        if (!isset($pins[$key])) {
            [$x, $y] = map_xy($lat, $lon);
            $pins[$key] = ['lat' => $lat, 'lon' => $lon, 'x' => $x, 'y' => $y,
                'city' => $r['city'], 'region' => $r['region'], 'country' => $r['country'],
                'count' => 0, 'pages' => 0, 'in_app' => false, 'people' => []];
        }
        $p = &$pins[$key];
        $p['count']++;
        $p['pages'] += (int) $r['pages'];
        $p['in_app'] = $p['in_app'] || !empty($r['in_app']);
        $p['people'][] = ['ip' => $r['ip'], 'path' => $r['path'], 'title' => $r['title'], 'in_app' => !empty($r['in_app'])];
        unset($p);
    }
    return array_values($pins);
}

// Period helpers: [$from, $to) for the last $days days including today, and the period before it
function analytics_period($days, $now = null)
{
    $now = $now ?: site_now();
    $to = $now->setTime(0, 0)->modify('+1 day');
    $from = $to->modify('-' . (int) $days . ' days');
    $prev_from = $from->modify('-' . (int) $days . ' days');
    return [$from, $to, $prev_from];
}

function analytics_totals(DateTimeImmutable $from, DateTimeImmutable $to)
{
    $stmt = db()->prepare('SELECT COUNT(DISTINCT visitor_id) AS visitors, SUM(is_new) AS new_visitors,
        COUNT(*) AS views, SUM(is_entry) AS visits
        FROM page_views WHERE created_at >= ? AND created_at < ?');
    $stmt->execute([site_dt($from), site_dt($to)]);
    $r = $stmt->fetch() ?: [];
    return array_map('intval', array_merge(['visitors' => 0, 'new_visitors' => 0, 'views' => 0, 'visits' => 0], array_filter($r, 'is_numeric')));
}

// Change against the previous period: ['pct' => int|null, 'dir' => up|down|same]
function analytics_change($now, $before)
{
    if ($before == 0) {
        return ['pct' => null, 'dir' => $now > 0 ? 'up' : 'same'];
    }
    $pct = (int) round(($now - $before) / $before * 100);
    return ['pct' => $pct, 'dir' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'same')];
}

// Visitors and page views per day, every day present (no gaps)
function analytics_daily(DateTimeImmutable $from, DateTimeImmutable $to)
{
    $stmt = db()->prepare('SELECT DATE(created_at) AS day, COUNT(DISTINCT visitor_id) AS visitors, COUNT(*) AS views
        FROM page_views WHERE created_at >= ? AND created_at < ? GROUP BY DATE(created_at)');
    $stmt->execute([site_dt($from), site_dt($to)]);
    $by = [];
    foreach ($stmt as $r) {
        $by[$r['day']] = $r;
    }
    $out = [];
    for ($d = $from; $d < $to; $d = $d->modify('+1 day')) {
        $k = $d->format('Y-m-d');
        $out[] = ['day' => $k, 'visitors' => (int) ($by[$k]['visitors'] ?? 0), 'views' => (int) ($by[$k]['views'] ?? 0)];
    }
    return $out;
}

function analytics_hourly(DateTimeImmutable $from, DateTimeImmutable $to)
{
    $stmt = db()->prepare('SELECT HOUR(created_at) AS h, COUNT(*) AS views FROM page_views
        WHERE created_at >= ? AND created_at < ? GROUP BY HOUR(created_at)');
    $stmt->execute([site_dt($from), site_dt($to)]);
    $out = array_fill(0, 24, 0);
    foreach ($stmt as $r) {
        $out[(int) $r['h']] = (int) $r['views'];
    }
    return $out;
}

// Grouped counts for one column. $what: views | visitors | visits (entry views only)
function analytics_breakdown($column, DateTimeImmutable $from, DateTimeImmutable $to, $what = 'visitors', $limit = 10, $extra_where = '')
{
    $allowed = ['source', 'referrer_host', 'device', 'browser', 'os', 'country', 'region', 'city', 'path', 'utm_campaign', 'utm_source'];
    if (!in_array($column, $allowed, true)) {
        return [];
    }
    $count = $what === 'views' ? 'COUNT(*)' : ($what === 'visits' ? 'SUM(is_entry)' : 'COUNT(DISTINCT visitor_id)');
    $where = 'created_at >= ? AND created_at < ?' . ($what === 'visits' ? ' AND is_entry = 1' : '') . $extra_where;
    $label = $column === 'region' ? "CONCAT(region, IF(country = '', '', CONCAT(', ', country)))"
        : ($column === 'city' ? "CONCAT(city, IF(region = '', '', CONCAT(', ', region)), IF(country = '', '', CONCAT(', ', country)))" : "`$column`");
    $stmt = db()->prepare("SELECT $label AS label, $count AS n" . ($column === 'path' ? ', MAX(title) AS title' : '') . "
        FROM page_views WHERE $where AND `$column` <> '' GROUP BY label ORDER BY n DESC, label LIMIT " . (int) $limit);
    $stmt->execute([site_dt($from), site_dt($to)]);
    $rows = $stmt->fetchAll();
    $total = array_sum(array_column($rows, 'n'));
    foreach ($rows as &$r) {
        $r['n'] = (int) $r['n'];
        $r['pct'] = $total ? round($r['n'] / $total * 100) : 0;
    }
    return $rows;
}

// Every page a visitor opened, oldest first, with the time until their next page in that visit.
// The last page of a visit has no duration (null, shown as "—").
function analytics_timeline($vid, $limit = 500)
{
    $stmt = db()->prepare('SELECT id, session_id, path, title, source, referrer_host, ip, city, region, country,
            device, browser, os, is_entry, created_at,
            TIMESTAMPDIFF(SECOND, created_at, LEAD(created_at) OVER (PARTITION BY session_id ORDER BY id)) AS seconds
        FROM page_views WHERE visitor_id = ? ORDER BY id LIMIT ' . (int) $limit);
    $stmt->execute([$vid]);
    return $stmt->fetchAll();
}

// "3m 12s" style; null → "—"
function duration_label($seconds)
{
    if ($seconds === null || $seconds === '') {
        return '—';
    }
    $s = (int) $seconds;
    if ($s < 60) {
        return $s . 's';
    }
    if ($s < 3600) {
        return floor($s / 60) . 'm ' . ($s % 60) . 's';
    }
    return floor($s / 3600) . 'h ' . floor(($s % 3600) / 60) . 'm';
}

function place_label($row)
{
    return implode(', ', array_filter([$row['city'] ?? '', $row['region'] ?? '', $row['country'] ?? ''], 'strlen'));
}
