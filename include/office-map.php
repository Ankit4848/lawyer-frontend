<?php
// ==================== office map (Contact page)
// The office pin and four road routes to it — from the North, South, East and West.
// Routes are worked out once (when the pin is saved in admin → Site Settings, or from the
// bundled assets/data/office-routes.json) with the public OSRM road router, using
// OpenStreetMap road data, and drawn on an interactive OpenStreetMap map.
require_once __DIR__ . '/site.php';

// The place marked in the original Google Maps embed: Khatodara Industrial Society, Khatodra Wadi
define('OFFICE_MAP_DEFAULT_LAT', 21.181028);
define('OFFICE_MAP_DEFAULT_LNG', 72.829412);
// Earlier default: the CENTRE of that embed, about 125 m west of the marked place (an open field).
// A saved pin with exactly these values is treated as "not set", so the exact place is used.
define('OFFICE_MAP_OLD_LAT', 21.181039);
define('OFFICE_MAP_OLD_LNG', 72.828207);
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
    $is_old = abs($lat - OFFICE_MAP_OLD_LAT) < 0.000001 && abs($lng - OFFICE_MAP_OLD_LNG) < 0.000001;
    if (!office_map_valid($lat, $lng) || $is_old) {
        $lat = OFFICE_MAP_DEFAULT_LAT;
        $lng = OFFICE_MAP_DEFAULT_LNG;
    }
    return ['lat' => round($lat, 6), 'lng' => round($lng, 6)];
}

function office_map_valid($lat, $lng)
{
    return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 && !($lat == 0 && $lng == 0);
}

// Area names and landmarks drawn on the map, most important first: [name, lat, lng, kind, smallest zoom].
// Positions are from OpenStreetMap (© OpenStreetMap contributors). Only those within 6 km of the pin are
// used, so a pin moved to another city does not keep Surat labels.
function office_map_labels($loc)
{
    $all = [
        ['Udhana Darwaja', 21.18381, 72.83225, 'area', 13],
        ['Khatodara', 21.17592, 72.83060, 'area', 13],
        ['Majura Gate', 21.18096, 72.81839, 'area', 13],
        ['Udhana', 21.16509, 72.83977, 'area', 12],
        ['Salabatpura', 21.19174, 72.83256, 'area', 13],
        ['Athwa Gate', 21.18573, 72.81076, 'area', 13],
        ['Surat Railway Station', 21.20503, 72.84074, 'station', 12],
        ['Rustampura', 21.18555, 72.82945, 'area', 14],
        ['Sagrampura', 21.18613, 72.82290, 'area', 14],
        ['Gopipura', 21.19104, 72.82480, 'area', 14],
        ['Nanpura', 21.19000, 72.81580, 'area', 14],
        ['Bhatar', 21.17033, 72.81567, 'area', 13],
        ['Anjana', 21.18523, 72.84930, 'area', 13],
        ['Sahara Darwaja', 21.19544, 72.84361, 'area', 13],
        ['Delhi Gate', 21.20297, 72.83876, 'area', 14],
        ['Gopi Talav', 21.18856, 72.82940, 'landmark', 15],
        ['Navsarjan Hospital', 21.18295, 72.82751, 'landmark', 16],
        ['Apple Hospital', 21.18300, 72.83158, 'landmark', 16],
        ['Indian Oil Petrol Pump', 21.18010, 72.83361, 'landmark', 16],
    ];
    $out = [];
    foreach ($all as [$name, $lat, $lng, $kind, $min]) {
        $km = hypot(($lat - $loc['lat']) * 111.32, ($lng - $loc['lng']) * 111.32 * cos(deg2rad($loc['lat'])));
        if ($km <= 6) {
            $out[] = ['name' => $name, 'lat' => $lat, 'lng' => $lng, 'kind' => $kind, 'min' => $min];
        }
    }
    return $out;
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
    // Start points tried on each side, as [distance factor, sideways factor]. The first one that gives a
    // direct route along named roads is used; otherwise the best of them.
    $tries = [[1, 0], [1, 0.25], [1, -0.25], [0.85, 0.4], [0.85, -0.4], [0.75, 0]];
    foreach (office_map_approaches() as $key => [$label, $ns, $ew, $colour]) {
        $best = null;
        foreach ($tries as [$far, $side]) {
            $olat = $lat + ($ns * $far + $ew * $side) * $dlat;
            $olng = $lng + ($ew * $far + $ns * $side) * $dlng;
            $try = office_map_route_between($olat, $olng, $lat, $lng);
            if (!$try) {
                continue;
            }
            // share of the trip on named roads, less a penalty for detours
            $score = $try['named'] - max(0, $try['detour'] - 1.5);
            if ($best === null || $score > $best['score']) {
                $best = $try + ['score' => $score];
            }
            if ($try['via'] && $try['named'] >= 0.4 && $try['detour'] <= 1.6) {
                $best = $try;
                break;
            }
        }
        if (!$best) {
            return ['ok' => false, 'json' => '', 'error' => 'The route service did not answer for the ' . strtolower(substr($label, 5)) . ' route. Please try again later.'];
        }
        $routes[] = [
            'key' => $key,
            'label' => $label,
            'colour' => $colour,
            'via' => $best['via'],
            'distance_km' => $best['distance_km'],
            'minutes' => $best['minutes'],
            'start' => $best['coords'][0],
            'coords' => $best['coords'],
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

// One road route from a start point to the pin, or null when the service does not answer
function office_map_route_between($olat, $olng, $lat, $lng)
{
    $url = sprintf('https://router.project-osrm.org/route/v1/driving/%.6f,%.6f;%.6f,%.6f?overview=full&geometries=geojson&steps=true',
        $olng, $olat, $lng, $lat);
    $res = office_map_http_get($url);
    $data = $res ? json_decode($res, true) : null;
    if (!$data || ($data['code'] ?? '') !== 'Ok' || empty($data['routes'][0])) {
        return null;
    }
    $r = $data['routes'][0];
    // main roads: the named roads covering the longest distance, in driving order
    $by_road = [];
    foreach ($r['legs'][0]['steps'] as $step) {
        $name = trim($step['name'] ?? '') ?: trim($step['ref'] ?? '');
        if ($name !== '') {
            $by_road[$name] = ($by_road[$name] ?? 0) + $step['distance'];
        }
    }
    $order = array_keys($by_road);
    $named = array_sum($by_road);
    arsort($by_road);
    $main = array_slice(array_keys(array_filter($by_road, function ($d) { return $d >= 150; })), 0, 3);
    usort($main, function ($a, $b) use ($order) { return array_search($a, $order) - array_search($b, $order); });
    $straight = 1000 * hypot(($olat - $lat) * 111.32, ($olng - $lng) * 111.32 * cos(deg2rad($lat)));
    return [
        'via' => $main,
        'named' => $r['distance'] > 0 ? $named / $r['distance'] : 0,
        'detour' => $straight > 0 ? $r['distance'] / $straight : 1,
        'distance_km' => round($r['distance'] / 1000, 1),
        'minutes' => max(1, (int) round($r['duration'] / 60)),
        'coords' => array_map(function ($c) { return [round($c[1], 5), round($c[0], 5)]; }, $r['geometry']['coordinates']),
    ];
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
        return $code === 200 ? $body : null;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 12, 'user_agent' => 'office-map-routes/1.0']]);
    $body = @file_get_contents($url, false, $ctx);
    return $body === false ? null : $body;
}
