<?php
// Receives an enquiry form (POST, called by assets/js/main.js with a relative URL):
// checks the security code (captcha) and the spam traps, keeps a copy for admin → Enquiries, and
// answers {"ok": true} so the page can then open WhatsApp exactly as before.
// Same answer shape as captcha/check.php: {"ok": false, "expired": bool, "message": "..."}.
require_once __DIR__ . '/../include/captcha.php';
require_once __DIR__ . '/../include/firewall.php';
require_once __DIR__ . '/../include/analytics.php';
require_once __DIR__ . '/../include/enquiries.php';
require_once __DIR__ . '/../include/consent.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$out = function ($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
};

$form = captcha_form(isset($_POST['form']) ? $_POST['form'] : '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$form) {
    $out(['ok' => false, 'expired' => true, 'message' => 'Invalid request.'], 400);
}
if (!consent_same_origin()) {
    $out(['ok' => false, 'expired' => true, 'message' => 'Please reload the page and try again.'], 403);
}

captcha_session();
$result = captcha_verify($form, isset($_POST['code']) ? $_POST['code'] : '');
if ($result === 'expired') {
    $out(['ok' => false, 'expired' => true, 'message' => 'That code has expired. Please enter the new code shown.']);
}
if ($result !== 'ok') {
    $out(['ok' => false, 'expired' => false, 'message' => 'The security code does not match. Please try again.']);
}

// spam traps: answer like a success, store nothing
if (spam_check($_POST, $form . ' form') !== '') {
    $out(['ok' => true]);
}
if (!rate_limit('enquiry-send', client_ip(), 10, 3600)) {
    $out(['ok' => false, 'expired' => true, 'message' => 'Too many enquiries from your connection. Please call or WhatsApp the office instead.'], 429);
}
if (enquiry_clean($_POST['name'] ?? '', 120) === '' || enquiry_clean($_POST['summary'] ?? '', 5000) === '') {
    $out(['ok' => false, 'expired' => false, 'message' => 'Please fill in the form.'], 422);
}
try {
    if (enquiries_ready()) {
        enquiry_store($form, $_POST, analytics_path((string) ($_POST['page'] ?? '')));
    }
} catch (Throwable $ex) {
    error_log('Enquiry not stored: ' . $ex->getMessage());   // WhatsApp still opens
}
$out(['ok' => true]);
