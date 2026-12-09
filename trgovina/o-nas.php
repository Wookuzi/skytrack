<?php
require_once __DIR__ . '/includes/bootstrap.php';

$stats = db()->query(
    'SELECT (SELECT COUNT(*) FROM products) AS products,
            (SELECT COUNT(*) FROM categories) AS categories,
            (SELECT COUNT(*) FROM users) AS users'
)->fetch();

$pageTitle = 'O trgovini';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <h1>O trgovini</h1>
    <p>Spletna trgovina, ki dopolnjuje aplikacijo SkyTrack za sledenje letalom</p>
</div>

<div class="stat-grid">
    <div class="card stat"><span class="stat-label">Izdelki</span><span class="stat-value"><?= (int) $stats['products'] ?></span></div>
    <div class="card stat"><span class="stat-label">Kategorije</span><span class="stat-value"><?= (int) $stats['categories'] ?></span></div>
    <div class="card stat"><span class="stat-label">Registrirani uporabniki</span><span class="stat-value"><?= (int) $stats['users'] ?></span></div>
</div>

<div class="info-grid">
    <section class="card">
        <h2>Kaj prodajamo</h2>
        <p>Modele letal, sprejemnike ADS-B in antene za lasten radar, daljnoglede in opremo za spotterje,
            oblačila ter letalske karte in knjige</p>
    </section>
    <section class="card">
        <h2>Dostava</h2>
        <p>Brezplačna dostava po vsej Sloveniji, plačilo po povzetju. Stanje naročila spremljaš na strani
            <a class="link" href="<?= e(url('narocila.php')) ?>">Moja naročila</a></p>
    </section>
    <section class="card">
        <h2>Kontakt</h2>
        <dl class="facts">
            <dt>E-pošta</dt><dd>info@skytrack.si</dd>
            <dt>Telefon</dt><dd class="mono">01 234 56 78</dd>
            <dt>Delovni čas</dt><dd>pon–pet, <span class="mono">8.00–16.00</span></dd>
        </dl>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
