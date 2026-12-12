<?php
// ==================== database
// Live server values. On a local computer, include/config.local.php (never uploaded)
// can set its own DB_* values first; anything it does not set falls back to these.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_PORT') || define('DB_PORT', 3306);
defined('DB_NAME') || define('DB_NAME', 'u154698182_iW79bppU6_lawyer');
defined('DB_USER') || define('DB_USER', 'u154698182_iW79bppU6_lawyer');
defined('DB_PASS') || define('DB_PASS', '9un~0XL%=KA6');

// Shared PDO connection
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

// HTML-escape shortcut
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// ==================== firewall: every PHP request passes this gate first (include/firewall.php)
if (PHP_SAPI !== 'cli') {
    require_once __DIR__ . '/firewall.php';
    firewall_gate();
}

// ==================== redirects: applied before any page code runs (include/redirects.php)
if (PHP_SAPI !== 'cli') {
    require_once __DIR__ . '/redirects.php';
    redirect_apply();
}
