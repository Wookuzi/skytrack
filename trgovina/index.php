<?php
require_once __DIR__ . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Domača stran: 3D lovec (assets/js/home.js, Three.js + GSAP ScrollTrigger),
// zgodba ob drsenju, serije modelov, izbrani modeli in podrobnosti izdelave.
// ---------------------------------------------------------------------------

$series = db()->query(
    'SELECT c.id, c.name, COUNT(p.id) AS total, MIN(p.price) AS from_price,
            MIN(p.id) AS first_id
       FROM categories c LEFT JOIN products p ON p.category_id = c.id
      GROUP BY c.id, c.name
      ORDER BY c.id'
)->fetchAll();

$featured = db()->query(
    'SELECT p.*, c.name AS category_name
       FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.stock > 0
      ORDER BY FIELD(p.category_id, 2, 1, 3), p.price DESC
      LIMIT 8'
)->fetchAll();

$seriesText = [
    1 => 'Airbus in Boeing v barvah letalskih družb, od A320neo do kraljice neba 747-8',
    2 => 'Lovci četrte in pete generacije z raketami, rezervoarji in oznakami enot',
    3 => 'Gulfstream, Falcon in Pilatus: poslovni jeti z odprtimi vrati in stopnicami',
];

$pageTitle = 'Modeli letal';
$activeNav = 'home';
$bodyClass = 'home';
$mainClass = 'home-main';
$v = '?v=' . filemtime(__DIR__ . '/assets/js/home.js');
$extraHead = '<link rel="stylesheet" href="' . e(url('assets/css/home.css')) . $v . '">'
    . '<script type="importmap">{"imports":{"three":"' . e(url('assets/vendor/three/three.module.min.js')) . '"}}</script>'
    . '<script src="' . e(url('assets/vendor/gsap/gsap.min.js')) . '" defer></script>'
    . '<script src="' . e(url('assets/vendor/gsap/ScrollTrigger.min.js')) . '" defer></script>'
    . '<script type="module" src="' . e(url('assets/js/home.js')) . $v . '"></script>';
require __DIR__ . '/includes/header.php';
?>

<div class="jet-stage" aria-hidden="true"><canvas id="jet-canvas"></canvas></div>

<!-- 1. Uvod -->
<section class="h-hero">
    <div class="container h-hero-inner">
        <p class="h-kicker code"><span class="dot"></span> ST-007 · F-16C Fighting Falcon · merilo 1:72</p>
        <h1 class="h-title">
            <span class="h-line" data-split>Modeli,</span>
            <span class="h-line h-outline" data-split>ki letijo</span>
        </h1>
        <p class="h-sub">Kovinski modeli potniških, vojaških in poslovnih letal. Od Airbusa A380 do F-22 Raptorja,
            v merilih od 1:72 do 1:400</p>
        <div class="h-cta">
            <a class="btn btn-primary btn-lg magnetic" href="<?= e(url('izdelki.php')) ?>">Odkrij modele</a>
            <a class="btn btn-ghost btn-lg" href="<?= e(url('letala.php')) ?>">Radar v živo</a>
        </div>
    </div>
    <div class="container h-readout code">
        <span>MACH <b data-count="2.05" data-dec="2">2,05</b></span>
        <span>STROP <b data-count="15240">15.240</b> m</span>
        <span>RAZPON <b data-count="9.96" data-dec="2">9,96</b> m</span>
        <span>MODEL <b data-count="21" data-dec="0">21</b> cm</span>
        <span class="h-scroll">Drsi <i></i></span>
    </div>
</section>

<!-- 2. Zgodba ob drsenju: vsako poglavje obrne letalo -->
<section class="h-story" aria-label="Kako nastane model">
    <?php
    $chapters = [
        ['scale', 'Merilo 1:72', '21,0', 'cm kovine', 'Trup je tlačno lit iz cinkove zlitine, zato model v roki tehta kot pravo orodje. Vsaka plošča in zakovica je na svojem mestu, pomanjšana 72-krat.'],
        ['canopy', 'Pokrov kabine', '0,4', 'mm stekla', 'Mehurčasti pokrov ima zlato zatemnitev kot na pravem F-16. Pod njim sedi pilot s čelado in maska sedeža ACES II.'],
        ['decals', 'Oznake', '148', 'natisnjenih oznak', 'Opozorila za vzdrževanje, številke enote in nacionalne oznake so natisnjene s tampon tiskom, ne nalepljene.'],
        ['flight', 'V letu', '35', '° nagiba', 'Magnetno stojalo drži model v zavoju. Šobo motorja, rakete in rezervoarje lahko snameš in letalo postaviš na podvozje.'],
    ];
    foreach ($chapters as $i => [$key, $title, $metric, $unit, $text]): ?>
        <article class="h-chapter" data-chapter="<?= $key ?>">
            <div class="container h-chapter-inner">
                <span class="code h-index"><?= sprintf('%02d', $i + 1) ?> / <?= sprintf('%02d', count($chapters)) ?></span>
                <h2 class="h-chapter-title"><?= e($title) ?></h2>
                <p class="h-metric"><span class="mono"><?= e($metric) ?></span> <span class="h-unit"><?= e($unit) ?></span></p>
                <p class="h-chapter-text"><?= e($text) ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<!-- 3. Serije -->
<section class="h-section h-series">
    <div class="container">
        <header class="h-section-head">
            <span class="code">Serije</span>
            <h2 class="h-big">Tri hangarji,<br>en standard</h2>
        </header>
        <div class="series-grid">
            <?php foreach ($series as $s): ?>
                <a class="series-card" href="<?= e(url('izdelki.php?kategorija=' . $s['id'])) ?>">
                    <img src="<?= e(product_image(null, $s['first_id'])) ?>" data-photo-id="<?= (int) $s['first_id'] ?>" alt="" loading="lazy">
                    <span class="series-shade"></span>
                    <span class="series-body">
                        <span class="code"><?= (int) $s['total'] ?> modelov · od <?= price($s['from_price']) ?></span>
                        <span class="series-name"><?= e(str_replace(' letala', '', $s['name'])) ?></span>
                        <span class="series-text"><?= e($seriesText[$s['id']] ?? '') ?></span>
                        <span class="series-go">Poglej serijo</span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. Izbrani modeli: vodoravni trak, ki se premika ob drsenju -->
<section class="h-showcase">
    <div class="container h-section-head">
        <span class="code">V hangarju</span>
        <h2 class="h-big">Izbrani modeli</h2>
    </div>
    <div class="showcase-viewport">
        <div class="showcase-track">
            <?php foreach ($featured as $p): ?>
                <article class="show-card">
                    <a class="show-img" href="<?= e(url('izdelek.php?id=' . $p['id'])) ?>" tabindex="-1" aria-hidden="true">
                        <img src="<?= e(product_image($p['image'], $p['id'])) ?>" data-photo-id="<?= (int) $p['id'] ?>" alt="" loading="lazy">
                    </a>
                    <div class="show-body">
                        <span class="code"><?= e(product_code($p['id'])) ?> · <?= e($p['scale'] ?? '') ?> · <?= e($p['brand'] ?? '') ?></span>
                        <h3><a href="<?= e(url('izdelek.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a></h3>
                        <div class="show-foot">
                            <span class="price"><?= price($p['price']) ?></span>
                            <form method="post" action="<?= e(url('kosarica.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-secondary btn-sm" aria-label="Dodaj <?= e($p['name']) ?> v košarico">V košarico</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <a class="show-card show-more" href="<?= e(url('izdelki.php')) ?>">
                <span class="h-big">Vsi<br>modeli</span>
                <span class="code">→ <?= array_sum(array_column($series, 'total')) ?> v ponudbi</span>
            </a>
        </div>
    </div>
</section>

<!-- 5. Iz česa je model -->
<section class="h-section h-details">
    <div class="container">
        <header class="h-section-head">
            <span class="code">Izdelava</span>
            <h2 class="h-big">Iz česa je model</h2>
        </header>
        <div class="details-grid">
            <?php
            $details = [
                ['Zn-Al', 'Cinkova zlitina', 'Tlačno lit trup in krila. Hladen na dotik, težak v roki, ne upogne se.'],
                ['Ø 0,4', 'Optično steklo', 'Pokrov kabine in okna iz prozornega akrila, zatemnjena kot na pravem letalu.'],
                ['N52', 'Magnetno stojalo', 'Model se z magnetom pripne na stojalo v letu. Nagib nastaviš sam.'],
                ['№', 'Certifikat', 'Vsak model ima serijsko številko in kartico s podatki o pravem letalu.'],
            ];
            foreach ($details as [$sym, $title, $text]): ?>
                <div class="detail-tile">
                    <span class="detail-sym mono"><?= e($sym) ?></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 6. Radar -->
<section class="h-section h-radar">
    <div class="container h-radar-inner">
        <div class="h-radar-text">
            <span class="code">Radar v živo</span>
            <h2 class="h-big">Poglej, kaj<br>leti nad tabo</h2>
            <p class="h-sub">Letala v okolici prek sprejemnikov ADS-B, izrisana na satelitski sliki. Klikni letalo in
                poišči njegov model</p>
            <a class="btn btn-primary btn-lg" href="<?= e(url('letala.php')) ?>">Odpri radar</a>
        </div>
        <?php require __DIR__ . '/includes/radar.php'; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
