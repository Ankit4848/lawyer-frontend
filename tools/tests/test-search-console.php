<?php
// Phase 4: Search Console connection (no real Google calls: a test key and a fake transport)
require_once __DIR__ . '/../../include/search-console.php';
t_section('Search Console');
$old_key = get_setting('gsc_key');
$old_prop = get_setting('gsc_property');
t_cleanup(function () use ($old_key, $old_prop) {
    set_setting('gsc_key', $old_key);
    set_setting('gsc_property', $old_prop);
    cache_clear('gsc:');
    unset($GLOBALS['gsc_transport']);
});

// Windows PHP builds need to be told where openssl.cnf is to make a key
$cnf = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
foreach ([dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf', getenv('OPENSSL_CONF')] as $c) {
    if ($c && is_file($c)) {
        $cnf['config'] = $c;
        break;
    }
}
$pk = openssl_pkey_new($cnf);
openssl_pkey_export($pk, $pem, null, $cnf);
$pub = openssl_pkey_get_details($pk)['key'];
$json = json_encode(['type' => 'service_account', 'project_id' => 'zz-test', 'client_email' => 'zz-test@zz-test.iam.gserviceaccount.com',
    'private_key' => $pem, 'token_uri' => 'https://oauth2.googleapis.com/token']);

[$k, $err] = gsc_parse_key('not json');
t_ok($k === null && $err !== '', 'a broken key file is refused with a plain message');
[$k, $err] = gsc_parse_key(json_encode(['type' => 'authorized_user']));
t_ok($k === null && strpos($err, 'service_account') !== false, 'a key that is not a service account is refused');
[$key, $err] = gsc_parse_key($json);
t_ok(is_array($key) && $err === '', 'a service-account key is accepted');

$enc = secret_encrypt(json_encode($key));
t_ok(strpos($enc, 'PRIVATE KEY') === false && strpos($enc, 'zz-test@') === false, 'the stored key is encrypted (no readable key or email)');
t_eq(json_decode(secret_decrypt($enc), true)['client_email'] ?? '', $key['client_email'], 'it decrypts back to the same key');
t_eq(secret_decrypt(substr($enc, 0, -4) . 'AAAA'), null, 'a tampered value does not decrypt');

$jwt = gsc_jwt($key, 1700000000);
[$h, $c, $s] = explode('.', $jwt);
$claims = json_decode(base64_decode(strtr($c, '-_', '+/')), true);
$valid = openssl_verify($h . '.' . $c, base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4)), $pub, OPENSSL_ALGO_SHA256);
t_ok($valid === 1 && $claims['scope'] === GSC_SCOPE && $claims['iss'] === $key['client_email'] && $claims['exp'] === 1700003600,
    'the JWT is signed with the key (RS256) and asks for read-only Search Console access');

t_eq(gsc_normalise_property('https://www.Example.com/x', 'domain'), 'sc-domain:www.example.com', 'domain property is written as sc-domain:');
t_eq(gsc_normalise_property('https://example.com/lawyer', 'url'), 'https://example.com/lawyer/', 'URL-prefix property ends with /');
t_eq(gsc_normalise_property('not a site', 'url'), '', 'nonsense property is refused');

// fake Google
$calls = [];
$GLOBALS['gsc_transport'] = function ($method, $url, $headers, $body) use (&$calls) {
    $calls[] = $url;
    if (strpos($url, 'oauth2') !== false) {
        return [200, json_encode(['access_token' => 'tok', 'expires_in' => 3600])];
    }
    $b = json_decode($body, true);
    if (!empty($b['dimensions']) && $b['dimensions'][0] === 'query') {
        return [200, json_encode(['rows' => [['keys' => ['advocate in surat'], 'clicks' => 12, 'impressions' => 300, 'ctr' => 0.04, 'position' => 6.2],
            ['keys' => ['cheque bounce notice <script>'], 'clicks' => 3, 'impressions' => 90, 'ctr' => 0.033, 'position' => 11.4]]])];
    }
    if (!empty($b['dimensions'])) {
        return [200, json_encode(['rows' => [['keys' => ['https://example.com/contact.php'], 'clicks' => 9, 'impressions' => 120, 'ctr' => 0.075, 'position' => 4.1]]])];
    }
    $recent = $b['startDate'] > site_now()->modify('-40 days')->format('Y-m-d');
    return [200, json_encode(['rows' => [['clicks' => $recent ? 40 : 20, 'impressions' => 1000, 'ctr' => $recent ? 0.04 : 0.02, 'position' => $recent ? 8.0 : 9.5]]])];
};
cache_clear('gsc:');
set_setting('gsc_key', $enc);
set_setting('gsc_property', 'sc-domain:example.com');
t_eq(gsc_test('sc-domain:example.com', $key), '', 'connection test passes when Google answers');
$rep = gsc_report(28);
t_ok($rep['now']['clicks'] === 40 && $rep['before']['clicks'] === 20, 'clicks are compared with the previous 28 days');
t_eq(count($rep['queries']), 2, 'top searches are listed');
$n = count($calls);
$rep2 = gsc_report(28);
t_ok(count($calls) === $n && !empty($rep2['cached']), 'results are cached (no second call to Google)');
t_ok(strpos(implode(' ', $calls), rawurlencode('sc-domain:example.com')) !== false, 'the property is sent URL-encoded to the REST API');

$jar = t_admin_login();
$page = t_http('admin/search-console.php?days=28', ['cookies' => $jar]);
t_ok($page['status'] === 200 && strpos($page['body'], 'advocate in surat') !== false, 'the keywords page shows the searches');
t_ok(strpos($page['body'], 'cheque bounce notice &lt;script&gt;') !== false, 'search words are shown as text, not HTML');

// friendly errors, never raw API output
$fail = function ($status, $body, $stage = 'query') {
    $GLOBALS['gsc_transport'] = function ($m, $url) use ($status, $body, $stage) {
        if (strpos($url, 'oauth2') !== false) {
            return $stage === 'token' ? [$status, $body] : [200, json_encode(['access_token' => 'tok2', 'expires_in' => 3600])];
        }
        return [$status, $body];
    };
    cache_clear('gsc:');
    return gsc_test('sc-domain:example.com', $GLOBALS['__k']);
};
$GLOBALS['__k'] = $key;
$m = $fail(403, '{"error":{"code":403,"message":"Google Search Console API has not been used in project 123 before or it is disabled.","status":"PERMISSION_DENIED"}}');
t_ok(strpos($m, 'switched off') !== false && strpos($m, '{') === false && strpos($m, 'project 123') === false, 'API switched off → a plain instruction, no raw error');
$m = $fail(403, '{"error":{"code":403,"message":"User does not have sufficient permission for site","status":"PERMISSION_DENIED"}}');
t_ok(strpos($m, 'Users and permissions') !== false, 'no access → tells you to add the service account as a user');
$m = $fail(400, '{"error":"invalid_grant","error_description":"Invalid JWT Signature."}', 'token');
t_ok(strpos($m, 'refused the key') !== false && strpos($m, 'JWT') === false, 'a refused key → plain message');
$m = $fail(0, '', 'token');
t_ok(strpos($m, 'could not be reached') !== false, 'no connection → plain message');
unset($GLOBALS['gsc_transport']);
cache_clear('gsc:');
$m = gsc_test('sc-domain:example.com', ['client_email' => 'x@y.iam.gserviceaccount.com', 'private_key' => 'broken']);
t_ok(strpos($m, 'could not be read') !== false, 'a damaged stored key → plain message, no PHP warnings');
