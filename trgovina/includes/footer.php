</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <a class="logo logo-sm" href="<?= e(url('index.php')) ?>">
                <span class="logo-mark"><?= icon('plane') ?></span>
                <span>SkyTrack <strong>Shop</strong></span>
            </a>
            <p class="muted">Oprema za letalske navdušence in spotterje.</p>
        </div>
        <nav class="footer-links" aria-label="Noga">
            <a href="<?= e(url('izdelki.php')) ?>">Izdelki</a>
            <a href="<?= e(url('o-nas.php')) ?>">O trgovini</a>
            <a href="<?= e(url('kosarica.php')) ?>">Košarica</a>
        </nav>
        <p class="muted small">© <?= date('Y') ?> SkyTrack Shop · šolski projekt, nakupi niso pravi.</p>
    </div>
</footer>
</body>
</html>
