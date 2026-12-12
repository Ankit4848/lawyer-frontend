<?php
// ==================== Google Search Console (keywords people searched to find the site)
// Connects with a Google service account: its JSON key is stored ENCRYPTED in the settings table
// (AES-256-GCM, key from include/app-key.php). The Search Console REST API is called directly
// with a signed JWT — no Google SDK. Results are cached for a few hours. Errors shown to admins are
// plain sentences, never raw API output.
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/visitor.php';
require_once __DIR__ . '/seo-tools.php';

define('GSC_SCOPE', 'https://www.googleapis.com/auth/webmasters.readonly');
define('GSC_TOKEN_URL', 'https://oauth2.googleapis.com/token');
define('GSC_API', 'https://searchconsole.googleapis.com/webmasters/v3/');
define('GSC_CACHE_SECONDS', 6 * 3600);
define('GSC_DATA_LAG_DAYS', 3);   // Search Console data is usually 2–3 days behind

// ---------------------------------------------------------------- encrypted storage
function secret_key_bytes()
{
    return hash('sha256', 'stored-secret|' . app_secret(), true);
}

// AES-256-GCM (OpenSSL, which the JWT signing needs anyway): "v1:" + base64(iv . tag . ciphertext)
function secret_encrypt($plain)
{
    $iv = random_bytes(12);
    $tag = '';
    $ct = openssl_encrypt((string) $plain, 'aes-256-gcm', secret_key_bytes(), OPENSSL_RAW_DATA, $iv, $tag);
    return 'v1:' . base64_encode($iv . $tag . $ct);
}

function secret_decrypt($stored)
{
    if (strpos((string) $stored, 'v1:') !== 0) {
        return null;
    }
    $raw = base64_decode(substr($stored, 3), true);
    if ($raw === false || strlen($raw) < 29) {
        return null;
    }
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', secret_key_bytes(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? null : $plain;
}

// Checks a pasted service-account key. Returns [array|null, error message]
function gsc_parse_key($json)
{
    $k = json_decode(trim((string) $json), true);
    if (!is_array($k)) {
        return [null, 'That is not a valid JSON key file. Download it again from Google Cloud (Service accounts → Keys → Add key → JSON).'];
    }
    if (($k['type'] ?? '') !== 'service_account' || empty($k['client_email']) || empty($k['private_key'])) {
        return [null, 'This JSON is not a service-account key. It must contain "type": "service_account", a client_email and a private_key.'];
    }
    if (!openssl_pkey_get_private($k['private_key'])) {
        return [null, 'The private key inside the JSON could not be read. Download a new key and try again.'];
    }
    return [['client_email' => $k['client_email'], 'private_key' => $k['private_key'],
        'token_uri' => $k['token_uri'] ?? GSC_TOKEN_URL, 'project_id' => $k['project_id'] ?? ''], ''];
}

function gsc_key()
{
    $plain = secret_decrypt(get_setting('gsc_key'));
    $k = $plain ? json_decode($plain, true) : null;
    return is_array($k) ? $k : null;
}

function gsc_property()
{
    return trim(get_setting('gsc_property'));
}

function gsc_connected()
{
    return gsc_key() !== null && gsc_property() !== '';
}

// "example.com" → "sc-domain:example.com"; "https://example.com/lawyer" → "https://example.com/lawyer/"
function gsc_normalise_property($value, $type)
{
    $v = trim((string) $value);
    if ($type === 'domain') {
        $v = preg_replace('~^(sc-domain:|https?://)~i', '', $v);
        $v = strtolower(trim(explode('/', $v)[0]));
        return preg_match('~^([a-z0-9-]+\.)+[a-z]{2,}$~', $v) ? 'sc-domain:' . $v : '';
    }
    if (!preg_match('~^https?://[^\s/]+~i', $v)) {
        return '';
    }
    return rtrim($v, '/') . '/';
}

// ---------------------------------------------------------------- HTTP + auth
// $http can be replaced in tests: function(method, url, headers, body) → [status, body]
function gsc_http($method, $url, $headers = [], $body = null)
{
    $t = $GLOBALS['gsc_transport'] ?? null;
    if ($t) {
        return $t($method, $url, $headers, $body);
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $res = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_errno($ch);
    curl_close($ch);
    return [$err ? 0 : $status, (string) $res];
}

function b64url($s)
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

// Signed JWT for the token request (RS256)
function gsc_jwt($key, $now = null)
{
    $now = $now ?: time();
    $head = b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claims = b64url(json_encode(['iss' => $key['client_email'], 'scope' => GSC_SCOPE, 'aud' => ($key['token_uri'] ?? '') ?: GSC_TOKEN_URL,
        'iat' => $now, 'exp' => $now + 3600]));
    $sig = '';
    $pk = @openssl_pkey_get_private((string) ($key['private_key'] ?? ''));
    if (!$pk || !openssl_sign($head . '.' . $claims, $sig, $pk, OPENSSL_ALGO_SHA256)) {
        throw new GscError('The stored key could not be read. Connect again with a new key file.');
    }
    return $head . '.' . $claims . '.' . b64url($sig);
}

class GscError extends Exception
{
}

// Plain-language message for an API failure (never the raw error)
function gsc_friendly($status, $body, $stage)
{
    $j = json_decode((string) $body, true);
    $reason = strtolower((string) ($j['error']['status'] ?? ($j['error'] ?? '')));
    if ($status === 0) {
        return 'Google could not be reached from the server. Try again in a few minutes.';
    }
    if ($stage === 'token') {
        if (strpos($reason, 'invalid_grant') !== false) {
            return 'Google refused the key. It may have been deleted, or the server clock is wrong. Create a new key and connect again.';
        }
        return 'Google did not accept the service-account key. Check that the key is current and the Search Console API is enabled in that Google Cloud project.';
    }
    if ($status === 403) {
        if (strpos((string) $body, 'has not been used') !== false || strpos((string) $body, 'disabled') !== false) {
            return 'The Google Search Console API is switched off for this Google Cloud project. Turn it on (APIs & Services → Library → Google Search Console API), then test again.';
        }
        return 'The service account has no access to this property. In Search Console, open Settings → Users and permissions and add the service-account email as a user.';
    }
    if ($status === 404 || $status === 400) {
        return 'Search Console does not know this property. Check the address and type (domain property or URL prefix) exactly as it appears in Search Console.';
    }
    if ($status === 429) {
        return 'Google is limiting requests right now. Try again later.';
    }
    return 'Search Console did not answer as expected. Try again later.';
}

function gsc_token($key)
{
    $cached = cache_get('gsc:token:' . md5($key['client_email']));
    if ($cached) {
        return $cached;
    }
    [$status, $body] = gsc_http('POST', ($key['token_uri'] ?? '') ?: GSC_TOKEN_URL, ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => gsc_jwt($key)]));
    $j = json_decode($body, true);
    if ($status !== 200 || empty($j['access_token'])) {
        throw new GscError(gsc_friendly($status, $body, 'token'));
    }
    cache_set('gsc:token:' . md5($key['client_email']), $j['access_token'], max(60, (int) ($j['expires_in'] ?? 3600) - 120));
    return $j['access_token'];
}

function gsc_query($property, $body, $key = null)
{
    $key = $key ?: gsc_key();
    if (!$key) {
        throw new GscError('Search Console is not connected yet.');
    }
    $token = gsc_token($key);
    [$status, $res] = gsc_http('POST', GSC_API . 'sites/' . rawurlencode($property) . '/searchAnalytics/query',
        ['Authorization: Bearer ' . $token, 'Content-Type: application/json'], json_encode($body));
    if ($status !== 200) {
        throw new GscError(gsc_friendly($status, $res, 'query'));
    }
    $j = json_decode($res, true);
    return isset($j['rows']) && is_array($j['rows']) ? $j['rows'] : [];
}

// Connection test: lists the property; returns '' when fine, or a friendly message
function gsc_test($property, $key)
{
    try {
        $end = site_now()->modify('-' . GSC_DATA_LAG_DAYS . ' days')->format('Y-m-d');
        gsc_query($property, ['startDate' => $end, 'endDate' => $end, 'rowLimit' => 1], $key);
        return '';
    } catch (GscError $ex) {
        return $ex->getMessage();
    }
}

// ---------------------------------------------------------------- report (cached)
// $days: 7 | 28 | 90. Returns totals now/before, top 100 queries, top pages.
function gsc_report($days)
{
    $property = gsc_property();
    $ck = 'gsc:report:' . md5($property) . ':' . (int) $days;
    if (($hit = cache_get($ck)) !== null) {
        $hit['cached'] = true;
        return $hit;
    }
    $end = site_now()->modify('-' . GSC_DATA_LAG_DAYS . ' days');
    $start = $end->modify('-' . ((int) $days - 1) . ' days');
    $pend = $start->modify('-1 day');
    $pstart = $pend->modify('-' . ((int) $days - 1) . ' days');
    $range = function ($a, $b) { return ['startDate' => $a->format('Y-m-d'), 'endDate' => $b->format('Y-m-d')]; };
    $totals = function ($rows) {
        $r = $rows[0] ?? [];
        return ['clicks' => (int) ($r['clicks'] ?? 0), 'impressions' => (int) ($r['impressions'] ?? 0),
            'ctr' => (float) ($r['ctr'] ?? 0), 'position' => (float) ($r['position'] ?? 0)];
    };
    $now = $totals(gsc_query($property, $range($start, $end)));
    $before = $totals(gsc_query($property, $range($pstart, $pend)));
    $queries = gsc_query($property, $range($start, $end) + ['dimensions' => ['query'], 'rowLimit' => 100]);
    $pages = gsc_query($property, $range($start, $end) + ['dimensions' => ['page'], 'rowLimit' => 50]);
    $out = ['from' => $start->format('Y-m-d'), 'to' => $end->format('Y-m-d'), 'now' => $now, 'before' => $before,
        'queries' => array_map('gsc_row', $queries), 'pages' => array_map('gsc_row', $pages), 'fetched' => site_now()->format('Y-m-d H:i')];
    cache_set($ck, $out, GSC_CACHE_SECONDS);
    $out['cached'] = false;
    return $out;
}

function gsc_row($r)
{
    return ['key' => (string) ($r['keys'][0] ?? ''), 'clicks' => (int) ($r['clicks'] ?? 0), 'impressions' => (int) ($r['impressions'] ?? 0),
        'ctr' => (float) ($r['ctr'] ?? 0), 'position' => (float) ($r['position'] ?? 0)];
}
