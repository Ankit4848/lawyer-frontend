<?php
// POST: records the visitor's "I Agree" (see include/consent.php).
// Responds {"ok": true, "remaining": seconds} or {"ok": false, "message": "..."}
require_once __DIR__ . '/../include/consent.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !consent_same_origin()) {
    consent_json(['ok' => false, 'message' => 'Invalid request.'], 400);
}
if (site('popup_enabled') !== '1') {
    consent_json(['ok' => true, 'remaining' => CONSENT_TTL, 'recorded' => false]);
}

$hints = [];
if (isset($_POST['hints']) && is_string($_POST['hints']) && strlen($_POST['hints']) < 2000) {
    $decoded = json_decode($_POST['hints'], true);
    if (is_array($decoded)) {
        $hints = $decoded;
    }
}
$page = isset($_POST['page']) && is_string($_POST['page']) ? $_POST['page'] : '';
$lang = isset($_POST['lang']) && $_POST['lang'] === 'hi' ? 'hi' : 'en';

if (!consent_db_ready()) {
    // database unavailable: let the visitor in for this visit rather than locking the site
    consent_json(['ok' => true, 'remaining' => CONSENT_TTL, 'recorded' => false]);
}
try {
    $result = consent_record($page, $lang, $hints);
} catch (PDOException $ex) {
    error_log('Consent record failed: ' . $ex->getMessage());
    consent_json(['ok' => false, 'message' => 'Your response could not be saved. Please try again.'], 500);
}
if (!$result['ok']) {
    consent_json(['ok' => false, 'message' => $result['error']], 429);
}
consent_json(['ok' => true, 'remaining' => $result['remaining'], 'recorded' => true]);
