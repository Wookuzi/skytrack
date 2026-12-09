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
    <div>
        <span class="eyebrow">Za letalske navdušence</span>
        <h1>Vse, kar potrebuješ za <span class="accent">opazovanje neba</span>.</h1>
        <p class="muted">Modeli letal, sprejemniki ADS-B, daljnogledi in oblačila za spotterje. Izdelki, izbrani za
            uporabnike aplikacije SkyTrack.</p>
        <form class="hero-search" action="<?= e(url('izdelki.php')) ?>" method="get" role="search">
            <?= icon('search') ?>
            <input type="search" name="q" placeholder="Išči izdelke, npr. A320 ali antena" aria-label="Iskanje izdelkov">
            <button class="btn btn-primary" type="submit">Išči</button>
        </form>
    </div>
    <div class="hero-art" aria-hidden="true">
        <div class="radar"><span class="sweep"></span><?= icon('plane') ?></div>
    </div>
</section>

<section>
    <h2 class="section-title">Kategorije</h2>
    <div class="category-grid">
        <?php foreach ($categories as $c): ?>
            <a class="category-tile" href="<?= e(url('izdelki.php?kategorija=' . $c['id'])) ?>">
                <strong><?= e($c['name']) ?></strong>
                <span class="muted small"><?= (int) $c['total'] ?> izdelkov</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <div class="section-head">
        <h2 class="section-title">Novo v trgovini</h2>
        <a href="<?= e(url('izdelki.php')) ?>" class="link">Vsi izdelki →</a>
    </div>
    <div class="product-grid">
        <?php foreach ($latest as $p) { require __DIR__ . '/includes/product-card.php'; } ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
