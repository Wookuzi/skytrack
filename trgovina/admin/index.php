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
    <p class="muted">Upravljanje izdelkov, naročil in uporabnikov.</p>
</div>
<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="stat-grid">
    <div class="card stat"><strong><?= (int) $stats['products'] ?></strong><span class="muted">izdelkov (<?= (int) $stats['out_of_stock'] ?> razprodanih)</span></div>
    <div class="card stat"><strong><?= (int) $stats['orders'] ?></strong><span class="muted">naročil (<?= (int) $stats['new_orders'] ?> novih)</span></div>
    <div class="card stat"><strong><?= price($stats['revenue']) ?></strong><span class="muted">prometa</span></div>
    <div class="card stat"><strong><?= (int) $stats['users'] ?></strong><span class="muted">uporabnikov</span></div>
</div>

<div class="info-grid two">
    <section class="card">
        <div class="section-head">
            <h2>Nizka zaloga</h2>
            <a class="btn btn-primary btn-sm" href="<?= e(url('admin/izdelek.php')) ?>"><?= icon('plus') ?> Nov izdelek</a>
        </div>
        <?php if (!$lowStock): ?>
            <p class="muted">Vsi izdelki imajo dovolj zaloge.</p>
        <?php else: ?>
            <ul class="simple-list">
                <?php foreach ($lowStock as $p): ?>
                    <li>
                        <a class="link" href="<?= e(url('admin/izdelek.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a>
                        <span class="tag <?= (int) $p['stock'] === 0 ? 'tag-red' : 'tag-orange' ?>"><?= (int) $p['stock'] ?> kos.</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-head">
            <h2>Zadnja naročila</h2>
            <a class="link" href="<?= e(url('admin/narocila.php')) ?>">Vsa →</a>
        </div>
        <?php if (!$recent): ?>
            <p class="muted">Ni še naročil.</p>
        <?php else: ?>
            <ul class="simple-list">
                <?php foreach ($recent as $o): ?>
                    <li>
                        <span>#<?= (int) $o['id'] ?> · <?= e($o['username']) ?> <span class="muted small">(<?= e($o['status']) ?>)</span></span>
                        <strong><?= price($o['total']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
