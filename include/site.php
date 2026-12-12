<?php
// ==================== site-wide data managed from the admin panel
// (Site Settings, Navigation, Pages). Included by include/header.php.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/content.php';

define('NAV_MAX_TOP_ITEMS', 8);

// A site setting, with a sensible fallback when it has not been set
function site($key)
{
    static $defaults = [
        'brand_name' => 'Jay & Sonal',
        'brand_tagline' => 'Advocate & Legal Consultant',
        'copyright_name' => 'Adv. Tamakuwala',
        'call_number' => '84601 23124',
    ];
    // One-time switch: the "Call Now" buttons must dial 84601 23124. The first page load after
    // this update replaces the older saved number; later edits in admin → Site Settings are kept.
    if ($key === 'call_number' && get_setting('call_number_set_20261211') !== '1') {
        try {
            set_setting('call_number', $defaults['call_number']);
            set_setting('call_number_set_20261211', '1');
        } catch (PDOException $ex) {
            error_log('Call Now number update failed: ' . $ex->getMessage());
        }
    }
    if (isset(popup_hindi_defaults()[$key])) {
        return get_setting($key, popup_hindi_defaults()[$key]);
    }
    $value = get_setting($key, isset($defaults[$key]) ? $defaults[$key] : '');
    // a placeholder address (…@example.com) is treated as "not set", so it is never shown
    if ($key === 'email' && preg_match('~@example\.(com|org|net|in)$~i', trim($value))) {
        return '';
    }
    return $value;
}

// Hindi text of the disclaimer popup (its "हिन्दी" tab), used until it is edited in
// admin → Disclaimer Popup. A translation of the English popup text.
function popup_hindi_defaults()
{
    return [
        'popup_heading_hi' => 'अस्वीकरण एवं स्वीकृति',
        'popup_box_heading_hi' => 'केवल सूचना के उद्देश्य से',
        'popup_box_text_hi' => 'यह वेबसाइट पेशेवर कानूनी सेवाएँ प्राप्त करने के लिए कोई विज्ञापन, आग्रह या प्रलोभन नहीं है। इसे केवल इस प्रैक्टिस तथा उन विधि-क्षेत्रों के बारे में सामान्य जानकारी देने के उद्देश्य से तैयार किया गया है, जिनमें यह प्रैक्टिस कार्य करती है।',
        'popup_body_hi' => '<p>बार काउंसिल ऑफ़ इंडिया के नियमों के अनुसार, अधिवक्ताओं को कार्य के लिए आग्रह करने या अपनी सेवाओं का विज्ञापन करने की अनुमति नहीं है। नीचे <strong>"मैं सहमत हूँ"</strong> पर क्लिक करके उपयोगकर्ता निम्नलिखित बातों को स्वीकार करते हैं और उनकी पुष्टि करते हैं:</p>'
            . '<ul>'
            . '<li>इस वेबसाइट के माध्यम से कार्य प्राप्त करने के लिए इस कार्यालय या इसके किसी भी सदस्य की ओर से किसी भी प्रकार का कोई विज्ञापन, व्यक्तिगत संपर्क, आग्रह, आमंत्रण या प्रलोभन नहीं दिया गया है।</li>'
            . '<li>उपयोगकर्ता अपनी स्वयं की जानकारी और उपयोग के लिए इस प्रैक्टिस के बारे में अधिक जानकारी प्राप्त करना चाहते हैं।</li>'
            . '<li>इस प्रैक्टिस के बारे में जानकारी केवल उपयोगकर्ता के विशिष्ट अनुरोध पर प्रदान की जाती है, और इस वेबसाइट से डाउनलोड की गई कोई भी सामग्री पूर्णतः उपयोगकर्ता की अपनी इच्छा पर निर्भर है।</li>'
            . '<li>इस वेबसाइट के प्रसारण, प्राप्ति या उपयोग से कोई अधिवक्ता-मुवक्किल संबंध स्थापित नहीं होता है।</li>'
            . '</ul>'
            . '<p>हम आपकी जानकारी की सुरक्षा कैसे करते हैं, यह समझने के लिए कृपया हमारा पूर्ण <a href="disclaimer.php">कानूनी अस्वीकरण / उपयोग की शर्तें</a> और <a href="disclaimer.php#privacy">गोपनीयता नीति</a> पढ़ें।</p>',
        'popup_button_hi' => 'मैं सहमत हूँ',
    ];
}

// "95748 74946" -> "tel:+919574874946" (10-digit numbers get the +91 country code)
function tel_href($number)
{
    $digits = preg_replace('/\D+/', '', (string) $number);
    if ($digits === '') {
        return '';
    }
    return 'tel:+' . (strlen($digits) === 10 ? '91' . $digits : $digits);
}

// The advocates' numbers shown on the site: [['label' => ..., 'number' => ...], ...]
function site_phones()
{
    $phones = [];
    foreach ([1, 2] as $n) {
        $number = trim(site('phone_' . $n));
        if ($number !== '') {
            $phones[] = ['label' => trim(site('phone_' . $n . '_label')), 'number' => $number];
        }
    }
    return $phones;
}

// WhatsApp number, digits only (see whatsapp_number() in include/settings.php)
function site_whatsapp_number()
{
    return whatsapp_number();
}

// WhatsApp chat link (see whatsapp_chat_url() in include/settings.php)
function site_whatsapp_url($message = '')
{
    return whatsapp_chat_url($message);
}

// Social profiles that have a link set, in display order
function site_socials()
{
    $all = [
        'facebook_url' => 'Facebook',
        'instagram_url' => 'Instagram',
        'linkedin_url' => 'LinkedIn',
        'youtube_url' => 'YouTube',
        'twitter_url' => 'X (Twitter)',
    ];
    $out = [];
    foreach ($all as $key => $label) {
        $url = trim(site($key));
        if ($url !== '') {
            $out[$key] = ['label' => $label, 'url' => $url];
        }
    }
    return $out;
}

// ==================== navigation

// Pages built into the site that a menu item can point to
function builtin_pages()
{
    return [
        'index.php' => 'Home',
        'about.php' => 'About',
        'practice-areas.php' => 'Practice Areas',
        'team.php' => 'Our Team',
        'legal-awareness.php' => 'Legal Awareness',
        'testimonials.php' => 'Testimonials',
        'contact.php' => 'Contact Us',
        'consulting-form.php' => 'Consulting Form',
        'disclaimer.php' => 'Legal Disclaimer',
    ];
}

// Menu as a tree: top-level items, each with 'children'
function nav_tree($only_active = true)
{
    try {
        $rows = db()->query('SELECT * FROM nav_items' . ($only_active ? ' WHERE is_active = 1' : '')
            . ' ORDER BY sort_order ASC, id ASC')->fetchAll();
    } catch (PDOException $ex) {
        error_log('Navigation query failed: ' . $ex->getMessage());
        return [];
    }
    $top = [];
    $children = [];
    foreach ($rows as $row) {
        $row['children'] = [];
        if ($row['parent_id'] === null) {
            $top[$row['id']] = $row;
        } else {
            $children[$row['parent_id']][] = $row;
        }
    }
    foreach ($children as $parent => $list) {
        if (isset($top[$parent])) {
            $top[$parent]['children'] = $list;
        }
    }
    return array_values($top);
}

// Top-level items followed by dropdown children, for simple link lists (mobile menu, footer)
function nav_flat($tree)
{
    $flat = [];
    foreach ($tree as $item) {
        if ($item['children']) {
            foreach ($item['children'] as $child) {
                $flat[] = $child;
            }
        } elseif ($item['link_type'] !== 'none') {
            $flat[] = $item;
        }
    }
    return $flat;
}

function nav_href($item)
{
    switch ($item['link_type']) {
        case 'page':
            return $item['link_value'];
        case 'custom':
            return page_url($item['link_value']);
        case 'url':
            return $item['link_value'];
        default:
            return '#';
    }
}

function nav_is_active($item, $current_page)
{
    if ($item['children']) {
        foreach ($item['children'] as $child) {
            if (nav_is_active($child, $current_page)) {
                return true;
            }
        }
        return false;
    }
    if ($item['link_type'] === 'page') {
        return $item['link_value'] === $current_page
            || ($item['link_value'] === 'legal-awareness.php' && strpos($current_page, 'article-') === 0);
    }
    if ($item['link_type'] === 'custom') {
        return $current_page === 'page.php' && isset($_GET['slug']) && $_GET['slug'] === $item['link_value'];
    }
    return false;
}

function nav_target_attrs($item)
{
    return $item['new_tab'] ? ' target="_blank" rel="noopener"' : '';
}

// ==================== footer links (admin → Footer)

function footer_link_areas()
{
    return [
        'col2' => 'First links column (when not using the main menu)',
        'col3' => 'Second links column',
        'bottom' => 'Bottom bar',
    ];
}

// Links of one footer area, in order (active only unless $all)
function footer_links($area, $all = false)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT * FROM footer_links ORDER BY sort_order, id') as $row) {
                $cache[$row['area']][] = $row;
            }
        } catch (PDOException $ex) {
            error_log('Footer links query failed: ' . $ex->getMessage());
        }
    }
    $links = isset($cache[$area]) ? $cache[$area] : [];
    return $all ? $links : array_values(array_filter($links, function ($l) { return (int) $l['is_active'] === 1; }));
}

// Links for the first footer column: the main menu, or its own list
function footer_first_column_links($nav_flat)
{
    if (site('footer_col2_source') === 'custom') {
        return array_map(function ($l) {
            return ['label' => $l['label'], 'href' => $l['url'], 'new_tab' => (int) $l['new_tab']];
        }, footer_links('col2'));
    }
    return array_map(function ($item) {
        return ['label' => $item['label'], 'href' => nav_href($item), 'new_tab' => (int) $item['new_tab']];
    }, $nav_flat);
}

// Allowed link formats for footer links and section buttons
function is_valid_site_link($url)
{
    return (bool) preg_match('~^(https?://|mailto:|tel:|#|[a-z0-9._-]+\.php([?#].*)?$)~i', $url);
}

// ==================== custom page content

// Keeps only safe formatting from the admin editor: headings, paragraphs, lists,
// links, emphasis, quotes and tables. Scripts, styles and event attributes are removed.
function sanitize_rich_html($html)
{
    $html = trim((string) $html);
    if ($html === '') {
        return '';
    }
    $allowed = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [],
        'u' => [], 's' => [], 'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'a' => ['href', 'target'],
        'hr' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    ];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('root');
    if (!$root) {
        return '';
    }

    $clean = function (DOMNode $node) use (&$clean, $allowed, $doc) {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $child = $node->childNodes->item($i);
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math'], true)) {
                $node->removeChild($child);
                continue;
            }
            $clean($child);
            if (!isset($allowed[$tag])) {
                // unknown tag: keep its text/children, drop the tag itself
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                if (!in_array($name, $allowed[$tag], true)) {
                    $child->removeAttribute($attr->name);
                }
            }
            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if ($href !== '' && !preg_match('#^(https?:|mailto:|tel:|/|\#|[a-z0-9._-]+\.php)#i', $href)) {
                    $child->removeAttribute('href');
                }
                if ($child->getAttribute('target') === '_blank') {
                    $child->setAttribute('rel', 'noopener');
                } else {
                    $child->removeAttribute('target');
                }
            }
        }
    };
    $clean($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return trim($out);
}

// Working address of a generated file: "sitemap.xml" where .htaccess rules apply, else "sitemap.php"
function generated_file_url($name)
{
    return clean_urls_enabled() ? $name : preg_replace('~\.(xml|txt)$~', '.php', $name);
}

// Whether the server applies the .htaccess rewrite rules (it sets CLEAN_URLS)
function clean_urls_enabled()
{
    return !empty($_SERVER['CLEAN_URLS']) || !empty($_SERVER['REDIRECT_CLEAN_URLS']);
}

// Address of a custom page: "fees-and-appointments" -> "fees-and-appointments.php"
// (.htaccess sends it to page.php). On servers where .htaccess rewriting is not
// available the link is page.php?slug=… instead, which works everywhere.
function page_url($slug)
{
    return clean_urls_enabled() ? rawurlencode($slug) . '.php' : 'page.php?slug=' . rawurlencode($slug);
}

// Page addresses that already belong to a real file of the site (about, contact, …)
function page_slug_is_reserved($slug)
{
    return is_file(__DIR__ . '/../' . $slug . '.php')
        || in_array($slug, ['admin', 'include', 'assets', 'uploads', 'database', 'captcha', 'consent', 'content', 'tools'], true)
        || (function_exists('practice_area_slugs') && in_array($slug, practice_area_slugs(), true));
}

// sections added from admin → Page Content (render_custom_sections)
require_once __DIR__ . '/custom-sections.php';

// Custom page by slug (active only unless $any)
function get_page_by_slug($slug, $any = false)
{
    try {
        $stmt = db()->prepare('SELECT * FROM pages WHERE slug = ?' . ($any ? '' : ' AND is_active = 1'));
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    } catch (PDOException $ex) {
        error_log('Page query failed: ' . $ex->getMessage());
        return null;
    }
}
