<?php
require_once __DIR__ . '/config.php';

// ==================== site settings (settings table, managed from admin/settings.php)

// Value of a setting, or $default if it is missing or the database is unavailable
function get_setting($key, $default = '')
{
    $cache = &settings_cache();
    return isset($cache[$key]) && $cache[$key] !== '' ? $cache[$key] : $default;
}

// All settings, read once per request; set_setting() keeps this copy up to date
function &settings_cache()
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (PDOException $ex) {
            error_log('Settings query failed: ' . $ex->getMessage());
        }
    }
    return $cache;
}

function set_setting($key, $value)
{
    db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')
        ->execute([$key, $value]);
    $cache = &settings_cache();
    $cache[$key] = (string) $value;
}

// ==================== WhatsApp — the ONE number every WhatsApp button and form uses
// (+91 84601 23124). Admin → Site Settings can change it later; when empty, this is used.
define('WHATSAPP_NUMBER_DEFAULT', '918460123124');
define('WHATSAPP_NUMBER_RESET_FLAG', 'whatsapp_number_set_20261211');

// Digits only, with country code, e.g. "918460123124"
function whatsapp_number()
{
    static $number = null;
    if ($number !== null) {
        return $number;
    }
    // One-time switch: older installs saved other numbers in Site Settings. The first page
    // load after this update replaces them with +91 84601 23124 (later admin edits are kept).
    if (get_setting(WHATSAPP_NUMBER_RESET_FLAG) !== '1') {
        try {
            set_setting('whatsapp_number', WHATSAPP_NUMBER_DEFAULT);
            set_setting(WHATSAPP_NUMBER_RESET_FLAG, '1');
        } catch (PDOException $ex) {
            error_log('WhatsApp number update failed: ' . $ex->getMessage());
        }
        return $number = WHATSAPP_NUMBER_DEFAULT;
    }
    $saved = preg_replace('/\D+/', '', get_setting('whatsapp_number'));
    return $number = (strlen($saved) >= 11 ? $saved : WHATSAPP_NUMBER_DEFAULT);
}

// "+91 84601 23124"
function whatsapp_number_display()
{
    $n = whatsapp_number();
    if (strlen($n) === 12 && substr($n, 0, 2) === '91') {
        return '+91 ' . substr($n, 2, 5) . ' ' . substr($n, 7);
    }
    return '+' . $n;
}

// Chat link to the WhatsApp number, optionally with a pre-filled message
function whatsapp_chat_url($message = '')
{
    return 'https://api.whatsapp.com/send?phone=' . whatsapp_number()
        . ($message !== '' ? '&text=' . rawurlencode($message) : '');
}

// Kept for older callers (practice-area cards)
function whatsapp_enquiry_url($message)
{
    return whatsapp_chat_url($message);
}
