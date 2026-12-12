<?php
// Daily clean-up: deletes visitor, security, chat and enquiry records older than the retention
// period (90 days). Run once a day from the hosting control panel (hPanel → Advanced → Cron Jobs):
//   php /home/<account>/domains/<domain>/public_html/<folder>/tools/cron-daily.php
// The website also runs this by itself once a day after a page view, as a backup.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/firewall.php';
foreach (['chat.php', 'enquiries.php'] as $f) {
    if (is_file(__DIR__ . '/../include/' . $f)) {
        require_once __DIR__ . '/../include/' . $f;
    }
}
analytics_db_ready();
fw_db_ready();
function_exists('chat_db_ready') && chat_db_ready();
function_exists('enquiries_ready') && enquiries_ready();
$out = analytics_cleanup();
echo site_now()->format('Y-m-d H:i:s') . ' IST cleaned: ' . json_encode($out) . "\n";
