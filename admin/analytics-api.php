<?php
// Small JSON feeds for the admin pages (polled by admin.js; relative URL, so any domain works)
//   ?a=count  → {"online": n}                   top-bar pill, every 30 s
//   ?a=live   → {"count", "pins", "rows", ...}  live map + "here now" table, every 15 s
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/includes/ui.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'signed out']);
    exit;
}
staff_touch($_SESSION['admin_id']);   // an open admin page keeps the chat "live"
session_write_close();   // do not hold the session lock while polling

$a = q('a');
if (!analytics_db_ready()) {
    echo json_encode(['online' => 0, 'count' => 0, 'pins' => [], 'rows' => []]);
    exit;
}
if ($a === 'count') {
    echo json_encode(['online' => analytics_online_count()]);
} elseif ($a === 'live') {
    echo json_encode(live_payload());
} else {
    http_response_code(400);
    echo json_encode(['error' => 'unknown feed']);
}
