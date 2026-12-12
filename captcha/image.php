<?php
// Draws a fresh captcha code for ?form=contact|consulting|home|practice
require_once __DIR__ . '/../include/captcha.php';

$form = captcha_form(isset($_GET['form']) ? $_GET['form'] : '');
if (!$form) {
    http_response_code(400);
    exit;
}

captcha_session();
captcha_render(captcha_new_code($form));
