<?php
// Disclaimer popup: "I Agree" lasts CONSENT_HOURS (8), then the popup must come back
require_once __DIR__ . '/../../include/consent.php';
t_section('Disclaimer consent');
$IP = '203.0.113.70';
$wipe = function () use ($IP) { t_forget_ips([$IP]); };
$wipe();
t_cleanup($wipe);
t_setting('client_ip_header', 'HTTP_X_FORWARDED_FOR');
t_setting('popup_enabled', '1');
$origin = 'Origin: ' . preg_replace('~^(https?://[^/]+).*$~', '$1', TEST_BASE);
$head = ['X-Forwarded-For: ' . $IP, $origin];
$asked = function ($jar) use ($head) {
    return strpos(t_http('about.php', ['headers' => $head, 'cookies' => $jar])['body'], 'data-consent-required="1"') !== false;
};
$move = function ($minutes) use ($IP) {   // pretend the visitor agreed this many minutes ago
    db()->prepare('UPDATE consent_logs SET consented_at = consented_at - INTERVAL ? MINUTE, expires_at = expires_at - INTERVAL ? MINUTE WHERE ip = ?')
        ->execute([$minutes, $minutes, $IP]);
};
t_eq(CONSENT_HOURS, 8, 'consent is set to 8 hours');
$jar = t_http('about.php', ['headers' => $head])['cookies'];
t_ok($asked($jar), 'a new visitor is asked');
$r = json_decode(t_http('consent/agree.php', ['headers' => $head, 'cookies' => $jar, 'post' => ['page' => 'about.php', 'lang' => 'en']])['body'], true);
t_ok(!empty($r['ok']) && $r['remaining'] === 8 * 3600, '“I Agree” is valid for exactly 8 hours');
t_ok(!$asked($jar), 'right after agreeing, other pages do not ask');
$move(7 * 60 + 59);
t_ok(!$asked($jar), '7 h 59 min later: still not asked');
$move(2);
t_ok($asked($jar), '8 h 1 min later: the popup is shown again');
$st = json_decode(t_http('consent/status.php', ['headers' => $head, 'cookies' => $jar])['body'], true);
t_eq($st['valid'] ?? null, false, 'a page left open is told the consent has run out');
