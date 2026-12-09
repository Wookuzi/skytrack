<?php
// ---------------------------------------------------------------------------
// Prenos fotografij izdelkov z Wikimedia Commons (iz ukazne vrstice).
//
//   C:\xampp\php\php.exe tools\prenesi-slike.php          samo manjkajoče slike
//   C:\xampp\php\php.exe tools\prenesi-slike.php --vse    vse slike znova
//
// Enako naredi gumb "Prenesi fotografije" v Administracija > Izdelki.
// ---------------------------------------------------------------------------

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/wiki-images.php';

$report = wiki_refresh_product_images(in_array('--vse', $argv, true));
if (!$report) {
    echo "Vsi izdelki že imajo slike.\n";
}
foreach ($report as [$name, $result]) {
    echo ($result === true ? '  ok   ' : '  --   ') . $name . ($result === true ? '' : ': ' . $result) . "\n";
}
