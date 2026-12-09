<?php
// ---------------------------------------------------------------------------
// Samodejni prenos fotografij: POST api/slike.php
//
// Ob vsakem klicu obdela največ en izdelek brez fotografije in vrne, koliko jih
// še manjka. Kliče ga assets/js/main.js, dokler ni vse preneseno, zato se slike
// ob prvem obisku z internetno povezavo pojavijo same, brez klika v administraciji.
// Če Wikimedia ni dosegljiva, 10 minut ne poskušamo znova.
// ---------------------------------------------------------------------------

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/wiki-images.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('{"error":"Samo POST"}');
}

// Slike, ki so že v uploads/ (npr. iz repozitorija), samo zapišemo v bazo; to ne rabi interneta.
foreach (wiki_missing_products() as $row) {
    if (product_image_file($row['image'], $row['id']) !== null) {
        wiki_process_product($row);
    }
}

$pause = sys_get_temp_dir() . '/skytrack_wiki_pause';
if (is_file($pause) && time() - filemtime($pause) < 600) {
    exit(json_encode(['remaining' => count(wiki_missing_products()), 'paused' => true]));
}

// Dva hkratna klica ne prenašata iste slike.
$lock = fopen(sys_get_temp_dir() . '/skytrack_wiki.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit(json_encode(['remaining' => count(wiki_missing_products()), 'busy' => true]));
}

$missing = wiki_missing_products();
$done = null;
if ($missing) {
    $row = $missing[0];
    $result = wiki_process_product($row);
    if ($result === true) {
        $done = ['id' => (int) $row['id'], 'src' => product_image(null, $row['id'])];
    } else {
        touch($pause);
    }
}
flock($lock, LOCK_UN);

echo json_encode(['remaining' => count(wiki_missing_products()), 'done' => $done], JSON_UNESCAPED_SLASHES);
