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

$statusClass = ['novo' => 'tag-blue', 'v obdelavi' => 'tag-orange', 'poslano' => 'tag-green', 'preklicano' => 'tag-red'];

$pageTitle = 'Moja naročila';
$activeNav = 'orders';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <h1>Moja naročila</h1>
</div>

<?php if (!$orders): ?>
    <div class="card empty">
        <div class="big-icon"><?= icon('box') ?></div>
        <h2>Še nimaš naročil</h2>
        <a href="<?= e(url('izdelki.php')) ?>" class="btn btn-primary">Začni nakupovati</a>
    </div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $o): ?>
            <article class="card order">
                <header class="order-head">
                    <div>
                        <h2>Naročilo #<?= (int) $o['id'] ?></h2>
                        <span class="muted small"><?= e(date('d. m. Y, H:i', strtotime($o['created_at']))) ?></span>
                    </div>
                    <span class="tag <?= $statusClass[$o['status']] ?? '' ?>"><?= e($o['status']) ?></span>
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
