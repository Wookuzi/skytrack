<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Najnovejši izdelki na zalogi in kategorije s številom izdelkov.
$latest = db()->query(
    'SELECT p.*, c.name AS category_name
       FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.stock > 0
      ORDER BY p.created_at DESC, p.id DESC
      LIMIT 4'
)->fetchAll();

$categories = db()->query(
    'SELECT c.id, c.name, COUNT(p.id) AS total
       FROM categories c LEFT JOIN products p ON p.category_id = c.id
      GROUP BY c.id, c.name
      ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Domov';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-text">
        <h1>Modeli letal, sprejemniki ADS-B in oprema za spotterje</h1>
        <p class="hero-sub">Za ljubitelje letalstva, ki spremljajo nebo s SkyTrack: od kovinskih modelov v merilu 1:200
            do antene za lasten radar</p>
        <form class="hero-search" action="<?= e(url('izdelki.php')) ?>" method="get" role="search">
            <?= icon('search') ?>
            <input type="search" name="q" placeholder="Išči izdelke" aria-label="Iskanje izdelkov">
            <button class="btn btn-primary" type="submit">Išči</button>
        </form>
    </div>
    <?php require __DIR__ . '/includes/radar.php'; ?>
</section>

<section class="section">
    <h2>Kategorije</h2>
    <nav class="category-list" aria-label="Kategorije">
        <?php foreach ($categories as $c): ?>
            <a class="category-link" href="<?= e(url('izdelki.php?kategorija=' . $c['id'])) ?>">
                <?= e($c['name']) ?> <span class="code"><?= (int) $c['total'] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</section>

<section class="section">
    <div class="section-head">
        <h2>Novo v trgovini</h2>
        <a href="<?= e(url('izdelki.php')) ?>" class="link small">Vsi izdelki</a>
    </div>
    <div class="product-grid">
        <?php foreach ($latest as $p) { require __DIR__ . '/includes/product-card.php'; } ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
