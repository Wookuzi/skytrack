<?php
require_once __DIR__ . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Blagajna: samo za prijavljene. Iz košarice ustvari naročilo.
// Vse poteka v transakciji: če kateri izdelek ni več na zalogi, se nič ne shrani.
// ---------------------------------------------------------------------------

require_login();

$cart = cart_details();
if (!$cart['items']) {
    flash('info', 'Košarica je prazna.');
    redirect('kosarica.php');
}

$errors = [];
$fullName = '';
$address = '';

if (is_post()) {
    verify_csrf();
    $fullName = post_str('full_name');
    $address = post_str('address');

    // Strežniška validacija (JavaScript v brskalniku je mogoče izklopiti).
    if (str_len($fullName) < 3 || str_len($fullName) > 100) {
        $errors['full_name'] = 'Vpiši ime in priimek (3–100 znakov).';
    }
    if (str_len($address) < 5 || str_len($address) > 255) {
        $errors['address'] = 'Vpiši naslov za dostavo (5–255 znakov).';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Zaklene vrstice izdelkov, da dva kupca hkrati ne kupita zadnjega kosa.
            $lock = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? FOR UPDATE');
            $total = 0.0;
            $lines = [];
            foreach (cart_raw() as $productId => $qty) {
                $lock->execute([$productId]);
                $p = $lock->fetch();
                if (!$p || (int) $p['stock'] < $qty) {
                    throw new RuntimeException('Izdelka „' . ($p['name'] ?? '#' . $productId) . '“ ni več dovolj na zalogi.');
                }
                $total += $qty * (float) $p['price'];
                $lines[] = [$p, $qty];
            }

            $pdo->prepare('INSERT INTO orders (user_id, full_name, address, total) VALUES (?, ?, ?, ?)')
                ->execute([current_user()['id'], $fullName, $address, $total]);
            $orderId = (int) $pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)'
            );
            $decrease = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($lines as [$p, $qty]) {
                $insertItem->execute([$orderId, $p['id'], $p['name'], $p['price'], $qty]);
                $decrease->execute([$qty, $p['id']]);
            }

            $pdo->commit();
            cart_clear();
            flash('success', 'Hvala! Naročilo #' . $orderId . ' je oddano.');
            redirect('narocila.php');
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            $errors['general'] = $e->getMessage() . ' Popravi količino v košarici.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

$pageTitle = 'Blagajna';
$activeNav = 'cart';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <h1>Blagajna</h1>
    <p class="muted">Preveri naročilo in vpiši podatke za dostavo.</p>
</div>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert-error"><?= e($errors['general']) ?></div>
<?php endif; ?>

<div class="cart-layout">
    <form method="post" class="card form" novalidate data-validate>
        <?= csrf_field() ?>
        <h2>Podatki za dostavo</h2>
        <label class="field <?= isset($errors['full_name']) ? 'has-error' : '' ?>">
            <span>Ime in priimek</span>
            <input type="text" name="full_name" value="<?= e($fullName ?: current_user()['username']) ?>"
                   required minlength="3" maxlength="100" autocomplete="name">
            <small class="error"><?= e($errors['full_name'] ?? '') ?></small>
        </label>
        <label class="field <?= isset($errors['address']) ? 'has-error' : '' ?>">
            <span>Naslov (ulica, poštna številka, kraj)</span>
            <textarea name="address" rows="3" required minlength="5" maxlength="255" autocomplete="street-address"><?= e($address) ?></textarea>
            <small class="error"><?= e($errors['address'] ?? '') ?></small>
        </label>
        <p class="muted small">Plačilo po povzetju. To je šolski projekt, zato se nič ne pošlje.</p>
        <button type="submit" class="btn btn-primary btn-lg">Oddaj naročilo</button>
    </form>

    <aside class="card summary">
        <h2>Tvoje naročilo</h2>
        <?php foreach ($cart['items'] as $item): ?>
            <div class="summary-row">
                <span><?= (int) $item['quantity'] ?> × <?= e($item['name']) ?></span>
                <span><?= price($item['subtotal']) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="summary-row total"><span>Skupaj</span><span><?= price($cart['total']) ?></span></div>
        <a href="<?= e(url('kosarica.php')) ?>" class="link">← Uredi košarico</a>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
