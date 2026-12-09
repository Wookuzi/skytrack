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
    <p class="muted">SkyTrack Shop je spletna trgovina, ki dopolnjuje aplikacijo SkyTrack za sledenje letalom.</p>
</div>

<div class="stat-grid">
    <div class="card stat"><strong><?= (int) $stats['products'] ?></strong><span class="muted">izdelkov</span></div>
    <div class="card stat"><strong><?= (int) $stats['categories'] ?></strong><span class="muted">kategorij</span></div>
    <div class="card stat"><strong><?= (int) $stats['users'] ?></strong><span class="muted">registriranih uporabnikov</span></div>
</div>

<div class="info-grid">
    <section class="card">
        <h2><?= icon('plane') ?> Kaj prodajamo</h2>
        <p class="muted">Modele letal, sprejemnike ADS-B in antene za lasten radar, daljnoglede in opremo za spotterje,
            oblačila ter letalske karte in knjige.</p>
    </section>
    <section class="card">
        <h2><?= icon('box') ?> Dostava</h2>
        <p class="muted">Brezplačna dostava po vsej Sloveniji, plačilo po povzetju. Stanje naročila spremljaš na strani
            <em>Moja naročila</em>.</p>
    </section>
    <section class="card">
        <h2><?= icon('info') ?> Kontakt</h2>
        <p class="muted">E-pošta: info@skytrack.si<br>Telefon: 01 234 56 78<br>Delovni čas: pon–pet, 8.00–16.00</p>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
