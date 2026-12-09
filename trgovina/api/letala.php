<?php
// ---------------------------------------------------------------------------
// Letala v okolici: api/letala.php?lat=46.05&lon=14.51&r=50
//
// Strežnik vpraša javni vir ADS-B (glej ADSB_SOURCES v config.php) in vrne
// poenostavljen JSON. Posrednik na strežniku je potreben, ker brskalnik zaradi
// pravil CORS ne sme vedno brati tujih API-jev, odgovor pa za nekaj sekund
// shranimo, da ob osveževanju ne obremenjujemo vira.
// ---------------------------------------------------------------------------

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/wiki-images.php'; // http_get_json()

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$lat = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$lon = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);
$radius = filter_input(INPUT_GET, 'r', FILTER_VALIDATE_INT) ?: 50;

if ($lat === false || $lat === null || $lon === false || $lon === null || abs($lat) > 90 || abs($lon) > 180) {
    respond(400, ['error' => 'Neveljavna lokacija']);
}
$radius = max(5, min(250, $radius));

// Za predpomnjenje zaokrožimo lokacijo na ~1 km.
$lat = round($lat, 2);
$lon = round($lon, 2);
$cacheFile = sys_get_temp_dir() . '/skytrack_adsb_' . md5("$lat|$lon|$radius") . '.json';
if (is_file($cacheFile) && time() - filemtime($cacheFile) < 8) {
    echo file_get_contents($cacheFile);
    exit;
}

// Testni vir (samo za razvoj): SKYTRACK_ADSB_URL=http://127.0.0.1:9000/%1$s/%2$s/%3$d
$sources = getenv('SKYTRACK_ADSB_URL') ? ['test' => getenv('SKYTRACK_ADSB_URL')] : ADSB_SOURCES;

$raw = null;
$sourceName = null;
foreach ($sources as $name => $pattern) {
    $raw = http_get_json(sprintf($pattern, $lat, $lon, $radius));
    if (isset($raw['ac']) && is_array($raw['ac'])) {
        $sourceName = $name;
        break;
    }
}
if ($sourceName === null) {
    respond(502, ['error' => 'Vir podatkov ADS-B trenutno ni dosegljiv']);
}

$aircraft = [];
foreach ($raw['ac'] as $a) {
    if (!isset($a['lat'], $a['lon'], $a['hex'])) {
        continue;
    }
    $alt = $a['alt_baro'] ?? $a['alt_geom'] ?? null;
    $aircraft[] = [
        'hex'      => (string) $a['hex'],
        'callsign' => trim((string) ($a['flight'] ?? '')),
        'reg'      => (string) ($a['r'] ?? ''),
        'type'     => (string) ($a['t'] ?? ''),
        'desc'     => (string) ($a['desc'] ?? ''),
        'lat'      => (float) $a['lat'],
        'lon'      => (float) $a['lon'],
        'alt'      => $alt === 'ground' ? 'ground' : (is_numeric($alt) ? (int) $alt : null),
        'gs'       => isset($a['gs']) ? round((float) $a['gs']) : null,
        'track'    => isset($a['track']) ? round((float) $a['track']) : (isset($a['true_heading']) ? round((float) $a['true_heading']) : null),
        'vs'       => isset($a['baro_rate']) ? (int) $a['baro_rate'] : (isset($a['geom_rate']) ? (int) $a['geom_rate'] : null),
        'squawk'   => (string) ($a['squawk'] ?? ''),
        'military' => (($a['dbFlags'] ?? 0) & 1) === 1,
    ];
    if (count($aircraft) >= 400) {
        break;
    }
}

$json = json_encode([
    'source'   => $sourceName,
    'time'     => time(),
    'center'   => ['lat' => $lat, 'lon' => $lon, 'radius' => $radius],
    'aircraft' => $aircraft,
], JSON_UNESCAPED_UNICODE);
@file_put_contents($cacheFile, $json);
echo $json;
