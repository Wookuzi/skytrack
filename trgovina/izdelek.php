<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Podrobnosti enega izdelka: izdelek.php?id=3
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT p.*, c.name AS category_name
       FROM products p LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.id = ?'
);
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Izdelek ne obstaja';
    require __DIR__ . '/includes/header.php';
    echo '<section class="card narrow center"><h1>Izdelek ne obstaja</h1>'
       . '<p class="muted">Morda je bil odstranjen iz ponudbe.</p>'
       . '<a class="btn btn-primary" href="' . e(url('izdelki.php')) . '">Na seznam izdelkov</a></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Podobni izdelki iz iste kategorije.
$related = [];
if ($product['category_id']) {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name
           FROM products p LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.category_id = ? AND p.id <> ?
          ORDER BY RAND() LIMIT 3'
    );
    $stmt->execute([$product['category_id'], $product['id']]);
    $related = $stmt->fetchAll();
}

$inCart = cart_raw()[$product['id']] ?? 0;
$stock = (int) $product['stock'];

$pageTitle = $product['name'];
$activeNav = 'products';
require __DIR__ . '/includes/header.php';
?>

<a class="link back-link" href="<?= e(url('izdelki.php')) ?>"><?= icon('back') ?> Nazaj na izdelke</a>

<article class="product-detail card">
    <div class="detail-img">
        <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>">
    </div>
    <div class="detail-info">
        <span class="eyebrow"><?= e($product['category_name'] ?? 'Brez kategorije') ?></span>
        <h1><?= e($product['name']) ?></h1>
        <?php if ($product['brand']): ?>
            <p class="muted">Znamka: <strong><?= e($product['brand']) ?></strong></p>
        <?php endif; ?>

        <p class="detail-price"><?= price($product['price']) ?></p>

        <?php if ($stock === 0): ?>
            <span class="tag tag-red">Ni na zalogi</span>
        <?php elseif ($stock <= 5): ?>
            <span class="tag tag-orange">Na zalogi še <?= $stock ?> kos.</span>
        <?php else: ?>
            <span class="tag tag-green">Na zalogi</span>
        <?php endif; ?>

        <p class="description"><?= nl2br(e($product['description'])) ?></p>

        <?php if ($stock > 0): ?>
            <form method="post" action="<?= e(url('kosarica.php')) ?>" class="buy-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <div class="qty" data-qty>
                    <button type="button" class="qty-btn" data-step="-1" aria-label="Manj">−</button>
                    <input type="number" name="quantity" value="1" min="1" max="<?= $stock ?>" aria-label="Količina">
                    <button type="button" class="qty-btn" data-step="1" aria-label="Več">+</button>
                </div>
                <button type="submit" class="btn btn-primary btn-lg"><?= icon('cart') ?> Dodaj v košarico</button>
            </form>
            <?php if ($inCart): ?>
                <p class="muted small">V košarici že imaš <?= (int) $inCart ?> kos.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</article>

<?php if ($related): ?>
    <section>
        <h2 class="section-title">Podobni izdelki</h2>
        <div class="product-grid">
            <?php foreach ($related as $p) { require __DIR__ . '/includes/product-card.php'; } ?>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
