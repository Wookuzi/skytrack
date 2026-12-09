</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span>SkyTrack Shop · modeli letal v merilu</span>
        <nav class="footer-links" aria-label="Noga">
            <a href="<?= e(url('izdelki.php')) ?>">Modeli</a>
            <a href="<?= e(url('letala.php')) ?>">Radar</a>
            <a href="<?= e(url('o-nas.php')) ?>">O trgovini</a>
            <a href="<?= e(url('kosarica.php')) ?>">Košarica</a>
        </nav>
        <span>© <?= date('Y') ?> · šolski projekt, nakupi niso pravi</span>
    </div>
</footer>
<?php
// Če kakšnemu modelu manjka fotografija, jo main.js v ozadju prenese z Wikimedie.
require_once __DIR__ . '/wiki-images.php';
if (wiki_missing_products()): ?>
    <div hidden data-photo-sync="<?= e(url('api/slike.php')) ?>"></div>
<?php endif; ?>
</body>
</html>
