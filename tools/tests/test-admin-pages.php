<?php
// Every admin page opens for a signed-in admin (no PHP errors, no nested forms) and is refused for guests.
t_section('Admin pages');
$pages = [
    'website.php', 'website.php?days=7', 'website.php?days=90', 'visitors-live.php', 'visitors-live.php?tab=visits',
    'visitor-report.php', 'visitor-report.php?days=90&dead=hidden', 'visitors.php', 'visitors.php?type=returning',
    'consent-logs.php', 'blog.php', 'seo.php', 'settings.php', 'practice-areas.php',
];
foreach ($GLOBALS['extra_admin_pages'] ?? [] as $p) {
    $pages[] = $p;
}
foreach (glob(__DIR__ . '/../../admin/*.php') as $f) {
    // any new list page not in the list above is still checked
    $b = basename($f);
    if (!in_array($b, $pages, true) && !preg_match('~^(index|login|logout|setup|.*-form|.*-action|visitor|analytics-api|.*-api|enquiry|chat|content-edit)\.php$~', $b)) {
        $pages[] = $b;
    }
}
$jar = t_admin_login();
t_cleanup(function () { db()->exec("DELETE FROM staff_ips WHERE ip IN ('127.0.0.1', '::1')"); });
foreach (array_unique($pages) as $p) {
    $r = t_http('admin/' . $p, ['cookies' => $jar]);
    $err = preg_match('~(Fatal error|Warning|Notice|Deprecated|Parse error)</b>|Uncaught ~', $r['body']);
    $nested = 0;
    $depth = 0;
    if (preg_match_all('~<(/?)form\b~i', $r['body'], $m)) {
        foreach ($m[1] as $close) {
            $depth += $close === '/' ? -1 : 1;
            $nested = max($nested, $depth);
        }
    }
    t_ok($r['status'] === 200 && !$err && $nested <= 1, "admin/$p opens for an admin" . ($r['status'] !== 200 ? ' (status ' . $r['status'] . ')' : '')
        . ($err ? ' (PHP error in page)' : '') . ($nested > 1 ? ' (nested form)' : ''));
    $g = t_http('admin/' . $p);
    t_ok($g['status'] === 302 && stripos($g['headers'], 'login.php') !== false, "admin/$p is refused for guests");
}
$api = t_http('admin/analytics-api.php?a=count');
t_eq($api['status'], 401, 'the live feed refuses guests');
$api = t_http('admin/analytics-api.php?a=live', ['cookies' => $jar]);
$j = json_decode($api['body'], true);
t_ok($api['status'] === 200 && is_array($j) && isset($j['pins'], $j['rows']), 'the live feed answers admins with pins and rows');
