<?php
// Creates web-sized WebP copies of the site's photos, plus favicons and the social-sharing image.
// Originals are kept. Run from the project folder:  php tools/optimize-images.php
// (needs the GD extension with WebP; EXIF is used for photo orientation when available)
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
chdir(__DIR__ . '/..');

// source => [max width, quality]  (output: same name, .webp)
$photos = [
    'assets/images/main-img/img-1.JPG' => [1800, 78],          // home hero
    'assets/images/main-img/img-3.png' => [900, 80],
    'assets/images/main-img/img-4.png' => [1000, 78],          // about portrait
    'assets/images/main-img/la-1.png' => [1400, 78],           // legal awareness
    'assets/images/main-img/la-2.png' => [1400, 78],
    'assets/images/main-img/la-3.png' => [1400, 78],
    'assets/images/main-img/la-4.png' => [1400, 78],
    'assets/images/main-img/la-5.png' => [1400, 78],
    'assets/images/main-img/la-6.png' => [1400, 78],
    'assets/images/advocates/adv-jay-tamakuwala.jpg' => [900, 80],
    'assets/images/advocates/adv-sonal-hadiya.jpg' => [900, 80],
    'assets/images/advocates/chambers-team.jpg' => [1600, 78],
    'assets/images/articles/legal-notice.jpg' => [1400, 78],
];

function load_image($file)
{
    // decide by content, not extension (some files are JPEGs named .png)
    $type = @getimagesize($file)[2] ?? 0;
    $img = imagecreatefromstring(file_get_contents($file));
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int) (@exif_read_data($file)['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) {
            $img = imagerotate($img, $rot, 0);
        }
    }
    return $img;
}

function resized($img, $max_w, $max_h = 0)
{
    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1, $max_w / $w, $max_h ? $max_h / $h : 1);
    if ($scale >= 1) {
        return $img;
    }
    $nw = (int) round($w * $scale);
    $nh = (int) round($h * $scale);
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    return $out;
}

// crop to an exact size from the centre (for icons / sharing image)
function cover($img, $tw, $th, $focus_y = 0.5)
{
    $w = imagesx($img);
    $h = imagesy($img);
    $scale = max($tw / $w, $th / $h);
    $cw = (int) round($tw / $scale);
    $ch = (int) round($th / $scale);
    $sx = (int) round(($w - $cw) / 2);
    $sy = (int) round(($h - $ch) * $focus_y);
    $out = imagecreatetruecolor($tw, $th);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagecopyresampled($out, $img, 0, 0, $sx, $sy, $tw, $th, $cw, $ch);
    return $out;
}

$total_before = $total_after = 0;
foreach ($photos as $src => [$max_w, $q]) {
    if (!is_file($src)) {
        echo "skip (missing) $src\n";
        continue;
    }
    $dst = preg_replace('~\.(png|jpe?g)$~i', '.webp', $src);
    $img = resized(load_image($src), $max_w);
    imagewebp($img, $dst, $q);
    $before = filesize($src);
    $after = filesize($dst);
    $total_before += $before;
    $total_after += $after;
    printf("%-50s %6d KB -> %4d KB  (%dx%d)\n", $src, $before / 1024, $after / 1024, imagesx($img), imagesy($img));
}

// favicons from the existing icon artwork
@mkdir('assets/images/logo', 0775, true);
$icon = load_image('assets/images/main-img/fav-icon.png');
foreach (['assets/images/logo/favicon-32.png' => 32, 'assets/images/logo/favicon-192.png' => 192, 'assets/images/logo/apple-touch-icon.png' => 180] as $dst => $s) {
    imagepng(cover($icon, $s, $s), $dst, 9);
    printf("%-50s %4d KB (%dx%d)\n", $dst, filesize($dst) / 1024, $s, $s);
}

// 1200x630 social-sharing image from the home hero photo (JPEG for widest support)
$og = cover(load_image('assets/images/main-img/img-1.JPG'), 1200, 630, 0.35);
imagejpeg($og, 'assets/images/logo/og-cover.jpg', 82);
printf("%-50s %4d KB (1200x630)\n", 'assets/images/logo/og-cover.jpg', filesize('assets/images/logo/og-cover.jpg') / 1024);

printf("\nPhotos: %.1f MB -> %.1f MB\n", $total_before / 1048576, $total_after / 1048576);
