<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Vsaka stran v mapi admin/ se začne s tem klicem: brez vloge admin ni dostopa.
require_admin();

$stats = db()->query(
    "SELECT (SELECT COUNT(*) FROM products) AS products,
            (SELECT COUNT(*) FROM products WHERE stock = 0) AS out_of_stock,
            (SELECT COUNT(*) FROM orders) AS orders,
            (SELECT COUNT(*) FROM orders WHERE status = 'novo') AS new_orders,
            (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'preklicano') AS revenue,
            (SELECT COUNT(*) FROM users) AS users"
)->fetch();

$lowStock = db()->query('SELECT id, name, stock FROM products WHERE stock <= 5 ORDER BY stock, name LIMIT 6')->fetchAll();
$recent = db()->query(
    'SELECT o.id, o.total, o.status, o.created_at, u.username
       FROM orders o JOIN users u ON u.id = o.user_id
      ORDER BY o.created_at DESC, o.id DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Administracija';
$activeNav = 'admin';
$adminTab = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title">
    <h1>Administracija</h1>
    <p>Izdelki, naročila in uporabniki</p>
</div>
<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="stat-grid">
    <div class="card stat">
        <span class="stat-label">Izdelki</span>
        <span class="stat-value"><?= (int) $stats['products'] ?></span>
        <span class="stat-note"><?= (int) $stats['out_of_stock'] ?> razprodanih</span>
    </div>
    <div class="card stat">
        <span class="stat-label">Naročila</span>
        <span class="stat-value"><?= (int) $stats['orders'] ?></span>
        <span class="stat-note"><?= (int) $stats['new_orders'] ?> novih</span>
    </div>
    <div class="card stat">
        <span class="stat-label">Promet</span>
        <span class="stat-value"><?= price($stats['revenue']) ?></span>
        <span class="stat-note">brez preklicanih naročil</span>
    </div>
    <div class="card stat">
        <span class="stat-label">Uporabniki</span>
        <span class="stat-value"><?= (int) $stats['users'] ?></span>
    </div>
</div>

<div class="admin-grid">
    <section class="card">
        <div class="section-head">
            <h2>Nizka zaloga</h2>
            <a class="link small" href="<?= e(url('admin/izdelki.php')) ?>">Vsi izdelki</a>
        </div>
        <?php if (!$lowStock): ?>
            <p class="muted">Vsi izdelki imajo vsaj 6 kosov na zalogi</p>
        <?php else: ?>
            <ul class="simple-list">
                <?php foreach ($lowStock as $p): ?>
                    <li>
                        <a class="link" href="<?= e(url('admin/izdelek.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a>
                        <?php [$stockClass, $stockLabel] = stock_status($p['stock']); ?>
                        <span class="status <?= $stockClass ?>"><?= e($stockLabel) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-head">
            <h2>Zadnja naročila</h2>
            <a class="link small" href="<?= e(url('admin/narocila.php')) ?>">Vsa naročila</a>
        </div>
        <?php if (!$recent): ?>
            <p class="muted">Ni še naročil</p>
        <?php else: ?>
            <ul class="simple-list">
                <?php foreach ($recent as $o): ?>
                    <li>
                        <span><span class="mono">#<?= (int) $o['id'] ?></span> · <?= e($o['username']) ?></span>
                        <span class="order-line-end">
                            <span class="status <?= ORDER_STATUS_CLASS[$o['status']] ?? '' ?>"><?= e($o['status']) ?></span>
                            <span class="mono"><?= price($o['total']) ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
