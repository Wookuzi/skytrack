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
       . '<p class="muted">Morda je bil odstranjen iz ponudbe</p>'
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
[$stockClass, $stockLabel] = stock_status($stock);

$pageTitle = $product['name'];
$activeNav = 'products';
require __DIR__ . '/includes/header.php';
?>

<a class="link back-link" href="<?= e(url('izdelki.php')) ?>"><?= icon('back') ?> Izdelki</a>

<article class="product-detail">
    <figure class="detail-img">
        <img src="<?= e(product_image($product['image'], $product['id'])) ?>" data-photo-id="<?= (int) $product['id'] ?>" alt="Pravo letalo <?= e($product['name']) ?>" width="600" height="450">
        <?php [$credit, $creditUrl] = product_image_credit($product); ?>
        <?php if ($credit): ?>
            <figcaption class="credit">
                Fotografija pravega letala:
                <?php if ($creditUrl): ?>
                    <a href="<?= e($creditUrl) ?>" target="_blank" rel="noopener"><?= e($credit) ?></a>
                <?php else: ?>
                    <?= e($credit) ?>
                <?php endif; ?>
            </figcaption>
        <?php endif; ?>
    </figure>
    <div class="detail-info">
        <div class="detail-head">
            <span class="code"><?= e(product_code($product['id'])) ?> · <?= e($product['category_name'] ?? 'Brez kategorije') ?></span>
            <h1><?= e($product['name']) ?></h1>
        </div>

        <p class="detail-price"><?= price($product['price']) ?></p>

        <div class="detail-facts">
            <?php if ($product['scale']): ?>
                <div><span class="muted small">Merilo</span><span class="mono"><?= e($product['scale']) ?></span></div>
            <?php endif; ?>
            <?php if ($product['brand']): ?>
                <div><span class="muted small">Proizvajalec</span><span><?= e($product['brand']) ?></span></div>
            <?php endif; ?>
            <div><span class="muted small">Zaloga</span><span class="status <?= $stockClass ?>"><?= e($stockLabel) ?></span></div>
            <div><span class="muted small">Dostava</span><span>Brezplačna</span></div>
        </div>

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
                <button type="submit" class="btn btn-primary btn-lg">Dodaj v košarico</button>
            </form>
            <?php if ($inCart): ?>
                <p class="muted small">V košarici že imaš <span class="mono"><?= (int) $inCart ?></span> kos.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</article>

<?php if ($related): ?>
    <section class="section">
        <h2>Podobni izdelki</h2>
        <div class="product-grid">
            <?php foreach ($related as $p) { require __DIR__ . '/includes/product-card.php'; } ?>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
