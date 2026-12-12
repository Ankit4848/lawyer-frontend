<?php
// ==================== redirects (admin → Search → Redirects)
// redirect_apply() runs for every PHP request, right after the firewall (include/config.php), before
// any page code. Rules: from_path → to_path with 301 (moved), 302 (temporary) or 410 (gone).
// Paths are relative to the site folder, e.g. "old-fees.php" or "blog/old-post"; a rule can be a
// regular expression (to_path may use $1, $2 …). Chains are followed on the server so the visitor
// gets ONE hop; a loop is never followed. www.<domain> → <domain> is part of the same single hop.
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/visitor.php';

define('REDIRECT_MAX_HOPS', 10);

function redirects_ready()
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    if (get_setting('redirects_schema') === '1') {
        return $ok = true;
    }
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `redirects` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `from_path` varchar(255) NOT NULL,
  `to_path` varchar(500) NOT NULL DEFAULT '',
  `code` smallint(5) UNSIGNED NOT NULL DEFAULT 301,
  `is_regex` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_hit` datetime DEFAULT NULL,
  `note` varchar(120) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `from_path` (`from_path`(191)),
  KEY `active` (`active`, `is_regex`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        set_setting('redirects_schema', '1');
        return $ok = true;
    } catch (PDOException $ex) {
        error_log('Redirects table unavailable: ' . $ex->getMessage());
        return $ok = false;
    }
}

// "/lawyer/old-page.php?x=1" → "old-page.php" (relative to the site folder, no query, no leading slash)
function redirect_rel_path($uri)
{
    $path = rawurldecode((string) parse_url((string) $uri, PHP_URL_PATH));
    $base = site_base_path();
    if ($base !== '/' && stripos($path, $base) === 0) {
        $path = substr($path, strlen($base));
    } elseif ($base !== '/' && rtrim($path, '/') . '/' === $base) {
        $path = '';
    }
    return ltrim($path, '/');
}

// Cleans what an admin typed: "/old page.php" → "old page.php"; full URLs of this site are made relative
function redirect_clean_from($value)
{
    $v = trim((string) $value);
    if (preg_match('~^https?://~i', $v)) {
        $v = (string) parse_url($v, PHP_URL_PATH);
        $base = site_base_path();
        if ($base !== '/' && stripos($v, $base) === 0) {
            $v = substr($v, strlen($base));
        }
    }
    $v = preg_replace('~[\x00-\x1F\x7F]~', '', $v);
    return mb_substr(ltrim($v, '/'), 0, 255);
}

function redirect_clean_to($value)
{
    $v = trim((string) $value);
    if (preg_match('~^https?://[^\s<>"]+$~i', $v)) {
        return mb_substr($v, 0, 500);
    }
    $v = preg_replace('~[\x00-\x1F\x7F\s<>"]~', '', $v);
    return mb_substr(ltrim($v, '/'), 0, 500);
}

// All active rules (optionally a different list, e.g. with a rule being edited)
function redirect_rules()
{
    if (!redirects_ready()) {
        return [];
    }
    return db()->query('SELECT * FROM redirects WHERE active = 1 ORDER BY is_regex, id')->fetchAll();
}

// The rule matching a path: [rule, target] or null. Exact rules win over patterns.
function redirect_match($path, $rules)
{
    $variants = array_unique([$path, rtrim($path, '/'), $path === '' ? '/' : $path]);
    foreach ($rules as $r) {
        if (!$r['is_regex'] && in_array(strtolower($r['from_path']), array_map('strtolower', $variants), true)) {
            return [$r, $r['to_path']];
        }
    }
    foreach ($rules as $r) {
        if ($r['is_regex']) {
            $re = '~^' . str_replace('~', '\~', $r['from_path']) . '$~i';
            if (@preg_match($re, $path, $m)) {
                $to = preg_replace_callback('~\$(\d)~', function ($x) use ($m) { return $m[(int) $x[1]] ?? ''; }, $r['to_path']);
                return [$r, $to];
            }
        }
    }
    return null;
}

// Follows a path through the rules. Returns ['code', 'to', 'hops', 'loop', 'rules' => ids] or null when nothing matches.
function redirect_resolve($path, $rules = null)
{
    $rules = $rules === null ? redirect_rules() : $rules;
    $first = redirect_match($path, $rules);
    if (!$first) {
        return null;
    }
    [$rule, $to] = $first;
    $out = ['code' => (int) $rule['code'], 'to' => $to, 'hops' => 1, 'loop' => false, 'rules' => [(int) $rule['id']]];
    if ($out['code'] === 410) {
        return $out;
    }
    $seen = [strtolower(rtrim($path, '/')) => true];
    while (!preg_match('~^https?://~i', $out['to']) && $out['hops'] < REDIRECT_MAX_HOPS) {
        $next_path = ltrim((string) parse_url($out['to'], PHP_URL_PATH), '/');
        if (isset($seen[strtolower(rtrim($next_path, '/'))])) {
            $out['loop'] = true;
            return $out;
        }
        $seen[strtolower(rtrim($next_path, '/'))] = true;
        $next = redirect_match($next_path, $rules);
        if (!$next) {
            break;
        }
        [$r2, $to2] = $next;
        $out['hops']++;
        $out['rules'][] = (int) $r2['id'];
        if ((int) $r2['code'] === 410) {
            $out['code'] = 410;
            $out['to'] = '';
            return $out;
        }
        if ((int) $r2['code'] === 302) {
            $out['code'] = 302;   // any temporary step makes the whole jump temporary
        }
        $out['to'] = $to2;
    }
    if ($out['hops'] >= REDIRECT_MAX_HOPS) {
        $out['loop'] = true;
    }
    return $out;
}

function redirect_request_origin()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return [$https ? 'https' : 'http', $host];
}

// ---------------------------------------------------------------- the hook (every request)
function redirect_apply()
{
    static $done = false;
    if ($done || PHP_SAPI === 'cli') {
        return;
    }
    $done = true;
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        return;
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = redirect_rel_path($uri);
    if (preg_match('~^(admin|consent|captcha|enquiry|chat|include|tools|content)/~', $path)) {
        return;
    }
    [$scheme, $host] = redirect_request_origin();
    $bare = preg_replace('~^www\.~', '', $host);
    $www = $bare !== $host;
    try {
        $res = redirects_ready() ? redirect_resolve($path) : null;
    } catch (Throwable $ex) {
        error_log('Redirect lookup failed: ' . $ex->getMessage());
        $res = null;
    }
    if ($res && $res['loop']) {
        error_log('Redirect loop ignored for ' . $path);
        $res = null;
    }
    if (!$res && !$www) {
        return;
    }
    if ($res) {
        try {
            $in = implode(',', array_map('intval', $res['rules']));
            db()->exec("UPDATE redirects SET hits = hits + 1, last_hit = '" . site_dt(site_now()) . "' WHERE id IN ($in)");
        } catch (PDOException $ex) {
        }
        if ($res['code'] === 410) {
            http_response_code(410);
            header('X-Robots-Tag: noindex');
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
                . '<title>Page removed</title><body style="font-family:system-ui,sans-serif;max-width:560px;margin:60px auto;padding:0 18px;line-height:1.6">'
                . '<h1 style="font-size:1.6rem">This page has been removed</h1><p>It is no longer available on this website.</p>'
                . '<p><a href="' . e(site_base_path()) . '">Go to the home page</a></p></body>';
            exit;
        }
        $to = $res['to'];
        $query = (string) parse_url($uri, PHP_URL_QUERY);
        if (!preg_match('~^https?://~i', $to)) {
            $to = $scheme . '://' . $bare . site_base_path() . $to;
            if ($query !== '' && strpos($to, '?') === false) {
                $to .= '?' . $query;   // keep tracking parameters and the like
            }
        }
        $code = $res['code'];
    } else {
        // only the www hop
        $to = $scheme . '://' . $bare . $uri;
        $code = 301;
    }
    header('Location: ' . $to, true, $code === 302 ? 302 : 301);
    header('Cache-Control: ' . ($code === 302 ? 'no-store' : 'public, max-age=3600'));
    exit;
}

// For the admin pages: which rules form chains (target is another rule's source) or loops
function redirect_problems($rules = null)
{
    $rules = $rules === null ? redirect_rules() : $rules;
    $out = [];
    foreach ($rules as $r) {
        if ($r['is_regex'] || (int) $r['code'] === 410) {
            continue;
        }
        $res = redirect_resolve($r['from_path'], $rules);
        if ($res && $res['loop']) {
            $out[(int) $r['id']] = ['loop', $res];
        } elseif ($res && $res['hops'] > 1) {
            $out[(int) $r['id']] = ['chain', $res];
        }
    }
    return $out;
}

// For admin → Redirects. Validates and saves one rule. Returns [ok, message].
function redirect_save_rule($id, $in)
{
    $from = redirect_clean_from($in['from_path'] ?? '');
    $to = redirect_clean_to($in['to_path'] ?? '');
    $code = (int) ($in['code'] ?? 301);
    $regex = !empty($in['is_regex']) ? 1 : 0;
    $active = array_key_exists('active', $in) ? (!empty($in['active']) ? 1 : 0) : 1;
    $note = mb_substr(trim((string) ($in['note'] ?? '')), 0, 120);
    if (!in_array($code, [301, 302, 410], true)) {
        $code = 301;
    }
    if ($from === '') {
        return [false, 'Enter the old address (the part after the site address, e.g. old-page.php).'];
    }
    if ($regex && @preg_match('~^' . str_replace('~', '\~', $from) . '$~i', '') === false) {
        return [false, 'The pattern “' . $from . '” is not a valid regular expression.'];
    }
    if ($code !== 410 && $to === '') {
        return [false, 'Enter where the old address should go, or choose “Gone (410)”.'];
    }
    if ($code === 410) {
        $to = '';
    }
    if (!$regex && $code !== 410 && strtolower(rtrim($from, '/')) === strtolower(rtrim((string) parse_url($to, PHP_URL_PATH), '/'))
        && !preg_match('~^https?://~i', $to)) {
        return [false, 'A rule cannot send an address to itself.'];
    }
    $dup = db()->prepare('SELECT id FROM redirects WHERE from_path = ? AND id <> ?');
    $dup->execute([$from, (int) $id]);
    if ($dup->fetchColumn()) {
        return [false, 'There is already a rule for “' . $from . '”. Edit that one instead.'];
    }
    // loop check with the rule as it would be saved
    $rules = array_values(array_filter(redirect_rules(), function ($r) use ($id) { return (int) $r['id'] !== (int) $id; }));
    $candidate = ['id' => $id ?: 999999999, 'from_path' => $from, 'to_path' => $to, 'code' => $code, 'is_regex' => $regex, 'active' => 1];
    $warn = '';
    if ($active && !$regex && $code !== 410) {
        $test = array_merge([$candidate], $rules);
        $res = redirect_resolve($from, $test);
        if ($res && $res['loop']) {
            return [false, 'This rule would create a loop (the addresses keep sending people back to each other). Nothing was saved.'];
        }
        if ($res && $res['hops'] > 1) {
            $warn = ' Note: it is part of a chain of ' . $res['hops'] . ' rules; visitors still get one jump to the final page, but consider pointing it straight at the final address.';
        }
        // does it turn an existing rule into a loop?
        foreach ($rules as $r) {
            $before = redirect_resolve($r['from_path'], $rules);
            if (!$r['is_regex'] && !($before && $before['loop']) && ($x = redirect_resolve($r['from_path'], $test)) && $x['loop']) {
                return [false, 'This rule would create a loop with the rule for “' . $r['from_path'] . '”. Nothing was saved.'];
            }
        }
    }
    if ($id) {
        db()->prepare('UPDATE redirects SET from_path = ?, to_path = ?, code = ?, is_regex = ?, active = ?, note = ? WHERE id = ?')
            ->execute([$from, $to, $code, $regex, $active, $note, (int) $id]);
    } else {
        db()->prepare('INSERT INTO redirects (from_path, to_path, code, is_regex, active, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$from, $to, $code, $regex, $active, $note, site_dt(site_now())]);
    }
    // the dead link this rule fixes leaves the lists (admin → Website → Dead links)
    $fixed = 0;
    try {
        if ($regex) {
            foreach (db()->query('SELECT id, path FROM site_not_found') as $d) {
                if (@preg_match('~^' . str_replace('~', '\~', $from) . '$~i', $d['path'])) {
                    db()->prepare('DELETE FROM site_not_found WHERE id = ?')->execute([$d['id']]);
                    $fixed++;
                }
            }
        } else {
            $s = db()->prepare('DELETE FROM site_not_found WHERE path IN (?, ?)');
            $s->execute([$from, rtrim($from, '/')]);
            $fixed = $s->rowCount();
        }
    } catch (PDOException $ex) {
    }
    return [true, ($id ? 'Rule saved.' : 'Rule added.') . ($fixed ? ' The matching dead link was removed from the list.' : '') . $warn];
}

define('REDIRECTS_READY', true);
run_request_gates();   // include/config.php: runs once all three files are loaded
