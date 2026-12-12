<?php
// ==================== office map (Contact page)
// The office pin and four road routes to it — from the North, South, East and West.
// Routes are worked out once (when the pin is saved in admin → Site Settings, or from the
// bundled assets/data/office-routes.json) with the public OSRM road router, using
// OpenStreetMap road data, and drawn on an interactive OpenStreetMap map.
require_once __DIR__ . '/site.php';

// Pin from the original Google Maps embed (Khatodara Wadi, Udhana Darwaja, Surat)
define('OFFICE_MAP_DEFAULT_LAT', 21.181039);
define('OFFICE_MAP_DEFAULT_LNG', 72.828207);
define('OFFICE_MAP_ROUTES_FILE', __DIR__ . '/../assets/data/office-routes.json');
define('OFFICE_MAP_APPROACH_KM', 2.2);   // how far out each route starts

// The four approaches, as [label, north-south factor, east-west factor, colour]
function office_map_approaches()
{
    return [
        'N' => ['From the North', 1, 0, '#1f6fd1'],
        'E' => ['From the East', 0, 1, '#1d8a4e'],
        'S' => ['From the South', -1, 0, '#c2410c'],
        'W' => ['From the West', 0, -1, '#7c3aed'],
    ];
}

// Office pin: admin → Site Settings, or the default above
function office_map_location()
{
    $lat = (float) site('map_lat');
    $lng = (float) site('map_lng');
    if (!office_map_valid($lat, $lng)) {
        $lat = OFFICE_MAP_DEFAULT_LAT;
        $lng = OFFICE_MAP_DEFAULT_LNG;
    }
    return ['lat' => round($lat, 6), 'lng' => round($lng, 6)];
}

function office_map_valid($lat, $lng)
{
    return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 && !($lat == 0 && $lng == 0);
}

// Saved routes for the current pin (admin → Site Settings), else the bundled file
function office_map_routes()
{
    $loc = office_map_location();
    foreach ([site('map_routes'), is_file(OFFICE_MAP_ROUTES_FILE) ? file_get_contents(OFFICE_MAP_ROUTES_FILE) : ''] as $json) {
        $data = json_decode((string) $json, true);
        if (is_array($data) && isset($data['lat'], $data['lng'], $data['routes'])
            && abs($data['lat'] - $loc['lat']) < 0.00001 && abs($data['lng'] - $loc['lng']) < 0.00001) {
            return $data['routes'];
        }
    }
    return [];
}

// Google Maps directions to the exact pin (optionally from a starting point)
function office_map_directions_url($loc, $origin = null)
{
    $url = 'https://www.google.com/maps/dir/?api=1&destination=' . $loc['lat'] . ',' . $loc['lng'];
    if ($origin) {
        $url .= '&origin=' . $origin[0] . ',' . $origin[1];
    }
    return $url . '&travelmode=driving';
}

function office_map_place_url($loc)
{
    return 'https://www.google.com/maps/search/?api=1&query=' . $loc['lat'] . ',' . $loc['lng'];
}

// Works out the four routes for a pin. Returns ['ok' => bool, 'json' => string, 'error' => string]
function office_map_compute_routes($lat, $lng)
{
    $dlat = OFFICE_MAP_APPROACH_KM / 111.32;
    $dlng = OFFICE_MAP_APPROACH_KM / (111.32 * cos(deg2rad($lat)));
    $routes = [];
    foreach (office_map_approaches() as $key => [$label, $ns, $ew, $colour]) {
        $olat = $lat + $ns * $dlat;
        $olng = $lng + $ew * $dlng;
        $url = sprintf('https://router.project-osrm.org/route/v1/driving/%.6f,%.6f;%.6f,%.6f?overview=full&geometries=geojson&steps=true',
            $olng, $olat, $lng, $lat);
        $res = office_map_http_get($url);
        $data = $res ? json_decode($res, true) : null;
        if (!$data || ($data['code'] ?? '') !== 'Ok' || empty($data['routes'][0])) {
            return ['ok' => false, 'json' => '', 'error' => 'The route service did not answer for the ' . strtolower(substr($label, 5)) . ' route. Please try again later.'];
        }
        $r = $data['routes'][0];
        // main roads: the named roads covering the longest distance, in driving order
        $by_road = [];
        $order = [];
        foreach ($r['legs'][0]['steps'] as $step) {
            $name = trim($step['name'] ?? '');
            if ($name === '' || !empty($step['ref']) && $name === $step['ref']) {
                $name = trim($step['ref'] ?? $name);
            }
            if ($name === '') {
                continue;
            }
            if (!isset($by_road[$name])) {
                $order[] = $name;
                $by_road[$name] = 0;
            }
            $by_road[$name] += $step['distance'];
        }
        arsort($by_road);
        $main = array_slice(array_keys(array_filter($by_road, function ($d) { return $d >= 150; })), 0, 3);
        usort($main, function ($a, $b) use ($order) { return array_search($a, $order) - array_search($b, $order); });
        $coords = array_map(function ($c) { return [round($c[1], 5), round($c[0], 5)]; }, $r['geometry']['coordinates']);
        $routes[] = [
            'key' => $key,
            'label' => $label,
            'colour' => $colour,
            'via' => $main,
            'distance_km' => round($r['distance'] / 1000, 1),
            'minutes' => max(1, (int) round($r['duration'] / 60)),
            'start' => $coords[0],
            'coords' => $coords,
        ];
    }
    $json = json_encode([
        'lat' => round($lat, 6),
        'lng' => round($lng, 6),
        'computed_at' => date('c'),
        'source' => 'OSRM (router.project-osrm.org), road data © OpenStreetMap contributors',
        'routes' => $routes,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return ['ok' => true, 'json' => $json, 'error' => ''];
}

function office_map_http_get($url)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_USERAGENT => 'office-map-routes/1.0',
        ]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code === 200 ? $body : null;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 12, 'user_agent' => 'office-map-routes/1.0']]);
    $body = @file_get_contents($url, false, $ctx);
    return $body === false ? null : $body;
}
