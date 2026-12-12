<?php
require_once __DIR__ . '/../../include/practice-data.php';
require_once __DIR__ . '/../../include/site.php';
require_once __DIR__ . '/../../include/visitor.php';
require_once __DIR__ . '/../../include/chat.php';

session_name('lawyer_admin');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// Stop early with a clear message if the database is not set up yet
try {
    db()->query('SELECT 1 FROM admins LIMIT 1');
} catch (PDOException $ex) {
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Database not ready</title>'
        . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 16px;line-height:1.6">'
        . '<h1>Database not ready</h1>'
        . '<p>The admin panel could not reach its database. Import <code>database/lawyer_db.sql</code> '
        . '(phpMyAdmin &rarr; Import) and check the settings in <code>include/config.php</code>.</p>'
        . '<p style="color:#888">' . e($ex->getMessage()) . '</p></body>';
    exit;
}

// ==================== auth
function is_logged_in()
{
    return !empty($_SESSION['admin_id']);
}

function require_login()
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
    // mark this browser as staff so the public site does not count it (refreshed hourly)
    if (!staff_request() || empty($_SESSION['staff_marked']) || $_SESSION['staff_marked'] < time() - 3600) {
        staff_mark($_SESSION['admin_id']);
        $_SESSION['staff_marked'] = time();
    }
    staff_touch($_SESSION['admin_id']);   // live-chat presence (at most one write a minute)
}

function admin_count()
{
    return (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
}

// ==================== CSRF
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verify_csrf()
{
    $sent = isset($_POST['csrf']) ? (string) $_POST['csrf'] : '';
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your session has expired. Go back, refresh the page and try again.');
    }
}

// ==================== flash messages + helpers
function flash($type, $message)
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes()
{
    $messages = isset($_SESSION['flash']) ? $_SESSION['flash'] : [];
    unset($_SESSION['flash']);
    return $messages;
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function str_len($text)
{
    return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
}

// URL-safe slug, unique across practice categories ($exclude_id: the category being edited)
function unique_category_slug($name, $exclude_id = 0)
{
    $base = substr(practice_slug($name), 0, 80);
    $stmt = db()->prepare('SELECT COUNT(*) FROM practice_categories WHERE slug = ? AND id <> ?');
    $slug = $base;
    for ($n = 2; ; $n++) {
        $stmt->execute([$slug, $exclude_id]);
        if (!(int) $stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $base . '-' . $n;
    }
}
