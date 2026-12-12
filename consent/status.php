<?php
// GET: is this visitor's consent still valid? Used by open pages to ask again once it has run out.
// Responds {"valid": bool, "remaining": seconds}
require_once __DIR__ . '/../include/consent.php';

if (site('popup_enabled') !== '1') {
    consent_json(['valid' => true, 'remaining' => CONSENT_TTL]);
}
try {
    $row = consent_active_record(consent_visitor_id(false), consent_ip());
} catch (PDOException $ex) {
    error_log('Consent status failed: ' . $ex->getMessage());
    consent_json(['valid' => false, 'remaining' => 0, 'error' => true], 500);
}
consent_json($row ? ['valid' => true, 'remaining' => consent_seconds_left($row)] : ['valid' => false, 'remaining' => 0]);
