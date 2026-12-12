<?php
// Verifies a captcha answer (POST form, code). Responds with JSON:
// {"ok": true} or {"ok": false, "expired": bool, "message": "..."}
require_once __DIR__ . '/../include/captcha.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$form = captcha_form(isset($_POST['form']) ? $_POST['form'] : '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$form) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'expired' => true, 'message' => 'Invalid request.']);
    exit;
}

captcha_session();
$result = captcha_verify($form, isset($_POST['code']) ? $_POST['code'] : '');

if ($result === 'ok') {
    echo json_encode(['ok' => true]);
} elseif ($result === 'expired') {
    echo json_encode(['ok' => false, 'expired' => true, 'message' => 'That code has expired. Please enter the new code shown.']);
} else {
    echo json_encode(['ok' => false, 'expired' => false, 'message' => 'The security code does not match. Please try again.']);
}
