<?php
// Statičen radarski zaslon za domačo stran: promet okoli Ljubljane, kot ga prikaže sprejemnik ADS-B.
// Podatki so ponazoritev (realni klicni znaki letalskih družb, izmišljeni položaji).
$cx = 260;
$cy = 200;
$traffic = [
    // klicni znak, x, y, smer (°), nivo, hitrost (kt), sledeno
    ['RYR5PC', 140, 104, 118, 'FL380', 452, false],
    ['THY1KU', 372, 84, 252, 'FL350', 468, false],
    ['DLH4CK', 92, 236, 96, 'FL370', 441, false],
    ['WZZ8RD', 196, 306, 38, 'FL240', 389, false],
    ['AUA27M', 336, 238, 296, 'FL096', 262, true],
];
$planePath = 'M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z';
?>
<figure class="scope">
    <div class="scope-frame">
        <div class="scope-head code">
            <span>LJLJ · Ljubljana</span>
            <span><?= count($traffic) ?> letal v dosegu</span>
        </div>
        <svg viewBox="0 0 520 400" role="img" aria-label="Radarski prikaz petih letal okoli letališča Ljubljana; sledeno letalo AUA27M se spušča proti letališču">
            <g fill="none" stroke="rgba(237,237,237,.08)">
                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="60"/>
                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="120"/>
                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="180"/>
                <path d="M<?= $cx ?> 12V388M72 <?= $cy ?>H448"/>
            </g>
            <g font-family="JetBrains Mono, monospace" font-size="11" fill="#85858b">
                <text x="<?= $cx + 4 ?>" y="<?= $cy - 64 ?>">100 km</text>
                <text x="<?= $cx + 4 ?>" y="<?= $cy - 124 ?>">200 km</text>
                <text x="<?= $cx + 4 ?>" y="<?= $cy - 184 ?>">300 km</text>
                <text x="<?= $cx ?>" y="10" text-anchor="middle">N</text>
            </g>

            <!-- Letališče -->
            <rect x="<?= $cx - 3 ?>" y="<?= $cy - 3 ?>" width="6" height="6" fill="#a1a1a6"/>
            <text x="<?= $cx + 8 ?>" y="<?= $cy + 16 ?>" font-family="JetBrains Mono, monospace" font-size="11" fill="#a1a1a6">LJLJ</text>

            <!-- Pot sledenega letala -->
            <g fill="#d4f36a">
                <circle cx="420" cy="290" r="1.5" opacity=".25"/>
                <circle cx="399" cy="277" r="1.5" opacity=".4"/>
                <circle cx="378" cy="264" r="1.5" opacity=".55"/>
                <circle cx="357" cy="251" r="1.5" opacity=".7"/>
            </g>
            <path d="M336 238L<?= $cx + 10 ?> <?= $cy + 6 ?>" stroke="#d4f36a" stroke-opacity=".35" stroke-dasharray="3 4"/>

            <?php foreach ($traffic as [$cs, $x, $y, $hdg, $fl, $kt, $tracked]):
                $color = $tracked ? '#d4f36a' : '#a1a1a6';
                $tagX = $x + 14;
                $tagY = $y - 10;
            ?>
                <g>
                    <path d="<?= $planePath ?>" fill="<?= $color ?>"
                          transform="translate(<?= $x ?> <?= $y ?>) rotate(<?= $hdg ?>) scale(.62) translate(-12 -12)"/>
                    <path d="M<?= $x + 6 ?> <?= $y - 6 ?>L<?= $tagX - 2 ?> <?= $tagY + 2 ?>" stroke="<?= $color ?>" stroke-opacity=".4"/>
                    <text x="<?= $tagX ?>" y="<?= $tagY - 2 ?>" font-family="JetBrains Mono, monospace" font-size="11" fill="<?= $tracked ? '#d4f36a' : '#ededed' ?>"><?= $cs ?></text>
                    <text x="<?= $tagX ?>" y="<?= $tagY + 12 ?>" font-family="JetBrains Mono, monospace" font-size="11" fill="#85858b"><?= $fl ?> <?= $kt ?>kt</text>
                </g>
            <?php endforeach; ?>
        </svg>
    </div>
    <figcaption>
        Ponazoritev prometa okoli Ljubljane, kot ga prikaže
        <a href="<?= e(url('izdelki.php?q=ADS-B')) ?>">sprejemnik ADS-B</a> iz naše ponudbe
    </figcaption>
</figure>
