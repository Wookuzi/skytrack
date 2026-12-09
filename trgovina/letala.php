<?php
require_once __DIR__ . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Letala v bližini: satelitski zemljevid z letali v živo.
// Podatke prinaša assets/js/letala.js iz api/letala.php vsakih 10 sekund.
// ---------------------------------------------------------------------------

// Tipi letal (oznaka ICAO) -> iskalni niz v trgovini, za povezavo "model tega letala".
$modelSearch = [
    'A20N' => 'A320', 'A320' => 'A320', 'A321' => 'A320', 'A21N' => 'A320', 'A319' => 'A320',
    'A359' => 'A350', 'A35K' => 'A350', 'A388' => 'A380',
    'B38M' => '737', 'B39M' => '737', 'B737' => '737', 'B738' => '737', 'B739' => '737',
    'B748' => '747', 'B744' => '747', 'B788' => '787', 'B789' => '787', 'B78X' => '787',
    'F16' => 'F-16', 'F35' => 'F-35', 'F22' => 'F-22', 'F18S' => 'Hornet', 'EUFI' => 'Typhoon',
    'GRIF' => 'Gripen', 'GLF6' => 'G650', 'FA8X' => 'Falcon', 'PC24' => 'PC-24',
];

$pageTitle = 'Letala v bližini';
$activeNav = 'radar';
$bodyClass = 'radar-page';
$mainClass = 'radar-main';
$extraHead = '<link rel="stylesheet" href="' . e(url('assets/vendor/leaflet/leaflet.css')) . '">'
           . '<script src="' . e(url('assets/vendor/leaflet/leaflet.js')) . '" defer></script>'
           . '<script src="' . e(url('assets/js/letala.js')) . '" defer></script>';
require __DIR__ . '/includes/header.php';
?>

<section class="radar-layout"
         data-api="<?= e(url('api/letala.php')) ?>"
         data-shop="<?= e(url('izdelki.php')) ?>"
         data-models="<?= e(json_encode($modelSearch)) ?>">
    <div id="radar-map" class="radar-map" role="application" aria-label="Zemljevid letal v bližini"></div>

    <aside class="radar-panel">
        <div class="radar-head">
            <div>
                <h1>Letala v bližini</h1>
                <p class="muted small" data-location>Iščem tvojo lokacijo</p>
            </div>
            <label class="radar-range">
                <span class="sr-only">Polmer</span>
                <select data-radius>
                    <option value="25">25 NM</option>
                    <option value="50" selected>50 NM</option>
                    <option value="100">100 NM</option>
                </select>
            </label>
        </div>

        <div class="radar-stats">
            <div><span class="stat-label">V dosegu</span><span class="stat-value" data-count>–</span></div>
            <div><span class="stat-label">Najvišje</span><span class="stat-value" data-highest>–</span></div>
            <div><span class="stat-label">Osveženo</span><span class="stat-value" data-updated>–</span></div>
        </div>

        <div class="radar-detail" data-detail hidden></div>

        <div class="radar-list-head">
            <span class="stat-label">Najbližja letala</span>
            <span class="code" data-source></span>
        </div>
        <ol class="radar-list" data-list></ol>
        <p class="alert alert-error" data-error hidden></p>

        <p class="radar-attribution muted small">
            Podatki ADS-B: <a class="link" href="https://adsb.lol" target="_blank" rel="noopener">adsb.lol</a> ali
            <a class="link" href="https://airplanes.live" target="_blank" rel="noopener">airplanes.live</a> (ODbL).
            Satelitski posnetek: Esri, Maxar, Earthstar Geographics
        </p>
    </aside>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
