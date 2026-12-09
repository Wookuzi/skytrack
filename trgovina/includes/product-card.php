<?php
// Kartica izdelka (ponovno uporabljena na domači strani in v seznamu izdelkov).
// Pričakuje spremenljivko $p z vrstico iz tabele products (+ category_name).
?>
<article class="product-card">
    <a class="product-img" href="<?= e(url('izdelek.php?id=' . $p['id'])) ?>">
        <img src="<?= e(product_image($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        <?php if ((int) $p['stock'] === 0): ?>
            <span class="tag tag-red">Ni na zalogi</span>
        <?php elseif ((int) $p['stock'] <= 5): ?>
            <span class="tag tag-orange">Še <?= (int) $p['stock'] ?> kos.</span>
        <?php endif; ?>
    </a>
    <div class="product-body">
        <span class="muted small"><?= e($p['category_name'] ?? 'Brez kategorije') ?></span>
        <h3><a href="<?= e(url('izdelek.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a></h3>
        <div class="product-foot">
            <strong class="price"><?= price($p['price']) ?></strong>
            <?php if ((int) $p['stock'] > 0): ?>
                <form method="post" action="<?= e(url('kosarica.php')) ?>" class="add-to-cart">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-primary btn-sm" aria-label="Dodaj <?= e($p['name']) ?> v košarico"><?= icon('cart') ?> V košarico</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
