<?php
// Builds the two SVG layers of the admin live map from Natural Earth 110m GeoJSON
// (public domain, github.com/nvkelso/natural-earth-vector).
//
//   php tools/build-world-map.php <ne_110m_land.geojson> <ne_110m_admin_0_boundary_lines_land.geojson>
//
// Projection: equirectangular, viewBox 0 0 360 140, one unit = one degree,
// latitude +84 (top) to -56 (bottom); Antarctica is dropped.
//   x = lon + 180        y = 84 - lat
if (PHP_SAPI !== 'cli') {
    exit;
}
if ($argc < 3) {
    fwrite(STDERR, "Usage: php build-world-map.php <land.geojson> <borders.geojson>\n");
    exit(1);
}

function wm_point($p)
{
    $x = round($p[0] + 180, 1);
    $y = round(84 - $p[1], 1);
    $y = max(0, min(140, $y));
    return [$x, $y];
}

// One ring or line as an SVG path fragment; repeated points are skipped
function wm_path($coords, $close)
{
    $out = '';
    $last = null;
    foreach ($coords as $i => $p) {
        $pt = wm_point($p);
        if ($last && $pt == $last) {
            continue;
        }
        $out .= ($out === '' ? 'M' : 'L') . rtrim(rtrim(number_format($pt[0], 1, '.', ''), '0'), '.')
            . ' ' . rtrim(rtrim(number_format($pt[1], 1, '.', ''), '0'), '.');
        $last = $pt;
    }
    return $out === '' ? '' : $out . ($close ? 'Z' : '');
}

function wm_max_lat($coords)
{
    $max = -90;
    foreach ($coords as $p) {
        $max = max($max, $p[1]);
    }
    return $max;
}

$land = json_decode(file_get_contents($argv[1]), true);
$borders = json_decode(file_get_contents($argv[2]), true);
if (!$land || !$borders) {
    fwrite(STDERR, "Could not read the GeoJSON files.\n");
    exit(1);
}

$d = '';
foreach ($land['features'] as $f) {
    $g = $f['geometry'];
    $polys = $g['type'] === 'Polygon' ? [$g['coordinates']] : $g['coordinates'];
    foreach ($polys as $poly) {
        if (wm_max_lat($poly[0]) < -56) {
            continue; // Antarctica and nearby islands
        }
        foreach ($poly as $ring) {
            $d .= wm_path($ring, true);
        }
    }
}

$b = '';
foreach ($borders['features'] as $f) {
    $g = $f['geometry'];
    $lines = $g['type'] === 'LineString' ? [$g['coordinates']] : $g['coordinates'];
    foreach ($lines as $line) {
        if (wm_max_lat($line) < -56) {
            continue;
        }
        $b .= wm_path($line, false);
    }
}

$dir = __DIR__ . '/../admin/assets/map';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
$head = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 360 140" preserveAspectRatio="none">';
file_put_contents($dir . '/world-land.svg', $head . '<path fill="#000" d="' . $d . '"/></svg>');
file_put_contents($dir . '/world-borders.svg', $head
    . '<path fill="none" stroke="#000" stroke-width="0.25" stroke-linejoin="round" d="' . $b . '"/></svg>');
echo 'land ' . strlen($d) . ' bytes, borders ' . strlen($b) . " bytes\n";
