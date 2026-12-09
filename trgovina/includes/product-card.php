<?php
// Kartica izdelka (ponovno uporabljena na domači strani, v seznamu izdelkov in med podobnimi).
// Pričakuje spremenljivko $p z vrstico iz tabele products (+ category_name).
[$stockClass, $stockLabel] = stock_status($p['stock']);
?>
<article class="product-card">
    <a class="product-img" href="<?= e(url('izdelek.php?id=' . $p['id'])) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= e(product_image($p['image'])) ?>" alt="" loading="lazy" width="600" height="450"<?= $p['image'] ? '' : ' class="placeholder"' ?>>
    </a>
    <div class="product-body">
        <div class="product-meta">
            <span class="code"><?= e(product_code($p['id'])) ?><?= !empty($p['scale']) ? ' · ' . e($p['scale']) : '' ?></span>
            <span class="muted small"><?= e($p['category_name'] ?? 'Brez kategorije') ?></span>
        </div>
        <h3><a href="<?= e(url('izdelek.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a></h3>
        <?php if ((int) $p['stock'] <= 5): ?>
            <span class="status <?= $stockClass ?>"><?= e($stockLabel) ?></span>
        <?php endif; ?>
        <div class="product-foot">
            <span class="price"><?= price($p['price']) ?></span>
            <?php if ((int) $p['stock'] > 0): ?>
                <form method="post" action="<?= e(url('kosarica.php')) ?>" class="add-to-cart">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-secondary btn-sm" aria-label="Dodaj <?= e($p['name']) ?> v košarico">V košarico</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
