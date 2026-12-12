<?php
// ==================== enquiries (contact, consultation, home-page and practice-area forms)
// Each form still opens WhatsApp as before; a copy is now also kept here so nothing is lost and
// admin → Inbox → Enquiries can track what has been answered. Deleted after the retention period.
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/visitor.php';

define('ENQUIRY_KINDS', ['contact' => 'Contact form', 'consulting' => 'Consultation request', 'home' => 'Home page form', 'practice' => 'Practice area enquiry']);

function enquiries_ready()
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    if (get_setting('enquiries_schema') === '1') {
        return $ok = true;
    }
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS `enquiries` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kind` varchar(12) NOT NULL DEFAULT 'contact',
  `name` varchar(120) NOT NULL DEFAULT '',
  `phone` varchar(40) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL DEFAULT '',
  `subject` varchar(200) NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'new',
  `visitor_id` varchar(32) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `place` varchar(160) NOT NULL DEFAULT '',
  `page` varchar(255) NOT NULL DEFAULT '',
  `answered_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`, `created_at`),
  KEY `visitor` (`visitor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        set_setting('enquiries_schema', '1');
        return $ok = true;
    } catch (PDOException $ex) {
        error_log('Enquiries table unavailable: ' . $ex->getMessage());
        return $ok = false;
    }
}

$GLOBALS['privacy_retention_hooks']['enquiries'] = 'DELETE FROM enquiries WHERE created_at < ?';
$GLOBALS['privacy_visitor_tables']['enquiries'] = 'visitor_id';

function enquiry_clean($v, $max)
{
    $v = is_string($v) ? $v : '';
    $v = preg_replace('~[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]~u', '', $v);
    return mb_substr(trim($v), 0, $max);
}

// Saves one enquiry. Returns its id.
function enquiry_store($kind, $in, $page = '')
{
    $ip = client_ip();
    $place = '';
    if (function_exists('ip_location') && function_exists('analytics_db_ready') && analytics_db_ready()) {
        $loc = ip_location($ip, false);
        $place = $loc ? place_label($loc) : '';
    }
    db()->prepare('INSERT INTO enquiries (kind, name, phone, email, subject, message, visitor_id, ip, place, page, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            array_key_exists($kind, ENQUIRY_KINDS) ? $kind : 'contact',
            enquiry_clean($in['name'] ?? '', 120), enquiry_clean($in['phone'] ?? '', 40), enquiry_clean($in['email'] ?? '', 150),
            enquiry_clean($in['subject'] ?? '', 200), enquiry_clean($in['summary'] ?? '', 5000),
            visitor_id(false), $ip, $place, enquiry_clean($page, 255), site_dt(site_now()),
        ]);
    return (int) db()->lastInsertId();
}

function enquiries_open_count()
{
    try {
        return enquiries_ready() ? (int) db()->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn() : 0;
    } catch (PDOException $ex) {
        return 0;
    }
}

function enquiries_latest($n = 5)
{
    try {
        return enquiries_ready() ? db()->query('SELECT * FROM enquiries ORDER BY id DESC LIMIT ' . (int) $n)->fetchAll() : [];
    } catch (PDOException $ex) {
        return [];
    }
}

// Indian mobile numbers get the 91 country code for WhatsApp links
function enquiry_wa_number($phone)
{
    $d = preg_replace('~\D~', '', (string) $phone);
    if (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    return strlen($d) === 10 ? '91' . $d : $d;
}
