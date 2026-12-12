<?php
// New messages in one chat for the admin conversation page (polled every 5 s; relative URL)
//   ?id=N&since=ID → {"messages": [...]} or 304 when nothing is new
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../include/chat.php';

header('Cache-Control: no-store');
if (!is_logged_in()) {
    http_response_code(401);
    exit;
}
staff_touch($_SESSION['admin_id']);
session_write_close();
$id = (int) ($_GET['id'] ?? 0);
$msgs = chat_db_ready() ? chat_messages_after($id, (int) ($_GET['since'] ?? 0)) : [];
if (!$msgs) {
    http_response_code(304);
    exit;
}
db()->prepare('UPDATE chat_conversations SET unread_staff = 0 WHERE id = ?')->execute([$id]);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['messages' => $msgs]);
