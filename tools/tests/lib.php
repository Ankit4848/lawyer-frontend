<?php
// Tiny test helpers for this project (no framework). Command line only; tools/ is blocked from the web.
//   php tools/tests/run.php [base-url]      e.g. http://localhost/lawyer-frontend/
if (PHP_SAPI !== 'cli') {
    exit;
}
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$_SERVER['SCRIPT_NAME'] = '/tools/tests/' . basename(__FILE__);
require_once __DIR__ . '/../../include/analytics.php';

$GLOBALS['T'] = ['pass' => 0, 'fail' => 0, 'failures' => [], 'cleanup' => []];
define('TEST_BASE', rtrim($argv[1] ?? (getenv('TEST_BASE') ?: 'http://localhost/lawyer-frontend/'), '/') . '/');
// Documentation-only addresses (RFC 5737): never real visitors
define('TEST_IP_A', '203.0.113.10');
define('TEST_IP_B', '203.0.113.11');
define('TEST_IP_C', '198.51.100.20');
define('TEST_UA', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36');

function t_ok($cond, $name)
{
    if ($cond) {
        $GLOBALS['T']['pass']++;
        echo "  \033[32mPASS\033[0m $name\n";
    } else {
        $GLOBALS['T']['fail']++;
        $GLOBALS['T']['failures'][] = $name;
        echo "  \033[31mFAIL\033[0m $name\n";
    }
}

function t_eq($a, $b, $name)
{
    t_ok($a === $b, $name . ($a === $b ? '' : ' (got ' . var_export($a, true) . ', expected ' . var_export($b, true) . ')'));
}

function t_section($name)
{
    echo "\n$name\n";
}

function t_cleanup(callable $fn)
{
    $GLOBALS['T']['cleanup'][] = $fn;
}

function t_val($sql, $params = [])
{
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s->fetchColumn();
}

// HTTP request to the local site. Returns ['status', 'headers', 'body', 'cookies'].
function t_http($path, $opt = [])
{
    $ch = curl_init(TEST_BASE . ltrim($path, '/'));
    $headers = $opt['headers'] ?? [];
    if (!empty($opt['cookies'])) {
        $pairs = [];
        foreach ($opt['cookies'] as $k => $v) {
            $pairs[] = $k . '=' . $v;
        }
        $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => $opt['ua'] ?? TEST_UA,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if (isset($opt['referer'])) {
        curl_setopt($ch, CURLOPT_REFERER, $opt['referer']);
    }
    if (isset($opt['post'])) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($opt['post']) ? http_build_query($opt['post']) : $opt['post']);
    }
    if (isset($opt['method'])) {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $opt['method']);
    }
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $head = substr((string) $raw, 0, $hsize);
    $cookies = [];
    if (preg_match_all('/^Set-Cookie:\s*([^=;]+)=([^;]*)/mi', $head, $m, PREG_SET_ORDER)) {
        foreach ($m as $c) {
            $cookies[$c[1]] = $c[2];
        }
    }
    return ['status' => $status, 'headers' => $head, 'body' => substr((string) $raw, $hsize), 'cookies' => $cookies];
}

// Temporarily change a setting for the test run (restored at the end)
function t_setting($key, $value)
{
    $old = t_val('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);
    set_setting($key, $value);
    t_cleanup(function () use ($key, $old) {
        if ($old === false) {
            db()->prepare('DELETE FROM settings WHERE setting_key = ?')->execute([$key]);
        } else {
            set_setting($key, $old);
        }
    });
}

// Known place for a test address, so no real geo lookup is made
function t_place($ip, $city, $region, $country, $lat, $lon, $isp = 'Test ISP', $proxy = 0)
{
    ip_location_save($ip, ['city' => $city, 'region' => $region, 'country' => $country, 'country_code' => 'IN',
        'lat' => $lat, 'lon' => $lon, 'isp' => $isp, 'is_proxy' => $proxy, 'provider' => 'test'], site_dt(site_now()));
}

// Deletes everything the tests may have created for these addresses
function t_forget_ips($ips)
{
    $in = implode(',', array_fill(0, count($ips), '?'));
    foreach (['page_views' => 'ip', 'site_visitors' => 'ip', 'ip_locations' => 'ip', 'staff_ips' => 'ip', 'consent_logs' => 'ip'] as $t => $c) {
        try {
            db()->prepare("DELETE FROM `$t` WHERE `$c` IN ($in)")->execute($ips);
        } catch (PDOException $ex) {
        }
    }
    foreach ($GLOBALS['test_ip_tables'] ?? [] as $t => $c) {
        try {
            db()->prepare("DELETE FROM `$t` WHERE `$c` IN ($in)")->execute($ips);
        } catch (PDOException $ex) {
        }
    }
}

// Temporary admin account + signed-in cookies for page tests
function t_admin_login()
{
    static $jar = null;
    if ($jar !== null) {
        return $jar;
    }
    $user = 'zz_test_' . bin2hex(random_bytes(3));
    $pass = bin2hex(random_bytes(12));
    db()->prepare('INSERT INTO admins (username, password_hash, created_at) VALUES (?, ?, NOW())')
        ->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
    t_cleanup(function () use ($user) {
        db()->prepare('DELETE FROM admins WHERE username = ?')->execute([$user]);
    });
    $page = t_http('admin/login.php');
    preg_match('/name="csrf" value="([a-f0-9]+)"/', $page['body'], $m);
    $jar = $page['cookies'];
    $r = t_http('admin/login.php', ['cookies' => $jar, 'post' => ['csrf' => $m[1] ?? '', 'username' => $user, 'password' => $pass]]);
    $jar = array_merge($jar, $r['cookies']);
    return $jar;
}

function t_finish()
{
    foreach (array_reverse($GLOBALS['T']['cleanup']) as $fn) {
        try {
            $fn();
        } catch (Throwable $ex) {
            echo "  cleanup error: " . $ex->getMessage() . "\n";
        }
    }
    $T = $GLOBALS['T'];
    echo "\n" . ($T['fail'] ? "\033[31m" : "\033[32m") . $T['pass'] . ' passed, ' . $T['fail'] . " failed\033[0m\n";
    foreach ($T['failures'] as $f) {
        echo "  - $f\n";
    }
    exit($T['fail'] ? 1 : 0);
}
