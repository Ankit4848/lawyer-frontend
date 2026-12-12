<?php
// ==================== image captcha for the public enquiry forms
// The code lives in the visitor's session; captcha/image.php draws it and
// captcha/check.php verifies it before a form is sent on to WhatsApp.

define('CAPTCHA_LENGTH', 5);
define('CAPTCHA_TTL', 600);        // seconds a code stays valid
define('CAPTCHA_MAX_TRIES', 5);    // wrong answers before a new code is required
define('CAPTCHA_FORMS', ['contact', 'consulting', 'home', 'practice']);

function captcha_session()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('lawyer_site');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
}

// Form key from the request, limited to the known forms
function captcha_form($value)
{
    return in_array($value, CAPTCHA_FORMS, true) ? $value : null;
}

// New random code for a form (no look-alike characters such as 0/O or 1/I)
function captcha_new_code($form)
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha'][$form] = ['code' => $code, 'time' => time(), 'tries' => 0];
    return $code;
}

// Checks an answer. Returns 'ok', 'wrong' or 'expired'. A correct code can be used once.
function captcha_verify($form, $answer)
{
    if (empty($_SESSION['captcha'][$form])) {
        return 'expired';
    }
    $entry = &$_SESSION['captcha'][$form];
    if (time() - $entry['time'] > CAPTCHA_TTL || $entry['tries'] >= CAPTCHA_MAX_TRIES) {
        unset($_SESSION['captcha'][$form]);
        return 'expired';
    }
    if (hash_equals($entry['code'], strtoupper(trim((string) $answer)))) {
        unset($_SESSION['captcha'][$form]);
        return 'ok';
    }
    $entry['tries']++;
    return $entry['tries'] >= CAPTCHA_MAX_TRIES ? 'expired' : 'wrong';
}

// PNG image of a code, with noise to make automated reading harder
function captcha_render($code)
{
    $w = 170;
    $h = 54;
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 248, 247, 243));

    // background noise
    for ($i = 0; $i < 350; $i++) {
        $c = imagecolorallocate($img, random_int(170, 220), random_int(170, 210), random_int(150, 200));
        imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
    }
    for ($i = 0; $i < 5; $i++) {
        $c = imagecolorallocate($img, random_int(190, 225), random_int(170, 205), random_int(120, 170));
        imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
    }

    // each character drawn small, then scaled up with its own offset and colour
    $x = 12;
    foreach (str_split($code) as $ch) {
        $glyph = imagecreatetruecolor(10, 16);
        $bg = imagecolorallocate($glyph, 255, 0, 255);
        imagefill($glyph, 0, 0, $bg);
        imagecolortransparent($glyph, $bg);
        $shade = random_int(0, 1)
            ? imagecolorallocate($glyph, random_int(0, 30), random_int(15, 45), random_int(40, 80))   // navy
            : imagecolorallocate($glyph, random_int(150, 190), random_int(95, 125), random_int(0, 30)); // gold
        imagestring($glyph, 5, 1, 0, $ch, $shade);
        $gw = random_int(24, 28);
        $gh = random_int(36, 42);
        imagecopyresized($img, $glyph, $x, random_int(4, $h - $gh - 2), 0, 0, $gw, $gh, 10, 16);
        imagedestroy($glyph);
        $x += $gw + random_int(2, 6);
    }

    // strike-through lines over the text
    for ($i = 0; $i < 3; $i++) {
        $c = imagecolorallocate($img, random_int(60, 140), random_int(60, 110), random_int(30, 80));
        imagesetthickness($img, random_int(1, 2));
        imageline($img, 0, random_int(10, $h - 10), $w, random_int(10, $h - 10), $c);
    }

    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    imagepng($img);
    imagedestroy($img);
}
