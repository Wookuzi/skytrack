<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Moja naročila: samo za prijavljene, vsak vidi samo svoja naročila.
require_login();

$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([current_user()['id']]);
$orders = $stmt->fetchAll();

// Postavke vseh naročil z eno poizvedbo, razvrščene po naročilu.
$itemsByOrder = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

$pageTitle = 'Moja naročila';
$activeNav = 'orders';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <h1>Moja naročila</h1>
</div>

<?php if (!$orders): ?>
    <div class="card empty">
        <h2>Še nimaš naročil</h2>
        <p class="muted">Oddana naročila in njihovo stanje se prikažejo tukaj</p>
        <a href="<?= e(url('izdelki.php')) ?>" class="btn btn-primary">Na izdelke</a>
    </div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $o): ?>
            <article class="card order">
                <header class="order-head">
                    <div>
                        <h2>Naročilo <span class="mono">#<?= (int) $o['id'] ?></span></h2>
                        <span class="muted small"><?= e(date('d. m. Y, H:i', strtotime($o['created_at']))) ?></span>
                    </div>
                    <span class="status <?= ORDER_STATUS_CLASS[$o['status']] ?? '' ?>"><?= e($o['status']) ?></span>
                </header>
                <ul class="order-items">
                    <?php foreach ($itemsByOrder[$o['id']] ?? [] as $it): ?>
                        <li>
                            <span><?= (int) $it['quantity'] ?> × <?= e($it['product_name']) ?></span>
                            <span><?= price($it['unit_price'] * $it['quantity']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <footer class="summary-row total"><span>Skupaj</span><span><?= price($o['total']) ?></span></footer>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
