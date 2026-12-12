<?php
// ==================== editable page content (admin → Page Content)
// Page templates call cms('home.012') for a piece of text, cms_img('home.031') for an
// image path and cms_num('home.040') for a number. The original values live in
// include/content-registry.php; edits made in the admin are stored in `content_blocks`
// and take their place.
require_once __DIR__ . '/config.php';

function content_registry()
{
    static $registry = null;
    if ($registry === null) {
        $file = __DIR__ . '/content-registry.php';
        $registry = is_file($file) ? require $file : [];
    }
    return $registry;
}

// key => ['label', 'default', 'type', 'page', 'section']
function content_fields()
{
    static $fields = null;
    if ($fields === null) {
        $fields = [];
        foreach (content_registry() as $page_key => $page) {
            foreach ($page['sections'] as $section) {
                foreach ($section['fields'] as $key => $field) {
                    $fields[$key] = $field + ['page' => $page_key, 'section' => $section['name']];
                }
            }
        }
    }
    return $fields;
}

// Saved edits: key => value
function content_overrides()
{
    static $overrides = null;
    if ($overrides === null) {
        $overrides = [];
        try {
            foreach (db()->query('SELECT content_key, content_value FROM content_blocks') as $row) {
                $overrides[$row['content_key']] = $row['content_value'];
            }
        } catch (PDOException $ex) {
            error_log('Content query failed: ' . $ex->getMessage());
        }
    }
    return $overrides;
}

// Current value of a content key (edited value, or the original)
function cms_raw($key)
{
    $overrides = content_overrides();
    if (array_key_exists($key, $overrides)) {
        return $overrides[$key];
    }
    $fields = content_fields();
    return isset($fields[$key]) ? $fields[$key]['default'] : '';
}

// Text, escaped for HTML
function cms($key)
{
    return htmlspecialchars(cms_raw($key), ENT_QUOTES, 'UTF-8');
}

// Image path, escaped for an attribute
function cms_img($key)
{
    return htmlspecialchars(cms_raw($key), ENT_QUOTES, 'UTF-8');
}

// Whole number (counters)
function cms_num($key)
{
    return (int) cms_raw($key);
}
