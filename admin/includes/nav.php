<?php
// ==================== admin sidebar: groups, links and count badges
// Badges: red ("alert") = something to act on, grey ("info") = for information.
// A link is listed only once its page exists, so the menu never points at a missing page.

function admin_count_query($sql, $params = [])
{
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $ex) {
        return 0;   // table not created yet
    }
}

function admin_online_now()
{
    static $n = null;
    if ($n === null) {
        $n = admin_count_query('SELECT COUNT(DISTINCT visitor_id) FROM page_views WHERE created_at >= ?',
            [site_dt(site_now()->modify('-5 minutes'))]);
    }
    return $n;
}

function admin_nav_groups()
{
    $today = site_dt(site_now()->setTime(0, 0));
    $exists = function ($file) { return is_file(__DIR__ . '/../' . $file); };
    $badge = function ($n, $kind) { return $n > 0 ? [$n, $kind] : null; };

    $groups = [
        'Website' => [
            ['key' => 'website', 'href' => 'website.php', 'icon' => 'globe', 'label' => 'Dashboard'],
            ['key' => 'live', 'href' => 'visitors-live.php', 'icon' => 'person', 'label' => 'Live visitors',
                'badge' => $badge(admin_online_now(), 'info')],
            ['key' => 'report', 'href' => 'visitor-report.php', 'icon' => 'columns', 'label' => 'Visitor report'],
            ['key' => 'visitors', 'href' => 'visitors.php', 'icon' => 'idcard', 'label' => 'Who visited'],
        ],
        'Inbox' => [
            ['key' => 'enquiries', 'href' => 'enquiries.php', 'icon' => 'document', 'label' => 'Enquiries',
                'badge' => $badge(admin_count_query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'"), 'alert')],
            ['key' => 'chats', 'href' => 'chats.php', 'icon' => 'chat', 'label' => 'Live chat',
                'badge' => $badge(admin_count_query('SELECT COUNT(*) FROM chat_conversations WHERE unread_staff > 0'), 'alert')],
            ['key' => 'consent', 'href' => 'consent-logs.php', 'icon' => 'shield', 'label' => 'Consent logs'],
        ],
        'Chat setup' => [
            ['key' => 'chat-triggers', 'href' => 'chat-triggers.php', 'icon' => 'chat', 'label' => 'Opening messages'],
            ['key' => 'chat-replies', 'href' => 'chat-replies.php', 'icon' => 'arrows', 'label' => 'Automatic answers'],
            ['key' => 'chat-fields', 'href' => 'chat-fields.php', 'icon' => 'document', 'label' => 'Before-chat questions'],
            ['key' => 'chat-hours', 'href' => 'chat-settings.php', 'icon' => 'person', 'label' => 'Hours & messages'],
        ],
        'Search' => [
            ['key' => 'seo-health', 'href' => 'seo-health.php', 'icon' => 'scales', 'label' => 'SEO health'],
            ['key' => 'seo', 'href' => 'seo.php', 'icon' => 'globe', 'label' => 'Page titles & SEO'],
            ['key' => 'redirects', 'href' => 'redirects.php', 'icon' => 'arrows', 'label' => 'Redirects'],
            ['key' => 'gsc', 'href' => 'search-console.php', 'icon' => 'book', 'label' => 'Google keywords'],
        ],
        'Security' => [
            ['key' => 'security', 'href' => 'security.php', 'icon' => 'shield', 'label' => 'Security log',
                'badge' => $badge(admin_count_query('SELECT COUNT(*) FROM firewall_events WHERE created_at >= ? AND trusted = 0', [$today]), 'alert')],
            ['key' => 'blocked', 'href' => 'security-blocked.php', 'icon' => 'landmark', 'label' => 'Blocked addresses'],
            ['key' => 'allow', 'href' => 'security-allow.php', 'icon' => 'person', 'label' => 'Never blocked'],
        ],
        'Content' => [
            ['key' => 'navigation', 'href' => 'navigation.php', 'icon' => 'arrows', 'label' => 'Navigation'],
            ['key' => 'pages', 'href' => 'pages.php', 'icon' => 'document', 'label' => 'Pages'],
            ['key' => 'content', 'href' => 'content.php', 'icon' => 'book', 'label' => 'Page Content'],
            ['key' => 'footer', 'href' => 'footer-links.php', 'icon' => 'columns', 'label' => 'Footer'],
            ['key' => 'popup', 'href' => 'popup.php', 'icon' => 'shield', 'label' => 'Disclaimer Popup'],
            ['key' => 'blog', 'href' => 'blog.php', 'icon' => 'book', 'label' => 'Legal Awareness'],
            ['key' => 'categories', 'href' => 'categories.php', 'icon' => 'package', 'label' => 'Categories'],
            ['key' => 'practice', 'href' => 'practice-areas.php', 'icon' => 'columns', 'label' => 'Practice Areas'],
        ],
        'Settings' => [
            ['key' => 'settings', 'href' => 'settings.php', 'icon' => 'whatsapp', 'label' => 'Site Settings'],
            ['key' => 'account', 'href' => 'account.php', 'icon' => 'person', 'label' => 'My Account'],
            ['key' => '', 'href' => '../index.php', 'icon' => 'globe', 'label' => 'View Website', 'blank' => true],
        ],
    ];
    foreach ($groups as $g => $items) {
        $groups[$g] = array_values(array_filter($items, function ($it) use ($exists) {
            return !empty($it['blank']) || $exists($it['href']);
        }));
        if (!$groups[$g]) {
            unset($groups[$g]);
        }
    }
    return $groups;
}
