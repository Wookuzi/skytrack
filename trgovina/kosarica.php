<?php
require_once __DIR__ . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Košarica: pregled (GET) in spremembe (POST: add, update, remove, clear).
// Košarico lahko uporablja tudi gost; za oddajo naročila je potrebna prijava.
// ---------------------------------------------------------------------------

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $productId = (int) post_str('product_id');
    $quantity = (int) post_str('quantity');

    if ($action === 'clear') {
        cart_clear();
        flash('info', 'Košarica je izpraznjena');
        redirect('kosarica.php');
    }

    $stmt = db()->prepare('SELECT id, name, stock FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        flash('error', 'Izdelek ne obstaja');
        redirect('kosarica.php');
    }

    $stock = (int) $product['stock'];
    $current = cart_raw()[$productId] ?? 0;

    switch ($action) {
        case 'add':
            $wanted = $current + max(1, $quantity);
            if ($stock === 0) {
                flash('error', 'Izdelka „' . $product['name'] . '“ ni na zalogi');
                break;
            }
            if ($wanted > $stock) {
                $wanted = $stock;
                flash('info', 'Na zalogi je samo ' . $stock . ' kos. izdelka „' . $product['name'] . '“');
            } else {
                flash('success', '„' . $product['name'] . '“ je dodan v košarico');
            }
            cart_set($productId, $wanted);
            break;

        case 'update':
            if ($quantity > $stock) {
                $quantity = $stock;
                flash('info', 'Količina je omejena na zalogo, ' . $stock . ' kos.');
            }
            cart_set($productId, $quantity);
            break;

        case 'remove':
            cart_set($productId, 0);
            flash('info', '„' . $product['name'] . '“ je odstranjen iz košarice');
            break;
    }

    // Po dodajanju se vrnemo na stran, s katere je uporabnik prišel.
    $back = $_SERVER['HTTP_REFERER'] ?? '';
    if ($action === 'add' && $back !== '' && parse_url($back, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '')) {
        header('Location: ' . $back);
        exit;
    }
    redirect('kosarica.php');
}

$cart = cart_details();

$pageTitle = 'Košarica';
$activeNav = 'cart';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <h1>Košarica</h1>
</div>

<?php if (!$cart['items']): ?>
    <div class="card empty">
        <h2>Košarica je prazna</h2>
        <p class="muted">Izdelke dodaš z gumbom V košarico na seznamu ali strani izdelka</p>
        <a href="<?= e(url('izdelki.php')) ?>" class="btn btn-primary">Na izdelke</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="card table-card">
            <table class="table cart-table">
                <thead>
                <tr>
                    <th>Izdelek</th>
                    <th class="num">Cena</th>
                    <th class="num">Količina</th>
                    <th class="num">Skupaj</th>
                    <th><span class="sr-only">Odstrani</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($cart['items'] as $item): ?>
                    <tr>
                        <td data-label="Izdelek">
                            <a class="cart-product" href="<?= e(url('izdelek.php?id=' . $item['id'])) ?>">
                                <img src="<?= e(product_image($item['image'], $item['id'])) ?>" data-photo-id="<?= (int) $item['id'] ?>" alt="">
                                <span><span class="name"><?= e($item['name']) ?></span><span class="code"><?= e(product_code($item['id'])) ?></span></span>
                            </a>
                        </td>
                        <td data-label="Cena" class="num"><?= price($item['price']) ?></td>
                        <td data-label="Količina" class="num">
                            <form method="post" action="<?= e(url('kosarica.php')) ?>" class="qty-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>"
                                       min="0" max="<?= (int) $item['stock'] ?>" class="qty-input" data-autosubmit
                                       aria-label="Količina za <?= e($item['name']) ?>">
                                <noscript><button type="submit" class="btn btn-ghost btn-sm">Posodobi</button></noscript>
                            </form>
                        </td>
                        <td data-label="Skupaj" class="num"><?= price($item['subtotal']) ?></td>
                        <td class="num">
                            <form method="post" action="<?= e(url('kosarica.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="btn btn-icon" title="Odstrani" aria-label="Odstrani <?= e($item['name']) ?>"><?= icon('trash') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <aside class="card summary">
            <h2>Povzetek</h2>
            <div class="summary-row"><span>Izdelkov</span><span><?= cart_count() ?> kos.</span></div>
            <div class="summary-row"><span>Dostava</span><span class="plain">Brezplačna</span></div>
            <div class="summary-row total"><span>Skupaj</span><span><?= price($cart['total']) ?></span></div>

            <a href="<?= e(url('blagajna.php')) ?>" class="btn btn-primary btn-block">Na blagajno</a>
            <?php if (!is_logged_in()): ?>
                <p class="muted small center">Za oddajo naročila se prijavi</p>
            <?php endif; ?>

            <form method="post" action="<?= e(url('kosarica.php')) ?>" data-confirm="Res želiš izprazniti košarico?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="btn btn-ghost btn-block">Izprazni košarico</button>
            </form>
        </aside>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
