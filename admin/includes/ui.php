<?php
// ==================== shared admin building blocks (lists, pagination, charts, live map)
// Used by the Website, Inbox, Search and Security pages so they all look and behave alike.

// Query-string value as a trimmed string
function q($key, $max = 120)
{
    return isset($_GET[$key]) && is_string($_GET[$key]) ? mb_substr(trim($_GET[$key]), 0, $max) : '';
}

function post_ids($key = 'ids')
{
    $ids = isset($_POST[$key]) && is_array($_POST[$key]) ? $_POST[$key] : [];
    return array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
}

function valid_day($v)
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $v, site_tz());
    return $d && $d->format('Y-m-d') === $v ? $d : null;
}

// Page numbers: ← 1 … 4 5 [6] 7 8 … 20 →   ($link: function(int $page): string)
function pager_html($page, $pages, $link, $total = null, $noun = 'items')
{
    if ($pages <= 1) {
        return $total !== null ? '<p class="pager pager--info muted">' . (int) $total . ' ' . e($noun) . '</p>' : '';
    }
    $out = '<nav class="pager" aria-label="Pages">';
    $out .= $page > 1 ? '<a class="pager__btn" href="' . e($link($page - 1)) . '" aria-label="Previous page">&larr;</a>' : '';
    $nums = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], function ($n) use ($pages) {
        return $n >= 1 && $n <= $pages;
    }));
    sort($nums);
    $prev = 0;
    foreach ($nums as $n) {
        if ($n - $prev > 1) {
            $out .= '<span class="pager__gap">…</span>';
        }
        $out .= $n === $page
            ? '<span class="pager__btn is-current" aria-current="page">' . $n . '</span>'
            : '<a class="pager__btn" href="' . e($link($n)) . '">' . $n . '</a>';
        $prev = $n;
    }
    $out .= $page < $pages ? '<a class="pager__btn" href="' . e($link($page + 1)) . '" aria-label="Next page">&rarr;</a>' : '';
    if ($total !== null) {
        $out .= '<span class="pager__total muted">' . (int) $total . ' ' . e($noun) . '</span>';
    }
    return $out . '</nav>';
}

// Change arrow against the previous period
function change_html($now, $before)
{
    $c = analytics_change($now, $before);
    if ($c['pct'] === null) {
        return $c['dir'] === 'up' ? '<span class="delta delta--up" title="None in the previous period">new</span>'
            : '<span class="delta delta--same">—</span>';
    }
    $arrow = $c['dir'] === 'up' ? '▲' : ($c['dir'] === 'down' ? '▼' : '•');
    return '<span class="delta delta--' . $c['dir'] . '" title="Compared with the previous period">'
        . $arrow . ' ' . abs($c['pct']) . '%</span>';
}

// Headline number tile. $href optional.
function stat_html($label, $value, $delta_html = '', $href = '', $alert = false)
{
    $tag = $href ? 'a' : 'div';
    return '<' . $tag . ' class="stat' . ($alert ? ' stat--alert' : '') . '"' . ($href ? ' href="' . e($href) . '"' : '') . '>'
        . '<span class="stat__num">' . e(number_format((int) $value)) . '</span>'
        . '<span class="stat__label">' . e($label) . ' ' . $delta_html . '</span></' . $tag . '>';
}

// Ranked list with proportional bars. $rows: [['label'=>, 'n'=>, 'pct'=>, 'href'=>?, 'sub'=>?], ...]
function bar_list_html($rows, $empty = 'Nothing yet.', $show_pct = true)
{
    if (!$rows) {
        return '<p class="empty empty--sm">' . e($empty) . '</p>';
    }
    $max = max(array_column($rows, 'n')) ?: 1;
    $out = '<ol class="bar-list">';
    foreach ($rows as $r) {
        $w = max(2, round($r['n'] / $max * 100));
        $label = e($r['label']);
        if (!empty($r['href'])) {
            $label = '<a href="' . e($r['href']) . '">' . $label . '</a>';
        }
        $out .= '<li><span class="bar-list__bar" style="width:' . $w . '%"></span>'
            . '<span class="bar-list__label">' . $label
            . (!empty($r['sub']) ? '<small>' . e($r['sub']) . '</small>' : '') . '</span>'
            . '<span class="bar-list__n">' . number_format($r['n'])
            . ($show_pct && isset($r['pct']) ? ' <small>' . (int) $r['pct'] . '%</small>' : '') . '</span></li>';
    }
    return $out . '</ol>';
}

// Single-series column chart with a hover/focus tooltip on every bar.
// $points: [['label' => 'Mon 9 Dec', 'value' => 12, 'tip' => '12 visitors · 30 pages'], ...]
function column_chart_html($points, $aria, $axis_every = 1)
{
    $max = max(array_merge([1], array_column($points, 'value')));
    $out = '<figure class="cols" role="img" aria-label="' . e($aria) . '"><div class="cols__plot">'
        . '<span class="cols__max">' . number_format($max) . '</span>';
    foreach ($points as $i => $p) {
        $h = $p['value'] > 0 ? max(2, round($p['value'] / $max * 100, 1)) : 0;
        $out .= '<span class="cols__col" tabindex="0" data-tip="' . e($p['tip']) . '">'
            . '<span class="cols__bar" style="height:' . $h . '%"></span></span>';
    }
    $out .= '</div><div class="cols__axis" aria-hidden="true">';
    foreach ($points as $i => $p) {
        $out .= '<span>' . ($i % $axis_every === 0 ? e($p['axis'] ?? $p['label']) : '') . '</span>';
    }
    return $out . '</div></figure>';
}

// Daily series → column chart points
function daily_points($daily, $metric = 'visitors')
{
    $pts = [];
    foreach ($daily as $d) {
        $dt = new DateTimeImmutable($d['day'], site_tz());
        $pts[] = ['label' => $dt->format('D j M'), 'axis' => $dt->format('j'), 'value' => $d[$metric],
            'tip' => $dt->format('D j M') . ': ' . $d['visitors'] . ' visitor' . ($d['visitors'] == 1 ? '' : 's')
                . ' · ' . $d['views'] . ' page' . ($d['views'] == 1 ? '' : 's')];
    }
    return $pts;
}

// Live map. JS (admin.js) draws the pins from the JSON and refreshes them from $feed.
function live_map_html($pins, $feed = '', $compact = false)
{
    $json = json_encode($pins, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<div class="live-map' . ($compact ? ' live-map--compact' : '') . '" data-live-map'
        . ($feed !== '' ? ' data-feed="' . e($feed) . '"' : '') . '>'
        . '<div class="live-map__box">'
        . '<div class="live-map__land" aria-hidden="true"></div>'
        . '<div class="live-map__borders" aria-hidden="true"></div>'
        . '<div class="live-map__pins" role="list" aria-label="Visitors on the site now, by place"></div>'
        . '</div>'
        . '<p class="live-map__empty muted"' . ($pins ? ' hidden' : '') . '>Nobody with a known location is on the site right now.</p>'
        . '<script type="application/json" data-live-map-data>' . $json . '</script>'
        . '</div>';
}

// Source label for a page view
function source_label($source, $host = '')
{
    $labels = analytics_source_labels();
    $l = $labels[$source] ?? ucfirst((string) $source);
    return $host !== '' ? $l . ' · ' . $host : $l;
}

function when_label($datetime, $format = 'd M Y, h:i A')
{
    return (new DateTimeImmutable($datetime, site_tz()))->format($format);
}

// "5 min ago" for recent times, the date otherwise
function ago_label($datetime)
{
    $s = site_now()->getTimestamp() - (new DateTimeImmutable($datetime, site_tz()))->getTimestamp();
    if ($s < 60) {
        return 'just now';
    }
    if ($s < 3600) {
        return floor($s / 60) . ' min ago';
    }
    if ($s < 86400) {
        return floor($s / 3600) . ' h ago';
    }
    return when_label($datetime, 'd M, h:i A');
}

// Link to a page of the public site from admin
function site_page_href($path)
{
    return '../' . ($path === '/' ? '' : ltrim($path, '/'));
}

// Personal-data notice shown on every page that lists visitors
function personal_data_notice()
{
    return '<p class="notice-privacy">This page shows personal data (IP addresses, approximate locations and browsing). '
        . 'Use it only to run and protect the website. Records are deleted automatically after '
        . ANALYTICS_RETENTION_DAYS . ' days; you can delete a visitor at any time.</p>';
}

// Period switch 7 / 30 / 90 days
function period_switch_html($days, $link, $options = [7, 30, 90])
{
    $out = '<div class="seg" role="group" aria-label="Period">';
    foreach ($options as $d) {
        $out .= '<a class="seg__btn' . ($d === $days ? ' is-active' : '') . '" href="' . e($link($d)) . '"'
            . ($d === $days ? ' aria-current="true"' : '') . '>' . $d . ' days</a>';
    }
    return $out . '</div>';
}

function period_days()
{
    $d = (int) q('days');
    return in_array($d, [7, 30, 90], true) ? $d : 30;
}

// Everything the live map and the "here now" table need (also returned by analytics-api.php?a=live)
function live_payload()
{
    $online = analytics_online();
    $rows = [];
    foreach ($online as $r) {
        $rows[] = [
            'vid' => $r['visitor_id'],
            'ip' => $r['ip'],
            'vpn' => !empty($r['is_proxy']),
            'isp' => (string) $r['isp'],
            'device' => $r['device'],
            'browser' => $r['browser'],
            'os' => $r['os'],
            'place' => place_label($r) ?: 'Unknown',
            'path' => $r['path'],
            'title' => $r['title'],
            'from' => source_label($r['entry_source'], $r['entry_referrer']),
            'landing' => $r['landing'],
            'pages' => (int) $r['pages'],
            'on_page' => duration_label($r['on_page_seconds']),
            'on_site' => duration_label($r['on_site_seconds']),
            'in_app' => !empty($r['in_app']),
        ];
    }
    return ['count' => count($online), 'pins' => analytics_pins($online), 'rows' => $rows,
        'time' => site_now()->format('h:i:s A')];
}
